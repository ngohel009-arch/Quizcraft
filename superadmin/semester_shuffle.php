<?php
/**
 * QuizCraft - Super Admin: Teacher Semester Shuffle & Semester-Wise Coordinator Management
 */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$adminId = (int)(current_user()['id'] ?? 0);

/**
 * Resolves the active classes.id for a semester (e.g. "Sem 1" .. "Sem 6").
 */
function qc_find_class_for_semester(mysqli $conn, array $sem): ?array
{
    $label = qc_semester_class_label($conn, $sem);
    $row = db_one($conn, 'SELECT id, label FROM classes WHERE label = ? AND status = "active" LIMIT 1', 's', [$label]);
    if ($row) return $row;
    $num = (int)($sem['number'] ?? 0);
    if ($num > 0) {
        return db_one($conn, 'SELECT id, label FROM classes WHERE (label = ? OR name = ?) AND status = "active" LIMIT 1', 'ss', ["Sem $num", "Sem $num"]);
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'auto_shuffle_students') {
        $toSessionId = (int)($_POST['student_auto_session_id'] ?? 0);
        $gradSem6 = !empty($_POST['graduate_sem6']);
        $reason = mb_substr(trim($_POST['student_auto_reason'] ?? ''), 0, 200);
        try {
            $res = qc_auto_shuffle_students_to_next_semester(
                $conn,
                $adminId,
                $toSessionId > 0 ? $toSessionId : null,
                $gradSem6,
                $reason ?: 'Admin triggered Student Semester Auto-Shuffle'
            );
            set_flash('success', "Student Semester Shuffle complete: {$res['promoted']} student(s) promoted (+1 semester), {$res['graduated']} graduated, {$res['skipped']} skipped (detained/already graduated).");
        } catch (Throwable $e) {
            set_flash('danger', 'Unable to auto-shuffle students: ' . $e->getMessage());
        }
        redirect(base_url('superadmin/semester_shuffle.php'));
    }

    if ($action === 'transfer_students') {
        $studentIds = (array)($_POST['student_ids'] ?? []);
        $toSessionId = (int)($_POST['student_to_session_id'] ?? 0);
        $toSemesterId = (int)($_POST['student_to_semester_id'] ?? 0);
        $reason = mb_substr(trim($_POST['student_reason'] ?? ''), 0, 200);
        try {
            $moved = qc_transfer_students_semester($conn, $studentIds, $toSessionId, $toSemesterId, $adminId, $reason ?: 'Manual Semester Shuffle');
            set_flash('success', "Transferred $moved student(s) to the selected semester.");
        } catch (Throwable $e) {
            set_flash('danger', $e->getMessage());
        }
        redirect(base_url('superadmin/semester_shuffle.php'));
    }

    if ($action === 'shuffle_teachers') {
        $teacherIds = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['teacher_ids'] ?? [])), static fn($v) => $v > 0)));
        $toSessionId = (int)($_POST['to_session_id'] ?? 0);
        $toSemesterId = (int)($_POST['to_semester_id'] ?? 0);
        $makeCoordinator = !empty($_POST['make_coordinator']);
        $reason = mb_substr(trim($_POST['reason'] ?? ''), 0, 200);

        if (!$teacherIds || $toSessionId <= 0 || $toSemesterId <= 0) {
            set_flash('danger', 'Select at least one teacher, a destination session, and a destination semester.');
            redirect(base_url('superadmin/semester_shuffle.php'));
        }

        $destSem = qc_get_semester($conn, $toSemesterId);
        $destSess = db_one($conn, 'SELECT * FROM academic_sessions WHERE id = ?', 'i', [$toSessionId]);
        if (!$destSem || !$destSess) {
            set_flash('danger', 'Invalid destination academic session or semester.');
            redirect(base_url('superadmin/semester_shuffle.php'));
        }

        $classLabel = qc_semester_class_label($conn, $destSem);
        $classRow = qc_find_class_for_semester($conn, $destSem);
        $updated = 0;

        $conn->begin_transaction();
        try {
            foreach ($teacherIds as $tid) {
                $t = db_one($conn, 'SELECT id, name, college_id, department_id, semester_id, session_id, class FROM users WHERE id = ? AND role_id = 2 AND account_status = "approved" FOR UPDATE', 'i', [$tid]);
                if (!$t) continue;

                $fromSemId = (int)($t['semester_id'] ?? 0);
                $fromSessId = (int)($t['session_id'] ?? 0);

                if ($fromSemId !== $toSemesterId || $fromSessId !== $toSessionId || (string)$t['class'] !== $classLabel) {
                    db_exec($conn, 'UPDATE users SET semester_id = ?, session_id = ?, class = ? WHERE id = ?', 'iisi', [$toSemesterId, $toSessionId, $classLabel, $tid]);
                    $updated++;
                }

                if ($makeCoordinator && $classRow && !empty($t['college_id']) && !empty($t['department_id'])) {
                    // Remove any previous coordinator mapping for this teacher in the same department if reassigning, or keep clean 1-to-1 per class
                    db_exec(
                        $conn,
                        'INSERT INTO class_teachers (college_id, department_id, class_id, teacher_id) VALUES (?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id)',
                        'iiii',
                        [(int)$t['college_id'], (int)$t['department_id'], (int)$classRow['id'], $tid]
                    );
                }

                $note = $reason !== '' ? $reason : "Assigned to {$destSem['name']} ({$destSess['name']})";
                audit_log($conn, 'TEACHER_SEMESTER_SHUFFLE', $adminId, 'user', $tid, $note);
                notify_user($conn, $tid, 'Semester Coordinator Updated', "You have been assigned to {$destSem['name']} ({$destSess['name']}).", base_url('teacher/index.php'), 'info');
            }
            $conn->commit();
            set_flash('success', "Updated semester assignment for $updated teacher(s) to {$destSem['name']}.");
        } catch (Throwable $e) {
            $conn->rollback();
            set_flash('danger', 'Unable to shuffle teacher semester: ' . $e->getMessage());
        }
        redirect(base_url('superadmin/semester_shuffle.php'));
    }

    if ($action === 'swap_coordinators') {
        $teacherAId = (int)($_POST['teacher_a_id'] ?? 0);
        $teacherBId = (int)($_POST['teacher_b_id'] ?? 0);
        $reason = mb_substr(trim($_POST['swap_reason'] ?? ''), 0, 200);

        if ($teacherAId <= 0 || $teacherBId <= 0 || $teacherAId === $teacherBId) {
            set_flash('danger', 'Select two different teachers to swap their semester assignments.');
            redirect(base_url('superadmin/semester_shuffle.php'));
        }

        $conn->begin_transaction();
        try {
            $a = db_one($conn, 'SELECT id, name, college_id, department_id, semester_id, session_id, class FROM users WHERE id = ? AND role_id = 2 AND account_status = "approved" FOR UPDATE', 'i', [$teacherAId]);
            $b = db_one($conn, 'SELECT id, name, college_id, department_id, semester_id, session_id, class FROM users WHERE id = ? AND role_id = 2 AND account_status = "approved" FOR UPDATE', 'i', [$teacherBId]);
            if (!$a || !$b) {
                throw new InvalidArgumentException('Both selected users must be approved teachers.');
            }
            if ((int)$a['college_id'] !== (int)$b['college_id'] || (int)$a['department_id'] !== (int)$b['department_id']) {
                throw new InvalidArgumentException('Both teachers must belong to the same college and department to swap coordinator semesters.');
            }

            // Swap users.semester_id, session_id, class
            db_exec($conn, 'UPDATE users SET semester_id = ?, session_id = ?, class = ? WHERE id = ?', 'iisi', [
                $b['semester_id'] ? (int)$b['semester_id'] : null,
                $b['session_id'] ? (int)$b['session_id'] : null,
                $b['class'],
                $teacherAId
            ]);
            db_exec($conn, 'UPDATE users SET semester_id = ?, session_id = ?, class = ? WHERE id = ?', 'iisi', [
                $a['semester_id'] ? (int)$a['semester_id'] : null,
                $a['session_id'] ? (int)$a['session_id'] : null,
                $a['class'],
                $teacherBId
            ]);

            // Swap class_teachers coordinator mappings in this department
            $ctA = db_all($conn, 'SELECT id, class_id FROM class_teachers WHERE college_id = ? AND department_id = ? AND teacher_id = ?', 'iii', [(int)$a['college_id'], (int)$a['department_id'], $teacherAId]);
            $ctB = db_all($conn, 'SELECT id, class_id FROM class_teachers WHERE college_id = ? AND department_id = ? AND teacher_id = ?', 'iii', [(int)$b['college_id'], (int)$b['department_id'], $teacherBId]);
            foreach ($ctA as $row) {
                db_exec($conn, 'UPDATE class_teachers SET teacher_id = ? WHERE id = ?', 'ii', [$teacherBId, (int)$row['id']]);
            }
            foreach ($ctB as $row) {
                db_exec($conn, 'UPDATE class_teachers SET teacher_id = ? WHERE id = ?', 'ii', [$teacherAId, (int)$row['id']]);
            }

            $detail = $reason !== '' ? $reason : "Swapped {$a['name']} ({$a['class']}) <-> {$b['name']} ({$b['class']})";
            audit_log($conn, 'TEACHER_SEMESTER_SWAP', $adminId, 'user', $teacherAId, $detail);
            notify_user($conn, $teacherAId, 'Semester Coordinator Swapped', "Your semester coordinator role has been swapped with {$b['name']} (now {$b['class']}).", base_url('teacher/index.php'), 'info');
            notify_user($conn, $teacherBId, 'Semester Coordinator Swapped', "Your semester coordinator role has been swapped with {$a['name']} (now {$a['class']}).", base_url('teacher/index.php'), 'info');

            $conn->commit();
            set_flash('success', "Swapped semester assignments between {$a['name']} and {$b['name']}.");
        } catch (Throwable $e) {
            $conn->rollback();
            set_flash('danger', $e->getMessage());
        }
        redirect(base_url('superadmin/semester_shuffle.php'));
    }
}

