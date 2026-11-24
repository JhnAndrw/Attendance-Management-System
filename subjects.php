<?php
require_once __DIR__ . "/includes/auth.php";
require_login();

require_once __DIR__ . "/config/db.php";

$teacher_id = intval($_SESSION['teacher_id'] ?? 0);

if ($teacher_id <= 0) {
    http_response_code(401);
    exit("Invalid teacher account.");
}

$message = "";
$messageType = "";

// GET COURSES BELONGING TO THE LOGGED-IN TEACHER
$courseStmt = $conn->prepare("
    SELECT course_code, course_name
    FROM courses
    WHERE teacher_id = ?
    ORDER BY course_code ASC
");

if (!$courseStmt) {
    exit("Unable to load courses.");
}

$courseStmt->bind_param("i", $teacher_id);
$courseStmt->execute();

$courseResult = $courseStmt->get_result();
$courseRows = $courseResult->fetch_all(MYSQLI_ASSOC);

$courseStmt->close();

// ADD SUBJECT
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $subject_code = trim($_POST['subject_code'] ?? '');
    $subject_name = trim($_POST['subject_name'] ?? '');
    $course = trim($_POST['course'] ?? '');
    $year_level = trim($_POST['year_level'] ?? '');
    $section = trim($_POST['section'] ?? '');

    // VERIFY THAT THE SELECTED COURSE BELONGS TO THIS TEACHER
    $validCourse = false;

    foreach ($courseRows as $courseRow) {
        if ($courseRow['course_code'] === $course) {
            $validCourse = true;
            break;
        }
    }

    if (
        $subject_code === '' ||
        $subject_name === '' ||
        $course === '' ||
        $year_level === '' ||
        $section === '' ||
        !$validCourse
    ) {
        $message = "Please complete all fields and select a valid course.";
        $messageType = "error";

    } else {

        $sql = "INSERT INTO subjects
                (teacher_id, subject_code, subject_name, course, year_level, section)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            $message = "Unable to prepare subject registration.";
            $messageType = "error";

        } else {

            $stmt->bind_param(
                "isssss",
                $teacher_id,
                $subject_code,
                $subject_name,
                $course,
                $year_level,
                $section
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: subjects.php?success=1");
                exit;
            } else {
                $message = "Unable to save subject.";
                $messageType = "error";
            }

            $stmt->close();
        }
    }
}

// SUCCESS MESSAGE
if (isset($_GET['success'])) {
    $message = "Subject successfully added!";
    $messageType = "success";
}

// GET TEACHER SUBJECTS
$sql = "SELECT * FROM subjects
        WHERE teacher_id = ?
        ORDER BY course, year_level, section, subject_name";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    exit("Unable to load subjects.");
}

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$result = $stmt->get_result();
$subjectRows = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();

