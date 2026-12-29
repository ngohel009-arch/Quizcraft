<?php
/**
 * QuizCraft - Mastery Levels Page
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$userId = (int)$user['id'];

$mastery_levels = db_all($conn, '
    SELECT um.mastery_percentage, c.name AS category_name, c.icon AS category_icon
    FROM user_mastery um
    JOIN categories c ON c.id = um.category_id
    WHERE um.user_id = ?
    ORDER BY c.name ASC
', 'i', [$userId]);

$page_title = 'Mastery Levels';
portal_header($page_title, 'student');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-graph-up-arrow text-amber"></i> Subject Mastery</h2>
        <p class="text-muted mb-0">Your calculated proficiency in each subject category.</p>
    </div>
</div>

<?php if (empty($mastery_levels)): ?>
    <div class="qc-card text-center py-5">
        <div class="qc-icon mx-auto"><i class="bi bi-bar-chart-steps"></i></div>
        <h5>No Mastery Data Yet</h5>
        <p class="text-muted mb-0">Complete a few quizzes to start tracking your subject mastery.</p>
    </div>
<?php else: ?>
    <div class="qc-card">
        <?php foreach ($mastery_levels as $mastery):
            $percentage = (float)$mastery['mastery_percentage'];
        ?>
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <h6 class="mb-0"><i class="bi <?= e($mastery['category_icon']) ?> me-2"></i><?= e($mastery['category_name']) ?></h6>
                    <span class="fw-bold"><?= round($percentage) ?>%</span>
                </div>
                <div class="progress" style="height: 10px;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $percentage ?>%;" aria-valuenow="<?= $percentage ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php portal_footer(); ?>