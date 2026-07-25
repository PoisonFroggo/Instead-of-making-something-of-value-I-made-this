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

?>