<?php

ini_set('display_errors', 0);

require_once __DIR__ . "/../includes/auth.php";
require_login(true);

require_once __DIR__ . "/../config/db.php";

header("Content-Type: application/json");

try {

  $teacher_id = intval($_SESSION['teacher_id'] ?? 0);
  $id = intval($_POST['id'] ?? 0);

  $first_name = trim($_POST['first_name'] ?? '');
  $last_name = trim($_POST['last_name'] ?? '');
  $middle_name = trim($_POST['middle_name'] ?? '');
  $course = trim($_POST['course'] ?? '');
  $year_level = trim($_POST['year_level'] ?? '');
  $section = trim($_POST['section'] ?? '');
  $guardian_email = trim($_POST['guardian_email'] ?? '');

  // Validate teacher and student IDs
  if ($teacher_id <= 0 || $id <= 0) {
    echo json_encode([
      "ok" => false,
      "msg" => "Invalid teacher or student."
    ]);
    exit;
  }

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
      "msg" => "Please complete all required fields."
    ]);
    exit;
  }

  // Validate email
  if (!filter_var($guardian_email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
      "ok" => false,
      "msg" => "Invalid guardian email address."
    ]);
    exit;
  }

  // Confirm student belongs to logged-in teacher
  $check = $conn->prepare("
        SELECT id
        FROM att_students
        WHERE id = ? AND teacher_id = ?
    ");

  $check->bind_param("ii", $id, $teacher_id);
  $check->execute();

  $result = $check->get_result();

  if ($result->num_rows === 0) {
    $check->close();

    echo json_encode([
      "ok" => false,
      "msg" => "Student not found or you do not have permission to edit this student."
    ]);
    exit;
  }

  $check->close();

  // Update student
  $stmt = $conn->prepare("
        UPDATE att_students
        SET
            first_name = ?,
            last_name = ?,
            middle_name = ?,
            course = ?,
            year_level = ?,
            section = ?,
            guardian_email = ?
        WHERE id = ? AND teacher_id = ?
    ");

  $stmt->bind_param(
    "sssssssii",
    $first_name,
    $last_name,
    $middle_name,
    $course,
    $year_level,
    $section,
    $guardian_email,
    $id,
    $teacher_id
  );

  $stmt->execute();

  echo json_encode([
    "ok" => true,
    "msg" => "Student successfully updated."
  ]);

  $stmt->close();

} catch (Throwable $e) {

  error_log("Edit student error: " . $e->getMessage());

  http_response_code(500);

  echo json_encode([
    "ok" => false,
    "msg" => "Database error. Please try again."
  ]);

}

?>