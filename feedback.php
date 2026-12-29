<?php
/**
 * QuizCraft - Student & Teacher Feedback Submission
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/portal.php';
require_login();

$me = current_user();
$uid = (int)($me['id'] ?? 0);
$isAdminUser = is_admin() || has_role('Super Admin');
if ($isAdminUser) {
    redirect(base_url('superadmin/feedback.php'));
}

$isTeacherUser = ((int)($me['role_id'] ?? 0) === 2) || has_role('Teacher');
$portal = $isTeacherUser ? 'teacher' : 'student';

$errors = [];
$subjectVal = '';
$messageVal = '';
$ratingVal = 5;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'submit_feedback') {
    csrf_verify();
    $subjectVal = clean_input($_POST['subject'] ?? '');
    $messageVal = clean_input($_POST['message'] ?? '');
    $ratingVal  = (int)($_POST['rating'] ?? 5);

    if (mb_strlen($subjectVal) < 3 || mb_strlen($subjectVal) > 200) {
        $errors[] = 'Please enter a subject between 3 and 200 characters.';
    }
    if (mb_strlen($messageVal) < 10 || mb_strlen($messageVal) > 2000) {
        $errors[] = 'Please write feedback between 10 and 2000 characters.';
    }
    if ($ratingVal < 1 || $ratingVal > 5) {
        $errors[] = 'Rating must be between 1 and 5 stars.';
    }

    if (empty($errors)) {
        $fbId = db_exec(
            $conn,
            'INSERT INTO feedback (user_id, name, email, subject, message, rating, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
            'issssi',
            [$uid, (string)$me['name'], (string)$me['email'], $subjectVal, $messageVal, $ratingVal]
        );
        audit_log($conn, 'FEEDBACK_SUBMITTED', $uid, 'feedback', (int)$fbId, 'Submitted feedback: ' . mb_substr($subjectVal, 0, 80));
        set_flash('success', 'Thank you! Your feedback has been sent to the QuizCraft Admin team.');
        redirect(base_url('feedback.php'));
    }
}

$myFeedback = db_all(
    $conn,
    'SELECT * FROM feedback WHERE user_id = ? ORDER BY created_at DESC LIMIT 20',
    'i',
    [$uid]
);

$page_title = 'Send Feedback';
portal_header($page_title, $portal);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1">
        <?= $isTeacherUser ? 'FACULTY FEEDBACK' : 'STUDENT FEEDBACK' ?>
      </span>
      <span class="text-muted small">Direct to Super Admin Inbox</span>
    </div>
    <h2 class="mb-0 fw-bold">Send Feedback &amp; Suggestions</h2>
    <p class="text-muted small mb-0">Report issues, request improvements, or share your experience with QuizCraft administrators.</p>
  </div>
  <a href="<?= e(role_home_url()) ?>" class="btn qc-btn-ghost btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
  </a>
</div>

<?php if ($flash = get_flash()): ?>
  <div class="alert alert-<?= e($flash['type']) ?> border-0 shadow-sm mb-4">
    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i>
    <?= e($flash['message']) ?>
  </div>
<?php endif; ?>

<?php if ($errors): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-4">
    <ul class="mb-0 ps-3">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="qc-card p-4 h-100">
      <h5 class="fw-bold mb-3"><i class="bi bi-chat-left-quote text-amber me-2"></i>Write Your Feedback</h5>
      <form method="post" action="<?= e(base_url('feedback.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="submit_feedback">

        <div class="mb-3">
          <label class="form-label small fw-semibold">Overall Experience Rating *</label>
          <div class="d-flex flex-wrap gap-2" id="qcRatingPicker">
            <?php for ($r = 5; $r >= 1; $r--): ?>
              <div class="form-check form-check-inline m-0">
                <input class="btn-check" type="radio" name="rating" id="rate<?= $r ?>" value="<?= $r ?>" <?= $ratingVal === $r ? 'checked' : '' ?>>
                <label class="btn btn-sm btn-outline-warning" for="rate<?= $r ?>">
                  <?= $r ?> <i class="bi bi-star-fill"></i>
                </label>
              </div>
            <?php endfor; ?>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold" for="fbSubject">Subject *</label>
          <input type="text" id="fbSubject" name="subject" class="form-control" maxlength="200" required
                 placeholder="e.g., Quiz timer suggestion or UI bug report" value="<?= e($subjectVal) ?>">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold" for="fbMessage">Message *</label>
          <textarea id="fbMessage" name="message" class="form-control" rows="5" maxlength="2000" required
                    placeholder="Describe your feedback, bug details, or feature request clearly..."><?= e($messageVal) ?></textarea>
          <div class="form-text small text-muted">Visible to the QuizCraft Super Admin team along with your account name and role.</div>
        </div>

        <button type="submit" class="btn qc-btn">
          <i class="bi bi-send-fill me-1"></i> Submit Feedback
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="qc-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-clock-history text-info me-2"></i>My Submitted Feedback</h5>
        <span class="badge bg-surface-2 text-muted border"><?= count($myFeedback) ?></span>
      </div>

      <?php if (!$myFeedback): ?>
        <div class="text-center text-muted py-5">
          <i class="bi bi-chat-square-text display-6 d-block mb-2 opacity-50"></i>
          You have not sent any feedback yet.
        </div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3" style="max-height: 460px; overflow-y: auto;">
          <?php foreach ($myFeedback as $fb): ?>
            <div class="p-3 rounded-3 bg-surface-2 border border-secondary border-opacity-25">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <strong class="small"><?= e($fb['subject']) ?></strong>
                <span class="text-amber small text-nowrap">
                  <?php for ($i = 0; $i < 5; $i++): ?>
                    <i class="bi bi-star<?= $i < (int)$fb['rating'] ? '-fill' : '' ?>"></i>
                  <?php endfor; ?>
                </span>
              </div>
              <p class="text-muted small mb-2" style="white-space: pre-line;"><?= e($fb['message']) ?></p>
              <div class="text-muted" style="font-size: 0.72rem;">
                <i class="bi bi-calendar3 me-1"></i><?= e(date('d M Y, h:i A', strtotime($fb['created_at']))) ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php portal_footer(); ?>
