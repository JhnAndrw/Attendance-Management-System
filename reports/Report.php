<?php
require_once __DIR__ . "/../includes/auth.php";
require_login(true);

require_once __DIR__ . "/../config/db.php";

date_default_timezone_set("Asia/Manila");

$error = "";
$rows = [];
$courses = [];

$present = 0;
$absent = 0;

$teacher_id = (int) ($_SESSION['teacher_id'] ?? 0);

// Helper function for safe HTML output
function e($value)
{
  return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Report filters
$status = $_GET['status'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$course = trim($_GET['course'] ?? '');
$year_level = trim($_GET['year_level'] ?? '');
$q = trim($_GET['q'] ?? '');

try {

  if ($teacher_id <= 0) {
    throw new Exception("Invalid teacher account.");
  }

  // ----------------------------------
  // BUILD REPORT FILTERS
  // ----------------------------------

  $where = ["s.teacher_id = ?"];
  $types = "i";
  $params = [$teacher_id];

  if (in_array($status, ['present', 'absent'], true)) {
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
    $params[] = "%{$q}%";
  }

  // ----------------------------------
  // FETCH ATTENDANCE RECORDS
  // ----------------------------------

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

  if (!$stmt) {
    throw new Exception("Unable to prepare attendance report.");
  }

  $stmt->bind_param($types, ...$params);
  $stmt->execute();

  $result = $stmt->get_result();

  while ($row = $result->fetch_assoc()) {

    $rows[] = $row;

    if ($row['status'] === 'present') {
      $present++;
    } elseif ($row['status'] === 'absent') {
      $absent++;
    }
  }

  $stmt->close();

  // ----------------------------------
  // FETCH TEACHER'S COURSES
  // ----------------------------------

  $courseStmt = $conn->prepare("
        SELECT DISTINCT course
        FROM att_students
        WHERE teacher_id = ?
          AND course IS NOT NULL
          AND course <> ''
        ORDER BY course
    ");

  if (!$courseStmt) {
    throw new Exception("Unable to load courses.");
  }

  $courseStmt->bind_param("i", $teacher_id);
  $courseStmt->execute();

  $courseResult = $courseStmt->get_result();

  while ($row = $courseResult->fetch_assoc()) {
    $courses[] = $row['course'];
  }

  $courseStmt->close();

} catch (Throwable $e) {

  error_log("Attendance Report Error: " . $e->getMessage());

  $error = "Unable to load attendance reports. Please try again.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>Attendance Reports</title>

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Tailwind -->
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

  <style>
    /* GENERAL */

    body {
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

    /* REPORT CARDS */

    .report-card {
      height: 100%;
      padding: 22px;
      background: white;
      border: 1px solid #e5e7eb;
      border-radius: 14px;
    }

    .report-label {
      color: #64748b;
      font-size: 13px;
    }

    .report-value {
      font-size: 28px;
      font-weight: 700;
    }

    /* PANELS */

    .report-panel,
    .filter-panel {
      background: white;
      border: 1px solid #e5e7eb;
      border-radius: 14px;
    }

    .filter-panel {
      padding: 20px;
    }

    .report-panel {
      overflow: hidden;
    }

    /* TABLE */

    .table thead th {
      background: #f0fdf4;
      color: #166534;
      white-space: nowrap;
      font-size: 13px;
    }

    .table td {
      vertical-align: middle;
      font-size: 13px;
    }

    /* DARK MODE */

    body.dark-mode {
      background: #111827 !important;
      color: #f9fafb !important;
    }

    body.dark-mode main {
      background: #111827 !important;
      color: #f9fafb !important;
    }

    body.dark-mode .report-card,
    body.dark-mode .report-panel,
    body.dark-mode .filter-panel {
      background: #1f2937 !important;
      color: #f9fafb !important;
      border-color: #374151 !important;
    }

    body.dark-mode h1,
    body.dark-mode h2,
    body.dark-mode h3,
    body.dark-mode h4,
    body.dark-mode h5,
    body.dark-mode p,
    body.dark-mode label {
      color: #f3f4f6;
    }

    body.dark-mode .report-label,
    body.dark-mode .text-secondary,
    body.dark-mode .text-muted {
      color: #cbd5e1 !important;
    }

    body.dark-mode .table {
      --bs-table-bg: #1f2937;
      --bs-table-color: #f9fafb;
      --bs-table-border-color: #374151;
      --bs-table-hover-bg: #374151;
      --bs-table-hover-color: #fff;
      color: #f9fafb !important;
    }

    body.dark-mode .table tbody tr td {
      background: #1f2937 !important;
      color: #f9fafb !important;
      border-color: #374151 !important;
    }

    body.dark-mode .table thead th {
      background: #14532d !important;
      color: #dcfce7 !important;
      border-color: #374151 !important;
    }

    body.dark-mode .form-control,
    body.dark-mode .form-select {
      background: #374151 !important;
      color: white !important;
      border-color: #4b5563 !important;
    }

    body.dark-mode .form-control::placeholder {
      color: #cbd5e1 !important;
    }

    body.dark-mode .theme-toggle {
      background: #374151 !important;
      color: white !important;
      border-color: #4b5563 !important;
    }

    body.dark-mode .btn-light {
      background: #374151 !important;
      color: white !important;
      border-color: #4b5563 !important;
    }

    body.dark-mode .border,
    body.dark-mode .border-bottom {
      border-color: #374151 !important;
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

      .report-card,
      .report-panel {
        border: 1px solid #ccc !important;
        box-shadow: none !important;
      }

      .table {
        color: black !important;
      }
    }
  </style>
</head>

<body>

  <!-- MOBILE OVERLAY -->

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

        <a href="../index.php" class="sidebar-link">
          <span>▦</span> Dashboard
        </a>

        <a href="../students.php" class="sidebar-link">
          <span>👨‍🎓</span> Students
        </a>

        <a href="Report.php" class="sidebar-link active">
          <span>📊</span> Reports
        </a>

        <a href="email_logs.php" class="sidebar-link">
          <span>📧</span> Email Logs
        </a>

        <a href="../subjects.php" class="sidebar-link">
          <span>📚</span> Subjects
        </a>

      </nav>

      <div class="border-t border-green-700 mt-8 pt-5">

        <p class="text-green-200 text-xs px-3 mb-2">
          ACCOUNT
        </p>

        <a href="../actions/Logout.php" class="sidebar-link">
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
              Attendance Reports
            </h2>

            <p class="text-gray-500 text-sm mb-0">
              View and analyze student attendance records.
            </p>
          </div>

        </div>

        <!-- ACTION BUTTONS -->

        <div class="flex items-center gap-2 flex-wrap no-print">

          <button type="button" id="themeToggle"
            class="theme-toggle rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-gray-100">
            🌙 Dark Mode
          </button>

          <a href="export_report.php?<?= e(http_build_query($_GET)) ?>"
            class="btn btn-success px-4 flex items-center justify-center">
            Export to Excel
          </a>

          <button type="button" onclick="window.print()"
            class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100">
            Print
          </button>

        </div>

      </div>

      <!-- ERROR MESSAGE -->

      <?php if ($error): ?>

        <div class="alert alert-danger">
          <?= e($error) ?>
        </div>

      <?php endif; ?>

      <!-- FILTER PANEL -->

      <section class="filter-panel mb-4 no-print">

        <h5 class="fw-bold mb-3">
          Filter Attendance Records
        </h5>

        <form method="get" class="row g-3">

          <div class="col-12 col-sm-6 col-lg-3">
            <label class="form-label">Attendance Status</label>

            <select name="status" class="form-select">
              <option value="">All statuses</option>

              <option value="present" <?= $status === 'present' ? 'selected' : '' ?>>
                Present
              </option>

              <option value="absent" <?= $status === 'absent' ? 'selected' : '' ?>>
                Absent
              </option>
            </select>
          </div>

          <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label">From</label>

            <input type="date" name="from" value="<?= e($from) ?>" class="form-control">
          </div>

          <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label">To</label>

            <input type="date" name="to" value="<?= e($to) ?>" class="form-control">
          </div>

          <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label">Course</label>

            <select name="course" class="form-select">
              <option value="">All courses</option>

              <?php foreach ($courses as $c): ?>
                <option value="<?= e($c) ?>" <?= $course === $c ? 'selected' : '' ?>>
                  <?= e($c) ?>
                </option>
              <?php endforeach; ?>

            </select>
          </div>

          <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label">Year Level</label>

            <select name="year_level" class="form-select">
              <option value="">All Year Levels</option>

              <?php
              $yearLevels = [
                '1st Year',
                '2nd Year',
                '3rd Year',
                '4th Year'
              ];
              ?>

              <?php foreach ($yearLevels as $year): ?>
                <option value="<?= e($year) ?>" <?= $year_level === $year ? 'selected' : '' ?>>
                  <?= e($year) ?>
                </option>
              <?php endforeach; ?>

            </select>
          </div>

          <div class="col-12 col-sm-6 col-lg-3">
            <label class="form-label">Search Student</label>

            <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Enter student name">
          </div>

          <!-- FILTER BUTTONS -->

          <div class="col-12 flex flex-wrap gap-2">

            <button type="submit" class="btn btn-success px-4">
              Apply Filters
            </button>

            <a href="Report.php" class="btn btn-light border px-4">
              Reset
            </a>

          </div>

        </form>

      </section>

      <!-- STATISTICS -->

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">

        <div class="report-card">
          <p class="report-label mb-2">Total Records</p>

          <div class="report-value">
            <?= count($rows) ?>
          </div>
        </div>

        <div class="report-card">
          <p class="report-label mb-2">Present</p>

          <div class="report-value text-green-600">
            <?= $present ?>
          </div>
        </div>

        <div class="report-card">
          <p class="report-label mb-2">Absent</p>

          <div class="report-value text-red-600">
            <?= $absent ?>
          </div>
        </div>

      </div>

      <!-- ATTENDANCE TABLE -->

      <section class="report-panel">

        <div class="p-4 border-bottom">

          <h5 class="font-bold mb-1">
            Attendance Records
          </h5>

          <p class="text-gray-500 text-sm mb-0">
            Detailed attendance history for your students.
          </p>

        </div>

        <div class="table-responsive">

          <table class="table table-hover align-middle mb-0">

            <thead>
              <tr>
                <th>Student ID</th>
                <th>Name</th>
                <th>Course</th>
                <th>Year Level</th>
                <th>Section</th>
                <th>Status</th>
                <th>Date and Time</th>
              </tr>
            </thead>

            <tbody>

              <?php if (empty($rows)): ?>

                <tr>
                  <td colspan="7" class="text-center text-muted py-4">
                    No attendance records found.
                  </td>
                </tr>

              <?php else: ?>

                <?php foreach ($rows as $r): ?>

                  <tr>

                    <td>
                      <?= (int) $r['student_id'] ?>
                    </td>

                    <td>
                      <?= e($r['full_name']) ?>
                    </td>

                    <td>
                      <?= e($r['course']) ?>
                    </td>

                    <td>
                      <?= e($r['year_level']) ?>
                    </td>

                    <td>
                      <?= e($r['section']) ?>
                    </td>

                    <td>

                      <span class="badge bg-<?= $r['status'] === 'present' ? 'success' : 'danger' ?>">
                        <?= e(ucfirst($r['status'])) ?>
                      </span>

                    </td>

                    <td>
                      <?= e($r['attended_at']) ?>
                    </td>

                  </tr>

                <?php endforeach; ?>

              <?php endif; ?>

            </tbody>

          </table>

        </div>

      </section>

      <!-- FOOTER -->

      <p class="text-center text-gray-400 text-xs mt-5">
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