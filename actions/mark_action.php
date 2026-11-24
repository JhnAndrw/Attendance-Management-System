<?php

ini_set('display_errors', 0);

require_once __DIR__ . "/../includes/auth.php";
require_login(true);

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/email.php";

date_default_timezone_set("Asia/Manila");

header("Content-Type: application/json");

try {

  // GET LOGGED-IN TEACHER AND SUBMITTED STUDENT
  $teacher_id = intval($_SESSION['teacher_id'] ?? 0);
  $student_id = intval($_POST['student_id'] ?? 0);
  $status = trim($_POST['status'] ?? '');

  if ($teacher_id <= 0) {
    http_response_code(401);

    echo json_encode([
      "ok" => false,
      "msg" => "Invalid teacher account."
    ]);

    exit;
  }

  if ($student_id <= 0) {
    echo json_encode([
      "ok" => false,
      "msg" => "Invalid student ID."
    ]);

    exit;
  }

  if ($status !== 'present' && $status !== 'absent') {
    echo json_encode([
      "ok" => false,
      "msg" => "Invalid attendance status."
    ]);

    exit;
  }

  // VERIFY STUDENT OWNERSHIP
  $stmt = $conn->prepare("
        SELECT id, first_name, last_name, middle_name, guardian_email
        FROM att_students
        WHERE id = ? AND teacher_id = ?
    ");

  $stmt->bind_param("ii", $student_id, $teacher_id);
  $stmt->execute();

  $student = $stmt->get_result()->fetch_assoc();

  $stmt->close();

  if (!$student) {
    echo json_encode([
      "ok" => false,
      "msg" => "Student not found or you do not have permission."
    ]);

    exit;
  }

  // SAVE ATTENDANCE
  $stmt2 = $conn->prepare("
        INSERT INTO attendance (student_id, STATUS)
        VALUES (?, ?)
    ");

  $stmt2->bind_param("is", $student['id'], $status);
  $stmt2->execute();

  // GET NEW ATTENDANCE ID
  $attendance_id = $conn->insert_id;

  $stmt2->close();

  // BUILD STUDENT FULL NAME
  $full_name = trim(
    $student['first_name'] . " " .
    $student['middle_name'] . " " .
    $student['last_name']
  );

  $full_name = preg_replace('/\s+/', ' ', $full_name);

  // GET TEACHER NAME
  $teacher = $_SESSION['teacher_name'] ?? "Teacher";

  // ATTENDANCE DATE AND TIME
  $date = date("Y-m-d");
  $time = date("H:i:s");

  // SEND GUARDIAN NOTIFICATION
  $sent = sendAttendanceMail(
    $full_name,
    $status,
    $date,
    $time,
    $student['guardian_email'],
    $teacher
  );

  $email_status = $sent ? "Sent" : "Failed";

  $error_message = $sent
    ? null
    : ($GLOBALS['mail_error'] ?? "Email sending failed.");

  // PREPARE GUARDIAN EMAIL FOR LOGGING
  $guardian_email = trim(
    (string) ($student['guardian_email'] ?? '')
  );

  if ($guardian_email === '') {
    $guardian_email = "Not provided";
  }

  // SAVE EMAIL NOTIFICATION HISTORY
  $log_saved = false;

  try {

    $log = $conn->prepare("
            INSERT INTO email_logs (
                attendance_id,
                student_id,
                teacher_id,
                student_name,
                guardian_email,
                attendance_status,
                email_status,
                error_message
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

    $log->bind_param(
      "iiisssss",
      $attendance_id,
      $student_id,
      $teacher_id,
      $full_name,
      $guardian_email,
      $status,
      $email_status,
      $error_message
    );

    $log->execute();
    $log->close();

    $log_saved = true;

  } catch (Throwable $logError) {

    error_log(
      "Email log error: " . $logError->getMessage()
    );

  }

  // RETURN RESPONSE
  echo json_encode([
    "ok" => true,
    "msg" => "Attendance saved for " . $full_name .
      " (" . $status . "). " .
      ($sent
        ? "Email notification sent."
        : "Email notification failed.") .
      ($log_saved
        ? " Notification history recorded."
        : " Warning: notification history could not be recorded.")
  ]);

} catch (Throwable $e) {

  error_log(
    "Attendance action error: " . $e->getMessage()
  );

  echo json_encode([
    "ok" => false,
    "msg" => "A database error occurred. Please try again."
  ]);

}

?>