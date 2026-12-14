<?php
/*
    Banking data access. Every query is a prepared statement, and every query that
    touches an account also filters on user_id so a user can only ever see or change
    their own accounts (prevents IDOR by guessing another account_id).
    Money is never converted to a PHP float: amounts stay validated strings and all
    arithmetic is done by MySQL on DECIMAL(15,2) columns.
*/
require_once __DIR__ . '/../../Config/bootstrap.php';
require_once DATABASE;

const MAX_ACCOUNTS_PER_USER = 10;
const MAX_TRANSACTION_AMOUNT = '1000000.00';
const ACCOUNT_TYPES = ['checking', 'savings'];

//Thrown for problems the user can fix (bad input, insufficient funds...). Message is safe to show.
class BankingException extends Exception
{
    public int $status;
    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

/* ---------------------------- Profile (user_data) ---------------------------- */

function getProfile(int $userId): ?array
{
    global $db;
    $stmt = $db->prepare("
        SELECT first_name, last_name, email, phone_num, created_at
        FROM user_data
        WHERE user_id = ? AND is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function createProfile(int $userId, array $input): array
{
    global $db;

    $first = cleanText($input['first_name'] ?? '');
    $last  = cleanText($input['last_name'] ?? '');
    $email = strtolower(cleanText($input['email'] ?? ''));
    $phone = cleanText($input['phone_num'] ?? '');

    $namePattern = "/^[\p{L}][\p{L} .'\-]{0,99}$/u";
    if (!preg_match($namePattern, $first)) {
        throw new BankingException('Enter a valid first name (letters, spaces, apostrophes and hyphens only).');
    }
    if (!preg_match($namePattern, $last)) {
        throw new BankingException('Enter a valid last name (letters, spaces, apostrophes and hyphens only).');
    }
    if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new BankingException('Enter a valid email address.');
    }
    if ($phone !== '' && !preg_match('/^[0-9+()\-. ]{7,20}$/', $phone)) {
        throw new BankingException('Enter a valid phone number (7-20 digits/symbols) or leave it blank.');
    }

    $db->beginTransaction();
    try {
        //Lock this user's row so two simultaneous requests can't both create a profile
        $lock = $db->prepare("SELECT id FROM users WHERE id = ? FOR UPDATE");
        $lock->execute([$userId]);

        if (getProfile($userId) !== null) {
            throw new BankingException('A banking profile already exists for this user.', 409);
        }

        $stmt = $db->prepare("
            INSERT INTO user_data (user_id, first_name, last_name, email, phone_num)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $first, $last, $email, $phone === '' ? null : $phone]);

        auditLog($userId, 'profile_created', 'user_data', (string)$db->lastInsertId());
        $db->commit();
    } catch (PDOException $e) {
        $db->rollBack();
        if ($e->getCode() === '23000') { //Unique constraint on email
            throw new BankingException('That email address is already in use.', 409);
        }
        throw $e;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    return getProfile($userId);
}

/* --------------------------------- Accounts --------------------------------- */

function getAccounts(int $userId): array
{
    global $db;
    $stmt = $db->prepare("
        SELECT account_id, account_number, account_type, balance, status, created_at
        FROM accounts
        WHERE user_id = ?
        ORDER BY created_at, account_id
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function createAccount(int $userId, string $type): array
{
    global $db;

    if (!in_array($type, ACCOUNT_TYPES, true)) {
        throw new BankingException('Account type must be checking or savings.');
    }
    if (getProfile($userId) === null) {
        throw new BankingException('Create your banking profile before opening an account.', 403);
    }

    $db->beginTransaction();
    try {
        $countStmt = $db->prepare("SELECT COUNT(*) FROM accounts WHERE user_id = ? FOR UPDATE");
        $countStmt->execute([$userId]);
        if ((int)$countStmt->fetchColumn() >= MAX_ACCOUNTS_PER_USER) {
            throw new BankingException('You have reached the maximum of ' . MAX_ACCOUNTS_PER_USER . ' accounts.', 409);
        }

        $insert = $db->prepare("
            INSERT INTO accounts (user_id, account_number, account_type)
            VALUES (?, ?, ?)
        ");

        //Random 10-digit account number from a CSPRNG; retry on the rare collision
        for ($attempt = 0; ; $attempt++) {
            $number = (string)random_int(1000000000, 9999999999);
            try {
                $insert->execute([$userId, $number, $type]);
                break;
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000' || $attempt >= 5) {
                    throw $e;
                }
            }
        }
        $next = (int)$db->lastInsertId();

        auditLog($userId, 'account_created', 'accounts', (string)$next);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    return getAccount($userId, $next);
}

//Returns the account only if it belongs to $userId
function getAccount(int $userId, int $accountId): ?array
{
    global $db;
    $stmt = $db->prepare("
        SELECT account_id, account_number, account_type, balance, status, created_at
        FROM accounts
        WHERE account_id = ? AND user_id = ?
    ");
    $stmt->execute([$accountId, $userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/* ------------------------------- Transactions ------------------------------- */

function getTransactions(int $userId, int $accountId): array
{
    global $db;
    if (getAccount($userId, $accountId) === null) {
        throw new BankingException('Account not found.', 404);
    }
    $stmt = $db->prepare("
        SELECT t.transaction_id, t.transaction_type, t.amount, t.description, t.reference_id, t.created_at
        FROM transactions t
        JOIN accounts a ON a.account_id = t.account_id
        WHERE t.account_id = ? AND a.user_id = ?
        ORDER BY t.created_at DESC, t.transaction_id DESC
        LIMIT 200
    ");
    $stmt->execute([$accountId, $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

//$type is 'deposit' or 'withdrawal'. Returns the updated account.
function recordTransaction(int $userId, int $accountId, string $type, $rawAmount, $rawDescription): array
{
    global $db;

    if (!in_array($type, ['deposit', 'withdrawal'], true)) {
        throw new BankingException('Unsupported transaction type.');
    }
    $amount = validateAmount($rawAmount);
    $description = cleanText($rawDescription ?? '');
    if (mb_strlen($description) > 255) {
        throw new BankingException('Description must be 255 characters or fewer.');
    }

    $db->beginTransaction();
    try {
        $acct = $db->prepare("SELECT status FROM accounts WHERE account_id = ? AND user_id = ? FOR UPDATE");
        $acct->execute([$accountId, $userId]);
        $status = $acct->fetchColumn();
        if ($status === false) {
            throw new BankingException('Account not found.', 404);
        }
        if ($status !== 'active') {
            throw new BankingException("This account is $status and cannot be used.", 409);
        }

        if ($type === 'deposit') {
            $update = $db->prepare("
                UPDATE accounts SET balance = balance + ?
                WHERE account_id = ? AND user_id = ?
                  AND balance + ? <= 9999999999999.99
            ");
            $update->execute([$amount, $accountId, $userId, $amount]);
            if ($update->rowCount() !== 1) {
                throw new BankingException('Deposit would exceed the maximum account balance.', 409);
            }
        } else {
            //The balance check and the subtraction happen in one atomic statement: no overdrafts
            $update = $db->prepare("
                UPDATE accounts SET balance = balance - ?
                WHERE account_id = ? AND user_id = ? AND balance >= ?
            ");
            $update->execute([$amount, $accountId, $userId, $amount]);
            if ($update->rowCount() !== 1) {
                throw new BankingException('Insufficient funds for this withdrawal.', 409);
            }
        }

        $insert = $db->prepare("
            INSERT INTO transactions (account_id, transaction_type, amount, description, reference_id)
            VALUES (?, ?, ?, ?, UUID())
        ");
        $insert->execute([$accountId, $type, $amount, $description === '' ? null : $description]);

        auditLog($userId, $type, 'transactions', (string)$db->lastInsertId());
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    return getAccount($userId, $accountId);
}

/* --------------------------------- Helpers --------------------------------- */

//Accepts "12", "12.5", "12.50". Rejects negatives, zero, exponents, >2 decimals and huge values.
function validateAmount($raw): string
{
    if (is_int($raw) || is_float($raw)) {
        $raw = (string)$raw;
    }
    if (!is_string($raw)) {
        throw new BankingException('Enter a valid amount.');
    }
    $raw = trim($raw);
    if (!preg_match('/^\d{1,13}(\.\d{1,2})?$/', $raw)) {
        throw new BankingException('Enter a positive amount with at most 2 decimal places.');
    }
    [$whole, $frac] = array_pad(explode('.', $raw), 2, '');
    $whole = ltrim($whole, '0');
    $normalized = ($whole === '' ? '0' : $whole) . '.' . str_pad($frac, 2, '0');

    if ($normalized === '0.00') {
        throw new BankingException('Amount must be greater than zero.');
    }
    if (compareDecimal($normalized, MAX_TRANSACTION_AMOUNT) > 0) {
        throw new BankingException('The maximum per transaction is $' . number_format((float)MAX_TRANSACTION_AMOUNT, 2) . '.');
    }
    return $normalized;
}

//Compares two non-negative "123.45" strings without floating point
function compareDecimal(string $a, string $b): int
{
    [$aw, $af] = explode('.', $a);
    [$bw, $bf] = explode('.', $b);
    return [strlen($aw), $aw, $af] <=> [strlen($bw), $bw, $bf];
}

//Trim and strip control characters from user supplied text
function cleanText($value): string
{
    if (!is_string($value)) {
        return '';
    }
    return trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '');
}

function auditLog(?int $userId, string $action, ?string $resourceType = null, ?string $resourceId = null): void
{
    global $db;
    $stmt = $db->prepare("
        INSERT INTO audit_logs (user_id, action, resource_type, resource_id, ip_address)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $action, $resourceType, $resourceId, substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45)]);
}
?>
