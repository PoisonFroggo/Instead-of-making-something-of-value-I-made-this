<?php
/*
    JSON API used by the React user page (Unit3/react/UserPageView.jsx).

    GET  ?action=overview                         -> user, profile (or null), accounts
    GET  ?action=transactions&account_id=N        -> transaction history for one owned account
    POST ?action=createProfile   {first_name, last_name, email, phone_num}
    POST ?action=createAccount   {account_type}
    POST ?action=deposit         {account_id, amount, description}
    POST ?action=withdraw        {account_id, amount, description}

    Security notes:
    - Authenticated by the httponly remember_token cookie; the user id always comes from
      the server-side token lookup, never from the request body.
    - State-changing requests must be POST with a JSON body and an X-Requested-With header.
      A cross-site page can't send those without a CORS preflight, which this API never
      approves, so this blocks CSRF (on top of the SameSite=Lax cookie).
    - Errors return generic messages; details go to the server error log only.
*/
ini_set('display_errors', '0'); //Never leak PHP errors/stack traces into API responses

require_once __DIR__ . '/../../Config/bootstrap.php';
require_once USER_MODEL_PATH . '/GetUserInfo.php';
require_once USER_MODEL_PATH . '/BankingModel.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

$user = getUserFromRememberToken($_COOKIE['remember_token'] ?? null);
if ($user === null) {
    respond(401, ['success' => false, 'message' => 'Not authenticated']);
}
$userId = $user['id'];

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

$input = [];
if ($method === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest'
        || stripos($contentType, 'application/json') !== 0) {
        respond(403, ['success' => false, 'message' => 'Invalid request.']);
    }
    $raw = file_get_contents('php://input', false, null, 0, 16384);
    $input = json_decode($raw, true);
    if (!is_array($input)) {
        respond(400, ['success' => false, 'message' => 'Invalid JSON body.']);
    }
}

$routes = [
    'overview'      => 'GET',
    'transactions'  => 'GET',
    'createProfile' => 'POST',
    'createAccount' => 'POST',
    'deposit'       => 'POST',
    'withdraw'      => 'POST',
];
if (!isset($routes[$action])) {
    respond(400, ['success' => false, 'message' => 'Invalid action.']);
}
if ($routes[$action] !== $method) {
    respond(405, ['success' => false, 'message' => 'Method not allowed.']);
}

function accountIdFrom($value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        throw new BankingException('Invalid account.');
    }
    return $id;
}

try {
    switch ($action) {
        case 'overview':
            respond(200, [
                'success'  => true,
                'user'     => ['username' => $user['username']],
                'profile'  => getProfile($userId),
                'accounts' => getAccounts($userId),
            ]);

        case 'transactions':
            $accountId = accountIdFrom($_GET['account_id'] ?? null);
            respond(200, ['success' => true, 'transactions' => getTransactions($userId, $accountId)]);

        case 'createProfile':
            respond(201, ['success' => true, 'profile' => createProfile($userId, $input)]);

        case 'createAccount':
            $type = is_string($input['account_type'] ?? null) ? $input['account_type'] : '';
            respond(201, ['success' => true, 'account' => createAccount($userId, $type)]);

        case 'deposit':
        case 'withdraw':
            $account = recordTransaction(
                $userId,
                accountIdFrom($input['account_id'] ?? null),
                $action === 'deposit' ? 'deposit' : 'withdrawal',
                $input['amount'] ?? null,
                $input['description'] ?? ''
            );
            respond(200, ['success' => true, 'account' => $account]);
    }
} catch (BankingException $e) {
    respond($e->status, ['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('BankingController: ' . $e->getMessage());
    respond(500, ['success' => false, 'message' => 'Something went wrong. Please try again.']);
}
