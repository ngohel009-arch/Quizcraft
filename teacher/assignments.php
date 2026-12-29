<?php
/**
 * QuizCraft - Teacher: Self-Service Semester & Subject Assignment Requests
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_role('Teacher');

$user = current_user();
$teacherId = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'request_subjects') {
        $sessionId = (int)($_POST['session_id'] ?? 0);
        $semesterId = (int)($_POST['semester_id'] ?? 0);
        $subjectIds = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['subject_ids'] ?? [])), static fn($v) => $v > 0)));
        $note = clean_input($_POST['request_note'] ?? '');

        $sess = db_one($conn, 'SELECT id FROM academic_sessions WHERE id = ?', 'i', [$sessionId]);
        $sem = qc_get_semester($conn, $semesterId);

        if (!$sess || !$sem || !$subjectIds) {
            set_flash('danger', 'Select an academic session, semester, and at least one subject.');
        } else {
            $created = 0;
            $skipped = 0;
            foreach ($subjectIds as $subId) {
                $sub = db_one($conn, 'SELECT id, semester_id FROM subjects WHERE id = ? AND (semester_id = ? OR semester_id IS NULL) AND status = "active"', 'ii', [$subId, $semesterId]);
                if (!$sub) {
                    $skipped++;
                    continue;
                }
                $alreadyAssigned = db_one(
                    $conn,
                    'SELECT id FROM teacher_subject_assignments WHERE teacher_id = ? AND session_id = ? AND semester_id = ? AND subject_id = ? AND status = "active"',
                    'iiii',
                    [$teacherId, $sessionId, $semesterId, $subId]
                );
                $alreadyPending = db_one(
                    $conn,
                    'SELECT id FROM teacher_subject_requests WHERE teacher_id = ? AND session_id = ? AND semester_id = ? AND subject_id = ? AND status = "pending"',
                    'iiii',
                    [$teacherId, $sessionId, $semesterId, $subId]
                );
                if ($alreadyAssigned || $alreadyPending) {
                    $skipped++;
                    continue;
                }
                db_exec(
                    $conn,
                    'INSERT INTO teacher_subject_requests (teacher_id, session_id, semester_id, subject_id, status, request_note) VALUES (?, ?, ?, ?, "pending", ?)',
                    'iiiis',
                    [$teacherId, $sessionId, $semesterId, $subId, ($note !== '' ? $note : null)]
                );
                $created++;
            }
            if ($created > 0) {
                audit_log($conn, 'TEACHER_ASSIGNMENT_REQUESTED', $teacherId, 'user', $teacherId, "Requested $created subject(s) for {$sem['name']}");
                set_flash('success', "Submitted $created subject request(s) for Admin approval." . ($skipped ? " ($skipped skipped as already pending or assigned.)" : ''));
            } else {
                set_flash('warning', 'Selected subject(s) are already pending approval or already assigned to you.');
            }
        }
        redirect(base_url('teacher/assignments.php'));
    }
}

$sessions = qc_get_all_sessions($conn);
$semesters = qc_get_all_semesters($conn);
$subjects = db_all(
    $conn,
    'SELECT id, semester_id, department_id, name, code FROM subjects WHERE status = "active" AND (department_id IS NULL OR department_id = ?) ORDER BY name',
    'i',
    [(int)($user['department_id'] ?? 0)]
);

$approvedAssignments = qc_teacher_approved_assignments($conn, $teacherId);
$requests = db_all(
    $conn,
    'SELECT r.*, s.name AS semester_name, sub.name AS subject_name, sub.code AS subject_code, a.name AS session_name
     FROM teacher_subject_requests r
     JOIN semesters s ON s.id = r.semester_id
     JOIN subjects sub ON sub.id = r.subject_id
     JOIN academic_sessions a ON a.id = r.session_id
     WHERE r.teacher_id = ?
     ORDER BY r.created_at DESC, r.id DESC',
    'i',
    [$teacherId]
);

$filterStudentSem = (int)($_GET['student_semester_id'] ?? 0);
$assignedStudents = qc_teacher_assigned_students($conn, $teacherId, $filterStudentSem > 0 ? $filterStudentSem : null);

// Teaching history grouped by session & semester
$historyRows = db_all(
    $conn,
    'SELECT tsa.*, s.name AS semester_name, s.number AS semester_number, s.start_date, s.end_date,
            sub.name AS subject_name, sub.code AS subject_code, a.name AS session_name, a.academic_year
     FROM teacher_subject_assignments tsa
     JOIN semesters s ON s.id = tsa.semester_id
     JOIN subjects sub ON sub.id = tsa.subject_id
     JOIN academic_sessions a ON a.id = tsa.session_id
     WHERE tsa.teacher_id = ?
     ORDER BY a.start_date DESC, s.number ASC, sub.name ASC',
    'i',
    [$teacherId]
);

$page_title = 'Semesters & Subjects';
portal_header($page_title, 'teacher');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h3 class="mb-0">My Semesters &amp; Subjects</h3>
    <p class="text-muted small mb-0">Request semester &amp; subject assignments, track Admin approvals, and view your assigned students.</p>
  </div>
</div>

<div class="row g-4 mb-4">
  <!-- Request Form -->
  <div class="col-lg-5">
    <div class="qc-card h-100">
      <h5 class="mb-3"><i class="bi bi-send-plus text-amber me-2"></i>Request Semester &amp; Subjects</h5>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="request_subjects">
        <div class="mb-3">
          <label class="form-label small fw-bold">Academic Session *</label>
          <select name="session_id" class="form-select" required>
            <?php foreach ($sessions as $sess): ?>
              <option value="<?= (int)$sess['id'] ?>" <?= (int)$sess['is_current'] === 1 ? 'selected' : '' ?>><?= e($sess['name']) ?> (<?= e($sess['academic_year']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Semester *</label>
          <select name="semester_id" id="reqSemesterSelect" class="form-select" required>
            <option value="">-- Select Semester --</option>
            <?php foreach ($semesters as $s): ?>
              <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?> (<?= e(ucfirst($s['effective_status'])) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Subjects in Selected Semester *</label>
          <div id="subjectCheckboxes" class="border border-secondary border-opacity-25 rounded p-3" style="max-height:220px;overflow-y:auto;">
            <span class="text-muted small">Select a semester to see available subjects.</span>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Note for Admin (Optional)</label>
          <input name="request_note" class="form-control" placeholder="Optional note...">
        </div>
        <button type="submit" class="btn qc-btn w-100"><i class="bi bi-check2-circle me-1"></i> Submit Assignment Request</button>
      </form>
    </div>
  </div>

  <!-- Approved Assignments & Requests -->
  <div class="col-lg-7">
    <div class="qc-card mb-4">
      <h5 class="mb-3"><i class="bi bi-patch-check-fill text-success me-2"></i>Approved Subjects (<?= count($approvedAssignments) ?>)</h5>
      <?php if (!$approvedAssignments): ?>
        <div class="alert alert-warning small mb-0">You have no approved semester/subject assignments yet. Submit a request on the left and wait for Admin approval.</div>
      <?php else: ?>
        <div class="table-responsive d-none d-md-block">
          <table class="qc-table">
            <thead><tr><th>Semester</th><th>Subject</th><th>Session</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($approvedAssignments as $a): ?>
                <tr>
                  <td><span class="badge bg-info-subtle text-info"><?= e($a['semester_name']) ?></span></td>
                  <td class="fw-semibold"><?= e($a['subject_name']) ?> <?= $a['subject_code'] ? '<small class="text-muted">(' . e($a['subject_code']) . ')</small>' : '' ?></td>
                  <td class="small text-muted"><?= e($a['session_name']) ?></td>
                  <td><?= qc_semester_status_badge($a['effective_status']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="d-md-none d-flex flex-column gap-2">
          <?php foreach ($approvedAssignments as $a): ?>
            <div class="border rounded-3 p-3 bg-surface-2">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <span class="badge bg-info-subtle text-info"><?= e($a['semester_name']) ?></span>
                <?= qc_semester_status_badge($a['effective_status']) ?>
              </div>
              <div class="fw-semibold small"><?= e($a['subject_name']) ?><?= $a['subject_code'] ? ' <span class="text-muted">(' . e($a['subject_code']) . ')</span>' : '' ?></div>
              <div class="small text-muted mt-1"><?= e($a['session_name']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="qc-card">
      <h5 class="mb-3"><i class="bi bi-hourglass-split text-warning me-2"></i>My Request Status</h5>
      <?php if (!$requests): ?>
        <p class="text-muted small mb-0">No assignment requests submitted yet.</p>
      <?php else: ?>
        <div class="table-responsive d-none d-md-block">
          <table class="qc-table">
            <thead><tr><th>Semester</th><th>Subject</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($requests as $r): ?>
                <tr>
                  <td class="small"><?= e($r['semester_name']) ?></td>
                  <td class="fw-semibold small"><?= e($r['subject_name']) ?></td>
                  <td>
                    <span class="badge bg-<?= $r['status'] === 'approved' ? 'success' : ($r['status'] === 'rejected' ? 'danger' : 'warning text-dark') ?>"><?= e(ucfirst($r['status'])) ?></span>
                    <?php if (!empty($r['rejection_reason'])): ?><div class="small text-danger mt-1"><?= e($r['rejection_reason']) ?></div><?php endif; ?>
                  </td>
                  <td class="small text-muted"><?= e(nice_date($r['created_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="d-md-none d-flex flex-column gap-2">
          <?php foreach ($requests as $r): ?>
            <div class="border rounded-3 p-3 bg-surface-2">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <span class="small text-muted"><?= e($r['semester_name']) ?></span>
                <span class="badge bg-<?= $r['status'] === 'approved' ? 'success' : ($r['status'] === 'rejected' ? 'danger' : 'warning text-dark') ?>"><?= e(ucfirst($r['status'])) ?></span>
              </div>
              <div class="fw-semibold small"><?= e($r['subject_name']) ?></div>
              <?php if (!empty($r['rejection_reason'])): ?><div class="small text-danger mt-1"><?= e($r['rejection_reason']) ?></div><?php endif; ?>
              <div class="small text-muted mt-1"><?= e(nice_date($r['created_at'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Assigned Students (Deduplicated) -->
<div class="qc-card mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h5 class="mb-0"><i class="bi bi-people-fill text-primary me-2"></i>My Assigned Students (<?= count($assignedStudents) ?>)</h5>
    <form method="get" class="d-flex gap-2">
      <select name="student_semester_id" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="0">All Approved Semesters</option>
        <?php foreach (array_unique(array_column($approvedAssignments, 'semester_name', 'semester_id')) as $sid => $sname): ?>
          <option value="<?= (int)$sid ?>" <?= $filterStudentSem === (int)$sid ? 'selected' : '' ?>><?= e($sname) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
  <?php if (!$assignedStudents): ?>
    <p class="text-muted small mb-0">No students found in your approved semesters.</p>
  <?php else: ?>
    <div class="table-responsive d-none d-md-block">
      <table class="qc-table">
        <thead><tr><th>Student</th><th>Enrollment</th><th>Semester</th><th>Department</th></tr></thead>
        <tbody>
          <?php foreach ($assignedStudents as $st): ?>
            <tr>
              <td><div class="fw-bold"><?= e($st['name']) ?></div><small class="text-muted"><?= e($st['email']) ?></small></td>
              <td class="small"><?= e($st['enrollment_number'] ?: '—') ?></td>
              <td><span class="badge bg-info-subtle text-info"><?= e($st['semester_name'] ?: $st['class']) ?></span></td>
              <td class="small"><?= e($st['department_name'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="d-md-none d-flex flex-column gap-2">
      <?php foreach ($assignedStudents as $st): ?>
        <div class="border rounded-3 p-3 bg-surface-2">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
            <div class="fw-bold small"><?= e($st['name']) ?></div>
            <span class="badge bg-info-subtle text-info flex-shrink-0"><?= e($st['semester_name'] ?: $st['class']) ?></span>
          </div>
          <div class="small text-muted text-break"><?= e($st['email']) ?></div>
          <div class="d-flex flex-wrap justify-content-between gap-2 small text-muted mt-1">
            <span>Enr: <?= e($st['enrollment_number'] ?: '—') ?></span>
            <span><?= e($st['department_name'] ?: '—') ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Semester-wise Teaching History -->
<div class="qc-card">
  <h5 class="mb-3"><i class="bi bi-clock-history me-2"></i>Semester-wise Teaching History</h5>
  <?php if (!$historyRows): ?>
    <p class="text-muted small mb-0">No teaching history yet.</p>
  <?php else: ?>
    <div class="table-responsive d-none d-md-block">
      <table class="qc-table">
        <thead><tr><th>Academic Session</th><th>Semester</th><th>Subject</th><th>Status</th><th>Assigned On</th></tr></thead>
        <tbody>
          <?php foreach ($historyRows as $hr): ?>
            <tr>
              <td class="small"><?= e($hr['session_name']) ?> (<?= e($hr['academic_year']) ?>)</td>
              <td><?= e($hr['semester_name']) ?></td>
              <td class="fw-semibold"><?= e($hr['subject_name']) ?></td>
              <td><span class="badge bg-<?= $hr['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($hr['status'])) ?></span></td>
              <td class="small text-muted"><?= e(nice_date($hr['assigned_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="d-md-none d-flex flex-column gap-2">
      <?php foreach ($historyRows as $hr): ?>
        <div class="border rounded-3 p-3 bg-surface-2">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
            <span class="fw-semibold small"><?= e($hr['subject_name']) ?></span>
            <span class="badge bg-<?= $hr['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($hr['status'])) ?></span>
          </div>
          <div class="small text-muted"><?= e($hr['semester_name']) ?> · <?= e($hr['session_name']) ?> (<?= e($hr['academic_year']) ?>)</div>
          <div class="small text-muted mt-1">Assigned <?= e(nice_date($hr['assigned_at'])) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
const qcAllSubjects = <?= json_encode($subjects ?: [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const semSel = document.getElementById('reqSemesterSelect');
const box = document.getElementById('subjectCheckboxes');
function renderSubjectChecks() {
  const semId = semSel.value;
  if (!semId) {
    box.innerHTML = '<span class="text-muted small">Select a semester to see available subjects.</span>';
    return;
  }
  const list = qcAllSubjects.filter(s => String(s.semester_id) === String(semId) || s.semester_id === null || s.semester_id === '');
  if (!list.length) {
    box.innerHTML = '<span class="text-warning small">No active subjects found for this semester. Ask Admin to add subjects.</span>';
    return;
  }
  box.innerHTML = '';
  list.forEach(s => {
    const div = document.createElement('div');
    div.className = 'form-check mb-2';
    const cb = document.createElement('input');
    cb.type = 'checkbox';
    cb.className = 'form-check-input';
    cb.name = 'subject_ids[]';
    cb.value = s.id;
    cb.id = 'sub_cb_' + s.id;
    const lbl = document.createElement('label');
    lbl.className = 'form-check-label';
    lbl.htmlFor = cb.id;
    lbl.textContent = s.name + (s.code ? ' (' + s.code + ')' : '');
    div.appendChild(cb);
    div.appendChild(lbl);
    box.appendChild(div);
  });
}
semSel.addEventListener('change', renderSubjectChecks);
</script>
<?php portal_footer(); ?>
