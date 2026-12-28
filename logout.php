<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * User Logout Handler
 */
require_once __DIR__ . '/../config/config.php';

// Unset all session values
$_SESSION = [];

// Destroy session cookie if present
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();
session_start();

set_flash('info', 'You have been safely signed out. See you next time!');
header('Location: ' . BASE_URL . 'auth/login.php');
exit;
