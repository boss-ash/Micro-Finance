<?php
session_start();
$logout_username = $_SESSION['username'] ?? 'Unknown';
require_once 'db_connect.php';
require_once 'includes/helpers.php';
log_activity($conn, 'logout', 'User logged out: ' . $logout_username);
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('Location: login.php');
exit;
