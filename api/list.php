<?php
require_once __DIR__ . "/../includes/auth.php";
require_login(true);

require_once __DIR__ . "/../config/db.php";

$teacher_id = intval($_SESSION['teacher_id'] ?? 0);

if ($teacher_id <= 0) {
  http_response_code(401);
  echo '<tr><td colspan="10">Invalid teacher account.</td></tr>';
  exit;
}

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
    LEFT JOIN attendance a ON a.student_id = s.id
    WHERE s.teacher_id = ?
    GROUP BY
        s.id,
        s.first_name,
        s.last_name,
        s.middle_name,
        s.course,
        s.year_level,
        s.section,
        s.guardian_email
    ORDER BY s.id DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
  http_response_code(500);
  echo '<tr><td colspan="10">Unable to load student records.</td></tr>';
  exit;
}

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
  echo '<tr><td colspan="10" class="empty">
        No students found. Click "+ Add Student" to register one.
    </td></tr>';
  $stmt->close();
  exit;
}

while ($r = $result->fetch_assoc()) {
  $fullName = trim($r['first_name'] . ' ' . $r['last_name']);
  ?>

  <tr class="student-row">

    <td data-label="ID">
      <span class="student-id">#<?= (int) $r['id'] ?></span>
    </td>

    <td data-label="First Name">
      <?= htmlspecialchars($r['first_name']) ?>
    </td>

    <td data-label="Last Name">
      <?= htmlspecialchars($r['last_name']) ?>
    </td>

    <td data-label="Middle Name">
      <?= htmlspecialchars($r['middle_name'] ?? '') ?: '—' ?>
    </td>

    <td data-label="Course">
      <?= htmlspecialchars($r['course'] ?? '') ?>
    </td>

    <td data-label="Year">
      <?= htmlspecialchars($r['year_level'] ?? '') ?>
    </td>

    <td data-label="Guardian Email">
      <span class="student-email">
        <?= htmlspecialchars($r['guardian_email'] ?? '') ?: '—' ?>
      </span>
    </td>


    <td data-label="Present">
      <span class="attendance-badge present-badge">
        <?= (int) $r['present_count'] ?> Present
      </span>
    </td>

    <td data-label="Absent">
      <span class="attendance-badge absent-badge">
        <?= (int) $r['absent_count'] ?> Absent
      </span>
    </td>


    <td data-label="Actions">
      <div class="student-actions">

        <button class="rounded-lg bg-green-600 px-3 py-2 text-xs font-semibold text-white hover:bg-green-700 transition"
          onclick="mark(<?= (int) $r['id'] ?>, 'present')">
          Present
        </button>

        <button class="rounded-lg bg-red-500 px-3 py-2 text-xs font-semibold text-white hover:bg-red-600 transition"
          onclick="mark(<?= (int) $r['id'] ?>, 'absent')">
          Absent
        </button>

        <button
          class="rounded-lg bg-amber-100 px-3 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-200 transition"
          data-id="<?= (int) $r['id'] ?>" data-first="<?= htmlspecialchars($r['first_name'], ENT_QUOTES) ?>"
          data-last="<?= htmlspecialchars($r['last_name'], ENT_QUOTES) ?>"
          data-middle="<?= htmlspecialchars($r['middle_name'] ?? '', ENT_QUOTES) ?>"
          data-course="<?= htmlspecialchars($r['course'] ?? '', ENT_QUOTES) ?>"
          data-year="<?= htmlspecialchars($r['year_level'] ?? '', ENT_QUOTES) ?>"
          data-section="<?= htmlspecialchars($r['section'] ?? '', ENT_QUOTES) ?>"
          data-email="<?= htmlspecialchars($r['guardian_email'] ?? '', ENT_QUOTES) ?>" onclick="openEdit(this)">
          Edit
        </button>

        <button class="rounded-lg bg-gray-800 px-3 py-2 text-xs font-semibold text-white hover:bg-gray-900 transition"
          data-id="<?= (int) $r['id'] ?>" data-name="<?= htmlspecialchars($fullName, ENT_QUOTES) ?>" onclick="del(this)">
          Delete
        </button>

      </div>
    </td>

  </tr>

  <?php
}

$stmt->close();
?>