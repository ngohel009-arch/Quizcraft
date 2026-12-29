<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/portal.php';
require_permission('manage_quizzes');
$isSuperAdmin = is_admin();
if (!$isSuperAdmin) require_role('Teacher');
$currentUser = current_user();
$teacherId = (int)$currentUser['id'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $postAction = $_POST['action'] ?? '';
    $redirectUrl = base_url($isSuperAdmin ? 'superadmin/exam_security_events.php' : 'teacher/exam_security_events.php');

    if ($postAction === 'review_event') {
        $eventId = (int)($_POST['event_id'] ?? 0);
        $note = trim((string)($_POST['review_note'] ?? ''));
        $event = db_one($conn,
            'SELECT e.id,e.quiz_id,q.created_by FROM quiz_exam_security_events e JOIN quizzes q ON q.id=e.quiz_id WHERE e.id=?',
            'i', [$eventId]
        );
        if ($event && ($isSuperAdmin || (int)$event['created_by'] === $teacherId)) {
            db_exec($conn, 'UPDATE quiz_exam_security_events SET state="reviewed",reviewed_by=?,review_note=? WHERE id=?', 'isi', [$teacherId, mb_substr($note,0,1000), $eventId]);
            set_flash('success', 'Examination security event marked as reviewed.');
        } else {
            set_flash('danger', 'You are not authorized to review this event.');
        }
        redirect($redirectUrl);
    }

    if ($postAction === 'toggle_quiz_block') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $blockVal = (int)($_POST['quiz_blocked'] ?? 0) === 1 ? 1 : 0;
        $reason = (string)($_POST['block_reason'] ?? '');
        $canAct = $isSuperAdmin;
        if (!$canAct && $studentId > 0) {
            $hasAttempt = db_scalar($conn, 'SELECT COUNT(*) FROM quiz_exam_security_events e JOIN quizzes q ON q.id = e.quiz_id WHERE e.user_id = ? AND q.created_by = ?', 'ii', [$studentId, $teacherId]);
            $sameDept = db_scalar($conn, 'SELECT COUNT(*) FROM users WHERE id = ? AND role_id = 3 AND college_id = ? AND department_id = ?', 'iii', [$studentId, (int)($currentUser['college_id'] ?? 0), (int)($currentUser['department_id'] ?? 0)]);
            $canAct = ($hasAttempt > 0 || $sameDept > 0);
        }
        if (!$canAct) {
            set_flash('danger', 'You are not authorized to block or unblock this student.');
        } else {
            $res = qc_toggle_student_quiz_block($conn, $studentId, $teacherId, $isSuperAdmin ? 'Admin' : 'Teacher', $blockVal, $reason);
            set_flash(!empty($res['ok']) ? 'success' : 'danger', e($res['ok'] ? $res['message'] : ($res['error'] ?? 'Action failed.')));
        }
        redirect($redirectUrl);
    }
}

$where = $isSuperAdmin ? '' : ' WHERE q.created_by=' . $teacherId;
$sql = 'SELECT e.*,q.title AS quiz_title,u.name AS student_name,u.quiz_blocked,u.quiz_block_reason,a.deadline,a.security_settings,
        (SELECT COUNT(*) FROM quiz_exam_security_events x WHERE x.attempt_id=e.attempt_id AND x.event_type IN ("tab_hidden","window_blur")) AS attempt_event_count
        FROM quiz_exam_security_events e
        JOIN quizzes q ON q.id=e.quiz_id
        JOIN users u ON u.id=e.user_id
        JOIN quiz_attempts a ON a.id=e.attempt_id' . $where . '
        ORDER BY e.created_at DESC LIMIT 300';
$events = db_all($conn, $sql);
$page_title = 'Examination Security Events';
if ($isSuperAdmin) {
    include __DIR__ . '/includes/header.php';
    echo '<div class="container-fluid px-lg-4 py-4"><div class="qc-admin-wrap" style="display:flex;gap:1.75rem;align-items:flex-start">';
    include __DIR__ . '/superadmin/_sidebar.php';
    echo '<main class="qc-admin-main" style="flex:1;min-width:0">';
} else {
    portal_header($page_title, 'teacher');
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div><h3 class="mb-1">Examination Security Events</h3><p class="text-muted small mb-0">Review recorded browser/webcam proctoring signals and block or unblock students with a reason if needed.</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url($isSuperAdmin ? 'superadmin/admin_quizzes.php' : 'teacher/quizzes.php')) ?>"><i class="bi bi-arrow-left me-1"></i> Back to quizzes</a>
</div>
<?php if ($flash = get_flash()): ?>
  <div class="alert alert-<?= e($flash['type']) ?> border-0 shadow-sm mb-3"><?= e($flash['message']) ?></div>
