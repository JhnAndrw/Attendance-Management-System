<?php

ini_set('display_errors', 0);

require_once __DIR__ . "/../includes/auth.php";
require_login(true);

require_once __DIR__ . "/../config/db.php";

header("Content-Type: application/json");

try {

  $teacher_id = intval($_SESSION['teacher_id'] ?? 0);

  if ($teacher_id <= 0) {
    echo json_encode([
      "ok" => false,
      "msg" => "Invalid teacher account."
    ]);
    exit;
  }

  // Get student information
  $first_name = trim($_POST['first_name'] ?? '');
  $last_name = trim($_POST['last_name'] ?? '');
  $middle_name = trim($_POST['middle_name'] ?? '');
  $course = trim($_POST['course'] ?? '');
  $year_level = trim($_POST['year_level'] ?? '');
  $guardian_email = trim($_POST['guardian_email'] ?? '');
  $section = trim($_POST['section'] ?? '');

  // Validate required fields
  if (
    $first_name === '' ||
    $last_name === '' ||
    $course === '' ||
    $year_level === '' ||
    $section === '' ||
    $guardian_email === ''
  ) {
    echo json_encode([
      "ok" => false,
      "msg" => "Fill up lahat ng fields. (Optional lang ang Middle Name)"
    ]);
    exit;
  }

  // Validate guardian email
  if (!filter_var($guardian_email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
      "ok" => false,
      "msg" => "Mali ang format ng email."
    ]);
    exit;
  }

  // Insert student
  $stmt = $conn->prepare("
        INSERT INTO att_students (
            first_name,
            last_name,
            middle_name,
            course,
            year_level,
            section,
            guardian_email,
            teacher_id
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

  $stmt->bind_param(
    "sssssssi",
    $first_name,
    $last_name,
    $middle_name,
    $course,
    $year_level,
    $section,
    $guardian_email,
    $teacher_id
  );

  $stmt->execute();

  echo json_encode([
    "ok" => true,
    "id" => $conn->insert_id,
    "msg" => "Student successfully added."
  ]);

  $stmt->close();

} catch (Throwable $e) {

  error_log("Add student error: " . $e->getMessage());

  echo json_encode([
    "ok" => false,
    "msg" => "Database error. Please try again."
  ]);

}

?>