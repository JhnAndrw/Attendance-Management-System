<?php

ini_set('display_errors', 0);

require_once __DIR__ . "/../includes/auth.php";
require_login(true);

require_once __DIR__ . "/../config/db.php";

header("Content-Type: application/json");

try {

  $teacher_id = intval($_SESSION['teacher_id'] ?? 0);
  $id = intval($_POST['id'] ?? 0);

  if ($teacher_id <= 0) {
    http_response_code(401);

    echo json_encode([
      "ok" => false,
      "msg" => "Invalid teacher account."
    ]);
    exit;
  }

  if ($id <= 0) {
    echo json_encode([
      "ok" => false,
      "msg" => "Invalid student ID."
    ]);
    exit;
  }

  $conn->begin_transaction();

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
    $conn->rollback();

    echo json_encode([
      "ok" => false,
      "msg" => "Student not found or you do not have permission to delete this student."
    ]);
    exit;
  }

  $check->close();

  // Delete attendance records
  $deleteAttendance = $conn->prepare("
        DELETE FROM attendance
        WHERE student_id = ?
    ");

  $deleteAttendance->bind_param("i", $id);
  $deleteAttendance->execute();
  $deleteAttendance->close();

  // Delete student
  $deleteStudent = $conn->prepare("
        DELETE FROM att_students
        WHERE id = ? AND teacher_id = ?
    ");

  $deleteStudent->bind_param("ii", $id, $teacher_id);
  $deleteStudent->execute();

  if ($deleteStudent->affected_rows === 0) {
    $deleteStudent->close();
    $conn->rollback();

    echo json_encode([
      "ok" => false,
      "msg" => "Unable to delete student."
    ]);
    exit;
  }

  $deleteStudent->close();

  $conn->commit();

  echo json_encode([
    "ok" => true,
    "msg" => "Student and attendance records deleted successfully."
  ]);

} catch (Throwable $e) {

  if ($conn->errno === 0 || $conn->ping()) {
    try {
      $conn->rollback();
    } catch (Throwable $rollbackError) {
      error_log("Delete rollback error: " . $rollbackError->getMessage());
    }
  }

  error_log("Delete student error: " . $e->getMessage());

  http_response_code(500);

  echo json_encode([
    "ok" => false,
    "msg" => "Database error. Please try again."
  ]);

}

?>