<?php

require_once __DIR__ . "/../includes/auth.php";
require_login(true);

require_once __DIR__ . "/../config/db.php";

header("Content-Type: application/json");

try {

  $teacher_id = intval($_SESSION['teacher_id'] ?? 0);

  if ($teacher_id <= 0) {
    http_response_code(401);

    echo json_encode([
      "ok" => false,
      "msg" => "Invalid teacher account."
    ]);

    exit;
  }

  $sql = "
        SELECT
            s.id,
            s.first_name,
            s.last_name,
            s.middle_name,
            s.section,
            COALESCE(SUM(a.status = 'present'), 0) AS present_count,
            COALESCE(SUM(a.status = 'absent'), 0) AS absent_count
        FROM att_students s
        LEFT JOIN attendance a
            ON a.student_id = s.id
        WHERE s.teacher_id = ?
        GROUP BY
            s.id,
            s.first_name,
            s.last_name,
            s.middle_name,
            s.section
        ORDER BY s.id DESC
    ";

  $stmt = $conn->prepare($sql);

  $stmt->bind_param("i", $teacher_id);
  $stmt->execute();

  $result = $stmt->get_result();

  $students = [];

  while ($r = $result->fetch_assoc()) {

    $r['present_count'] = (int) $r['present_count'];
    $r['absent_count'] = (int) $r['absent_count'];

    $students[] = $r;
  }

  $stmt->close();

  echo json_encode([
    "ok" => true,
    "students" => $students
  ]);

} catch (Throwable $e) {

  error_log("API Error: " . $e->getMessage());

  http_response_code(500);

  echo json_encode([
    "ok" => false,
    "msg" => "Unable to retrieve student records."
  ]);

}

?>