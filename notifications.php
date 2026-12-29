<?php
/**
 * notifications.php — full notification center
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$userId = (int) current_user()['id'];

// Mark one and redirect to link
if (isset($_GET['go'])) {
    $id = (int)$_GET['go'];
    $n = db_one($conn, 'SELECT * FROM notifications WHERE id = ? AND user_id = ?', 'ii', [$id, $userId]);
    if ($n) {
        if (!empty($n['link_url'])) {
            // If it's a relative path (starts with / or a filename), use base_url
            $link = $n['link_url'];
            if (preg_match('/^https?:\/\//i', $link) === 0) {
                $link = base_url(ltrim($link, '/'));
            }
            redirect($link);
        }
    }
    redirect(base_url('notifications.php'));
}

// Mark all
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_all') {
    csrf_verify();
    notification_mark_all_read($conn, $userId);
    set_flash('success', 'All notifications marked as read.');
    redirect(base_url('notifications.php'));
}

// Mark single via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'read_one') {
    csrf_verify();
    notification_mark_read($conn, $userId, (int)($_POST['id'] ?? 0));
    redirect(base_url('notifications.php'));
}

$rows = db_all(
    $conn,
    'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100',
    'i',
    [$userId]
);

$page_title = 'Notifications';
portal_header($page_title, 'student');
?>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <h2 class="mb-1">Notifications</h2>
      <p class="text-muted mb-0">Battle, tournament, certificates and account updates</p>
    </div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="mark_all">
      <button type="submit" class="btn qc-btn-ghost btn-sm">Mark all as read</button>
    </form>
  </div>

  <div class="qc-card p-0 overflow-hidden">
    <?php if (!$rows): ?>
      <div class="text-center text-muted py-5">
        <i class="bi bi-bell display-6 d-block mb-2 opacity-50"></i>
        No notifications yet.
      </div>
    <?php else: foreach ($rows as $n): ?>
      <a href="<?= e(base_url('notifications.php?go=' . (int)$n['id'])) ?>"
         class="d-flex gap-3 px-4 py-3 text-decoration-none border-bottom"
         style="border-color:var(--qc-line)!important;<?= !$n['is_read'] ? 'background:rgba(99,102,241,.08)' : '' ?>">
        <div class="qc-icon mb-0" style="width:40px;height:40px;font-size:1rem">
          <i class="bi <?= e(notification_icon($n['type'])) ?>"></i>
        </div>
        <div class="flex-grow-1">
          <div class="d-flex justify-content-between gap-2">
            <strong class="text-white"><?= e($n['title']) ?></strong>
            <small class="text-muted text-nowrap"><?= e(date('d M Y, h:i A', strtotime($n['created_at']))) ?></small>
          </div>
          <div class="text-muted small"><?= e($n['message']) ?></div>
        </div>
        <?php if (!$n['is_read']): ?>
          <span class="rounded-circle bg-primary align-self-center" style="width:9px;height:9px"></span>
        <?php endif; ?>
      </a>
    <?php endforeach; endif; ?>
  </div>
<?php portal_footer(); ?>
