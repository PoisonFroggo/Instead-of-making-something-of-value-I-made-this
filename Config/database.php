<?php
require_once('bootstrap.php');
//Establish PDO and database connection
    $db_host = 'localhost';
    $db_name = 'lannie_db';
    $dsn = 'mysql:host=localhost;dbname=lannie_db';
    $dBusername = 'scanner';
    $dBpassword = 'password';

    //Attempt connection to Database
    try {
        $db = new PDO($dsn, $dBusername, $dBpassword);
    } catch (PDOException $e) {
        $error_message =$e->getMessage();
        include(DB_ERR);
        exit();
    }

    ?>