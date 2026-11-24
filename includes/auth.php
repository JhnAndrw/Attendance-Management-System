<?php

// START SESSION
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// APPLICATION BASE URL
$scriptDirectory = str_replace(
  '\\',
  '/',
  dirname($_SERVER['SCRIPT_NAME'] ?? '')
);

// Remove subfolder names to get the project root URL
$scriptDirectory = preg_replace(
  '#/(actions|api|reports)$#',
  '',
  $scriptDirectory
);

define("APP_BASE_URL", rtrim($scriptDirectory, '/'));

// TEACHER REGISTRATION CODE
define("TEACHER_CODE", "Teacher2026!");

// CHECK LOGIN STATUS
function is_logged_in()
{
  return isset($_SESSION['teacher_id']);
}

// GENERATE APPLICATION URL
function app_url($path = "")
{
  return APP_BASE_URL . "/" . ltrim($path, "/");
}

// REQUIRE LOGIN
function require_login($json = false)
{
  if (is_logged_in()) {
    return;
  }

  if ($json) {
    http_response_code(401);
    header("Content-Type: application/json");

    echo json_encode([
      "ok" => false,
      "msg" => "Mag-login muna."
    ]);
  } else {
    header("Location: " . app_url("login.php"));
  }

  exit;
}

?>