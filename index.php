<?php
/*
--------------------------------------------------------------------
----------Debug, comment out if not debugging-----------------------
--------------------------------------------------------------------
*/
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

//requires/includes
require_once('Config/database.php');
require_once('Config/bootstrap.php');
require_once(LOGINS_MODEL_PATH .'/RegisterModel.php');
//Include database functions


//If token is detected and validated, then route the user to their page.

//Start session with cookie

if (isset($_COOKIE['remember_token'])) {
    //echo "Remember token is set! Value: " . htmlspecialchars($_COOKIE['remember_token']);
} else {
    //echo "Remember token is not set.";
}



//Get action
$action = filter_input(INPUT_POST, 'action');
if($action === NULL) {
    $action = filter_input(INPUT_GET, 'action');
    if ($action === NULL) {
        $action = 'login';
    }
}

//Admin pages have their own login, so a user's remember-me token must not redirect them away
if(strpos($action, 'admin_') !== 0 && autoLogin() == true) //checks if rememberme token is present
    {
        $action = 'autoLogin';
    }

switch ($action) {
    case 'login':
        include(LOGINS_CNTRL_PATH . '/LoginController.php');
        break;
    case 'autoLogin':
        header("Location: " . USER_PAGE);
        exit();
        break;

    default:
        include(LOGINS_CNTRL_PATH . '/LoginController.php');
        break;
}
?>