$filterSem = (int)($_GET['semester_id'] ?? 0);
$filterDept = (int)($_GET['department_id'] ?? 0);
$search = trim($_GET['q'] ?? '');

$sessions = qc_get_all_sessions($conn);
$semesters = qc_get_all_semesters($conn);
$departments = db_all($conn, 'SELECT id, name FROM departments WHERE status = "active" ORDER BY name');
qc_sync_student_semester_links($conn);
$studentsForShuffle = db_all(
    $conn,
    "SELECT u.id, u.name, u.email, u.class, u.semester_id, u.session_id, u.progression_status,
            s.name AS semester_name, s.number AS semester_number, a.name AS session_name,
            d.name AS department_name, p.enrollment_number
     FROM users u
     LEFT JOIN semesters s ON s.id = u.semester_id
     LEFT JOIN academic_sessions a ON a.id = u.session_id
     LEFT JOIN departments d ON d.id = u.department_id
     LEFT JOIN user_profiles p ON p.user_id = u.id
     WHERE u.role_id = 3 AND u.account_status = 'approved'
     ORDER BY COALESCE(s.number, 99) ASC, u.name ASC"
);

$where = ['u.role_id = 2', 'u.account_status = "approved"'];
$params = [];
$types = '';
if ($filterSem > 0) { $where[] = 'u.semester_id = ?'; $params[] = $filterSem; $types .= 'i'; }
if ($filterDept > 0) { $where[] = 'u.department_id = ?'; $params[] = $filterDept; $types .= 'i'; }
if ($search !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $types .= 'ss';
}
$whereSql = implode(' AND ', $where);