<?php endif; ?>
<div class="qc-card p-0" style="overflow:hidden">
 <div class="table-responsive">
  <table class="qc-table">
   <thead><tr><th>Time</th><th>Student</th><th>Quiz / Attempt</th><th>Signal</th><th>Tab/focus count / Threshold</th><th>Severity</th><th>Review &amp; Action</th></tr></thead>
   <tbody>
   <?php if (!$events): ?><tr><td colspan="7" class="text-center text-muted py-5">No examination security events have been recorded.</td></tr><?php endif; ?>
   <?php foreach ($events as $event):
      $snapSettings = json_decode((string)$event['security_settings'], true) ?: [];
      $threshold = max(1,(int)($snapSettings['tab_monitor_threshold'] ?? 3));
      $isReviewed = $event['state'] === 'reviewed';
      $isStuBlocked = (int)($event['quiz_blocked'] ?? 0) === 1;
   ?>
    <tr>
     <td class="small text-muted"><?= e(date('d M Y, h:i:s A', strtotime($event['created_at']))) ?></td>
     <td>
       <div class="fw-semibold d-flex align-items-center gap-1 flex-wrap">
         <span><?= e($event['student_name']) ?></span>
         <?php if ($isStuBlocked): ?><span class="badge bg-danger" title="<?= e($event['quiz_block_reason'] ?? '') ?>">Blocked</span><?php endif; ?>
       </div>
       <small class="text-muted">User #<?= (int)$event['user_id'] ?></small>
     </td>
     <td><div class="fw-semibold"><?= e($event['quiz_title']) ?></div><small class="text-muted">Attempt #<?= (int)$event['attempt_id'] ?></small></td>
     <td><span class="badge bg-surface-2 text-body"><?= e(str_replace('_',' ', $event['event_type'])) ?></span><div class="small text-muted mt-1"><?= e($event['details']) ?></div></td>
     <td class="text-nowrap"><?= (int)$event['attempt_event_count'] ?> / <?= $threshold ?></td>
     <td><span class="badge <?= $event['severity']==='warning'?'bg-warning text-dark':'bg-secondary' ?>"><?= e(ucfirst($event['severity'])) ?></span></td>
     <td>
      <div class="d-flex flex-column gap-2" style="min-width:155px; max-width:240px;">
      <?php if ($isReviewed): ?><span class="text-success small"><i class="bi bi-check-circle me-1"></i>Reviewed</span><?php else: ?>
       <form method="post" class="d-flex flex-column gap-1">
        <?= csrf_field() ?><input type="hidden" name="action" value="review_event"><input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
        <input type="text" name="review_note" class="form-control form-control-sm" maxlength="1000" placeholder="Optional review note">
        <button class="btn btn-sm btn-outline-primary" type="submit">Mark reviewed</button>
       </form>
      <?php endif; ?>
       <button type="button" class="btn btn-sm <?= $isStuBlocked ? 'btn-success' : 'btn-outline-danger' ?>" data-bs-toggle="modal" data-bs-target="#secBlockModal<?= (int)$event['id'] ?>">
         <i class="bi bi-<?= $isStuBlocked ? 'unlock' : 'slash-circle' ?> me-1"></i><?= $isStuBlocked ? 'Unblock Student' : 'Block Student' ?>
       </button>
      </div>
     </td>
    </tr>
   <?php endforeach; ?>
   </tbody>
  </table>
 </div>
</div>
<?php foreach ($events as $event): $isStuBlocked = (int)($event['quiz_blocked'] ?? 0) === 1; ?>
<div class="modal fade" id="secBlockModal<?= (int)$event['id'] ?>" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="toggle_quiz_block">
        <input type="hidden" name="student_id" value="<?= (int)$event['user_id'] ?>">
        <input type="hidden" name="quiz_blocked" value="<?= $isStuBlocked ? '0' : '1' ?>">
        <div class="modal-header">
          <h5 class="modal-title"><?= $isStuBlocked ? 'Unblock Student' : 'Block Student' ?>: <?= e($event['student_name']) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <?php if ($isStuBlocked && !empty($event['quiz_block_reason'])): ?>
            <div class="alert alert-warning small">Current block reason: <?= e($event['quiz_block_reason']) ?></div>
          <?php endif; ?>
          <label class="form-label fw-semibold" for="secBlockReason<?= (int)$event['id'] ?>">Reason (mandatory) *</label>
          <textarea id="secBlockReason<?= (int)$event['id'] ?>" name="block_reason" class="form-control" rows="3" required maxlength="255" placeholder="<?= $isStuBlocked ? 'Reason for restoring quiz access...' : 'e.g., Security violation recorded on Attempt #' . (int)$event['attempt_id'] ?>"></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn <?= $isStuBlocked ? 'btn-success' : 'btn-danger' ?>">
            <?= $isStuBlocked ? 'Confirm Unblock' : 'Confirm Block' ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php
if ($isSuperAdmin) {
    echo '</main></div></div>';
    include __DIR__ . '/includes/footer.php';
} else {
    portal_footer();
}
