<?php
require_once(__DIR__ . '/../../Config/bootstrap.php');
require_once(LOGINS_MODEL_PATH . '/RegisterModel.php');
require_once(MODELS_PATH . '/AdminModel.php');


// Get the action to perform
$action = filter_input(INPUT_POST, 'action');
if ($action === NULL) {
    $action = filter_input(INPUT_GET, 'action');
    if ($action === NULL) {
        $action = 'list_students';
    }
}

switch ($action) {
    default:
        include(LOGINS_VIEW_PATH . '/RegisterView.php');
        break;

    case 'account_login':
        include(LOGINS_VIEW_PATH . '/LoginView.php');
        break;
        
    case 'account_register':
        include(LOGINS_VIEW_PATH . '/RegisterView.php');
        break;

    case 'admin_login':
        if (currentAdmin() !== null) {
            header("Location: " . ADMIN_PAGE);
            exit();
        }
        include(LOGINS_VIEW_PATH . '/AdminLoginView.php');
        break;

    case 'admin_register':
        include(LOGINS_VIEW_PATH . '/AdminRegisterView.php');
        break;

    case 'admin_login_submit':
        $username = trim(filter_input(INPUT_POST, 'username') ?? '');
        $password = filter_input(INPUT_POST, 'password') ?? '';

        if ($username === '' || $password === '') {
            $loginError = "Username and password are required.";
            include(LOGINS_VIEW_PATH . '/AdminLoginView.php');
            break;
        }

        $result = loginAdmin($username, $password);
        if ($result !== true) {
            $loginError = $result;
            include(LOGINS_VIEW_PATH . '/AdminLoginView.php');
            break;
        }

        header("Location: " . ADMIN_PAGE);
        exit();

    case 'admin_register_submit':
        $username = trim(filter_input(INPUT_POST, 'username') ?? '');
        $result = createAdmin(
            filter_input(INPUT_POST, 'registration_key') ?? '',
            $username,
            filter_input(INPUT_POST, 'password') ?? '',
            filter_input(INPUT_POST, 'confirm_password') ?? ''
        );

        if ($result !== true) {
            $registerError = $result;
            include(LOGINS_VIEW_PATH . '/AdminRegisterView.php');
            break;
        }

        $loginMessage = "Admin account created. Please log in.";
        include(LOGINS_VIEW_PATH . '/AdminLoginView.php');
        break;

    case 'banking':
        header("Location: Unit3/Views/BankingView.html");
        break;
    
    case 'login':
        $username = trim(filter_input(INPUT_POST, 'username') ?? '');
        $password = trim(filter_input(INPUT_POST, 'password') ?? '');

        $usernameError = "";
        $passwordError = "";

        if ($username === "") {
            $usernameError = "Username is required.";
        }

        if ($password === "") {
            $passwordError = "Password is required.";
        }

        // Redisplay form if validation fails
        if ($usernameError || $passwordError) {
            include(LOGINS_VIEW_PATH . '/LoginView.php');
            break;
        }

        if (!loginUser($username, $password)) {
            $loginError = "Invalid username or password.";
            include(LOGINS_VIEW_PATH . '/LoginView.php');
            break;
        }

        //echo "Login successful!";
        header("Location: " . USER_PAGE);
        break;

    case 'register':
        $username = trim(filter_input(INPUT_POST, 'username') ?? '');
        $password = trim(filter_input(INPUT_POST, 'password') ?? '');

        $usernameError = "";
        $passwordError = "";
        $registerError = "";

        if ($username === "") {
            $usernameError = "Username is required.";
        }

        if ($password === "") {
            $passwordError = "Password is required.";
        }

        // Redisplay form if empty fields exist
        if ($usernameError || $passwordError) {
            include(LOGINS_VIEW_PATH . '/RegisterView.php');
            break;
        }

        $result = createUser($username, $password);

        if ($result !== true) {
            $registerError = $result;
            include(LOGINS_VIEW_PATH . '/RegisterView.php');
            break;
        }

        echo $username . " registered successfully";
    break;
        
}
?>