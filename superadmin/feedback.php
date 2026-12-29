<?php
/**
 * QuizCraft - Admin: feedback inbox
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('view_feedback');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (($_POST['action'] ?? '') === 'delete') {
        db_exec($conn, 'DELETE FROM feedback WHERE id = ?', 'i', [(int) ($_POST['id'] ?? 0)]);
        set_flash('success', 'Feedback deleted.');
    }
    redirect(base_url('superadmin/feedback.php'));
}

$feedback = db_all(
    $conn,
    'SELECT f.*, u.role AS sender_role, u.role_id AS sender_role_id
     FROM feedback f
     LEFT JOIN users u ON u.id = f.user_id
     ORDER BY f.created_at DESC'
);
$avgRating = $feedback ? round(array_sum(array_column($feedback, 'rating')) / count($feedback), 1) : 0;

$page_title = 'Feedback';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <div class="qc-admin-main">
      <div class="mb-4">
        <h3 class="mb-0">Feedback inbox</h3>
        <small class="text-muted"><?= count($feedback) ?> message<?= count($feedback) === 1 ? '' : 's' ?> &middot; average rating <?= $avgRating ?>/5</small>
      </div>

      <?php if (!$feedback): ?>
        <div class="qc-card text-center py-5">
          <div class="qc-icon mx-auto"><i class="bi bi-chat-left-quote"></i></div>
          <h5>No feedback yet</h5>
          <p class="text-muted mb-0">Messages sent by students and teachers via Send Feedback appear here.</p>
        </div>
      <?php endif; ?>

      <div class="row g-3">
        <?php foreach ($feedback as $f): ?>
          <div class="col-lg-6">
            <div class="qc-card h-100">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <h6 class="mb-1"><?= e($f['subject']) ?></h6>
                  <div class="text-amber mb-2" style="font-size:.85rem">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                      <i class="bi bi-star<?= $i < (int) $f['rating'] ? '-fill' : '' ?>"></i>
                    <?php endfor; ?>
                  </div>
                </div>
                <form method="post" onsubmit="return confirm('Delete this feedback?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              </div>
              <p class="text-muted small"><?= e($f['message']) ?></p>
              <hr>
              <small class="text-muted">
                <i class="bi bi-person"></i> <?= e($f['name']) ?>
                <?php
                  $fbRoleId = (int)($f['sender_role_id'] ?? 0);
                  $fbRoleLabel = $fbRoleId === 2 || ($f['sender_role'] ?? '') === 'teacher' ? 'Teacher' : ($fbRoleId === 3 || ($f['sender_role'] ?? '') === 'user' ? 'Student' : '');
                  if ($fbRoleLabel !== ''):
                ?>
                  <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 ms-1"><?= e($fbRoleLabel) ?></span>
                <?php endif; ?>
                &middot;
                <i class="bi bi-envelope"></i> <?= e($f['email']) ?> &middot;
                <?= e(nice_date($f['created_at'])) ?>
              </small>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


