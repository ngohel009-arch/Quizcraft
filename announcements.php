<?php
/**
 * QuizCraft - Student Announcements Page
 * Displays announcements targeted to the logged-in student.
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();

// Students only on this page
if ($user['role'] !== 'user') {
    redirect(role_home_url());
}

$userId = (int) $user['id'];
$collegeId = (int) ($user['college_id'] ?? 0);
$departmentId = (int) ($user['department_id'] ?? 0);

$params = [$collegeId, $departmentId];
$types = 'ii';

$announcements = db_all($conn, "
    SELECT
        a.id, a.title, a.message, a.priority, a.created_at,
        u.name AS author_name
    FROM announcements a
    JOIN users u ON u.id = a.created_by
    WHERE
        a.status = 'published'
        AND (a.start_date IS NULL OR a.start_date <= NOW())
        AND (a.end_date IS NULL OR a.end_date >= NOW())
        AND (
            -- Global announcement
            (a.college_id IS NULL AND a.department_id IS NULL)
            -- College-wide announcement
            OR (a.college_id = ? AND a.department_id IS NULL)
            -- Department-specific announcement
            OR (a.department_id = ?)
        )
    ORDER BY a.priority DESC, a.created_at DESC
", $types, $params);

$page_title = 'Announcements';
portal_header($page_title, 'student');
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="hero-title mb-1" style="font-size:2.2rem;">Announcements</h1>
        <p class="text-muted mb-0">Important updates and notices from the college.</p>
    </div>
</div>

<?php if (empty($announcements)): ?>
    <div class="qc-card text-center py-5">
        <div class="qc-icon mx-auto"><i class="bi bi-megaphone display-5 d-block mb-3 opacity-50"></i></div>
        <h5>No active announcements right now.</h5>
        <p class="text-muted mb-0">Check back later for updates.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($announcements as $ann):
            $priorityClass = match($ann['priority']) {
                'high', 'mandatory' => 'border-danger',
                'normal' => 'border-primary',
                default => 'border-secondary'
            };
        ?>
            <div class="col-12">
                <div class="qc-card <?= $priorityClass ?>" style="border-left-width: 4px;">
                    <h5 class="mb-1"><?= e($ann['title']) ?></h5>
                    <p class="text-muted small mb-2">By <?= e($ann['author_name']) ?> on <?= e(nice_date($ann['created_at'])) ?></p>
                    <p class="mb-0"><?= nl2br(e($ann['message'])) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php portal_footer(); ?>