$totalSubjects = count($subjectRows);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Subject Management</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background: #f4f7f5;
            color: #1f2937;
            font-family: Arial, sans-serif;
            min-height: 100vh;
            transition: background .2s, color .2s;
        }

        .page-container {
            max-width: 1400px;
            margin: auto;
            padding: 28px 24px;
        }

        .panel {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            overflow: hidden;
        }

        .panel-padding {
            padding: 22px;
        }

        .form-control-custom {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 9px;
            background: #fff;
            color: #1f2937;
            outline: none;
            font-size: 14px;
        }

        .form-control-custom:focus {
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, .12);
        }

        .form-control-custom:disabled {
            background: #f3f4f6;
            cursor: not-allowed;
        }

        .primary-button {
            background: #15803d;
            color: white;
            padding: 12px 22px;
            border-radius: 9px;
            font-weight: 600;
            cursor: pointer;
            border: none;
        }

        .primary-button:hover {
            background: #166534;
        }

        .primary-button:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .theme-toggle {
            border: 1px solid #d1d5db;
            background: white;
            color: #374151;
            border-radius: 9px;
            padding: 9px 14px;
            cursor: pointer;
        }

        .back-button {
            display: inline-block;
            background: #15803d;
            color: white;
            padding: 10px 16px;
            border-radius: 9px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .back-button:hover {
            background: #166534;
            color: white;
        }

        .subject-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .subject-table th {
            background: #f0fdf4;
            color: #166534;
            padding: 16px;
            text-align: left;
            white-space: nowrap;
            font-size: 12px;
            text-transform: uppercase;
        }

        .subject-table td {
            padding: 16px;
            border-top: 1px solid #e5e7eb;
            vertical-align: middle;
        }

        .subject-table tbody tr:hover {
            background: #f9fafb;
        }

        .subject-code {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            font-weight: 700;
            font-size: 12px;
            padding: 6px 10px;
            border-radius: 7px;
        }

        .mobile-subjects {
            display: none;
        }

        .subject-mobile-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            overflow-wrap: anywhere;
        }

        .detail-label {
            color: #64748b;
            font-size: 12px;
            margin-bottom: 4px;
        }

        .detail-value {
            color: #1f2937;
            font-size: 14px;
            font-weight: 600;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* DARK MODE */

        body.dark-mode {
            background: #111827;
            color: #f9fafb;
        }

        body.dark-mode .panel,
        body.dark-mode .subject-mobile-card {
            background: #1f2937;
            border-color: #374151;
            color: #f9fafb;
        }

        body.dark-mode h1,
        body.dark-mode h2,
        body.dark-mode .detail-value {
            color: #f9fafb;
        }

        body.dark-mode .subtitle,
        body.dark-mode .detail-label {
            color: #cbd5e1;
        }

        body.dark-mode .form-control-custom {
            background: #374151;
            color: white;
            border-color: #4b5563;
        }

        body.dark-mode .form-control-custom option {
            background: #374151;
            color: white;
        }

        body.dark-mode .form-control-custom:disabled {
            background: #1f2937;
        }

        body.dark-mode .theme-toggle {
            background: #374151;
            color: white;
            border-color: #4b5563;
        }

        body.dark-mode .subject-table th {
            background: #14532d;
            color: #dcfce7;
        }

        body.dark-mode .subject-table td {
            border-color: #374151;
            color: #f9fafb;
        }

        body.dark-mode .subject-table tbody tr:hover {
            background: #374151;
        }

        body.dark-mode .subject-code {
            background: #14532d;
            color: #bbf7d0;
        }

        body.dark-mode .alert-success {
            background: #14532d;
            color: #bbf7d0;
            border-color: #166534;
        }

        body.dark-mode .alert-error {
            background: #7f1d1d;
            color: #fecaca;
            border-color: #991b1b;
        }

        /* TABLET AND MOBILE */

        @media (max-width: 991px) {
            .page-container {
                padding: 22px 16px;
            }

            .desktop-subjects {
                display: none;
            }

            .mobile-subjects {
                display: block;
                padding: 14px;
            }
        }

        @media (max-width: 576px) {
            .page-container {
                padding: 18px 12px;
            }

            .page-header {
                align-items: flex-start !important;
            }

            .header-actions {
                width: 100%;
            }

            .header-actions a,
            .header-actions button {
                flex: 1;
                text-align: center;
            }

            .page-title {
                font-size: 22px;
            }

            .panel-padding {
                padding: 16px;
            }

            .submit-button {
                width: 100%;
            }
        }

        /* =================================
   GLOBAL TYPOGRAPHY
================================= */

        body,
        button,
        input,
        select,
        textarea {
            font-family: Arial, sans-serif;
        }

        body {
            font-size: 14px;
        }

        h1 {
            font-size: 24px;
            font-weight: 700;
        }

        h2 {
            font-weight: 700;
        }

        /* =================================
   UNIFORM BUTTONS
================================= */

        .main button {
            min-height: 40px;
            padding: 9px 14px;
            border-radius: 10px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.25;
        }

        /* Button-like links */
        .main a.rounded-lg {
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            font-weight: 600;
        }

        /* =================================
   UNIFORM FORM FIELDS
================================= */

        .main input,
        .main select {
            min-height: 40px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            border-radius: 10px;
        }

        .main label {
            font-family: Arial, sans-serif;
            font-size: 13px;
            font-weight: 600;
        }

        /* =================================
   UNIFORM PAGE TEXT
================================= */

        .main p {
            font-family: Arial, sans-serif;
        }

        .main .panel h2 {
            font-size: 18px;
        }

        .main .student-table th,
        .main .student-table td {
            font-family: Arial, sans-serif;
            font-size: 13px;
        }
    </style>
</head>

<body>

    <main class="page-container">

        <!-- HEADER -->

        <div class="page-header flex flex-wrap justify-between items-center gap-4 mb-6">

            <div>
                <h1 class="page-title text-2xl font-bold mb-1">
                    Subject Management
                </h1>

                <p class="subtitle text-gray-500 text-sm">
                    Manage subjects assigned to your classes.
                </p>
            </div>

            <div class="header-actions flex flex-wrap items-center gap-2">

                <button type="button" id="themeToggle" class="theme-toggle">
                    🌙 Dark Mode
                </button>

                <a href="index.php" class="back-button">
                    ← Dashboard
                </a>

            </div>

        </div>

        <!-- NOTIFICATION -->

        <?php if ($message): ?>
            <div class="mb-5 p-4 rounded-xl <?= $messageType === 'success' ? 'alert-success' : 'alert-error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- SUBJECT SUMMARY -->

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-6">

            <div class="panel p-5">
                <p class="text-sm text-gray-500">Total Subjects</p>

                <h2 class="text-3xl font-bold mt-2">
                    <?= $totalSubjects ?>
                </h2>
            </div>

            <div class="panel p-5">
                <p class="text-sm text-gray-500">Your Teaching Assignments</p>

                <h2 class="text-lg font-bold mt-2">
                    Subject Management
                </h2>

                <p class="subtitle text-xs text-gray-500 mt-1">
                    Manage your registered subjects and class sections.
                </p>
            </div>

        </div>

        <!-- ADD SUBJECT FORM -->

        <div class="panel panel-padding mb-6">

            <div class="mb-5">
                <h2 class="text-lg font-bold">
                    Add New Subject
                </h2>

                <p class="subtitle text-sm text-gray-500 mt-1">
                    Enter the subject information below.
                </p>
            </div>

            <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <div>
                    <label class="block text-sm font-semibold mb-2">
                        Subject Code
                    </label>

                    <input type="text" name="subject_code" placeholder="e.g. IT101" required
                        class="form-control-custom">
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">
                        Subject Name
                    </label>

                    <input type="text" name="subject_name" placeholder="Enter subject name" required
                        class="form-control-custom">
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">
                        Course
                    </label>

                    <select name="course" required class="form-control-custom" <?= empty($courseRows) ? 'disabled' : '' ?>>

                        <option value="">Select Course</option>

                        <?php foreach ($courseRows as $course): ?>
                            <option value="<?= htmlspecialchars($course['course_code']) ?>">
                                <?= htmlspecialchars($course['course_code']) ?>
                                - <?= htmlspecialchars($course['course_name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <div class="mt-2">
                        <a href="courses.php"
                            class="inline-flex items-center gap-2 text-sm font-semibold text-green-700 hover:text-green-800">
                            + Add / Manage Courses
                        </a>
                    </div>

                    <?php if (empty($courseRows)): ?>
                        <p class="text-sm text-red-600 mt-2">
                            No courses available.
                            <a href="courses.php" class="font-bold underline">
                                Add a course first.
                            </a>
                        </p>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">
                        Year Level
                    </label>

                    <select name="year_level" required class="form-control-custom">
                        <option value="">Select Year Level</option>
                        <option value="1st Year">1st Year</option>
                        <option value="2nd Year">2nd Year</option>
                        <option value="3rd Year">3rd Year</option>
                        <option value="4th Year">4th Year</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">
                        Section
                    </label>

                    <input type="text" name="section" placeholder="e.g. A" required class="form-control-custom">
                </div>

                <div class="md:col-span-2">
                    <button type="submit"
                        class="inline-flex items-center gap-2 text-sm font-semibold text-green-700 hover:text-green-800"
                        <?= empty($courseRows) ? 'disabled' : '' ?>>
                        + Add Subject
                    </button>
                </div>

            </form>

        </div>

        <!-- SUBJECT LIST -->

        <div class="panel">

            <div class="p-5 border-b border-gray-200">
                <h2 class="text-lg font-bold">
                    Your Subjects
                </h2>

                <p class="subtitle text-sm text-gray-500 mt-1">
                    Subjects registered under your teacher account.
                </p>
            </div>

            <!-- DESKTOP TABLE -->

            <div class="desktop-subjects overflow-x-auto">

                <table class="subject-table">

                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Subject Name</th>
                            <th>Course</th>
                            <th>Year Level</th>
                            <th>Section</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($totalSubjects === 0): ?>

                            <tr>
                                <td colspan="5" class="text-center py-10 text-gray-500">
                                    No subjects added yet.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($subjectRows as $subject): ?>

                                <tr>
                                    <td>
                                        <span class="subject-code">
                                            <?= htmlspecialchars($subject['subject_code']) ?>
                                        </span>
                                    </td>

                                    <td class="font-semibold">
                                        <?= htmlspecialchars($subject['subject_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($subject['course']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($subject['year_level']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($subject['section']) ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- MOBILE AND TABLET CARDS -->

            <div class="mobile-subjects">

                <?php if ($totalSubjects === 0): ?>

                    <div class="text-center text-gray-500 py-8">
                        No subjects added yet.
                    </div>

                <?php else: ?>

                    <?php foreach ($subjectRows as $subject): ?>

                        <div class="subject-mobile-card">

                            <div class="flex justify-between items-start gap-3 mb-4">

                                <div>
                                    <p class="detail-label">Subject Name</p>

                                    <p class="detail-value text-base">
                                        <?= htmlspecialchars($subject['subject_name']) ?>
                                    </p>
                                </div>

                                <span class="subject-code">
                                    <?= htmlspecialchars($subject['subject_code']) ?>
                                </span>

                            </div>

                            <div class="grid grid-cols-2 gap-4">

                                <div>
                                    <p class="detail-label">Course</p>

                                    <p class="detail-value">
                                        <?= htmlspecialchars($subject['course']) ?>
                                    </p>
                                </div>

                                <div>
                                    <p class="detail-label">Year Level</p>

                                    <p class="detail-value">
                                        <?= htmlspecialchars($subject['year_level']) ?>
                                    </p>
                                </div>

                                <div>
                                    <p class="detail-label">Section</p>

                                    <p class="detail-value">
                                        <?= htmlspecialchars($subject['section']) ?>
                                    </p>
                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </div>

        <p class="text-center text-gray-500 text-xs mt-6">
            Attendance Management System
        </p>

    </main>

    <!-- DARK MODE -->

    <script>
        (function () {
            const themeButton = document.getElementById("themeToggle");
            const savedTheme = localStorage.getItem("attendance_theme");

            function applyTheme(theme) {
                document.body.classList.toggle("dark-mode", theme === "dark");

                if (themeButton) {
                    themeButton.textContent =
                        theme === "dark" ? "☀️ Light Mode" : "🌙 Dark Mode";
                }
            }

            applyTheme(savedTheme === "dark" ? "dark" : "light");

            if (themeButton) {
                themeButton.addEventListener("click", function () {
                    const isDark = document.body.classList.contains("dark-mode");
                    const newTheme = isDark ? "light" : "dark";

                    localStorage.setItem("attendance_theme", newTheme);
                    applyTheme(newTheme);
                });
            }
        })();
    </script>

</body>

</html>