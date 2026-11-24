<?php

require_once __DIR__ . "/../includes/auth.php";

// Clear session data
$_SESSION = [];

// Remove session cookie
if (ini_get("session.use_cookies")) {

  $p = session_get_cookie_params();

  setcookie(
    session_name(),
    '',
    time() - 42000,
    $p['path'],
    $p['domain'],
    $p['secure'],
    $p['httponly']
  );
}

// Destroy session
session_destroy();

// Redirect to root login page
header("Location: " . APP_BASE_URL . "/login.php");
exit;

?>