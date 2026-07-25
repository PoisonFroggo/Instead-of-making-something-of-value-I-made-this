<?php

require_once __DIR__ . '/../../Config/bootstrap.php';
require_once LOGINS_MODEL_PATH . '/RegisterModel.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../Views/User/UserPageView.php");
    exit;
}

logoutUser();

header("Location: ../../index.php");
exit;
exit;