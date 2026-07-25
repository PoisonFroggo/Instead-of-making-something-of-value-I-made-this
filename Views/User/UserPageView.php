<?php
/*
--------------------------------------------------------------------
----------Debug, comment out if not debugging-----------------------
--------------------------------------------------------------------
*/
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$username = "ERROR - contact admin";

require_once(__DIR__ . '/../../Config/bootstrap.php');
require_once USER_MODEL_PATH . '/GetUserInfo.php';

if (!empty($_COOKIE["remember_token"])) {
    $username = getUsernameFromRememberToken($_COOKIE["remember_token"]);
}

include(USER_HEADER);
?>

<h1>Welcome, <?= htmlspecialchars($username) ?></h1>

<form method="post" action="../../Controllers/User/UserController.php">
    <button type="submit">Logout</button>
</form>
<?php include(USER_FOOTER); ?>