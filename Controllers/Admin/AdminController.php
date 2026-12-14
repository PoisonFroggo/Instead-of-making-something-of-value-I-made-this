<?php
/*
    JSON API used by the React admin page (Unit3/react/AdminPageView.jsx).

    GET  ?action=me                          -> logged-in admin
    GET  ?action=users                       -> every user with profile summary and totals
    GET  ?action=user&user_id=N              -> one user's profile and accounts
    GET  ?action=transactions&account_id=N   -> transactions in one account
    POST ?action=closeAccount {account_id}   -> set account status to 'closed'
    POST ?action=logout

    Authenticated by the admin PHP session (see Models/AdminModel.php). POSTs need a JSON
    body and an X-Requested-With header (CSRF defence, same as BankingController).
*/
ini_set('display_errors', '0');

require_once __DIR__ . '/../../Config/bootstrap.php';
require_once MODELS_PATH . '/AdminModel.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

function positiveInt($value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        respond(400, ['success' => false, 'message' => 'Invalid id.']);
    }
    return $id;
}

try {
    $admin = currentAdmin();
    if ($admin === null) {
        respond(401, ['success' => false, 'message' => 'Admin login required.']);
    }

    $action = $_GET['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];
    $routes = [
        'me' => 'GET', 'users' => 'GET', 'user' => 'GET', 'transactions' => 'GET',
        'closeAccount' => 'POST', 'logout' => 'POST',
    ];
    if (!isset($routes[$action])) {
        respond(400, ['success' => false, 'message' => 'Invalid action.']);
    }
    if ($routes[$action] !== $method) {
        respond(405, ['success' => false, 'message' => 'Method not allowed.']);
    }

    $input = [];
    if ($method === 'POST') {
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest'
            || stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
            respond(403, ['success' => false, 'message' => 'Invalid request.']);
        }
        $input = json_decode(file_get_contents('php://input', false, null, 0, 16384), true);
        if (!is_array($input)) {
            respond(400, ['success' => false, 'message' => 'Invalid JSON body.']);
        }
    }

    switch ($action) {
        case 'me':
            respond(200, ['success' => true, 'admin' => ['username' => $admin['username']]]);

        case 'users':
            respond(200, ['success' => true, 'users' => adminListUsers()]);

        case 'user':
            $detail = adminGetUser(positiveInt($_GET['user_id'] ?? null));
            if ($detail === null) {
                respond(404, ['success' => false, 'message' => 'User not found.']);
            }
            respond(200, ['success' => true] + $detail);

        case 'transactions':
            $transactions = adminGetTransactions(positiveInt($_GET['account_id'] ?? null));
            if ($transactions === null) {
                respond(404, ['success' => false, 'message' => 'Account not found.']);
            }
            respond(200, ['success' => true, 'transactions' => $transactions]);

        case 'closeAccount':
            $result = adminCloseAccount($admin['id'], positiveInt($input['account_id'] ?? null));
            if (is_string($result)) {
                respond($result === 'Account not found.' ? 404 : 409, ['success' => false, 'message' => $result]);
            }
            respond(200, ['success' => true, 'account' => $result]);

        case 'logout':
            logoutAdmin();
            respond(200, ['success' => true]);
    }
} catch (Throwable $e) {
    error_log('AdminController: ' . $e->getMessage());
    respond(500, ['success' => false, 'message' => 'Something went wrong. Please try again.']);
}
