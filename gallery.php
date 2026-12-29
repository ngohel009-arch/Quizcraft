<?php
/**
 * QuizCraft - User Gallery (Admins, Teachers, Students)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/portal.php';
require_login();

// Fetch all users with role and avatar info
$users = db_all($conn, "SELECT u.id, u.name, u.role, p.avatar, p.avatar_frame FROM users u JOIN user_profiles p ON p.user_id = u.id WHERE p.avatar IS NOT NULL AND p.avatar != '' AND p.avatar != 'default.png' ORDER BY u.role, u.name");

$grouped = [];
foreach ($users as $u) {
    $role = $u['role'] ?? 'Student';
    $grouped[$role][] = $u;
}

$page_title = 'User Gallery';
portal_header($page_title, 'student');
?>
<div class="qc-card p-4 shadow-sm">
    <h3 class="mb-4 text-white">User Gallery</h3>
    <?php foreach ($grouped as $role => $list): ?>
        <h4 class="text-amber mb-3"><?= e($role) ?></h4>
        <div class="row g-3 mb-4">
            <?php foreach ($list as $u): ?>
                <div class="col-6 col-sm-4 col-md-3">
                    <div class="card bg-surface-2 text-center p-2">
                        <?= render_avatar($u, 80, ['frame' => $u['avatar_frame'] ?? '', 'show_badge' => false]) ?>
                        <div class="mt-2 text-white small"><?= e($u['name']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php portal_footer(); ?>
