<?php
/*
    Admin accounts, admin sessions, and the read/close operations admins can perform.

    Admin table structure:
    |id       | int         | NOT NULL | Primary key | auto_increment
    |username | varchar(50) | NOT NULL | UNIQUE      |
    |pwhash   | varchar(255)| NOT NULL |             |

    Security notes:
    - Admin registration requires a registration key. Only a password_hash() of the key is
      stored (Config/admin_registration.php, written by scripts/set_admin_key.php), so a
      leaked config file does not reveal the key.
    - Admins use their own PHP session (cookie ADMINSESSID: httponly, SameSite=Strict),
      separate from the user remember_token, with idle and absolute timeouts.
    - Failed admin logins/registrations are recorded in audit_logs and rate limited per IP.
*/
require_once __DIR__ . '/../Config/bootstrap.php';
require_once DATABASE;

const ADMIN_SESSION_NAME = 'ADMINSESSID';
const ADMIN_IDLE_TIMEOUT = 15 * 60;       // 15 minutes without activity
const ADMIN_ABSOLUTE_TIMEOUT = 8 * 3600;  // 8 hours max per login
const ADMIN_MAX_FAILURES = 5;             // failed attempts allowed per IP...
const ADMIN_FAILURE_WINDOW = 15;          // ...within this many minutes
const ADMIN_KEY_FILE = CONFIG_PATH . '/admin_registration.php';

/* ------------------------------ Sessions ------------------------------ */

function startAdminSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (session_name() === ADMIN_SESSION_NAME) {
            return;
        }
        session_write_close(); //A user session is open; close it and switch to the admin one
    }
    session_name(ADMIN_SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false, //Apache serves the PHP over plain HTTP in this setup
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

//Returns ['id' => int, 'username' => string] for a valid admin session, otherwise null
function currentAdmin(): ?array
{
    startAdminSession();

    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    $now = time();
    if ($now - ($_SESSION['admin_last_active'] ?? 0) > ADMIN_IDLE_TIMEOUT
        || $now - ($_SESSION['admin_login_at'] ?? 0) > ADMIN_ABSOLUTE_TIMEOUT) {
        logoutAdmin();
        return null;
    }

    //Re-check the database so a deleted admin loses access immediately
    global $db;
    $stmt = $db->prepare("SELECT id, username FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$admin) {
        logoutAdmin();
        return null;
    }

    $_SESSION['admin_last_active'] = $now;
    return ['id' => (int)$admin['id'], 'username' => $admin['username']];
}

function logoutAdmin(): void
{
    startAdminSession();
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $params['path'],
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_destroy();
}

/* ----------------------- Login / registration ----------------------- */

//Returns true on success or an error message string
function loginAdmin(string $username, string $password)
{
    global $db;

    if (adminRateLimited()) {
        return 'Too many failed attempts. Try again in ' . ADMIN_FAILURE_WINDOW . ' minutes.';
    }

    $stmt = $db->prepare("SELECT id, username, pwhash FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    //Verify against a dummy hash when the user doesn't exist so timing doesn't reveal valid usernames
    $hash = $admin['pwhash'] ?? '$2y$12$d8pxkiAhGjZnOp.JP9o61uTBNFaD0ye.wupHnCliUQ.TghH1ikw.i';
    if (!password_verify($password, $hash) || !$admin) {
        adminAudit('admin_login_failed');
        return 'Invalid username or password.';
    }

    if (password_needs_rehash($admin['pwhash'], PASSWORD_DEFAULT)) {
        $db->prepare("UPDATE admins SET pwhash = ? WHERE id = ?")
           ->execute([password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
    }

    startAdminSession();
    session_regenerate_id(true); //Prevent session fixation
    $_SESSION = [
        'admin_id'          => (int)$admin['id'],
        'admin_login_at'    => time(),
        'admin_last_active' => time(),
    ];
    adminAudit('admin_login:' . $admin['id']);
    return true;
}

//Returns true on success or an error message string
function createAdmin(string $registrationKey, string $username, string $password, string $confirm)
{
    global $db;

    if (adminRateLimited()) {
        return 'Too many failed attempts. Try again in ' . ADMIN_FAILURE_WINDOW . ' minutes.';
    }

    $keyHash = adminRegistrationKeyHash();
    if ($keyHash === null) {
        return 'Admin registration is disabled. Set a registration key with scripts/set_admin_key.php.';
    }
    if (!password_verify($registrationKey, $keyHash)) {
        adminAudit('admin_register_failed');
        return 'Invalid admin registration key.';
    }
    if (!preg_match('/^[A-Za-z0-9_.\-]{3,50}$/', $username)) {
        return 'Username must be 3-50 characters: letters, numbers, dots, dashes or underscores.';
    }
    if (strlen($password) < 12 || strlen($password) > 72) {
        return 'Admin passwords must be 12-72 characters long.';
    }
    if (!hash_equals($password, $confirm)) {
        return 'Passwords do not match.';
    }

    try {
        $stmt = $db->prepare("INSERT INTO admins (username, pwhash) VALUES (?, ?)");
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return 'That admin username is already taken.';
        }
        throw $e;
    }
    adminAudit('admin_created:' . $db->lastInsertId());
    return true;
}

function adminRegistrationKeyHash(): ?string
{
    if (!is_file(ADMIN_KEY_FILE)) {
        return null;
    }
    $hash = include ADMIN_KEY_FILE;
    return is_string($hash) && $hash !== '' ? $hash : null;
}

function adminRateLimited(): bool
{
    global $db;
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM audit_logs
        WHERE action IN ('admin_login_failed', 'admin_register_failed')
          AND ip_address = ?
          AND created_at > NOW() - INTERVAL " . ADMIN_FAILURE_WINDOW . " MINUTE
    ");
    $stmt->execute([clientIp()]);
    return (int)$stmt->fetchColumn() >= ADMIN_MAX_FAILURES;
}

function clientIp(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
}

//audit_logs.user_id references users, so admin events store the admin id in the action text
//and the affected customer (if any) in user_id
function adminAudit(string $action, ?int $userId = null, ?string $resourceType = null, ?string $resourceId = null): void
{
    global $db;
    $stmt = $db->prepare("
        INSERT INTO audit_logs (user_id, action, resource_type, resource_id, ip_address)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$userId, substr($action, 0, 100), $resourceType, $resourceId, clientIp()]);
}

/* ------------------------- Admin data access ------------------------- */

function adminListUsers(): array
{
    global $db;
    return $db->query("
        SELECT u.id, u.username,
               d.first_name, d.last_name, d.email, d.phone_num,
               COUNT(a.account_id) AS account_count,
               SUM(a.status <> 'closed') AS open_accounts,
               COALESCE(SUM(a.balance), 0) AS total_balance
        FROM users u
        LEFT JOIN user_data d ON d.user_id = u.id AND d.is_active = 1
        LEFT JOIN accounts a ON a.user_id = u.id
        GROUP BY u.id, u.username, d.first_name, d.last_name, d.email, d.phone_num
        ORDER BY u.username
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function adminGetUser(int $userId): ?array
{
    global $db;
    $stmt = $db->prepare("SELECT id, username FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        return null;
    }

    $stmt = $db->prepare("
        SELECT first_name, last_name, email, phone_num, is_active, created_at, updated_at
        FROM user_data WHERE user_id = ? ORDER BY id LIMIT 1
    ");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    $stmt = $db->prepare("
        SELECT account_id, account_number, account_type, balance, status, created_at
        FROM accounts WHERE user_id = ? ORDER BY created_at, account_id
    ");
    $stmt->execute([$userId]);

    return ['user' => $user, 'profile' => $profile, 'accounts' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
}

function adminGetTransactions(int $accountId): ?array
{
    global $db;
    $stmt = $db->prepare("SELECT account_id FROM accounts WHERE account_id = ?");
    $stmt->execute([$accountId]);
    if (!$stmt->fetch()) {
        return null;
    }
    $stmt = $db->prepare("
        SELECT transaction_id, transaction_type, amount, description, reference_id, created_at
        FROM transactions
        WHERE account_id = ?
        ORDER BY created_at DESC, transaction_id DESC
        LIMIT 500
    ");
    $stmt->execute([$accountId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

//Returns the updated account, or an error message string
function adminCloseAccount(int $adminId, int $accountId)
{
    global $db;
    $db->beginTransaction();
    try {
        $stmt = $db->prepare("SELECT user_id, status FROM accounts WHERE account_id = ? FOR UPDATE");
        $stmt->execute([$accountId]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$account) {
            $db->rollBack();
            return 'Account not found.';
        }
        if ($account['status'] === 'closed') {
            $db->rollBack();
            return 'Account is already closed.';
        }
        $db->prepare("UPDATE accounts SET status = 'closed' WHERE account_id = ?")->execute([$accountId]);
        adminAudit('account_closed_by_admin:' . $adminId, (int)$account['user_id'], 'accounts', (string)$accountId);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    $stmt = $db->prepare("
        SELECT account_id, account_number, account_type, balance, status, created_at
        FROM accounts WHERE account_id = ?
    ");
    $stmt->execute([$accountId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
