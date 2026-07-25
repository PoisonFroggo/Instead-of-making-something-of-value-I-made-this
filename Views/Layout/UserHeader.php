<?php
/*
--------------------------------------------------------------------
----------Debug, comment out if not debugging-----------------------
--------------------------------------------------------------------
*/
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

//Default username, if this is displayed something is wrong
$username = "ERROR - contact admin";
require_once(__DIR__ . '/../../Config/bootstrap.php');
require_once USER_MODEL_PATH . '/GetUserInfo.php';
//Get user info from rememberme token
if (!empty($_COOKIE["remember_token"])) { //Displays username, retrieving it from the database
    $username = getUsernameFromRememberToken($_COOKIE["remember_token"]);
}
?>

<!DOCTYPE html>
<html>
    <head>
        <title>User Page</title>
        <link rel="stylesheet" type="text/css" href="../../CSS/User.css">
    </head>

    <body>