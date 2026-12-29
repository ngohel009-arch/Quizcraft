<?php
/**
 * QuizCraft - Teacher: Student Semester Progression & Detention Recommendations
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_role('Teacher');

$user = current_user();
$teacherId = (int)$user['id'];
$rules = qc_get_promotion_rules($conn);
$approvedSemIds = qc_teacher_approved_semester_ids($conn, $teacherId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'manual_promote') {
            if ((int)$rules['allow_teacher_manual_promotion'] !== 1) {
                throw new InvalidArgumentException('Manual promotion by teachers is disabled by Admin.');
            }
            $studentIds = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['student_ids'] ?? [])), static fn($v) => $v > 0)));
            $toSessId = (int)($_POST['to_session_id'] ?? 0);
            $toSemId = (int)($_POST['to_semester_id'] ?? 0);
            $reason = trim($_POST['reason'] ?? '');

            $allowedStudents = array_column(qc_teacher_assigned_students($conn, $teacherId), 'id');
            $allowedMap = array_flip(array_map('intval', $allowedStudents));
            foreach ($studentIds as $sid) {
                if (!isset($allowedMap[$sid])) {
                    throw new InvalidArgumentException('You can only promote students belonging to your approved semesters.');
                }
            }
            $cnt = qc_manual_promote_students($conn, $studentIds, $toSessId, $toSemId, $teacherId, $reason, false);
            set_flash('success', "Promoted $cnt student(s) successfully.");
        } elseif ($action === 'recommend_detention') {
            if ((int)$rules['allow_teacher_detention_recommend'] !== 1) {
                throw new InvalidArgumentException('Detention recommendations are disabled by Admin.');
            }
            $studentId = (int)($_POST['student_id'] ?? 0);
            $actionType = in_array($_POST['action_type'] ?? 'detained', ['detained', 'repeating'], true) ? $_POST['action_type'] : 'detained';
            $reason = clean_input($_POST['reason'] ?? '');
            if ($reason === '') throw new InvalidArgumentException('Please provide a reason for detention.');

            $stu = db_one($conn, 'SELECT id, name, semester_id, session_id FROM users WHERE id = ? AND role_id = 3', 'i', [$studentId]);
            if (!$stu || !in_array((int)($stu['semester_id'] ?? 0), $approvedSemIds, true)) {
                throw new InvalidArgumentException('Student is not in your approved semesters.');
            }
            db_exec(
                $conn,
                'INSERT INTO student_detention_requests (student_id, session_id, semester_id, recommended_by, reason, action_type, status)
                 VALUES (?, ?, ?, ?, ?, ?, "pending")',
                'iiiiss',
                [$studentId, $stu['session_id'], (int)$stu['semester_id'], $teacherId, $reason, $actionType]
            );
            audit_log($conn, 'DETENTION_RECOMMENDED', $teacherId, 'user', $studentId, "Recommended $actionType for {$stu['name']}: $reason");
            set_flash('success', 'Detention recommendation submitted for Admin approval.');
        }
    } catch (InvalidArgumentException $e) {
        set_flash('danger', $e->getMessage());
    }
    redirect(base_url('teacher/progression.php'));
}

$students = qc_teacher_assigned_students($conn, $teacherId);
$sessions = qc_get_all_sessions($conn);
$semesters = qc_get_all_semesters($conn);
$myRequests = db_all(
    $conn,
    'SELECT dr.*, stu.name AS student_name, s.name AS semester_name
     FROM student_detention_requests dr
     JOIN users stu ON stu.id = dr.student_id
     JOIN semesters s ON s.id = dr.semester_id
     WHERE dr.recommended_by = ?
     ORDER BY dr.created_at DESC LIMIT 30',
    'i',
    [$teacherId]
);

$page_title = 'Promotion & Detention';
portal_header($page_title, 'teacher');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h3 class="mb-0">Student Progression &amp; Detention</h3>
    <p class="text-muted small mb-0">View student progression status, promote authorized students, or recommend detention for Admin review.</p>
  </div>
</div>

<?php if (!$students): ?>
  <div class="qc-card text-center py-5">
    <h5>No assigned students</h5>
    <p class="text-muted mb-0">You need approved semester/subject assignments before managing student progression.</p>
  </div>
<?php else: ?>

<?php if ((int)$rules['allow_teacher_detention_recommend'] === 1): ?>
<div class="qc-card mb-4">
  <h5 class="mb-3"><i class="bi bi-exclamation-diamond text-warning me-2"></i>Recommend Detention / Semester Repetition</h5>
  <form method="post" class="row g-2 align-items-end">
    <?= csrf_field() ?><input type="hidden" name="action" value="recommend_detention">
    <div class="col-md-3">
      <label class="form-label small mb-1">Student *</label>
      <select name="student_id" class="form-select" required>
        <option value="">-- Select Student --</option>
        <?php foreach ($students as $st): ?>
          <option value="<?= (int)$st['id'] ?>"><?= e($st['name']) ?> (<?= e($st['semester_name'] ?: $st['class']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small mb-1">Status *</label>
      <select name="action_type" class="form-select"><option value="detained">Detained</option><option value="repeating">Repeating</option></select>
    </div>
    <div class="col-md-5">
      <label class="form-label small mb-1">Academic Reason *</label>
      <input name="reason" class="form-control" placeholder="e.g., Failed core subjects / attendance shortage" required>
    </div>
    <div class="col-md-2">
      <button class="btn btn-warning text-dark fw-semibold w-100">Submit Request</button>
    </div>
  </form>
</div>
<?php endif; ?>

<form method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="manual_promote">
  <?php if ((int)$rules['allow_teacher_manual_promotion'] === 1): ?>
  <div class="qc-card mb-4">
    <h5 class="mb-3"><i class="bi bi-arrow-up-circle text-success me-2"></i>Manual Semester Promotion</h5>
    <div class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small mb-1">Destination Session *</label>
        <select name="to_session_id" class="form-select" required>
          <?php foreach ($sessions as $sess): ?><option value="<?= (int)$sess['id'] ?>" <?= (int)$sess['is_current'] === 1 ? 'selected' : '' ?>><?= e($sess['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small mb-1">Destination Semester *</label>
        <select name="to_semester_id" class="form-select" required>
          <option value="">-- Select Semester --</option>
          <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label small mb-1">Reason (Optional)</label>
        <input name="reason" class="form-control" placeholder="Promotion reason...">
      </div>
      <div class="col-md-2">
        <button class="btn qc-btn w-100">Promote Selected</button>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="qc-card mb-4 p-0">
    <div class="table-responsive d-none d-md-block">
      <table class="qc-table">
        <thead><tr><?php if ((int)$rules['allow_teacher_manual_promotion'] === 1): ?><th><input type="checkbox" id="tProgAll"></th><?php endif; ?><th>Student</th><th>Current Semester</th><th>Progression Status</th></tr></thead>
        <tbody>
          <?php foreach ($students as $st): ?>
            <tr>
              <?php if ((int)$rules['allow_teacher_manual_promotion'] === 1): ?>
                <td><input type="checkbox" name="student_ids[]" value="<?= (int)$st['id'] ?>" class="t-prog-cb"></td>
              <?php endif; ?>
              <td><div class="fw-bold"><?= e($st['name']) ?></div><small class="text-muted"><?= e($st['email']) ?></small></td>
              <td><span class="badge bg-info-subtle text-info"><?= e($st['semester_name'] ?: $st['class']) ?></span></td>
              <td><?= qc_progression_badge($st['progression_status'] ?? 'active') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="d-md-none p-3">
      <?php if ((int)$rules['allow_teacher_manual_promotion'] === 1): ?>
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" id="tProgAllMobile">
          <label class="form-check-label small fw-semibold" for="tProgAllMobile">Select all students</label>
        </div>
      <?php endif; ?>
      <div class="d-flex flex-column gap-2">
        <?php foreach ($students as $st): ?>
          <label class="qc-mobile-quiz-card border rounded-3 p-3 bg-surface-2 d-flex align-items-start gap-2 mb-0" style="cursor:pointer;">
            <?php if ((int)$rules['allow_teacher_manual_promotion'] === 1): ?>
              <input type="checkbox" class="form-check-input mt-1 flex-shrink-0 t-prog-cb-mobile" data-stu-id="<?= (int)$st['id'] ?>">
            <?php endif; ?>
            <div class="min-w-0 flex-grow-1">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="fw-bold small" style="color:var(--qc-text-heading);line-height:1.3;"><?= e($st['name']) ?></div>
                <span class="badge bg-info-subtle text-info flex-shrink-0"><?= e($st['semester_name'] ?: $st['class']) ?></span>
              </div>
              <small class="text-muted d-block text-break mt-1"><?= e($st['email']) ?></small>
              <div class="mt-2"><?= qc_progression_badge($st['progression_status'] ?? 'active') ?></div>
            </div>
          </label>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</form>

<?php if ($myRequests): ?>
<div class="qc-card p-0">
  <div class="p-3 border-bottom"><h5 class="mb-0">My Detention Recommendations</h5></div>
  <div class="table-responsive d-none d-md-block">
    <table class="qc-table">
      <thead><tr><th>Student</th><th>Semester</th><th>Type</th><th>Reason</th><th>Decision</th></tr></thead>
      <tbody>
        <?php foreach ($myRequests as $mr): ?>
          <tr>
            <td class="fw-semibold"><?= e($mr['student_name']) ?></td>
            <td><?= e($mr['semester_name']) ?></td>
            <td><?= qc_progression_badge($mr['action_type']) ?></td>
            <td class="small"><?= e($mr['reason']) ?></td>
            <td><span class="badge bg-<?= $mr['status'] === 'approved' ? 'success' : ($mr['status'] === 'rejected' ? 'danger' : 'warning text-dark') ?>"><?= e(ucfirst($mr['status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="d-md-none p-3 d-flex flex-column gap-2">
    <?php foreach ($myRequests as $mr): ?>
      <article class="qc-mobile-quiz-card border rounded-3 p-3 bg-surface-2">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
          <div class="fw-semibold small"><?= e($mr['student_name']) ?></div>
          <span class="badge bg-<?= $mr['status'] === 'approved' ? 'success' : ($mr['status'] === 'rejected' ? 'danger' : 'warning text-dark') ?> flex-shrink-0"><?= e(ucfirst($mr['status'])) ?></span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
          <span class="small text-muted"><?= e($mr['semester_name']) ?></span>
          <?= qc_progression_badge($mr['action_type']) ?>
        </div>
        <div class="small text-muted"><?= e($mr['reason']) ?></div>
      </article>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php endif; ?>
<script>
const tAll = document.getElementById('tProgAll');
const tAllMob = document.getElementById('tProgAllMobile');
function setAllTProg(checked) {
  document.querySelectorAll('.t-prog-cb').forEach(c => c.checked = checked);
  document.querySelectorAll('.t-prog-cb-mobile').forEach(c => c.checked = checked);
  if (tAll) tAll.checked = checked;
  if (tAllMob) tAllMob.checked = checked;
}
if (tAll) tAll.addEventListener('change', () => setAllTProg(tAll.checked));
if (tAllMob) tAllMob.addEventListener('change', () => setAllTProg(tAllMob.checked));
document.addEventListener('change', e => {
  if (e.target && e.target.classList.contains('t-prog-cb')) {
    const mob = document.querySelector(`.t-prog-cb-mobile[data-stu-id="${e.target.value}"]`);
    if (mob) mob.checked = e.target.checked;
  }
  if (e.target && e.target.classList.contains('t-prog-cb-mobile')) {
    const desk = document.querySelector(`.t-prog-cb[value="${e.target.dataset.stuId}"]`);
    if (desk) desk.checked = e.target.checked;
  }
});
</script>
<?php portal_footer(); ?>
