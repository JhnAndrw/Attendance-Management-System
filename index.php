<?php
require_once __DIR__ . "/includes/auth.php";
require_login();
require_once __DIR__ . "/config/db.php";

date_default_timezone_set("Asia/Manila");

$teacher_id = intval($_SESSION['teacher_id'] ?? 0);

$stats = [
  'total' => 0,
  'present' => 0,
  'absent' => 0
];

$today = date('Y-m-d');

$sql = "
    SELECT
        COUNT(s.id) AS total,
        COALESCE(SUM(latest.STATUS = 'present'), 0) AS present,
        COALESCE(SUM(latest.STATUS = 'absent'), 0) AS absent
    FROM att_students s
    LEFT JOIN (
        SELECT a.student_id, a.STATUS
        FROM attendance a
        INNER JOIN (
            SELECT student_id, MAX(id) AS latest_id
            FROM attendance
            WHERE DATE(attended_at) = ?
            GROUP BY student_id
        ) latest_ids ON latest_ids.latest_id = a.id
    ) latest ON latest.student_id = s.id
    WHERE s.teacher_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $today, $teacher_id);
$stmt->execute();

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
  $stats['total'] = (int) $row['total'];
  $stats['present'] = (int) $row['present'];
  $stats['absent'] = (int) $row['absent'];
}

$stmt->close();

$marked = $stats['present'] + $stats['absent'];

