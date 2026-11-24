<?php
require_once __DIR__ . "/../includes/auth.php";
require_login();

require_once __DIR__ . "/../config/db.php";

$teacher_id = intval($_SESSION['teacher_id'] ?? 0);

$stmt = $conn->prepare("
    SELECT
        id,
        student_name,
        guardian_email,
        attendance_status,
        email_status,
        error_message,
        sent_at
    FROM email_logs
    WHERE teacher_id = ?
    ORDER BY sent_at DESC
");

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$logs = $stmt->get_result();
$logRows = $logs->fetch_all(MYSQLI_ASSOC);

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Email Notification History</title>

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

        .log-panel {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            overflow: hidden;
        }

        .log-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .log-table th {
            background: #f0fdf4;
            color: #166534;
            padding: 16px;
            text-align: left;
            white-space: nowrap;
            font-size: 12px;
            text-transform: uppercase;
        }

        .log-table td {
            padding: 16px;
            border-top: 1px solid #e5e7eb;
            vertical-align: middle;
        }

        .log-table tbody tr:hover {
            background: #f9fafb;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
        }

        .sent-badge {
            background: #dcfce7;
            color: #166534;
        }

        .failed-badge {
            background: #fee2e2;
            color: #991b1b;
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
            background: #16a34a;
            color: white;
            padding: 10px 16px;
            border-radius: 9px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .back-button:hover {
            background: #15803d;
            color: white;
        }

        .mobile-logs {
            display: none;
        }

        .mobile-log-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            overflow-wrap: anywhere;
        }

        .mobile-log-card p {
            margin: 0;
        }

        .mobile-log-card .log-detail {
            margin-top: 12px;
        }

        .detail-label {
            color: #64748b;
            font-size: 12px;
            margin-bottom: 4px !important;
        }

        .detail-value {
            color: #1f2937;
            font-size: 14px;
            font-weight: 500;
        }

        /* DARK MODE */

        body.dark-mode {
            background: #111827;
            color: #f9fafb;
        }

        body.dark-mode .log-panel,
        body.dark-mode .mobile-log-card {
            background: #1f2937;
            border-color: #374151;
            color: #f9fafb;
        }

        body.dark-mode h1,
        body.dark-mode .detail-value {
            color: #f9fafb;
        }

        body.dark-mode .subtitle,
        body.dark-mode .detail-label {
            color: #cbd5e1;
        }

        body.dark-mode .log-table th {
            background: #14532d;
            color: #dcfce7;
        }

        body.dark-mode .log-table td {
            border-color: #374151;
            color: #f9fafb;
        }

        body.dark-mode .log-table tbody tr:hover {
            background: #374151;
        }

        body.dark-mode .theme-toggle {
            background: #374151;
            color: white;
            border-color: #4b5563;
        }

        body.dark-mode .sent-badge {
            background: #14532d;
            color: #bbf7d0;
        }

        body.dark-mode .failed-badge {
            background: #7f1d1d;
            color: #fecaca;
        }

        body.dark-mode .error-text {
            color: #fca5a5;
        }

        /* TABLET AND MOBILE */

        @media (max-width: 991px) {
            .page-container {
                padding: 22px 16px;
            }

            .desktop-logs {
                display: none;
            }

            .mobile-logs {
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
        }
    </style>
</head>

<body>

    <main class="page-container">

        <!-- HEADER -->

        <div class="page-header flex flex-wrap justify-between items-center gap-4 mb-6">

            <div>
                <h1 class="page-title text-2xl font-bold mb-1">
                    Email Notification History
                </h1>

                <p class="subtitle text-gray-500 text-sm">
                    View guardian attendance email notifications.
                </p>
            </div>

            <div class="header-actions flex flex-wrap items-center gap-2">
                <button type="button" id="themeToggle" class="theme-toggle">
                    🌙 Dark Mode
                </button>

                <a href="../index.php" class="back-button">
                    ← Dashboard
                </a>
            </div>

        </div>

        <!-- SUMMARY -->

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5">

            <div class="log-panel p-4">
                <p class="text-sm text-gray-500">Total Notifications</p>
                <h2 class="text-2xl font-bold mt-1">
                    <?= count($logRows) ?>
                </h2>
            </div>

            <div class="log-panel p-4">
                <p class="text-sm text-gray-500">Successfully Sent</p>
                <h2 class="text-2xl font-bold text-green-600 mt-1">
                    <?php
                    $sentCount = 0;
                    foreach ($logRows as $log) {
                        if ($log['email_status'] === 'Sent') {
                            $sentCount++;
                        }
                    }
                    echo $sentCount;
                    ?>
                </h2>
            </div>

            <div class="log-panel p-4">
                <p class="text-sm text-gray-500">Failed Notifications</p>
                <h2 class="text-2xl font-bold text-red-600 mt-1">
                    <?= count($logRows) - $sentCount ?>
                </h2>
            </div>

        </div>

        <!-- DESKTOP TABLE -->

        <div class="log-panel desktop-logs">

            <div class="p-4 border-b border-gray-200">
                <h2 class="font-bold text-lg">Notification Records</h2>
                <p class="subtitle text-gray-500 text-sm">
                    Complete history of guardian email notifications.
                </p>
            </div>

            <div class="overflow-x-auto">

                <table class="log-table">

                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Guardian Email</th>
                            <th>Attendance</th>
                            <th>Email Status</th>
                            <th>Date & Time</th>
                            <th>Error Details</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($logRows) > 0): ?>

                            <?php foreach ($logRows as $row): ?>

                                <tr>
                                    <td class="font-semibold">
                                        <?= htmlspecialchars($row['student_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['guardian_email']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(ucfirst($row['attendance_status'])) ?>
                                    </td>

                                    <td>
                                        <?php if ($row['email_status'] === 'Sent'): ?>
                                            <span class="status-badge sent-badge">Sent</span>
                                        <?php else: ?>
                                            <span class="status-badge failed-badge">Failed</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="whitespace-nowrap">
                                        <?= htmlspecialchars($row['sent_at']) ?>
                                    </td>

                                    <td class="error-text">
                                        <?= htmlspecialchars($row['error_message'] ?? '') ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="text-center py-10 text-gray-500">
                                    No email notifications found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>
        </div>

        <!-- MOBILE AND TABLET CARDS -->

        <div class="mobile-logs">

            <?php if (count($logRows) > 0): ?>

                <?php foreach ($logRows as $row): ?>

                    <div class="mobile-log-card">

                        <div class="flex justify-between items-start gap-3">

                            <div>
                                <p class="detail-label">Student</p>
                                <p class="detail-value font-bold">
                                    <?= htmlspecialchars($row['student_name']) ?>
                                </p>
                            </div>

                            <div>
                                <?php if ($row['email_status'] === 'Sent'): ?>
                                    <span class="status-badge sent-badge">Sent</span>
                                <?php else: ?>
                                    <span class="status-badge failed-badge">Failed</span>
                                <?php endif; ?>
                            </div>

                        </div>

                        <div class="log-detail">
                            <p class="detail-label">Guardian Email</p>
                            <p class="detail-value">
                                <?= htmlspecialchars($row['guardian_email']) ?>
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-3 log-detail">

                            <div>
                                <p class="detail-label">Attendance</p>
                                <p class="detail-value">
                                    <?= htmlspecialchars(ucfirst($row['attendance_status'])) ?>
                                </p>
                            </div>

                            <div>
                                <p class="detail-label">Date & Time</p>
                                <p class="detail-value">
                                    <?= htmlspecialchars($row['sent_at']) ?>
                                </p>
                            </div>

                        </div>

                        <?php if (!empty($row['error_message'])): ?>
                            <div class="log-detail">
                                <p class="detail-label">Error Details</p>
                                <p class="detail-value error-text">
                                    <?= htmlspecialchars($row['error_message']) ?>
                                </p>
                            </div>
                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="mobile-log-card text-center text-gray-500 py-8">
                    No email notifications found.
                </div>

            <?php endif; ?>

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