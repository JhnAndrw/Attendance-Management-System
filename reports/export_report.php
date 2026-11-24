<?php
require_once __DIR__ . "/../includes/auth.php";
require_login();

require_once __DIR__ . "/../config/db.php";

$teacher_id = intval($_SESSION['teacher_id'] ?? 0);

if ($teacher_id <= 0) {
    http_response_code(401);
    exit("Invalid teacher account.");
}

$status = $_GET['status'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$course = trim($_GET['course'] ?? '');
$year_level = trim($_GET['year_level'] ?? '');
$q = trim($_GET['q'] ?? '');

$where = ["s.teacher_id = ?"];
$types = "i";
$params = [$teacher_id];

if ($status === 'present' || $status === 'absent') {
    $where[] = "a.status = ?";
    $types .= "s";
    $params[] = $status;
}

if ($from !== '') {
    $where[] = "DATE(a.attended_at) >= ?";
    $types .= "s";
    $params[] = $from;
}

if ($to !== '') {
    $where[] = "DATE(a.attended_at) <= ?";
    $types .= "s";
    $params[] = $to;
}

if ($course !== '') {
    $where[] = "s.course = ?";
    $types .= "s";
    $params[] = $course;
}

if ($year_level !== '') {
    $where[] = "s.year_level = ?";
    $types .= "s";
    $params[] = $year_level;
}

if ($q !== '') {
    $where[] = "
        CONCAT(
            s.first_name, ' ',
            COALESCE(s.middle_name, ''), ' ',
            s.last_name
        ) LIKE ?
    ";
    $types .= "s";
    $params[] = "%" . $q . "%";
}

$sql = "
    SELECT
        s.id AS student_id,
        TRIM(CONCAT(
            s.first_name, ' ',
            COALESCE(s.middle_name, ''), ' ',
            s.last_name
        )) AS full_name,
        s.course,
        s.year_level,
        s.section,
        a.status,
        a.attended_at
    FROM attendance a
    INNER JOIN att_students s
        ON s.id = a.student_id
    WHERE " . implode(" AND ", $where) . "
    ORDER BY a.attended_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();

$result = $stmt->get_result();

header("Content-Type: text/csv; charset=UTF-8");
header('Content-Disposition: attachment; filename="attendance_report_' . date('Y-m-d') . '.csv"');

$output = fopen("php://output", "w");

// Excel UTF-8 compatibility
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'Student ID',
    'Student Name',
    'Course',
    'Year Level',
    'Section',
    'Attendance Status',
    'Date and Time'
]);

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['student_id'],
        $row['full_name'],
        $row['course'],
        $row['year_level'],
        $row['section'],
        ucfirst($row['status']),
        $row['attended_at']
    ]);
}

fclose($output);
$stmt->close();
exit;