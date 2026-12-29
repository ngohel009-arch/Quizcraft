<?php
/**
 * QuizCraft - Super Admin: Teacher Semester & Subject Assignment Approvals
 */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$adminId = (int)(current_user()['id'] ?? 0);

function qc_approve_teacher_request(mysqli $conn, int $requestId, int $adminId): bool
{
    $req = db_one($conn, 'SELECT * FROM teacher_subject_requests WHERE id = ? AND status = "pending" FOR UPDATE', 'i', [$requestId]);
    if (!$req) return false;

    db_exec(
        $conn,
        'INSERT INTO teacher_subject_assignments (teacher_id, session_id, semester_id, subject_id, assigned_by, request_id, status, assigned_at)
         VALUES (?, ?, ?, ?, ?, ?, "active", NOW())
         ON DUPLICATE KEY UPDATE status = "active", assigned_by = VALUES(assigned_by), request_id = VALUES(request_id), assigned_at = NOW()',
        'iiiiii',
        [(int)$req['teacher_id'], (int)$req['session_id'], (int)$req['semester_id'], (int)$req['subject_id'], $adminId, $requestId]
    );
    db_exec(
        $conn,
        'UPDATE teacher_subject_requests SET status = "approved", reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
        'ii',
        [$adminId, $requestId]
    );
    audit_log($conn, 'TEACHER_ASSIGNMENT_APPROVED', $adminId, 'teacher_subject_request', $requestId, 'Approved teacher #' . $req['teacher_id'] . ' for semester #' . $req['semester_id'] . ' subject #' . $req['subject_id']);
    notify_user($conn, (int)$req['teacher_id'], 'Subject assignment approved', 'Your semester/subject assignment request has been approved.', base_url('teacher/assignments.php'), 'success');
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'approve_request') {
        $reqId = (int)($_POST['request_id'] ?? 0);
        $conn->begin_transaction();
        try {
            $ok = qc_approve_teacher_request($conn, $reqId, $adminId);
            $conn->commit();
            set_flash($ok ? 'success' : 'warning', $ok ? 'Teacher subject request approved.' : 'Request not found or already processed.');
        } catch (Throwable $e) {
            $conn->rollback();
            set_flash('danger', 'Failed to approve request.');
        }
        redirect(base_url('superadmin/teacher_assignments.php'));
    }

    if ($action === 'reject_request') {
        $reqId = (int)($_POST['request_id'] ?? 0);
        $reason = clean_input($_POST['rejection_reason'] ?? '');
        $req = db_one($conn, 'SELECT * FROM teacher_subject_requests WHERE id = ? AND status = "pending"', 'i', [$reqId]);
        if ($req) {
            db_exec(
                $conn,
                'UPDATE teacher_subject_requests SET status = "rejected", rejection_reason = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
                'sii',
                [($reason !== '' ? $reason : null), $adminId, $reqId]
            );
            audit_log($conn, 'TEACHER_ASSIGNMENT_REJECTED', $adminId, 'teacher_subject_request', $reqId, 'Rejected teacher #' . $req['teacher_id'] . ' subject #' . $req['subject_id']);
            notify_user($conn, (int)$req['teacher_id'], 'Subject assignment rejected', 'Your assignment request was rejected.' . ($reason !== '' ? ' Reason: ' . $reason : ''), base_url('teacher/assignments.php'), 'warning');
            set_flash('info', 'Request rejected.');
        }
        redirect(base_url('superadmin/teacher_assignments.php'));
    }

    if ($action === 'bulk_approve') {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['request_ids'] ?? [])), static fn($v) => $v > 0)));
        if (!$ids) {
            set_flash('warning', 'Select at least one pending request.');
        } else {
            $conn->begin_transaction();
            try {
                $count = 0;
                foreach ($ids as $rid) {
                    if (qc_approve_teacher_request($conn, $rid, $adminId)) $count++;
                }
                $conn->commit();
                set_flash('success', "Approved $count teacher subject request(s).");
            } catch (Throwable $e) {
                $conn->rollback();
                set_flash('danger', 'Bulk approval failed.');
            }
        }
        redirect(base_url('superadmin/teacher_assignments.php'));
    }

    if ($action === 'manual_assign') {
        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        $sessionId = (int)($_POST['session_id'] ?? 0);
        $semesterId = (int)($_POST['semester_id'] ?? 0);
        $subjectId = (int)($_POST['subject_id'] ?? 0);

        $teacher = db_one($conn, 'SELECT id, name FROM users WHERE id = ? AND role_id = 2 AND account_status = "approved"', 'i', [$teacherId]);
        $subject = db_one($conn, 'SELECT id, semester_id, name FROM subjects WHERE id = ? AND status = "active"', 'i', [$subjectId]);
        $sem = qc_get_semester($conn, $semesterId);
        $sess = db_one($conn, 'SELECT id FROM academic_sessions WHERE id = ?', 'i', [$sessionId]);

        if (!$teacher || !$subject || !$sem || !$sess) {
            set_flash('danger', 'Select a valid approved teacher, session, semester, and active subject.');
        } else {
            db_exec(
                $conn,
                'INSERT INTO teacher_subject_assignments (teacher_id, session_id, semester_id, subject_id, assigned_by, status, assigned_at)
                 VALUES (?, ?, ?, ?, ?, "active", NOW())
                 ON DUPLICATE KEY UPDATE status = "active", assigned_by = VALUES(assigned_by), assigned_at = NOW()',
                'iiiii',
                [$teacherId, $sessionId, $semesterId, $subjectId, $adminId]
            );
            audit_log($conn, 'TEACHER_ASSIGNED_MANUAL', $adminId, 'user', $teacherId, 'Manually assigned ' . $subject['name'] . ' (' . $sem['name'] . ')');
            notify_user($conn, $teacherId, 'New subject assigned', 'You have been assigned to ' . $subject['name'] . ' (' . $sem['name'] . ').', base_url('teacher/assignments.php'), 'info');
            set_flash('success', 'Subject assigned to ' . e($teacher['name']) . '.');
        }
        redirect(base_url('superadmin/teacher_assignments.php'));
    }

    if ($action === 'update_assignment') {
        $assignId = (int)($_POST['assignment_id'] ?? 0);
        $semesterId = (int)($_POST['semester_id'] ?? 0);
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $existing = db_one($conn, 'SELECT * FROM teacher_subject_assignments WHERE id = ?', 'i', [$assignId]);
        $subject = db_one($conn, 'SELECT id, name FROM subjects WHERE id = ? AND status = "active"', 'i', [$subjectId]);
        $sem = qc_get_semester($conn, $semesterId);

        if (!$existing || !$subject || !$sem) {
            set_flash('danger', 'Invalid assignment, semester, or subject.');
        } else {
            try {
                db_exec(
                    $conn,
                    'UPDATE teacher_subject_assignments SET semester_id = ?, subject_id = ?, assigned_by = ? WHERE id = ?',
                    'iiii',
                    [$semesterId, $subjectId, $adminId, $assignId]
                );
                audit_log($conn, 'TEACHER_ASSIGNMENT_UPDATED', $adminId, 'teacher_subject_assignment', $assignId, 'Changed assignment to ' . $sem['name'] . ' / ' . $subject['name']);
                set_flash('success', 'Teacher assignment updated.');
            } catch (Throwable $e) {
                set_flash('danger', 'Duplicate assignment already exists for this teacher, session, semester, and subject.');
            }
        }
        redirect(base_url('superadmin/teacher_assignments.php'));
    }

    if ($action === 'revoke_assignment') {
        $assignId = (int)($_POST['assignment_id'] ?? 0);
        $existing = db_one($conn, 'SELECT * FROM teacher_subject_assignments WHERE id = ?', 'i', [$assignId]);
        if ($existing) {
            db_exec($conn, 'UPDATE teacher_subject_assignments SET status = "inactive" WHERE id = ?', 'i', [$assignId]);
            audit_log($conn, 'TEACHER_ASSIGNMENT_REVOKED', $adminId, 'teacher_subject_assignment', $assignId, 'Revoked assignment for teacher #' . $existing['teacher_id']);
            set_flash('success', 'Teacher assignment removed.');
        }
        redirect(base_url('superadmin/teacher_assignments.php'));
    }
}

