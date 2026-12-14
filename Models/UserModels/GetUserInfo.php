<?php

require_once __DIR__.'/../../Config/bootstrap.php';
require_once DATABASE;

function getUsernameFromRememberToken($token) {
    global $db;

    $tokenHash = hash("sha256", $token);

    $stmt = $db->prepare("
        SELECT users.username
        FROM remember_tokens
        JOIN users
            ON remember_tokens.user_id = users.id
        WHERE token_hash = ?
          AND expiration > NOW()
        LIMIT 1
    ");

    $stmt->execute([$tokenHash]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return false;    // or return null;
    }

    return $user["username"];
}

//Returns ['id' => int, 'username' => string] for a valid, unexpired remember token, or null
function getUserFromRememberToken($token) {
    global $db;

    if (!is_string($token) || !preg_match('/^[0-9a-f]{64}$/', $token)) {
        return null;
    }

    $stmt = $db->prepare("
        SELECT users.id, users.username
        FROM remember_tokens
        JOIN users
            ON remember_tokens.user_id = users.id
        WHERE token_hash = ?
          AND expiration > NOW()
        LIMIT 1
    ");
    $stmt->execute([hash("sha256", $token)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    return $user ? ['id' => (int)$user['id'], 'username' => $user['username']] : null;
}

?>