$teachers = db_all(
    $conn,
    "SELECT u.id, u.name, u.email, u.class, u.semester_id, u.session_id,
            s.name AS semester_name, a.name AS session_name,
            d.name AS department_name, co.name AS college_name,
            (SELECT GROUP_CONCAT(c.label ORDER BY c.sort_order SEPARATOR ', ')
             FROM class_teachers ct
             JOIN classes c ON c.id = ct.class_id
             WHERE ct.teacher_id = u.id) AS coordinating_classes,
            (SELECT COUNT(*) FROM teacher_subject_assignments tsa WHERE tsa.teacher_id = u.id AND tsa.status = 'active') AS subject_count
     FROM users u
     LEFT JOIN semesters s ON s.id = u.semester_id
     LEFT JOIN academic_sessions a ON a.id = u.session_id
     LEFT JOIN departments d ON d.id = u.department_id
     LEFT JOIN colleges co ON co.id = u.college_id
     WHERE $whereSql
     ORDER BY d.name ASC, s.number ASC, u.name ASC",
    $types,
    $params
);

$coordinators = db_all(
    $conn,
    "SELECT ct.*, co.name AS college_name, d.name AS department_name, c.label AS class_label, u.name AS teacher_name, u.email AS teacher_email
     FROM class_teachers ct
     JOIN colleges co ON co.id = ct.college_id
     JOIN departments d ON d.id = ct.department_id
     JOIN classes c ON c.id = ct.class_id
     JOIN users u ON u.id = ct.teacher_id
     ORDER BY d.name ASC, c.sort_order ASC, c.label ASC"
);

$history = db_all(
    $conn,
    "SELECT al.*, adm.name AS admin_name, tu.name AS target_name
     FROM audit_logs al
     LEFT JOIN users adm ON adm.id = al.user_id
     LEFT JOIN users tu ON tu.id = al.entity_id
     WHERE al.action IN ('TEACHER_SEMESTER_SHUFFLE', 'TEACHER_SEMESTER_SWAP')
     ORDER BY al.created_at DESC, al.id DESC
     LIMIT 50"
);