$reqStatusFilter = $_GET['req_status'] ?? 'pending';
if (!in_array($reqStatusFilter, ['pending', 'approved', 'rejected', 'all'], true)) $reqStatusFilter = 'pending';

$reqWhere = $reqStatusFilter === 'all' ? '1=1' : 'r.status = ?';
$reqParams = $reqStatusFilter === 'all' ? [] : [$reqStatusFilter];
$reqTypes = $reqStatusFilter === 'all' ? '' : 's';

$requests = db_all(
    $conn,
    "SELECT r.*, u.name AS teacher_name, u.email AS teacher_email, d.name AS department_name,
            s.name AS semester_name, sub.name AS subject_name, sub.code AS subject_code,
            a.name AS session_name, a.academic_year
     FROM teacher_subject_requests r
     JOIN users u ON u.id = r.teacher_id
     LEFT JOIN departments d ON d.id = u.department_id
     JOIN semesters s ON s.id = r.semester_id
     JOIN subjects sub ON sub.id = r.subject_id
     JOIN academic_sessions a ON a.id = r.session_id
     WHERE $reqWhere
     ORDER BY r.created_at DESC, r.id DESC",
    $reqTypes,
    $reqParams
);

$pendingCount = (int)db_scalar($conn, 'SELECT COUNT(*) FROM teacher_subject_requests WHERE status = "pending"');
$assignments = db_all(
    $conn,
    "SELECT tsa.*, u.name AS teacher_name, u.email AS teacher_email, d.name AS department_name,
            s.name AS semester_name, s.number AS semester_number,
            sub.name AS subject_name, sub.code AS subject_code,
            a.name AS session_name, a.academic_year
     FROM teacher_subject_assignments tsa
     JOIN users u ON u.id = tsa.teacher_id
     LEFT JOIN departments d ON d.id = u.department_id
     JOIN semesters s ON s.id = tsa.semester_id
     JOIN subjects sub ON sub.id = tsa.subject_id
     JOIN academic_sessions a ON a.id = tsa.session_id
     WHERE tsa.status = 'active'
     ORDER BY s.number ASC, u.name ASC, sub.name ASC"
);