$rate = $marked > 0
  ? round(($stats['present'] / $marked) * 100)
  : 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>Attendance Dashboard</title>

  <!-- Bootstrap: retained for existing modals -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Tailwind CSS -->
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

  <style>
    body {
      background: #f4f7f5;
      font-family: Arial, sans-serif;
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

    /* DASHBOARD CARDS */

    .stat-card {
      background: white;
      border: 1px solid #e5e7eb;
      border-radius: 14px;
      padding: 22px;
      height: 100%;
    }

    .box {
      background: white;
      border: 1px solid #e5e7eb;
      border-radius: 14px;
      overflow: hidden;
    }

    /* ATTENDANCE BADGES */

    .pres {
      display: inline-block;
      background: #dcfce7;
      color: #15803d;
      padding: 5px 12px;
      border-radius: 20px;
      font-weight: 600;
    }

    .abs {
      display: inline-block;
      background: #fee2e2;
      color: #b91c1c;
      padding: 5px 12px;
      border-radius: 20px;
      font-weight: 600;
    }

    /* TABLE */

    /* =================================
   STUDENT TABLE - MODERN HEADER
================================= */

    .table {
      border-collapse: separate;
      border-spacing: 0;
    }

    .table thead th {
      background: #ecfdf5;
      color: #166534;
      padding: 16px 15px;
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.7px;
      white-space: nowrap;
      border-bottom: 2px solid #bbf7d0;
      vertical-align: middle;
    }

    .table thead th:first-child {
      padding-left: 22px;
    }

    .table tbody td {
      padding: 15px;
      vertical-align: middle;
      font-size: 13px;
      border-bottom: 1px solid #f1f5f9;
    }

    .table tbody tr:last-child td {
      border-bottom: none;
    }

    /* Dark mode table header */
    body.dark-mode .table thead th {
      background: #183b2c !important;
      color: #a7f3d0 !important;
      border-bottom: 2px solid #166534 !important;
    }

    body.dark-mode .table tbody td {
      border-color: #374151 !important;
    }

    .student-row td {
      overflow-wrap: anywhere;
    }

    .student-email {
      overflow-wrap: anywhere;
      word-break: break-word;
    }

    .student-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }

    /* MOBILE MENU BUTTON */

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

    /* MOBILE SIDEBAR */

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
        transition: transform 0.25s ease;
        display: block !important;
        box-shadow: 8px 0 25px rgba(0, 0, 0, 0.15);
      }

      .sidebar.mobile-open {
        transform: translateX(0);
      }

      main {
        width: 100%;
        min-width: 0;
      }
    }

    @media (max-width: 991px) {
      .mobile-menu-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
      }
    }

    /* MOBILE STUDENT CARDS */


    /* TABLET AND MOBILE STUDENT CARDS */

    @media (max-width: 991px) {

      .table-responsive {
        overflow-x: visible !important;
      }

      .table {
        display: block;
        width: 100%;
        margin-bottom: 0;
      }

      .table thead {
        display: none;
      }

      .table tbody {
        display: block;
        width: 100%;
        padding: 12px;
      }

      .table tbody tr.student-row {
        display: block;
        width: 100%;
        margin-bottom: 14px;
        padding: 14px;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        box-sizing: border-box;
      }

      .table tbody tr.student-row td {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
        min-width: 0;
        padding: 10px 4px !important;
        border: none;
        border-bottom: 1px solid #f1f5f9;
        text-align: right;
        font-size: 13px;
        box-sizing: border-box;
      }

      .table tbody tr.student-row td::before {
        content: attr(data-label);
        flex: 0 0 105px;
        text-align: left;
        font-weight: 600;
        color: #64748b;
      }

      .table tbody tr.student-row td:last-child {
        display: block;
        border-bottom: none;
        padding-top: 14px !important;
      }

      .student-email {
        max-width: 65%;
        overflow-wrap: anywhere;
        word-break: break-word;
      }

      .student-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        width: 100%;
      }

      .student-actions button {
        width: 100%;
        min-width: 0;
        padding: 10px 6px !important;
        white-space: nowrap;
      }

      .student-actions button:last-child {
        grid-column: span 2;
      }

    }

    /* SMALL PHONE ADJUSTMENTS */

    @media (max-width: 480px) {

      .table tbody {
        padding: 8px;
      }

      .table tbody tr.student-row {
        padding: 10px;
      }

      .table tbody tr.student-row td::before {
        flex-basis: 90px;
      }

      .student-actions button {
        font-size: 11px !important;
      }

    }


    /* =================================
   DARK MODE - COMPLETE COLOR FIX
================================= */

    body.dark-mode {
      background: #111827 !important;
      color: #f9fafb !important;
    }

    /* Main dashboard */
    body.dark-mode main {
      background: #111827 !important;
      color: #f9fafb !important;
    }

    /* Dashboard cards and student section */
    body.dark-mode .stat-card,
    body.dark-mode .box {
      background: #1f2937 !important;
      color: #f9fafb !important;
      border: 1px solid #374151 !important;
    }

    /* Student table */
    body.dark-mode .table {
      --bs-table-bg: #1f2937;
      --bs-table-color: #f9fafb;
      --bs-table-hover-bg: #374151;
      --bs-table-hover-color: #ffffff;
      --bs-table-border-color: #374151;

      background-color: #1f2937 !important;
      color: #f9fafb !important;
    }

    body.dark-mode .table>tbody>tr,
    body.dark-mode .table>tbody>tr>td {
      background-color: #1f2937 !important;
      color: #f9fafb !important;
      border-color: #374151 !important;
    }

    body.dark-mode .table-hover>tbody>tr:hover>* {
      background-color: #374151 !important;
      color: #ffffff !important;
    }

    /* Mobile student cards */
    body.dark-mode .student-row {
      background: #1f2937 !important;
      border-color: #4b5563 !important;
    }

    body.dark-mode .student-row td {
      background: transparent !important;
      color: #f9fafb !important;
    }

    body.dark-mode .student-row td::before {
      color: #9ca3af !important;
    }

    /* Student names and email */
    body.dark-mode .student-row strong,
    body.dark-mode .student-row span:not(.pres):not(.abs),
    body.dark-mode .student-row a,
    body.dark-mode .student-email {
      color: #f9fafb !important;
      opacity: 1 !important;
    }


    /* PRESENT BADGE - DARK MODE */
    body.dark-mode .pres {
      display: inline-block;
      background: #064e3b !important;
      color: #6ee7b7 !important;
      border: 1px solid #047857 !important;
      padding: 6px 14px;
      border-radius: 20px;
      font-weight: 700;
    }

    /* ABSENT BADGE - DARK MODE */
    body.dark-mode .abs {
      display: inline-block;
      background: #7f1d1d !important;
      color: #fecaca !important;
      border: 1px solid #b91c1c !important;
      padding: 6px 14px;
      border-radius: 20px;
      font-weight: 700;
    }


    /* Headings and dashboard descriptions */
    body.dark-mode h1,
    body.dark-mode h2,
    body.dark-mode h3,
    body.dark-mode h4,
    body.dark-mode h5,
    body.dark-mode p,
    body.dark-mode label {
      color: #f3f4f6;
    }

    /* Search and form inputs */
    body.dark-mode input,
    body.dark-mode select,
    body.dark-mode textarea {
      background: #374151 !important;
      color: #ffffff !important;
      border-color: #4b5563 !important;
    }

    body.dark-mode input::placeholder,
    body.dark-mode textarea::placeholder {
      color: #d1d5db !important;
    }

    /* Modal */
    body.dark-mode .modal-content {
      background: #1f2937 !important;
      color: #f9fafb !important;
    }

    body.dark-mode .modal-header,
    body.dark-mode .modal-footer {
      border-color: #374151 !important;
    }

    body.dark-mode .btn-close {
      filter: invert(1);
    }

    /* Pagination */
    body.dark-mode #pagination {
      border-color: #374151 !important;
    }

    body.dark-mode #pageInfo {
      color: #d1d5db !important;
    }

    body.dark-mode #pagination button {
      background: #374151 !important;
      color: #ffffff !important;
      border-color: #4b5563 !important;
    }

    /* Dark mode toggle */
    body.dark-mode #themeToggle {
      background: #374151 !important;
      color: #ffffff !important;
      border-color: #4b5563 !important;
    }

    /* ATTENDANCE COUNT BADGES */
    .attendance-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 700;
      white-space: nowrap;
    }

    .present-badge {
      background: #dcfce7;
      color: #15803d;
    }

    .absent-badge {
      background: #fee2e2;
      color: #b91c1c;
    }

    /* DARK MODE BADGES */
    body.dark-mode .attendance-badge.present-badge {
      background: #064e3b !important;
      color: #a7f3d0 !important;
      border: 1px solid #059669 !important;
    }

    body.dark-mode .attendance-badge.absent-badge {
      background: #7f1d1d !important;
      color: #fecaca !important;
      border: 1px solid #dc2626 !important;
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

  <!-- MOBILE SIDEBAR OVERLAY -->
  <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 hidden" style="z-index: 1050;">
  </div>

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

        <a href="index.php" class="sidebar-link active">
          <span>▦</span> Dashboard
        </a>

        <a href="students.php" class="sidebar-link">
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

        <a href="actions/Logout.php" class="sidebar-link">
          <span>↪</span> Logout
        </a>

      </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="flex-1 min-w-0 p-4 md:p-6 lg:p-8">

      <!-- TOP BAR -->
      <div class="flex flex-wrap justify-between items-center gap-4 mb-8">

        <button type="button" id="menuToggle" class="mobile-menu-btn" aria-label="Toggle navigation">
          ☰
        </button>

        <div>
          <h2 class="text-2xl font-bold text-gray-800">
            Dashboard
          </h2>

          <p class="text-gray-500 text-sm mb-0">
            Welcome back,
            <?= htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher') ?>!
          </p>
        </div>


        <div class="flex items-center gap-2 flex-wrap">

          <span class="text-gray-500 text-sm">
            <?= date("F d, Y") ?>
          </span>

          <button type="button" id="themeToggle"
            class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-gray-100">
            🌙 Dark Mode
          </button>

          <button type="button" id="openAddModal" class="btn btn-success">
            + Add Student
          </button>

        </div>


      </div>

      <!-- ALERT -->
      <div id="msg"></div>

      <!-- SEARCH -->
      <div class="mb-4 flex flex-col sm:flex-row gap-3 justify-between">

        <div class="relative w-full sm:max-w-md">

          <input type="text" id="studentSearch" placeholder="Search students by name..."
            class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm outline-none focus:border-green-500 focus:ring-2 focus:ring-green-100">

        </div>

      </div>

      <!-- STATISTICS -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">

        <div class="stat-card">
          <p class="text-gray-500 text-sm mb-2">Total Students</p>

          <h2 class="text-3xl font-bold text-gray-800">
            <?= $stats['total'] ?>
          </h2>

          <p class="text-gray-400 text-xs mt-2 mb-0">
            Registered students
          </p>
        </div>

        <div class="stat-card">
          <p class="text-gray-500 text-sm mb-2">Present Today</p>

          <h2 class="text-3xl font-bold text-green-600">
            <?= $stats['present'] ?>
          </h2>

          <p class="text-gray-400 text-xs mt-2 mb-0">
            Latest status today
          </p>
        </div>

        <div class="stat-card">
          <p class="text-gray-500 text-sm mb-2">Absent Today</p>

          <h2 class="text-3xl font-bold text-red-600">
            <?= $stats['absent'] ?>
          </h2>

          <p class="text-gray-400 text-xs mt-2 mb-0">
            Latest status today
          </p>
        </div>

        <div class="stat-card">
          <p class="text-gray-500 text-sm mb-2">Present Rate</p>

          <h2 class="text-3xl font-bold text-blue-600">
            <?= $rate ?>%
          </h2>

          <p class="text-gray-400 text-xs mt-2 mb-0">
            Based on students marked today
          </p>
        </div>

      </div>

      <!-- STUDENT MANAGEMENT -->
      <section id="students" class="box">

        <div class="p-4 border-b flex flex-wrap justify-between items-center gap-3">

          <div>
            <h5 class="font-bold text-gray-800 mb-1">
              Student Management
            </h5>

            <p class="text-gray-500 text-sm mb-0">
              Manage your students and attendance records.
            </p>
          </div>

          <span class="text-sm text-green-700 bg-green-50 px-3 py-2 rounded-lg">
            Student Records
          </span>

        </div>

        <!-- STUDENT TABLE -->
        <div class="table-responsive">

          <table class="table table-hover align-middle mb-0">

            <thead>
              <tr>
                <th>ID</th>
                <th>First Name</th>
                <th>Last Name</th>
                <th>Middle Name</th>
                <th>Course</th>
                <th>Year</th>
                <th>Guardian Email</th>
                <th>Present</th>
                <th>Absent</th>
                <th>Action</th>
              </tr>
            </thead>

            <tbody id="list">

              <tr>
                <td colspan="10" class="text-center py-4">
                  Loading student records...
                </td>
              </tr>

            </tbody>

          </table>

        </div>

        <!-- PAGINATION -->
        <div id="pagination"
          class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-100 px-4 py-4">

          <p id="pageInfo" class="text-sm text-gray-500">
            Showing students...
          </p>

          <div class="flex items-center gap-2">

            <button id="prevPage" type="button"
              class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 disabled:opacity-40">
              Previous
            </button>

            <button id="nextPage" type="button"
              class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 disabled:opacity-40">
              Next
            </button>

          </div>

        </div>

      </section>

      <p class="text-center text-gray-400 text-xs mt-5">
        Attendance Management System
      </p>

    </main>

  </div>

  <!-- EDIT STUDENT MODAL -->
  <div class="modal fade" id="editBox" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog">

      <div class="modal-content">

        <form id="editF">

          <div class="modal-header">
            <h5 class="modal-title">Edit Student</h5>

            <button type="button" class="btn-close" data-bs-dismiss="modal">
            </button>
          </div>

          <div class="modal-body">

            <input type="hidden" name="id" id="eid">

            <input type="text" name="first_name" id="efirst" class="form-control mb-2" placeholder="First Name"
              required>

            <input type="text" name="last_name" id="elast" class="form-control mb-2" placeholder="Last Name" required>

            <input type="text" name="middle_name" id="emid" class="form-control mb-2"
              placeholder="Middle Name (optional)">

            <div class="row g-2 mb-2">

              <div class="col-6">
                <select name="course" id="ecourse" class="form-select" required>
                  <option value="" disabled>Select Course</option>
                  <option value="BSIT">BSIT</option>
                  <option value="BSCS">BSCS</option>
                  <option value="BSCPE">BSCPE</option>
                </select>
              </div>

              <div class="col-6">
                <select name="year_level" id="eyear" class="form-select" required>
                  <option value="" disabled>Select Year</option>
                  <option value="1st Year">1st Year</option>
                  <option value="2nd Year">2nd Year</option>
                  <option value="3rd Year">3rd Year</option>
                  <option value="4th Year">4th Year</option>
                </select>
              </div>

            </div>

            <input type="text" name="section" id="esection" class="form-control mb-2"
              placeholder="Section (e.g. A, B, C)" required>

            <input type="email" name="guardian_email" id="eemail" class="form-control mb-2" placeholder="Guardian Email"
              required>

          </div>

          <div class="modal-footer">

            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
              Cancel
            </button>

            <button type="submit" class="btn btn-success">
              Save Changes
            </button>

          </div>

        </form>

      </div>

    </div>

  </div>

  <!-- ADD STUDENT MODAL -->
  <div class="modal fade" id="addBox" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog">

      <div class="modal-content">

        <form id="addF">

          <div class="modal-header">
            <h5 class="modal-title">Add New Student</h5>

            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
            </button>
          </div>

          <div class="modal-body">

            <div class="mb-3">
              <label class="form-label">First Name</label>
              <input type="text" name="first_name" class="form-control" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Last Name</label>
              <input type="text" name="last_name" class="form-control" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Middle Name</label>
              <input type="text" name="middle_name" class="form-control">
            </div>

            <div class="mb-3">
              <label class="form-label">Course</label>
              <input type="text" name="course" class="form-control" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Year Level</label>
              <input type="text" name="year_level" class="form-control" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Section</label>
              <input type="text" name="section" class="form-control">
            </div>

            <div class="mb-3">
              <label class="form-label">Guardian Email</label>
              <input type="email" name="guardian_email" class="form-control">
            </div>

          </div>

          <div class="modal-footer">

            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
              Cancel
            </button>

            <button type="submit" class="btn btn-success">
              Save Student
            </button>

          </div>

        </form>

      </div>

    </div>

  </div>

  <!-- JAVASCRIPT -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <script src="assets/js/script.js?v=20"></script>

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