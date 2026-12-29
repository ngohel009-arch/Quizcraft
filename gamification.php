<?php
/**
 * QuizCraft - Learning Progress dashboard
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/gamification.php';
require_login();

$user = current_user();
$userId = (int) $user['id'];

[$currentLevel, $nextLevel, $levelProgress, $nextLevelXp] = get_level_progress($user);
$levelNames = [1 => 'Rookie', 5 => 'Explorer', 10 => 'Scholar', 20 => 'Expert', 30 => 'Master', 50 => 'Grand Scholar'];
$levelName = $levelNames[$currentLevel] ?? 'Learner';
$levels = array_keys(get_level_map());
sort($levels);
$stage = array_search($currentLevel, $levels, true);
$stage = $stage === false ? 1 : $stage + 1;
$streak = current_streak($conn, $userId);
$bestStreak = (int) db_scalar($conn, "
    SELECT COALESCE(MAX(day_count), 0) FROM (
        SELECT attempted_day, @run := IF(@previous_day = DATE_SUB(attempted_day, INTERVAL 1 DAY), @run + 1, 1) AS day_count,
               @previous_day := attempted_day
        FROM (
            SELECT DISTINCT DATE(attempted_at) AS attempted_day
            FROM results WHERE user_id = ? ORDER BY attempted_day ASC
        ) days CROSS JOIN (SELECT @run := 0, @previous_day := NULL) vars
    ) streaks", 'i', [$userId]);

$mastery = db_all($conn, '
    SELECT um.mastery_percentage, c.name, c.icon
    FROM user_mastery um JOIN categories c ON c.id = um.category_id
    WHERE um.user_id = ? ORDER BY um.mastery_percentage DESC, c.name ASC LIMIT 5', 'i', [$userId]);
$achievementRows = db_all($conn, '
    SELECT a.title, a.description, a.icon, ua.id AS unlocked_id
    FROM achievements a
    LEFT JOIN user_achievements ua ON ua.achievement_id = a.id AND ua.user_id = ?
    ORDER BY ua.id IS NULL, a.xp_reward ASC LIMIT 4', 'i', [$userId]);
$unlockedCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM user_achievements WHERE user_id = ?', 'i', [$userId]);
$achievementTotal = (int) db_scalar($conn, 'SELECT COUNT(*) FROM achievements');

$page_title = 'Learning Progress';
portal_header($page_title, 'student');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-controller text-amber"></i> Learning Progress</h2>
        <p class="text-muted mb-0">Track your XP, level, streaks, and achievements.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="qc-card mb-4">
            <h5 class="mb-3">Level <?= $currentLevel ?>: <?= e($levelName) ?></h5>
            <div class="d-flex justify-content-between fw-semibold mb-1 small">
                <span><?= (int) $user['xp'] ?> XP</span>
                <span class="text-muted"><?= $nextLevel ? 'Next Level: ' . $nextLevelXp . ' XP' : 'Maximum level reached' ?></span>
            </div>
            <div class="progress" style="height: 12px;">
                <div class="progress-bar bg-warning" style="width: <?= max(0, min(100, $levelProgress)) ?>%"></div>
            </div>
        </div>

        <div class="qc-card mb-4">
            <h5 class="mb-3"><i class="bi bi-lightbulb-fill text-warning me-2"></i>Confidence vs Accuracy</h5>
            <p class="text-muted small">This feature is coming soon and will help you identify hidden knowledge gaps.</p>
            <div class="qc-confidence-grid" style="opacity: 0.5;">
                <?php foreach ([['Strong Knowledge', 'High confidence + correct'], ['Hidden Gap', 'High confidence + incorrect'], ['Lucky Answer', 'Low confidence + correct'], ['Learning Opportunity', 'Low confidence + incorrect']] as $metric): ?>
                <div class="qc-confidence-tile" style="background: var(--qc-surface-2); text-align:center; padding: 1rem;">
                    <h6 class="small text-muted"><?= e($metric[0]) ?></h6>
                    <div class="fs-4 fw-bold">0</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="qc-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0"><i class="bi bi-brain-fill text-pink me-2"></i>Subject Mastery</h5>
                <a class="small" href="<?= e(base_url('mastery.php')) ?>">View All</a>
            </div>
            <?php if (!$mastery): ?>
            <p class="text-muted mb-0">Take quizzes to build subject mastery.</p>
            <?php else: foreach ($mastery as $subject): $percent = max(0, min(100, (float) $subject['mastery_percentage'])); ?>
            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                    <span><i class="bi <?= e($subject['icon'] ?: 'bi-book') ?> me-2"></i><?= e($subject['name']) ?></span>
                    <strong><?= round($percent) ?>%</strong>
                </div>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar" style="width:<?= $percent ?>%"></div>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="qc-card mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="mb-0"><i class="bi bi-fire text-danger me-2"></i>Learning Streak</h5>
                <strong class="fs-5"><?= $streak ?> <?= $streak === 1 ? 'day' : 'days' ?></strong>
            </div>
            <p class="text-muted small mb-0">Best: <?= $bestStreak ?> <?= $bestStreak === 1 ? 'day' : 'days' ?></p>
        </div>
        <div class="qc-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0"><i class="bi bi-trophy-fill text-warning me-2"></i>Achievements</h5>
                <span class="text-muted small"><?= $unlockedCount ?> / <?= $achievementTotal ?></span>
            </div>
            <?php if (!$achievementRows): ?><p class="text-muted mb-0">Achievements will appear here as you learn.</p>
            <?php else: foreach ($achievementRows as $achievement): $isUnlocked = !empty($achievement['unlocked_id']); ?>
            <div class="d-flex align-items-center gap-3 py-2 <?= $isUnlocked ? '' : 'opacity-50' ?>">
                <span class="qc-icon mb-0" style="width:38px; height:38px; font-size:1rem; background: <?= $isUnlocked ? 'var(--qc-amber-soft)' : 'var(--qc-surface-2)' ?>; color: <?= $isUnlocked ? 'var(--qc-amber)' : 'var(--qc-muted)' ?>"><i class="bi <?= e($achievement['icon'] ?: 'bi-award') ?>"></i></span>
                <div class="flex-grow-1">
                    <strong class="small d-block"><?= e($achievement['title']) ?></strong>
                    <small class="text-muted" style="font-size: 0.7rem;"><?= e($achievement['description']) ?></small>
                </div>
                <span class="qc-badge <?= $isUnlocked ? 'badge-pass' : 'badge-fail' ?>"><?= $isUnlocked ? 'Unlocked' : 'Locked' ?></span>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
<?php
portal_footer();
?>