$teachers = db_all($conn, 'SELECT u.id, u.name, d.name AS dept_name FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE u.role_id = 2 AND u.account_status = "approved" ORDER BY u.name');
$sessions = qc_get_all_sessions($conn);
$semesters = qc_get_all_semesters($conn);
$subjects = db_all($conn, 'SELECT id, semester_id, name, code FROM subjects WHERE status = "active" ORDER BY name');

$page_title = 'Teacher Subject Approvals';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <main class="qc-admin-main">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h3 class="mb-0">Teacher Semester &amp; Subject Assignments</h3>
          <p class="text-muted small mb-0">Approve or reject individual subject requests, bulk approve, or manually assign subjects.</p>
        </div>
        <button class="btn qc-btn" data-bs-toggle="modal" data-bs-target="#manualAssignModal"><i class="bi bi-person-plus me-1"></i> Assign Subject Manually</button>
      </div>

      <!-- Request Filter Tabs -->
      <div class="qc-card mb-4">
        <div class="d-flex flex-wrap gap-2">
          <?php foreach (['pending' => "Pending ($pendingCount)", 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All Requests'] as $k => $lbl): ?>
            <a href="?req_status=<?= e($k) ?>" class="btn btn-sm <?= $reqStatusFilter === $k ? 'qc-btn' : 'qc-btn-ghost' ?>"><?= e($lbl) ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Teacher Requests Table + Mobile Cards -->
      <div class="qc-card mb-4 p-0">
        <form method="post" id="bulkApproveForm">
          <?= csrf_field() ?><input type="hidden" name="action" value="bulk_approve">
          <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">Assignment Requests</h5>
            <?php if ($reqStatusFilter === 'pending' && $requests): ?>
              <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2-all me-1"></i> Approve Selected</button>
            <?php endif; ?>
          </div>
          <!-- Desktop / Tablet Table -->
          <div class="table-responsive d-none d-md-block">
            <table class="qc-table">
              <thead>
                <tr>
                  <?php if ($reqStatusFilter === 'pending'): ?><th><input type="checkbox" id="selectAllReq"></th><?php endif; ?>
                  <th>Teacher</th>
                  <th>Session</th>
                  <th>Semester</th>
                  <th>Subject</th>
                  <th>Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$requests): ?>
                  <tr><td colspan="<?= $reqStatusFilter === 'pending' ? 7 : 6 ?>" class="text-center py-4 text-muted">No requests found.</td></tr>
                <?php else: ?>
                  <?php foreach ($requests as $r): ?>
                    <tr>
                      <?php if ($reqStatusFilter === 'pending'): ?>
                        <td><input type="checkbox" name="request_ids[]" value="<?= (int)$r['id'] ?>" class="req-checkbox"></td>
                      <?php endif; ?>
                      <td>
                        <div class="fw-bold"><?= e($r['teacher_name']) ?></div>
                        <small class="text-muted"><?= e($r['teacher_email']) ?><?= $r['department_name'] ? ' · ' . e($r['department_name']) : '' ?></small>
                        <?php if (!empty($r['request_note'])): ?><div class="small text-info mt-1"><?= e($r['request_note']) ?></div><?php endif; ?>
                      </td>
                      <td class="small"><?= e($r['session_name']) ?></td>
                      <td><span class="badge bg-info-subtle text-info"><?= e($r['semester_name']) ?></span></td>
                      <td><span class="fw-semibold"><?= e($r['subject_name']) ?></span> <?= $r['subject_code'] ? '<small class="text-muted">(' . e($r['subject_code']) . ')</small>' : '' ?></td>
                      <td>
                        <span class="badge bg-<?= $r['status'] === 'approved' ? 'success' : ($r['status'] === 'rejected' ? 'danger' : 'warning text-dark') ?>"><?= e(ucfirst($r['status'])) ?></span>
                        <?php if (!empty($r['rejection_reason'])): ?><div class="small text-danger mt-1"><?= e($r['rejection_reason']) ?></div><?php endif; ?>
                      </td>
                      <td class="text-end">
                        <?php if ($r['status'] === 'pending'): ?>
                          <button type="button" class="btn btn-sm btn-success" onclick="submitSingleApprove(<?= (int)$r['id'] ?>)" title="Approve"><i class="bi bi-check-lg"></i></button>
                          <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectReqModal<?= (int)$r['id'] ?>" title="Reject"><i class="bi bi-x-lg"></i></button>
                        <?php else: ?>
                          <small class="text-muted"><?= $r['reviewed_at'] ? e(date('d M Y', strtotime($r['reviewed_at']))) : '—' ?></small>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <!-- Mobile Request Cards (below md) -->
          <div class="d-md-none p-3">
            <?php if (!$requests): ?>
              <div class="text-center py-3 text-muted small">No requests found.</div>
            <?php else: ?>
              <?php if ($reqStatusFilter === 'pending'): ?>
                <div class="form-check mb-2">
                  <input class="form-check-input" type="checkbox" id="selectAllReqMobile">
                  <label class="form-check-label small fw-semibold" for="selectAllReqMobile">Select all pending requests</label>
                </div>
              <?php endif; ?>
              <div class="d-flex flex-column gap-3">
                <?php foreach ($requests as $r): ?>
                  <article class="qc-mobile-quiz-card border rounded-4 p-3 bg-surface-2">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                      <div class="d-flex align-items-start gap-2 min-w-0 flex-grow-1">
                        <?php if ($reqStatusFilter === 'pending'): ?>
                          <input type="checkbox" class="form-check-input mt-1 flex-shrink-0 req-checkbox-mobile" data-req-id="<?= (int)$r['id'] ?>">
                        <?php endif; ?>
                        <div class="min-w-0">
                          <div class="fw-bold" style="color:var(--qc-text-heading);line-height:1.35;"><?= e($r['teacher_name']) ?></div>
                          <small class="text-muted d-block text-break"><?= e($r['teacher_email']) ?><?= $r['department_name'] ? ' · ' . e($r['department_name']) : '' ?></small>
                        </div>
                      </div>
                      <span class="badge flex-shrink-0 bg-<?= $r['status'] === 'approved' ? 'success' : ($r['status'] === 'rejected' ? 'danger' : 'warning text-dark') ?>"><?= e(ucfirst($r['status'])) ?></span>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                      <span class="badge bg-info-subtle text-info"><?= e($r['semester_name']) ?></span>
                      <span class="badge bg-surface border text-muted"><?= e($r['session_name']) ?></span>
                    </div>
                    <div class="small fw-semibold mb-2"><?= e($r['subject_name']) ?><?= $r['subject_code'] ? ' <span class="text-muted">(' . e($r['subject_code']) . ')</span>' : '' ?></div>
                    <?php if (!empty($r['request_note'])): ?><div class="small text-info mb-2"><?= e($r['request_note']) ?></div><?php endif; ?>
                    <?php if (!empty($r['rejection_reason'])): ?><div class="small text-danger mb-2"><?= e($r['rejection_reason']) ?></div><?php endif; ?>
                    <?php if ($r['status'] === 'pending'): ?>
                      <div class="d-flex gap-2 mt-2">
                        <button type="button" class="btn btn-sm btn-success flex-grow-1" onclick="submitSingleApprove(<?= (int)$r['id'] ?>)"><i class="bi bi-check-lg me-1"></i> Approve</button>
                        <button type="button" class="btn btn-sm btn-outline-danger flex-grow-1" data-bs-toggle="modal" data-bs-target="#rejectReqModal<?= (int)$r['id'] ?>"><i class="bi bi-x-lg me-1"></i> Reject</button>
                      </div>
                    <?php else: ?>
                      <div class="small text-muted">Reviewed: <?= $r['reviewed_at'] ? e(date('d M Y', strtotime($r['reviewed_at']))) : '—' ?></div>
                    <?php endif; ?>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- Active Assignments Table + Mobile Cards -->
      <div class="qc-card p-0">
        <div class="p-3 border-bottom"><h5 class="mb-0">Approved &amp; Active Teacher Assignments (<?= count($assignments) ?>)</h5></div>
        <!-- Desktop / Tablet Table -->
        <div class="table-responsive d-none d-md-block">
          <table class="qc-table">
            <thead><tr><th>Teacher</th><th>Session</th><th>Semester</th><th>Subject</th><th>Assigned</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
              <?php if (!$assignments): ?>
                <tr><td colspan="6" class="text-center py-4 text-muted">No active teacher-subject assignments yet.</td></tr>
              <?php else: ?>
                <?php foreach ($assignments as $a): ?>
                  <tr>
                    <td><div class="fw-bold"><?= e($a['teacher_name']) ?></div><small class="text-muted"><?= e($a['department_name'] ?? '—') ?></small></td>
                    <td class="small"><?= e($a['session_name']) ?></td>
                    <td><span class="badge bg-info-subtle text-info"><?= e($a['semester_name']) ?></span></td>
                    <td><span class="fw-semibold"><?= e($a['subject_name']) ?></span></td>
                    <td class="small text-muted"><?= e(date('d M Y', strtotime($a['assigned_at']))) ?></td>
                    <td class="text-end">
                      <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editAssignModal<?= (int)$a['id'] ?>" title="Change Semester/Subject"><i class="bi bi-pencil"></i></button>
                      <form method="post" class="d-inline" onsubmit="return confirm('Remove this teacher assignment?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="revoke_assignment"><input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" title="Remove Assignment"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <!-- Mobile Active Assignment Cards (below md) -->
        <div class="d-md-none p-3">
          <?php if (!$assignments): ?>
            <div class="text-center py-3 text-muted small">No active teacher-subject assignments yet.</div>
          <?php else: ?>
            <div class="d-flex flex-column gap-3">
              <?php foreach ($assignments as $a): ?>
                <article class="qc-mobile-quiz-card border rounded-4 p-3 bg-surface-2">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="min-w-0 flex-grow-1">
                      <div class="fw-bold" style="color:var(--qc-text-heading);line-height:1.35;"><?= e($a['teacher_name']) ?></div>
                      <small class="text-muted"><?= e($a['department_name'] ?? '—') ?></small>
                    </div>
                    <span class="badge bg-info-subtle text-info flex-shrink-0"><?= e($a['semester_name']) ?></span>
                  </div>
                  <div class="fw-semibold small mb-2"><?= e($a['subject_name']) ?><?= !empty($a['subject_code']) ? ' <span class="text-muted">(' . e($a['subject_code']) . ')</span>' : '' ?></div>
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted mb-3">
                    <span><i class="bi bi-calendar3 me-1"></i><?= e($a['session_name']) ?></span>
                    <span>Assigned <?= e(date('d M Y', strtotime($a['assigned_at']))) ?></span>
                  </div>
                  <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1" data-bs-toggle="modal" data-bs-target="#editAssignModal<?= (int)$a['id'] ?>">
                      <i class="bi bi-pencil me-1"></i> Change
                    </button>
                    <form method="post" class="m-0" onsubmit="return confirm('Remove this teacher assignment?')">
                      <?= csrf_field() ?><input type="hidden" name="action" value="revoke_assignment"><input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove Assignment"><i class="bi bi-trash"></i></button>
                    </form>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- Hidden single approve form -->
<form method="post" id="singleApproveForm" class="d-none">
  <?= csrf_field() ?><input type="hidden" name="action" value="approve_request"><input type="hidden" name="request_id" id="singleApproveReqId">
</form>

<!-- Reject Request Modals -->
<?php foreach ($requests as $r): if ($r['status'] !== 'pending') continue; ?>
<div class="modal fade" id="rejectReqModal<?= (int)$r['id'] ?>" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?><input type="hidden" name="action" value="reject_request"><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
      <div class="modal-header"><h5 class="modal-title">Reject Request</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="small text-muted">Teacher: <strong><?= e($r['teacher_name']) ?></strong> · <?= e($r['semester_name']) ?> · <?= e($r['subject_name']) ?></p>
        <label class="form-label">Rejection Reason (Optional)</label>
        <textarea name="rejection_reason" class="form-control" rows="2" placeholder="Optional feedback for teacher..."></textarea>
      </div>
      <div class="modal-footer"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Confirm Reject</button></div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<!-- Edit Assignment Modals -->
<?php foreach ($assignments as $a): ?>
<div class="modal fade" id="editAssignModal<?= (int)$a['id'] ?>" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?><input type="hidden" name="action" value="update_assignment"><input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
      <div class="modal-header"><h5 class="modal-title">Change Assignment: <?= e($a['teacher_name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Semester *</label>
          <select name="semester_id" class="form-select assign-sem-select" required>
            <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$a['semester_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3"><label class="form-label">Subject *</label>
          <select name="subject_id" class="form-select assign-sub-select" data-selected="<?= (int)$a['subject_id'] ?>" required>
            <?php foreach ($subjects as $sub): ?><option value="<?= (int)$sub['id'] ?>" data-sem="<?= (int)$sub['semester_id'] ?>" <?= (int)$a['subject_id'] === (int)$sub['id'] ? 'selected' : '' ?>><?= e($sub['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button class="btn qc-btn">Save Changes</button></div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<!-- Manual Assign Modal -->
<div class="modal fade" id="manualAssignModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?><input type="hidden" name="action" value="manual_assign">
      <div class="modal-header"><h5 class="modal-title">Assign Subject to Teacher</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Approved Teacher *</label>
          <select name="teacher_id" class="form-select" required><option value="">-- Select Teacher --</option><?php foreach ($teachers as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?><?= $t['dept_name'] ? ' (' . e($t['dept_name']) . ')' : '' ?></option><?php endforeach; ?></select>
        </div>
        <div class="mb-3"><label class="form-label">Academic Session *</label>
          <select name="session_id" class="form-select" required><?php foreach ($sessions as $sess): ?><option value="<?= (int)$sess['id'] ?>" <?= (int)$sess['is_current'] === 1 ? 'selected' : '' ?>><?= e($sess['name']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="mb-3"><label class="form-label">Semester *</label>
          <select name="semester_id" class="form-select assign-sem-select" required><option value="">-- Select Semester --</option><?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="mb-3"><label class="form-label">Subject *</label>
          <select name="subject_id" class="form-select assign-sub-select" required><option value="">-- Select Subject --</option><?php foreach ($subjects as $sub): ?><option value="<?= (int)$sub['id'] ?>" data-sem="<?= (int)$sub['semester_id'] ?>"><?= e($sub['name']) ?></option><?php endforeach; ?></select>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button class="btn qc-btn">Assign Subject</button></div>
    </form>
  </div>
</div>

<script>
function submitSingleApprove(id) {
  document.getElementById('singleApproveReqId').value = id;
  document.getElementById('singleApproveForm').submit();
}
const selectAll = document.getElementById('selectAllReq');
const selectAllMobile = document.getElementById('selectAllReqMobile');
function setAllReqChecked(checked) {
  document.querySelectorAll('.req-checkbox').forEach(cb => cb.checked = checked);
  document.querySelectorAll('.req-checkbox-mobile').forEach(cb => cb.checked = checked);
  if (selectAll) selectAll.checked = checked;
  if (selectAllMobile) selectAllMobile.checked = checked;
}
if (selectAll) {
  selectAll.addEventListener('change', () => setAllReqChecked(selectAll.checked));
}
if (selectAllMobile) {
  selectAllMobile.addEventListener('change', () => setAllReqChecked(selectAllMobile.checked));
}
document.querySelectorAll('.req-checkbox-mobile').forEach(mcb => {
  mcb.addEventListener('change', function() {
    const desk = document.querySelector(`.req-checkbox[value="${this.dataset.reqId}"]`);
    if (desk) desk.checked = this.checked;
  });
});
document.querySelectorAll('.req-checkbox').forEach(dcb => {
  dcb.addEventListener('change', function() {
    const mob = document.querySelector(`.req-checkbox-mobile[data-req-id="${this.value}"]`);
    if (mob) mob.checked = this.checked;
  });
});
function filterAssignSubjects(semSelect) {
  const modal = semSelect.closest('.modal');
  if (!modal) return;
  const subSelect = modal.querySelector('.assign-sub-select');
  if (!subSelect) return;
  const semId = semSelect.value;
  Array.from(subSelect.options).forEach(opt => {
    if (!opt.value) return;
    const match = !semId || opt.dataset.sem === semId || opt.dataset.sem === '0' || opt.dataset.sem === '';
    opt.hidden = !match;
    opt.disabled = !match;
  });
  if (subSelect.selectedOptions[0] && subSelect.selectedOptions[0].disabled) {
    subSelect.value = '';
  }
}
document.addEventListener('change', function(e) {
  if (e.target && e.target.classList.contains('assign-sem-select')) {
    filterAssignSubjects(e.target);
  }
});
document.addEventListener('show.bs.modal', function(e) {
  const semSel = e.target.querySelector('.assign-sem-select');
  if (semSel) filterAssignSubjects(semSel);
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