$page_title = 'Teacher Semester Shuffle';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <main class="qc-admin-main">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h3 class="mb-0"><i class="bi bi-arrow-left-right text-amber me-2"></i>Semester Shuffle (Students &amp; Teachers)</h3>
          <p class="text-muted small mb-0">Easily advance all students to their next semester (+1) OR reassign/swap teacher semester coordinators — all past marks and certificates stay safe.</p>
        </div>
      </div>

      <!-- Clear Plain-English Explanation Banner -->
      <div class="qc-card p-3 mb-4 border-info border-opacity-25">
        <div class="row g-3 align-items-center">
          <div class="col-md-4">
            <div class="small fw-bold text-info"><i class="bi bi-1-circle-fill me-1"></i> Auto-Advance Students (+1 Sem)</div>
            <div class="small text-muted">Automatically moves Sem 1 &rarr; 2 &rarr; 3 &rarr; 4 &rarr; 5 &rarr; 6 (and optionally graduates Sem 6) across the whole site.</div>
          </div>
          <div class="col-md-4">
            <div class="small fw-bold text-amber"><i class="bi bi-2-circle-fill me-1"></i> Manual Student Transfer</div>
            <div class="small text-muted">Pick specific students below to move them to any semester/session (for lateral entry, correction, or re-promotion).</div>
          </div>
          <div class="col-md-4">
            <div class="small fw-bold text-success"><i class="bi bi-3-circle-fill me-1"></i> Teacher Coordinator Shuffle</div>
            <div class="small text-muted">Swap or reassign teachers as Semester Coordinators so student approvals &amp; class management route to them.</div>
          </div>
        </div>
      </div>

      <?php if ($flash = get_flash()): ?>
        <div class="alert alert-<?= e($flash['type']) ?> border-0 shadow-sm mb-4"><?= e($flash['message']) ?></div>
      <?php endif; ?>

      <!-- SECTION A: STUDENT AUTO-SHUFFLE & BULK TRANSFER -->
      <div class="qc-card mb-4 border-warning border-opacity-25">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div>
            <h5 class="mb-0"><i class="bi bi-mortarboard-fill text-amber me-2"></i>1-Click Student Semester Auto-Shuffle (+1 Semester)</h5>
            <small class="text-muted">Moves every eligible approved student to the next semester automatically and updates their active class across the entire website.</small>
          </div>
          <span class="badge bg-primary-subtle text-primary"><?= count($studentsForShuffle) ?> Active Students</span>
        </div>
        <form method="post" class="row g-3 align-items-end" onsubmit="return confirm('Advance all eligible active students by +1 semester (e.g. Sem 1 -> Sem 2)? Detained or graduated students are skipped.');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="auto_shuffle_students">
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Target Academic Session *</label>
            <select name="student_auto_session_id" class="form-select">
              <?php foreach ($sessions as $sess): ?><option value="<?= (int)$sess['id'] ?>" <?= (int)$sess['is_current'] === 1 ? 'selected' : '' ?>><?= e($sess['name']) ?> (<?= e($sess['academic_year']) ?>)</option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Reason / Term Label</label>
            <input name="student_auto_reason" class="form-control" placeholder="e.g. Odd to Even Semester Transition 2026-27">
          </div>
          <div class="col-md-4">
            <button type="submit" class="btn qc-btn w-100"><i class="bi bi-fast-forward-fill me-1"></i> Auto-Shuffle All Students (+1 Sem)</button>
          </div>
          <div class="col-12">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="graduate_sem6" id="gradSem6Chk" value="1" checked>
              <label class="form-check-label small" for="gradSem6Chk">Mark Semester 6 students as <strong>Graduation Completed</strong> (leave unchecked to keep Sem 6 students as-is)</label>
            </div>
          </div>
        </form>
      </div>

      <!-- Manual Bulk Student Transfer -->
      <form method="post" class="qc-card mb-4 p-0">
        <?= csrf_field() ?><input type="hidden" name="action" value="transfer_students">
        <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h5 class="mb-0"><i class="bi bi-people text-info me-2"></i>Manual Student Semester Transfer (<?= count($studentsForShuffle) ?>)</h5>
            <small class="text-muted">Check specific students and transfer them to any destination session &amp; semester.</small>
          </div>
          <span class="small text-muted" id="stuSelectedLabel">0 students selected</span>
        </div>
        <div class="p-3 border-bottom bg-surface-2">
          <div class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
              <label class="form-label small mb-1">Destination Session *</label>
              <select name="student_to_session_id" class="form-select form-select-sm" required>
                <?php foreach ($sessions as $sess): ?><option value="<?= (int)$sess['id'] ?>" <?= (int)$sess['is_current'] === 1 ? 'selected' : '' ?>><?= e($sess['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label small mb-1">Destination Semester *</label>
              <select name="student_to_semester_id" class="form-select form-select-sm" required>
                <option value="">-- Select Semester --</option>
                <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label small mb-1">Transfer Reason (Optional)</label>
              <input name="student_reason" class="form-control form-control-sm" placeholder="e.g. Promoted to next semester">
            </div>
            <div class="col-12 col-md-2">
              <button type="submit" class="btn btn-info btn-sm text-dark fw-semibold w-100"><i class="bi bi-arrow-right-circle me-1"></i> Transfer</button>
            </div>
          </div>
        </div>
        <!-- Desktop / Tablet Table -->
        <div class="table-responsive d-none d-md-block" style="max-height:340px;overflow-y:auto">
          <table class="qc-table mb-0">
            <thead>
              <tr>
                <th><input type="checkbox" id="selectAllStudents"></th>
                <th>Student</th>
                <th>Enrollment</th>
                <th>Department</th>
                <th>Current Session</th>
                <th>Current Semester</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$studentsForShuffle): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No approved students found.</td></tr>
              <?php endif; ?>
              <?php foreach ($studentsForShuffle as $stu): ?>
                <tr>
                  <td><input type="checkbox" class="student-chk" name="student_ids[]" value="<?= (int)$stu['id'] ?>"></td>
                  <td><strong><?= e($stu['name']) ?></strong><div class="small text-muted"><?= e($stu['email']) ?></div></td>
                  <td><span class="font-monospace small text-muted"><?= e($stu['enrollment_number'] ?: '—') ?></span></td>
                  <td class="small"><?= e($stu['department_name'] ?: '—') ?></td>
                  <td class="small text-muted"><?= e($stu['session_name'] ?: 'Current') ?></td>
                  <td>
                    <span class="badge bg-info-subtle text-info"><?= e($stu['semester_name'] ?: ($stu['class'] ?: 'Unassigned')) ?></span>
                    <?= qc_progression_badge($stu['progression_status'] ?? 'active') ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <!-- Mobile Student Cards (below md) -->
        <div class="d-md-none p-3" style="max-height:420px;overflow-y:auto;-webkit-overflow-scrolling:touch;">
          <?php if (!$studentsForShuffle): ?>
            <div class="text-center text-muted py-3 small">No approved students found.</div>
          <?php else: ?>
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" id="selectAllStudentsMobile">
              <label class="form-check-label small fw-semibold" for="selectAllStudentsMobile">Select all students</label>
            </div>
            <div class="d-flex flex-column gap-2">
              <?php foreach ($studentsForShuffle as $stu): ?>
                <label class="qc-mobile-quiz-card border rounded-3 p-3 bg-surface-2 d-flex align-items-start gap-2 mb-0" style="cursor:pointer;">
                  <input type="checkbox" class="form-check-input mt-1 flex-shrink-0 student-chk-mobile" data-stu-id="<?= (int)$stu['id'] ?>">
                  <div class="min-w-0 flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                      <strong class="small" style="color:var(--qc-text-heading);line-height:1.3;"><?= e($stu['name']) ?></strong>
                      <span class="badge bg-info-subtle text-info flex-shrink-0"><?= e($stu['semester_name'] ?: ($stu['class'] ?: 'Unassigned')) ?></span>
                    </div>
                    <div class="small text-muted text-break mt-1"><?= e($stu['email']) ?></div>
                    <div class="d-flex flex-wrap align-items-center gap-2 small text-muted mt-2">
                      <span class="font-monospace"><?= e($stu['enrollment_number'] ?: 'No enrollment') ?></span>
                      <span>&middot; <?= e($stu['department_name'] ?: '—') ?></span>
                      <span>&middot; <?= e($stu['session_name'] ?: 'Current') ?></span>
                      <?= qc_progression_badge($stu['progression_status'] ?? 'active') ?>
                    </div>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </form>

      <!-- Filter Teachers -->
      <div class="qc-card mb-4">
        <form method="get" class="row g-2 align-items-end">
          <div class="col-md-4"><label class="form-label small mb-1">Search Teacher</label><input name="q" class="form-control" value="<?= e($search) ?>" placeholder="Teacher name or email"></div>
          <div class="col-md-3"><label class="form-label small mb-1">Current Semester</label>
            <select name="semester_id" class="form-select">
              <option value="0">All Semesters</option>
              <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $filterSem === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3"><label class="form-label small mb-1">Department</label>
            <select name="department_id" class="form-select">
              <option value="0">All Departments</option>
              <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $filterDept === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2"><button class="btn qc-btn w-100"><i class="bi bi-funnel me-1"></i> Filter</button></div>
        </form>
      </div>

      <!-- Quick Swap Two Teachers -->
      <div class="qc-card mb-4">
        <h5 class="mb-3"><i class="bi bi-shuffle text-info me-2"></i>Quick Swap Two Semester Coordinators</h5>
        <form method="post" class="row g-3 align-items-end">
          <?= csrf_field() ?><input type="hidden" name="action" value="swap_coordinators">
          <div class="col-md-3">
            <label class="form-label small">Teacher A *</label>
            <select name="teacher_a_id" class="form-select" required>
              <option value="">-- Select Teacher A --</option>
              <?php foreach ($teachers as $t): ?>
                <option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?> (<?= e($t['department_name'] ?: 'N/A') ?> · <?= e($t['class'] ?: 'Unassigned') ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small">Teacher B (Same Dept) *</label>
            <select name="teacher_b_id" class="form-select" required>
              <option value="">-- Select Teacher B --</option>
              <?php foreach ($teachers as $t): ?>
                <option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?> (<?= e($t['department_name'] ?: 'N/A') ?> · <?= e($t['class'] ?: 'Unassigned') ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small">Swap Note (Optional)</label>
            <input name="swap_reason" class="form-control" placeholder="e.g., Sem 3 & Sem 5 coordinator rotation">
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-outline-info w-100"><i class="bi bi-arrow-left-right me-1"></i> Swap</button>
          </div>
        </form>
      </div>

      <!-- Bulk / Single Teacher Reassign Form -->
      <form method="post" id="shuffleForm">
        <?= csrf_field() ?><input type="hidden" name="action" value="shuffle_teachers">
        <div class="qc-card mb-4">
          <h5 class="mb-3"><i class="bi bi-person-badge text-amber me-2"></i>Assign / Shuffle Selected Teacher(s) to Semester</h5>
          <div class="row g-3 align-items-end">
            <div class="col-md-3">
              <label class="form-label small">Academic Session *</label>
              <select name="to_session_id" id="destSession" class="form-select" required>
                <?php foreach ($sessions as $sess): ?><option value="<?= (int)$sess['id'] ?>" <?= (int)$sess['is_current'] === 1 ? 'selected' : '' ?>><?= e($sess['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small">Target Semester *</label>
              <select name="to_semester_id" id="destSemester" class="form-select" required>
                <option value="">-- Select Semester --</option>
                <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small">Reason / Note (Optional)</label>
              <input name="reason" class="form-control" placeholder="e.g., Assigned as Sem 5 Coordinator">
            </div>
            <div class="col-md-2">
              <button type="button" class="btn qc-btn w-100" onclick="openConfirmShuffle()"><i class="bi bi-check2-circle me-1"></i> Assign</button>
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="make_coordinator" id="makeCoordinator" value="1" checked>
                <label class="form-check-label small" for="makeCoordinator">
                  Also set selected teacher as the official <strong>Semester / Class Coordinator</strong> for their department (routes student approvals to them)
                </label>
              </div>
            </div>
          </div>
        </div>

        <div class="qc-card mb-4 p-0">
          <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">Approved Teachers (<?= count($teachers) ?>)</h5>
            <span class="small text-muted" id="selectedCountLabel">0 selected</span>
          </div>
          <!-- Desktop / Tablet Table -->
          <div class="table-responsive d-none d-md-block">
            <table class="qc-table">
              <thead>
                <tr>
                  <th><input type="checkbox" id="selectAllTeachers"></th>
                  <th>Teacher</th>
                  <th>Department</th>
                  <th>Assigned Semester</th>
                  <th>Coordinating Class</th>
                  <th>Active Subjects</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$teachers): ?>
                  <tr><td colspan="6" class="text-center text-muted py-4">No approved teachers matched your filter.</td></tr>
                <?php endif; ?>
                <?php foreach ($teachers as $t): ?>
                  <tr>
                    <td><input type="checkbox" class="teacher-chk" name="teacher_ids[]" value="<?= (int)$t['id'] ?>"></td>
                    <td><strong><?= e($t['name']) ?></strong><div class="small text-muted"><?= e($t['email']) ?></div></td>
                    <td><?= e($t['department_name'] ?: '—') ?></td>
                    <td>
                      <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25"><?= e($t['semester_name'] ?: ($t['class'] ?: 'Unassigned')) ?></span>
                      <?php if ($t['session_name']): ?><div class="small text-muted"><?= e($t['session_name']) ?></div><?php endif; ?>
                    </td>
                    <td>
                      <?php if (!empty($t['coordinating_classes'])): ?>
                        <span class="badge bg-success-subtle text-success border border-success border-opacity-25"><i class="bi bi-person-check me-1"></i><?= e($t['coordinating_classes']) ?></span>
                      <?php else: ?>
                        <span class="small text-muted">Not coordinator</span>
                      <?php endif; ?>
                    </td>
                    <td><span class="badge bg-secondary-subtle text-secondary"><?= (int)$t['subject_count'] ?> subject(s)</span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <!-- Mobile Teacher Cards (below md) -->
          <div class="d-md-none p-3">
            <?php if (!$teachers): ?>
              <div class="text-center text-muted py-3 small">No approved teachers matched your filter.</div>
            <?php else: ?>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="selectAllTeachersMobile">
                <label class="form-check-label small fw-semibold" for="selectAllTeachersMobile">Select all teachers</label>
              </div>
              <div class="d-flex flex-column gap-2">
                <?php foreach ($teachers as $t): ?>
                  <label class="qc-mobile-quiz-card border rounded-3 p-3 bg-surface-2 d-flex align-items-start gap-2 mb-0" style="cursor:pointer;">
                    <input type="checkbox" class="form-check-input mt-1 flex-shrink-0 teacher-chk-mobile" data-teacher-id="<?= (int)$t['id'] ?>">
                    <div class="min-w-0 flex-grow-1">
                      <div class="d-flex justify-content-between align-items-start gap-2">
                        <strong class="small" style="color:var(--qc-text-heading);line-height:1.3;"><?= e($t['name']) ?></strong>
                        <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 flex-shrink-0"><?= e($t['semester_name'] ?: ($t['class'] ?: 'Unassigned')) ?></span>
                      </div>
                      <div class="small text-muted text-break mt-1"><?= e($t['email']) ?></div>
                      <div class="d-flex flex-wrap gap-1 mt-2">
                        <span class="badge bg-surface border text-muted"><?= e($t['department_name'] ?: '—') ?></span>
                        <?php if (!empty($t['coordinating_classes'])): ?>
                          <span class="badge bg-success-subtle text-success border border-success border-opacity-25"><i class="bi bi-person-check me-1"></i><?= e($t['coordinating_classes']) ?></span>
                        <?php endif; ?>
                        <span class="badge bg-secondary-subtle text-secondary"><?= (int)$t['subject_count'] ?> subject(s)</span>
                      </div>
                      <?php if ($t['session_name']): ?><div class="small text-muted mt-1"><?= e($t['session_name']) ?></div><?php endif; ?>
                    </div>
                  </label>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </form>

      <!-- Current Semester-Wise Coordinator Matrix -->
      <div class="qc-card mb-4 p-0">
        <div class="p-3 border-bottom"><h5 class="mb-0">Current Semester-Wise Coordinators</h5></div>
        <div class="table-responsive d-none d-md-block">
          <table class="qc-table">
            <thead><tr><th>Department</th><th>Semester / Class</th><th>Coordinator</th></tr></thead>
            <tbody>
              <?php if (!$coordinators): ?>
                <tr><td colspan="3" class="text-center text-muted py-4">No semester coordinators assigned yet.</td></tr>
              <?php endif; ?>
              <?php foreach ($coordinators as $c): ?>
                <tr>
                  <td><?= e($c['department_name']) ?> <span class="small text-muted">(<?= e($c['college_name']) ?>)</span></td>
                  <td><span class="badge bg-info-subtle text-info border border-info border-opacity-25"><?= e($c['class_label']) ?></span></td>
                  <td><strong><?= e($c['teacher_name']) ?></strong> <span class="small text-muted">(<?= e($c['teacher_email']) ?>)</span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="d-md-none p-3">
          <?php if (!$coordinators): ?>
            <div class="text-center text-muted py-3 small">No semester coordinators assigned yet.</div>
          <?php else: ?>
            <div class="d-flex flex-column gap-2">
              <?php foreach ($coordinators as $c): ?>
                <div class="border rounded-3 p-3 bg-surface-2">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <strong class="small" style="color:var(--qc-text-heading);"><?= e($c['teacher_name']) ?></strong>
                    <span class="badge bg-info-subtle text-info border border-info border-opacity-25 flex-shrink-0"><?= e($c['class_label']) ?></span>
                  </div>
                  <div class="small text-muted text-break"><?= e($c['teacher_email']) ?></div>
                  <div class="small text-muted mt-1"><?= e($c['department_name']) ?> (<?= e($c['college_name']) ?>)</div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Recent Shuffle History -->
      <div class="qc-card p-0">
        <div class="p-3 border-bottom"><h5 class="mb-0">Recent Coordinator Shuffle Log</h5></div>
        <div class="table-responsive d-none d-md-block">
          <table class="qc-table">
            <thead><tr><th>Teacher</th><th>Details</th><th>By Admin</th><th>Date</th></tr></thead>
            <tbody>
              <?php if (!$history): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No coordinator shuffles recorded yet.</td></tr>
              <?php endif; ?>
              <?php foreach ($history as $h): ?>
                <tr>
                  <td><strong><?= e($h['target_name'] ?: 'Teacher #' . (int)$h['entity_id']) ?></strong></td>
                  <td class="small"><?= e($h['details'] ?: $h['action']) ?></td>
                  <td class="small"><?= e($h['admin_name'] ?: 'System') ?></td>
                  <td class="small text-muted"><?= e($h['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="d-md-none p-3">
          <?php if (!$history): ?>
            <div class="text-center text-muted py-3 small">No coordinator shuffles recorded yet.</div>
          <?php else: ?>
            <div class="d-flex flex-column gap-2">
              <?php foreach ($history as $h): ?>
                <div class="border rounded-3 p-3 bg-surface-2">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <strong class="small" style="color:var(--qc-text-heading);"><?= e($h['target_name'] ?: 'Teacher #' . (int)$h['entity_id']) ?></strong>
                    <span class="small text-muted flex-shrink-0"><?= e(date('d M Y', strtotime($h['created_at']))) ?></span>
                  </div>
                  <div class="small mb-1"><?= e($h['details'] ?: $h['action']) ?></div>
                  <div class="small text-muted">By <?= e($h['admin_name'] ?: 'System') ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- Confirmation Modal -->
<div class="modal fade" id="confirmShuffleModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Confirm Teacher Semester Shuffle</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p id="confirmShuffleSummary"></p>
        <p class="small text-muted mb-0">The teacher's assigned semester and coordinator mapping will be updated immediately without affecting any student records or quiz history.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn qc-btn" onclick="document.getElementById('shuffleForm').submit()">Confirm Shuffle</button>
      </div>
    </div>
  </div>
</div>

<script>
const selectAllEl = document.getElementById('selectAllTeachers');
const selectAllElMobile = document.getElementById('selectAllTeachersMobile');
const chkEls = () => Array.from(document.querySelectorAll('.teacher-chk'));
const chkMobEls = () => Array.from(document.querySelectorAll('.teacher-chk-mobile'));
const countLbl = document.getElementById('selectedCountLabel');
function updateCount() { countLbl.textContent = chkEls().filter(c => c.checked).length + ' selected'; }
function setAllTeachers(checked) {
  chkEls().forEach(c => c.checked = checked);
  chkMobEls().forEach(c => c.checked = checked);
  if (selectAllEl) selectAllEl.checked = checked;
  if (selectAllElMobile) selectAllElMobile.checked = checked;
  updateCount();
}
selectAllEl?.addEventListener('change', () => setAllTeachers(selectAllEl.checked));
selectAllElMobile?.addEventListener('change', () => setAllTeachers(selectAllElMobile.checked));
document.addEventListener('change', e => {
  if (e.target.classList.contains('teacher-chk')) {
    const mob = document.querySelector(`.teacher-chk-mobile[data-teacher-id="${e.target.value}"]`);
    if (mob) mob.checked = e.target.checked;
    updateCount();
  }
  if (e.target.classList.contains('teacher-chk-mobile')) {
    const desk = document.querySelector(`.teacher-chk[value="${e.target.dataset.teacherId}"]`);
    if (desk) desk.checked = e.target.checked;
    updateCount();
  }
});

function openConfirmShuffle() {
  const count = chkEls().filter(c => c.checked).length;
  const semSel = document.getElementById('destSemester');
  const sessSel = document.getElementById('destSession');
  if (count === 0) { alert('Please select at least one teacher.'); return; }
  if (!semSel.value) { alert('Please select a target semester.'); return; }
  const semName = semSel.options[semSel.selectedIndex].text;
  const sessName = sessSel.options[sessSel.selectedIndex].text;
  document.getElementById('confirmShuffleSummary').textContent = `Assign ${count} selected teacher(s) to ${semName} (${sessName})?`;
  new bootstrap.Modal(document.getElementById('confirmShuffleModal')).show();
}

const selectAllStu = document.getElementById('selectAllStudents');
const selectAllStuMobile = document.getElementById('selectAllStudentsMobile');
const stuChks = () => Array.from(document.querySelectorAll('.student-chk'));
const stuMobChks = () => Array.from(document.querySelectorAll('.student-chk-mobile'));
const stuLbl = document.getElementById('stuSelectedLabel');
function updateStuCount() { if (stuLbl) stuLbl.textContent = stuChks().filter(c => c.checked).length + ' students selected'; }
function setAllStudents(checked) {
  stuChks().forEach(c => c.checked = checked);
  stuMobChks().forEach(c => c.checked = checked);
  if (selectAllStu) selectAllStu.checked = checked;
  if (selectAllStuMobile) selectAllStuMobile.checked = checked;
  updateStuCount();
}
selectAllStu?.addEventListener('change', () => setAllStudents(selectAllStu.checked));
selectAllStuMobile?.addEventListener('change', () => setAllStudents(selectAllStuMobile.checked));
document.addEventListener('change', e => {
  if (e.target && e.target.classList.contains('student-chk')) {
    const mob = document.querySelector(`.student-chk-mobile[data-stu-id="${e.target.value}"]`);
    if (mob) mob.checked = e.target.checked;
    updateStuCount();
  }
  if (e.target && e.target.classList.contains('student-chk-mobile')) {
    const desk = document.querySelector(`.student-chk[value="${e.target.dataset.stuId}"]`);
    if (desk) desk.checked = e.target.checked;
    updateStuCount();
  }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
