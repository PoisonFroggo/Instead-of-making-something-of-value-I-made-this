<?php
/*
    This file stores definitions for constant paths and is referenced/included 
    at the top of all subsequent files which need to navigate paths.
*/
define('ROOT', dirname(__DIR__));

//Base navigation definitions
define('CONFIG_PATH', ROOT . '/Config');
define('CONTROLLERS_PATH', ROOT . '/Controllers');
define('MODELS_PATH', ROOT . '/Models');
define('VIEWS_PATH', ROOT . '/Views');
define('CSS_PATH', '/CSS');
define('LAYOUT_PATH' , VIEWS_PATH . '/Layout');
define('BANKING_PATH', ROOT. '/Unit3');

define('DATABASE', CONFIG_PATH . '/database.php');
define('DB_ERR', MODELS_PATH . '/database_error.php');
//Definitions for layout assistance
define('HEADER1' , LAYOUT_PATH . '/header.php');
define('FOOTER1' , LAYOUT_PATH . '/footer.php');

define('USER_HEADER', LAYOUT_PATH .'/UserHeader.php');
define('USER_FOOTER', LAYOUT_PATH . '/UserFooter.php');

//Login related definitions
define('LOGINS_CNTRL_PATH', CONTROLLERS_PATH . '/Login');
define('LOGINS_VIEW_PATH', VIEWS_PATH . '/Login');
define('LOGINS_MODEL_PATH', MODELS_PATH . '/Login');

//User specific definitions
define('USER_MODEL_PATH', MODELS_PATH . '/UserModels');

//Stylesheet definitions
define('CSS_PRAISE_GHERKIN', CSS_PATH . '/Praise_Gherkin_Source.css');
define('CSS_LOREDUMP', CSS_PATH . '/Loredump_Source.css');

define('CSS_URL', '/CSS');
define('CSS_PRAISE_GHERKIN2', CSS_URL . '/Praise_Gherkin_Source.css');


// 1. Detect if the connection is secure
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";

// 2. Get the domain name (e.g., localhost or mysite.com)
$domain = $_SERVER['HTTP_HOST'];

// 3. Combine them to make your Web Root URL
define('WEB_ROOT', $protocol . $domain . '/Instead-of-making-something-of-value-I-made-this');

// 4. Define your page using the web URL
define('USER_PAGE', 'https://localhost:5173/'); // React user page served by Vite (npm run dev)
define('ADMIN_PAGE', 'https://localhost:5173/admin'); // React admin page served by Vite

//Banking
define('BANKING_VIEW', BANKING_PATH . '/Views');
?>