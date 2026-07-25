<?php
require_once __DIR__.'/../../Config/bootstrap.php';
require_once DATABASE;

/*
Admin/User table structure:
|id       | int         | NOT NULL | Primary key | No default | auto_increment
|username | varchar(50) | NOT NULL | UNIQUE      | No default |
|pwhash   | varchar(255)| NOT NULL |             | No default |
*/

//General use function for verifying user credentials, returns the user as an associative array
function findUser($username) {
    global $db;
    $sql = "SELECT id, username, pwhash
                FROM users
                WHERE username = ?";
    try {
        $stmt = $db->prepare($sql); 
        $stmt->execute([$username]); //question mark allows for an array of values to be input, as this is one input, it only has a single item, but this can be used several times
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        throw $e;
    }
}

function createUser($username, $password) {
    global $db;
    //hash password
    $pwhash = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (username, pwhash)
                VALUES (:username, :pwhash)";

    try {
        $stmt = $db->prepare($sql);

        return $stmt->execute([
            ':username' => $username,
            ':pwhash' => $pwhash
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() == '23000') {
            return "User already exists.";
        }
        return $e;
    }
}

/*

*/
function loginUser($username, $password) {
    global $db;
    $user = findUser($username);
    if(!$user){
        return false;
    }
        
    if(!password_verify($password, $user['pwhash'])) {
        return false;
    }
    if(session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];

    generateRememberMeToken($user['id']);
    //echo("SESSION ID: " . $_SESSION['user_id']);
    //echo("SESSION USERNAME: " . $_SESSION['username']);

    return true;
}

function generateRememberMeToken($userid) {
    global $db;

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token); //PASSWORD_DEFAULT is the encryption method

    //Expires in 30 days
    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

    //remove old tokens from user
    $removeOldToken_stmt = $db->prepare("
    DELETE FROM remember_tokens
    WHERE user_id = ?
    ");
    $removeOldToken_stmt->execute([$userid]);

    $stmt = $db->prepare("
        INSERT INTO remember_tokens
        (user_id, token_hash, expiration)
        VALUES (?, ?, ?)
    ");

    $stmt->execute([
        $userid,
        $tokenHash,
        $expires
    ]);

    // Store the token in the cookie
    setcookie(
        "remember_token",
        $token,
        [
            "expires" => strtotime("+30 days"),
            "path" => "/",
            "httponly" => true,
            "secure" => false,      // Use HTTP
            "samesite" => "Lax"  //Means user gets the cookie only when visiting the site or clicking a link from another site on webpages. Forms and AJAX requests do not work (Check to see if I can do internal Forms/AJAX. Also figure out what an AJAX is.)
        ]
    );
}

function logoutUser() 
{
    global $db;
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!empty($_SESSION["user_id"])) {
        deleteHashFromDB($_SESSION["user_id"]);
        removeRememberCookie();
    }

    $_SESSION = [];
    session_destroy();
}

function deleteHashFromDB($userid) { //Logs out of every remembered session,  shouldn't be a problem for this though
    global $db;
    
    $stmt = $db->prepare("
        DELETE FROM remember_tokens
        WHERE user_id = ?
    ");

    $stmt->execute([$userid]);
}

function removeRememberCookie() {
    setcookie(
        "remember_token",
        "",
        [
            "expires" => time() - 3600,
            "path" => "/",
            "secure" => false,
            "httponly" => true,
            "samesite" => "Lax"
        ]
    );
}

//Check for token Hash. If hash is found, redirect user to their user page. If multiple hashes are detected, select the first one.
function autoLogin() {
    global $db;

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    //Already logged in
    if (!empty($_SESSION["user_id"])) {
        return true;
    }

    if (empty($_COOKIE["remember_token"])) {
        return false;
    }

    $token = $_COOKIE["remember_token"];
    $tokenHash = hash("sha256", $token);

    $stmt = $db->prepare("
        SELECT users.id,
                users.username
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

        // Invalid or expired token
        removeRememberCookie();

        return false;
    }

    session_regenerate_id(true);

    $_SESSION["user_id"] = $user["id"];
    $_SESSION["username"] = $user["username"];

    // Rotate the remember token
    deleteHashFromDB($user["id"]);
    generateRememberMeToken($user["id"]);

    return true;
}
?>