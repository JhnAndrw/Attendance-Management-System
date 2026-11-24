<?php
require_once __DIR__ . "/includes/auth.php";
require_login();

require_once __DIR__ . "/config/db.php";

date_default_timezone_set("Asia/Manila");

$teacher_id = (int) ($_SESSION['teacher_id'] ?? 0);

if ($teacher_id <= 0) {
    http_response_code(401);
    exit("Invalid teacher account.");
}

// ----------------------------------
// HELPER FUNCTIONS
// ----------------------------------

function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function getStudentOptions($conn, $teacher_id, $column)
{

    $allowedColumns = ['course', 'year_level', 'section'];

    if (!in_array($column, $allowedColumns, true)) {
        return [];
    }

    $sql = "
        SELECT DISTINCT `$column` AS option_value
        FROM att_students
        WHERE teacher_id = ?
          AND `$column` IS NOT NULL
          AND `$column` <> ''
        ORDER BY `$column` ASC
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception("Unable to load student filter options.");
    }

    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $options = [];

    while ($row = $result->fetch_assoc()) {
        $options[] = $row['option_value'];
    }

    $stmt->close();

    return $options;
}

// ----------------------------------
// FILTER VALUES
// ----------------------------------

$filterCourse = trim($_GET['course'] ?? '');
$filterYear = trim($_GET['year'] ?? '');
$filterSection = trim($_GET['section'] ?? '');

$courses = [];
$years = [];
$sections = [];

$students = [];

$totalStudents = 0;
$totalPresent = 0;
$totalAbsent = 0;
$totalAttendance = 0;
$attendanceRate = 0;

$error = "";

// ----------------------------------
// LOAD STUDENT RECORDS
// ----------------------------------

try {

    // Filter options
    $courses = getStudentOptions($conn, $teacher_id, 'course');
    $years = getStudentOptions($conn, $teacher_id, 'year_level');
    $sections = getStudentOptions($conn, $teacher_id, 'section');

    // Student records and attendance totals
    $sql = "
        SELECT
            s.id,
            s.first_name,
            s.last_name,
            s.middle_name,
            s.course,
            s.year_level,
            s.section,
            s.guardian_email,

            COALESCE(SUM(a.status = 'present'), 0) AS present_count,
            COALESCE(SUM(a.status = 'absent'), 0) AS absent_count

        FROM att_students s

        LEFT JOIN attendance a
            ON a.student_id = s.id

        WHERE s.teacher_id = ?
          AND (? = '' OR COALESCE(s.course, '') = ?)
          AND (? = '' OR COALESCE(s.year_level, '') = ?)
          AND (? = '' OR COALESCE(s.section, '') = ?)

        GROUP BY
            s.id,
            s.first_name,
            s.last_name,
            s.middle_name,
            s.course,
            s.year_level,
            s.section,
            s.guardian_email

        ORDER BY s.last_name ASC, s.first_name ASC
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception("Unable to prepare student records.");
    }

    $stmt->bind_param(
        "issssss",
        $teacher_id,
        $filterCourse,
        $filterCourse,
        $filterYear,
        $filterYear,
        $filterSection,
        $filterSection
    );

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $students[] = $row;

        $totalPresent += (int) $row['present_count'];
        $totalAbsent += (int) $row['absent_count'];
    }

    $stmt->close();

    // Calculate statistics
    $totalStudents = count($students);
    $totalAttendance = $totalPresent + $totalAbsent;

    $attendanceRate = $totalAttendance > 0
        ? round(($totalPresent / $totalAttendance) * 100, 1)
        : 0;

} catch (Throwable $e) {

    error_log("Students Page Error: " . $e->getMessage());

    $error = "Unable to load student records. Please try again.";

    $students = [];
    $totalStudents = 0;
    $totalPresent = 0;
    $totalAbsent = 0;
    $attendanceRate = 0;
}

