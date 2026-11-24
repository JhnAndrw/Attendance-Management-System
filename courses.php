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
$messageType = "success";

// ADD COURSE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_course"])) {
    $course_code = strtoupper(trim($_POST["course_code"] ?? ""));
    $course_name = trim($_POST["course_name"] ?? "");

    if ($course_code === "" || $course_name === "") {
        $message = "Please complete all fields.";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO courses (teacher_id, course_code, course_name)
            VALUES (?, ?, ?)
        ");

        if ($stmt) {
            $stmt->bind_param("iss", $teacher_id, $course_code, $course_name);

            if ($stmt->execute()) {
                header("Location: courses.php?success=added");
                exit;
            } else {
                $message = $stmt->errno == 1062
                    ? "You already have a course with that code."
                    : "Unable to add course.";
                $messageType = "error";
            }

            $stmt->close();
        } else {
            $message = "Database error while adding course.";
            $messageType = "error";
        }
    }
}

// UPDATE COURSE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["edit_course"])) {
    $id = intval($_POST["course_id"] ?? 0);
    $course_code = strtoupper(trim($_POST["course_code"] ?? ""));
    $course_name = trim($_POST["course_name"] ?? "");

    if ($id <= 0 || $course_code === "" || $course_name === "") {
        $message = "Please provide valid course information.";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("
            UPDATE courses
            SET course_code = ?, course_name = ?
            WHERE id = ? AND teacher_id = ?
        ");

        if ($stmt) {
            $stmt->bind_param("ssii", $course_code, $course_name, $id, $teacher_id);

            if ($stmt->execute()) {
                header("Location: courses.php?success=updated");
                exit;
            } else {
                $message = $stmt->errno == 1062
                    ? "You already have a course with that code."
                    : "Unable to update course.";
                $messageType = "error";
            }

            $stmt->close();
        } else {
            $message = "Database error while updating course.";
            $messageType = "error";
        }
    }
}

