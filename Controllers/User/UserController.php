<?php

require_once __DIR__ . '/../../Config/bootstrap.php';
require_once LOGINS_MODEL_PATH . '/RegisterModel.php';
require_once USER_MODEL_PATH . '/GetUserInfo.php';

// Handle requests from React
if (isset($_GET['action'])) {

    header('Content-Type: application/json');

    // Retrieve logged-in user
    if ($_GET['action'] === 'getUser' && $_SERVER['REQUEST_METHOD'] === 'GET') {

        if (empty($_COOKIE['remember_token'])) {
            http_response_code(401);

            echo json_encode([
                'success' => false,
                'message' => 'Not authenticated'
            ]);

            exit;
        }

        $username = getUsernameFromRememberToken($_COOKIE['remember_token']);

        if (!$username) {
            http_response_code(401);

            echo json_encode([
                'success' => false,
                'message' => 'Invalid session'
            ]);

            exit;
        }

        echo json_encode([
            'success' => true,
            'username' => $username
        ]);

        exit;
    }

    // Logout
    if ($_GET['action'] === 'logout' && $_SERVER['REQUEST_METHOD'] === 'POST') {

        logoutUser();

        echo json_encode([
            'success' => true
        ]);

        exit;
    }

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid action'
    ]);

    exit;
}

// Handle traditional PHP requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . USER_PAGE);
    exit;
}

logoutUser();

header("Location: ../../index.php");
exit;