$teacherName = $_SESSION['teacher_name']
    ?? $_SESSION['username']
    ?? 'Teacher';
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Students | Attendance System</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Tailwind -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <style>
        /* GENERAL */

        body {
            margin: 0;
            background: #f4f7f5;
            color: #1f2937;
            font-family: Arial, sans-serif;
            font-size: 14px;
            overflow-x: hidden;
        }

        /* SIDEBAR */

        .sidebar {
            background: #14532d;
            min-height: 100vh;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 10px;
            color: #dcfce7;
            text-decoration: none;
            transition: .2s;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background: #166534;
            color: white;
        }

        /* MOBILE MENU */

        .mobile-menu-btn {
            display: none;
            background: #15803d;
            color: white;
            border: none;
            border-radius: 10px;
            padding: 9px 14px;
            font-size: 20px;
            cursor: pointer;
        }

        @media (max-width: 991px) {

            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                width: min(82vw, 280px);
                min-height: 100vh;
                z-index: 1055;
                overflow-y: auto;
                transform: translateX(-100%);
                transition: transform .25s ease;
                display: block !important;
                box-shadow: 8px 0 25px rgba(0, 0, 0, .15);
            }

            .sidebar.mobile-open {
                transform: translateX(0);
            }

            main {
                width: 100%;
                min-width: 0;
            }

            .mobile-menu-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .desktop-table {
                display: none;
            }

            .mobile-students {
                display: block;
            }
        }

        /* PANELS */

        .stat-card,
        .content-panel {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
        }

        .stat-card {
            height: 100%;
            padding: 22px;
        }

        .content-panel {
            padding: 20px;
        }

        /* FORM FIELDS */

        .form-control,
        .form-select {
            min-height: 40px;
            border-radius: 9px;
            font-size: 14px;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
        }

        /* BUTTONS */

        .btn {
            min-height: 40px;
            border-radius: 10px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            font-weight: 600;
        }

        .theme-toggle {
            min-height: 40px;
            border-radius: 10px;
        }

        /* STUDENT TABLE */

        .student-table {
            width: 100%;
            border-collapse: collapse;
        }

        .student-table th,
        .student-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            font-size: 13px;
            vertical-align: middle;
        }

        .student-table th {
            background: #f0fdf4;
            color: #166534;
            font-weight: 700;
            white-space: nowrap;
        }

        .student-table tbody tr:hover {
            background: #f9fafb;
        }

        /* ATTENDANCE BADGES */

        .attendance-badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .present-badge {
            background: #dcfce7;
            color: #166534;
        }

        .absent-badge {
            background: #fee2e2;
            color: #991b1b;
        }

        /* MOBILE STUDENT CARDS */

        .mobile-students {
            display: none;
        }

        .mobile-student {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
        }

        /* DARK MODE */

        body.dark-mode {
            background: #111827;
            color: #f9fafb;
        }

        body.dark-mode main {
            background: #111827;
            color: #f9fafb;
        }

        body.dark-mode .stat-card,
        body.dark-mode .content-panel,
        body.dark-mode .mobile-student {
            background: #1f2937;
            border-color: #374151;
            color: #f9fafb;
        }

        body.dark-mode .text-gray-500,
        body.dark-mode .text-gray-600,
        body.dark-mode .text-gray-700 {
            color: #cbd5e1 !important;
        }

        body.dark-mode .form-control,
        body.dark-mode .form-select {
            background: #374151;
            color: white;
            border-color: #4b5563;
        }

        body.dark-mode .form-control::placeholder {
            color: #cbd5e1;
        }

        body.dark-mode .student-table th {
            background: #14532d;
            color: #dcfce7;
            border-color: #374151;
        }

        body.dark-mode .student-table td {
            color: #f9fafb;
            border-color: #374151;
        }

        body.dark-mode .student-table tbody tr:hover {
            background: #273449;
        }

        body.dark-mode .theme-toggle {
            background: #374151 !important;
            color: white !important;
            border-color: #4b5563 !important;
        }

        body.dark-mode .border,
        body.dark-mode .border-bottom {
            border-color: #374151 !important;
        }

        /* SMALL SCREENS */

        @media (max-width: 480px) {

            .stat-card {
                padding: 16px;
            }

            .content-panel {
                padding: 15px;
            }

        }

        /* PRINT */

        @media print {

            .no-print,
            .sidebar,
            #sidebarOverlay,
            .mobile-menu-btn {
                display: none !important;
            }

            body,
            main {
                background: white !important;
                color: black !important;
            }

            .stat-card,
            .content-panel,
            .mobile-student {
                border: 1px solid #ccc !important;
                box-shadow: none !important;
            }

            .desktop-table {
                display: block !important;
            }

            .mobile-students {
                display: none !important;
            }

        }
    </style>