// DELETE COURSE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_course"])) {
    $id = intval($_POST["course_id"] ?? 0);

    $stmt = $conn->prepare("
        SELECT course_code, course_name
        FROM courses
        WHERE id = ? AND teacher_id = ?
    ");

    if ($stmt) {
        $stmt->bind_param("ii", $id, $teacher_id);
        $stmt->execute();
        $stmt->bind_result($course_code, $course_name);

        if ($stmt->fetch()) {
            $stmt->close();

            // Check whether students or subjects are using this course.
            $check = $conn->prepare("
                SELECT
                    (SELECT COUNT(*) FROM att_students
                     WHERE teacher_id = ?
                     AND (course = ? OR course = ?))
                    +
                    (SELECT COUNT(*) FROM subjects
                     WHERE teacher_id = ?
                     AND (course = ? OR course = ?))
            ");

            if ($check) {
                $check->bind_param(
                    "ississ",
                    $teacher_id,
                    $course_code,
                    $course_name,
                    $teacher_id,
                    $course_code,
                    $course_name
                );

                $check->execute();
                $check->bind_result($usage_count);
                $check->fetch();
                $check->close();

                if ($usage_count > 0) {
                    $message = "This course is already being used by students or subjects. It cannot be deleted.";
                    $messageType = "error";
                } else {
                    $delete = $conn->prepare("
                        DELETE FROM courses
                        WHERE id = ? AND teacher_id = ?
                    ");

                    if ($delete) {
                        $delete->bind_param("ii", $id, $teacher_id);

                        if ($delete->execute() && $delete->affected_rows > 0) {
                            header("Location: courses.php?success=deleted");
                            exit;
                        } else {
                            $message = "Unable to delete course.";
                            $messageType = "error";
                        }

                        $delete->close();
                    }
                }
            }
        } else {
            $stmt->close();
            $message = "Course not found.";
            $messageType = "error";
        }
    }
}

// SUCCESS MESSAGES
if (isset($_GET["success"])) {
    $messages = [
        "added" => "Course added successfully!",
        "updated" => "Course updated successfully!",
        "deleted" => "Course deleted successfully!"
    ];

    $message = $messages[$_GET["success"]] ?? "";
}

// GET TEACHER COURSES
$stmt = $conn->prepare("
    SELECT id, course_code, course_name
    FROM courses
    WHERE teacher_id = ?
    ORDER BY course_code ASC
");

$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
$courses = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Management</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <style>
        body {
            background: #f4f7f5;
            color: #1f2937;
        }

        .panel {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
        }

        input {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 10px 12px;
            outline: none;
        }

        input:focus {
            border-color: #16a34a;
            box-shadow: 0 0 0 2px #16a34a20;
        }

        body.dark-mode {
            background: #111827;
            color: #f9fafb;
        }

        body.dark-mode .panel {
            background: #1f2937;
            border-color: #374151;
        }

        body.dark-mode input {
            background: #111827;
            color: white;
            border-color: #4b5563;
        }

        body.dark-mode .muted {
            color: #9ca3af;
        }
    </style>
</head>

<body class="min-h-screen p-4 md:p-8">

    <div class="max-w-6xl mx-auto">

        <div class="flex flex-wrap items-center justify-between gap-3 mb-8">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold">Course Management</h1>
                <p class="muted text-gray-500 mt-1">
                    Manage the courses available in your classes.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button id="themeToggle" class="border rounded-lg px-3 py-2 text-sm">
                    🌙 Dark Mode
                </button>

                <a href="subjects.php" class="bg-green-600 hover:bg-green-700 text-white rounded-lg px-4 py-2 text-sm">
                    ← Back to Subjects
                </a>

                <a href="index.php" class="bg-gray-700 hover:bg-gray-800 text-white rounded-lg px-4 py-2 text-sm">
                    Dashboard
                </a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="mb-5 rounded-lg p-4 text-sm
            <?= $messageType === "error"
                ? "bg-red-100 text-red-700"
                : "bg-green-100 text-green-700" ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- ADD COURSE -->
            <div class="panel p-5 h-fit">
                <h2 class="text-lg font-bold mb-1">Add New Course</h2>
                <p class="muted text-sm text-gray-500 mb-5">
                    Enter the course code and full course name.
                </p>

                <form method="POST">
                    <div class="mb-4">
                        <label class="block text-sm font-semibold mb-2">
                            Course Code
                        </label>
                        <input type="text" name="course_code" placeholder="Example: BSIT" maxlength="50" required>
                    </div>

                    <div class="mb-5">
                        <label class="block text-sm font-semibold mb-2">
                            Course Name
                        </label>
                        <input type="text" name="course_name"
                            placeholder="Example: Bachelor of Science in Information Technology" maxlength="150"
                            required>
                    </div>

                    <button type="submit" name="add_course"
                        class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg py-3">
                        + Add Course
                    </button>
                </form>
            </div>

            <!-- COURSE LIST -->
            <div class="panel p-5 lg:col-span-2">
                <div class="flex justify-between items-center mb-5">
                    <div>
                        <h2 class="text-lg font-bold">Your Courses</h2>
                        <p class="muted text-sm text-gray-500">
                            <?= count($courses) ?> course(s) registered
                        </p>
                    </div>
                </div>

                <?php if (empty($courses)): ?>
                    <div class="text-center py-12">
                        <div class="text-4xl mb-3">📚</div>
                        <p class="font-semibold">No courses yet</p>
                        <p class="muted text-sm text-gray-500">
                            Add your first course using the form.
                        </p>
                    </div>
                <?php else: ?>

                    <div class="space-y-4">
                        <?php foreach ($courses as $course): ?>
                            <div class="border border-gray-200 rounded-xl p-4">

                                <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-3">

                                    <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">

                                    <div>
                                        <label class="block text-xs font-semibold mb-1">
                                            Course Code
                                        </label>
                                        <input type="text" name="course_code"
                                            value="<?= htmlspecialchars($course['course_code']) ?>" maxlength="50" required>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold mb-1">
                                            Course Name
                                        </label>
                                        <input type="text" name="course_name"
                                            value="<?= htmlspecialchars($course['course_name']) ?>" maxlength="150" required>
                                    </div>

                                    <div class="md:col-span-2 flex flex-wrap gap-2">
                                        <button type="submit" name="edit_course"
                                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                                            Save Changes
                                        </button>
                                    </div>
                                </form>

                                <form method="POST" class="mt-2"
                                    onsubmit="return confirm('Are you sure you want to delete this course?');">

                                    <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">

                                    <button type="submit" name="delete_course"
                                        class="text-red-600 hover:text-red-800 text-sm font-semibold">
                                        Delete Course
                                    </button>
                                </form>

                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php endif; ?>
            </div>

        </div>
    </div>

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