<?php
require_once 'auth.php';
if (isLoggedIn()) {
    header('Location: ' . ($_SESSION['role_name'] === 'admin' ? 'admin_users.php' : 'dashboard.php'));
    exit;
}
header('Location: login.php');
exit;