</head>

<body>

    <!-- MOBILE SIDEBAR OVERLAY -->

    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 hidden" style="z-index: 1050;"></div>

    <div class="flex flex-col lg:flex-row min-h-screen">

        <!-- SIDEBAR -->

        <aside id="sidebar" class="sidebar w-full lg:w-64 p-4 text-white flex-shrink-0 hidden lg:block">

            <div class="flex items-center gap-3 px-2 py-4 mb-6">

                <div class="bg-white text-green-800 rounded-xl p-3 font-bold text-xl">
                    A
                </div>

                <div>
                    <h4 class="font-bold text-lg mb-0">Attendance</h4>
                    <p class="text-green-200 text-xs mb-0">School Management</p>
                </div>

            </div>

            <p class="text-green-300 text-xs uppercase font-semibold px-3 mb-2">
                Main Menu
            </p>

            <nav class="flex flex-col gap-2">

                <a href="index.php" class="sidebar-link">
                    <span>▦</span> Dashboard
                </a>

                <a href="students.php" class="sidebar-link active">
                    <span>👨‍🎓</span> Students
                </a>

                <a href="reports/Report.php" class="sidebar-link">
                    <span>📊</span> Reports
                </a>

                <a href="reports/email_logs.php" class="sidebar-link">
                    <span>📧</span> Email Logs
                </a>

                <a href="subjects.php" class="sidebar-link">
                    <span>📚</span> Subjects
                </a>

            </nav>

            <div class="border-t border-green-700 mt-8 pt-5">

                <p class="text-green-200 text-xs px-3 mb-2">
                    ACCOUNT
                </p>

                <a href="actions/Logout.php" class="sidebar-link"
                    onclick="return confirm('Are you sure you want to log out?')">
                    <span>↪</span> Logout
                </a>

            </div>

        </aside>

        <!-- MAIN CONTENT -->

        <main class="flex-1 min-w-0 p-4 md:p-6 lg:p-8">

            <!-- TOP BAR -->

            <div class="flex flex-wrap justify-between items-center gap-4 mb-8">

                <div class="flex items-center gap-3">

                    <button type="button" id="menuToggle" class="mobile-menu-btn" aria-label="Toggle navigation">
                        ☰
                    </button>

                    <div>
                        <h2 class="text-2xl font-bold text-gray-800 mb-1">
                            Students
                        </h2>

                        <p class="text-gray-500 text-sm mb-0">
                            Manage and review your student records.
                        </p>
                    </div>

                </div>

                <div class="flex items-center gap-2 flex-wrap no-print">

                    <button type="button" id="themeToggle"
                        class="theme-toggle rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-gray-100">
                        🌙 Dark Mode
                    </button>

                    <a href="index.php#students" class="btn btn-success px-4 flex items-center justify-center">
                        + Add Student
                    </a>

                </div>

            </div>

            <!-- WELCOME -->

            <div class="mb-5">
                <p class="text-sm text-gray-500">
                    Welcome, <?= e($teacherName) ?>
                </p>
            </div>

            <!-- ERROR MESSAGE -->

            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <!-- STATISTICS -->

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">

                <div class="stat-card">

                    <p class="text-sm text-gray-500 mb-2">
                        Total Students
                    </p>

                    <h2 class="text-3xl font-bold">
                        <?= $totalStudents ?>
                    </h2>

                </div>

                <div class="stat-card">

                    <p class="text-sm text-gray-500 mb-2">
                        Total Present Records
                    </p>

                    <h2 class="text-3xl font-bold text-green-600">
                        <?= $totalPresent ?>
                    </h2>

                </div>

                <div class="stat-card">

                    <p class="text-sm text-gray-500 mb-2">
                        Total Absent Records
                    </p>

                    <h2 class="text-3xl font-bold text-red-500">
                        <?= $totalAbsent ?>
                    </h2>

                </div>

                <div class="stat-card">

                    <p class="text-sm text-gray-500 mb-2">
                        Overall Attendance Rate
                    </p>

                    <h2 class="text-3xl font-bold">
                        <?= $attendanceRate ?>%
                    </h2>

                </div>

            </div>

            <!-- FILTER PANEL -->

            <section class="content-panel mb-6 no-print">

                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">

                    <div>
                        <h5 class="font-bold text-lg mb-1">
                            Filter Students
                        </h5>

                        <p class="text-sm text-gray-500 mb-0">
                            Find students by course, year level, or section.
                        </p>
                    </div>

                    <a href="students.php" class="text-sm font-semibold text-green-700 hover:text-green-800">
                        Reset Filters
                    </a>

                </div>

                <form method="GET" class="row g-3">

                    <div class="col-12 col-sm-6 col-xl-3">

                        <label class="form-label">
                            Course
                        </label>

                        <select name="course" class="form-select">

                            <option value="">All Courses</option>

                            <?php foreach ($courses as $c): ?>

                                <option value="<?= e($c) ?>" <?= $filterCourse === $c ? 'selected' : '' ?>>
                                    <?= e($c) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-12 col-sm-6 col-xl-3">

                        <label class="form-label">
                            Year Level
                        </label>

                        <select name="year" class="form-select">

                            <option value="">All Year Levels</option>

                            <?php foreach ($years as $year): ?>

                                <option value="<?= e($year) ?>" <?= $filterYear === $year ? 'selected' : '' ?>>
                                    <?= e($year) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-12 col-sm-6 col-xl-3">

                        <label class="form-label">
                            Section
                        </label>

                        <select name="section" class="form-select">

                            <option value="">All Sections</option>

                            <?php foreach ($sections as $section): ?>

                                <option value="<?= e($section) ?>" <?= $filterSection === $section ? 'selected' : '' ?>>
                                    <?= e($section) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-12 col-sm-6 col-xl-3 flex items-end gap-2">

                        <button type="submit" class="btn btn-success w-full">
                            Apply Filters
                        </button>

                        <a href="students.php" class="btn btn-light border w-full flex items-center justify-center">
                            Reset
                        </a>

                    </div>

                </form>

            </section>

            <!-- STUDENT RECORDS -->

            <section class="content-panel">

                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">

                    <div>
                        <h5 class="font-bold text-lg mb-1">
                            Student Records
                        </h5>

                        <p class="text-sm text-gray-500 mb-0">
                            <?= $totalStudents ?> student(s) found.
                        </p>
                    </div>

                </div>

                <?php if (empty($students)): ?>

                    <div class="text-center py-12">

                        <div class="text-4xl mb-3">
                            👨‍🎓
                        </div>

                        <h3 class="font-bold text-lg">
                            No Students Found
                        </h3>

                        <p class="text-sm text-gray-500 mt-2">
                            Try changing your filters or register a new student.
                        </p>

                        <a href="index.php#students" class="btn btn-success mt-3 px-4">
                            + Add Student
                        </a>

                    </div>

                <?php else: ?>

                    <!-- DESKTOP TABLE -->

                    <div class="desktop-table overflow-x-auto">

                        <table class="student-table">

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Student Name</th>
                                    <th>Course</th>
                                    <th>Year</th>
                                    <th>Section</th>
                                    <th>Guardian Email</th>
                                    <th>Present</th>
                                    <th>Absent</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($students as $student): ?>

                                    <?php
                                    $fullName = trim(
                                        $student['first_name'] . ' ' .
                                        ($student['middle_name'] ?? '') . ' ' .
                                        $student['last_name']
                                    );
                                    ?>

                                    <tr>

                                        <td>
                                            #<?= (int) $student['id'] ?>
                                        </td>

                                        <td class="font-semibold">
                                            <?= e($fullName) ?>
                                        </td>

                                        <td>
                                            <?= e($student['course'] ?: '—') ?>
                                        </td>

                                        <td>
                                            <?= e($student['year_level'] ?: '—') ?>
                                        </td>

                                        <td>
                                            <?= e($student['section'] ?: '—') ?>
                                        </td>

                                        <td>
                                            <?= e($student['guardian_email'] ?: '—') ?>
                                        </td>

                                        <td>
                                            <span class="attendance-badge present-badge">
                                                <?= (int) $student['present_count'] ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="attendance-badge absent-badge">
                                                <?= (int) $student['absent_count'] ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- MOBILE STUDENT CARDS -->

                    <div class="mobile-students">

                        <?php foreach ($students as $student): ?>

                            <?php
                            $fullName = trim(
                                $student['first_name'] . ' ' .
                                ($student['middle_name'] ?? '') . ' ' .
                                $student['last_name']
                            );
                            ?>

                            <div class="mobile-student">

                                <div class="flex items-start justify-between gap-3 mb-4">

                                    <div class="min-w-0">

                                        <h3 class="font-bold text-base break-words">
                                            <?= e($fullName) ?>
                                        </h3>

                                        <p class="text-xs text-gray-500 mt-1">
                                            Student ID: #<?= (int) $student['id'] ?>
                                        </p>

                                    </div>

                                    <span class="text-xs text-gray-500 text-right">
                                        <?= e($student['course'] ?: '—') ?>
                                    </span>

                                </div>

                                <div class="grid grid-cols-2 gap-3 text-sm mb-4">

                                    <div>
                                        <p class="text-xs text-gray-500 mb-1">
                                            Year Level
                                        </p>

                                        <p class="font-semibold">
                                            <?= e($student['year_level'] ?: '—') ?>
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-500 mb-1">
                                            Section
                                        </p>

                                        <p class="font-semibold">
                                            <?= e($student['section'] ?: '—') ?>
                                        </p>
                                    </div>

                                </div>

                                <div class="mb-4">

                                    <p class="text-xs text-gray-500 mb-1">
                                        Guardian Email
                                    </p>

                                    <p class="text-sm break-all">
                                        <?= e($student['guardian_email'] ?: '—') ?>
                                    </p>

                                </div>

                                <div class="flex flex-wrap gap-2">

                                    <span class="attendance-badge present-badge">
                                        <?= (int) $student['present_count'] ?> Present
                                    </span>

                                    <span class="attendance-badge absent-badge">
                                        <?= (int) $student['absent_count'] ?> Absent
                                    </span>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

            <!-- FOOTER -->

            <p class="text-center text-gray-400 text-xs mt-6">
                Attendance Management System
            </p>

        </main>

    </div>

    <!-- MOBILE SIDEBAR SCRIPT -->

    <script>
        (function () {

            const menuButton = document.getElementById("menuToggle");
            const sidebar = document.getElementById("sidebar");
            const overlay = document.getElementById("sidebarOverlay");

            if (!menuButton || !sidebar || !overlay) return;

            function closeSidebar() {
                sidebar.classList.remove("mobile-open");
                overlay.classList.add("hidden");
            }

            menuButton.addEventListener("click", function () {
                sidebar.classList.toggle("mobile-open");
                overlay.classList.toggle("hidden");
            });

            overlay.addEventListener("click", closeSidebar);

            window.addEventListener("resize", function () {
                if (window.innerWidth > 991) {
                    closeSidebar();
                }
            });

        })();
    </script>

    <!-- DARK MODE SCRIPT -->

    <script>
        (function () {

            const themeButton = document.getElementById("themeToggle");

            function applyTheme(theme) {

                document.body.classList.toggle(
                    "dark-mode",
                    theme === "dark"
                );

                if (themeButton) {
                    themeButton.textContent =
                        theme === "dark" ?
                            "☀️ Light Mode" :
                            "🌙 Dark Mode";
                }
            }

            const savedTheme = localStorage.getItem("attendance_theme");

            applyTheme(savedTheme === "dark" ? "dark" : "light");

            if (themeButton) {

                themeButton.addEventListener("click", function () {

                    const isDark =
                        document.body.classList.contains("dark-mode");

                    const newTheme = isDark ? "light" : "dark";

                    localStorage.setItem("attendance_theme", newTheme);

                    applyTheme(newTheme);

                });

            }

        })();
    </script>

</body>

</html>