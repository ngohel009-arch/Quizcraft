<?php
/**
 * QuizCraft - Student: Achievements & Mastery Trophies
 * Features level progression, milestone rewards, unlocked glowing badges, and streaks
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$userId = (int)$user['id'];

$all_achievements = db_all($conn, 'SELECT * FROM achievements ORDER BY xp_reward ASC');
$my_achievements_raw = db_all($conn, 'SELECT achievement_id, unlocked_at FROM user_achievements WHERE user_id = ?', 'i', [$userId]);
$my_unlocked_map = [];
foreach ($my_achievements_raw as $ma) {
    $my_unlocked_map[(int)$ma['achievement_id']] = $ma['unlocked_at'];
}

$badges = [];
foreach ($all_achievements as $a) {
    $isUnlocked = isset($my_unlocked_map[(int)$a['id']]);
    $badges[] = [
        'id' => (int)$a['id'],
        'title' => $a['title'],
        'desc' => $a['description'],
        'icon' => $a['icon'] ?: 'bi-award',
        'xp_reward' => (int)($a['xp_reward'] ?? 50),
        'unlocked' => $isUnlocked,
        'unlocked_at' => $isUnlocked ? $my_unlocked_map[(int)$a['id']] : null
    ];
}

$unlockedCount = count($my_unlocked_map);
$totalCount = count($all_achievements);
$progressPct = $totalCount > 0 ? round(($unlockedCount / $totalCount) * 100) : 0;

$userLevel = (int)($user['level'] ?? 1);
$userXp = (int)($user['xp'] ?? 0);
$nextLevelXp = $userLevel * 200;
$levelProgress = min(100, round(($userXp % 200) / 200 * 100));

$page_title = 'Achievements & Honors';
portal_header($page_title, 'student');
?>

<!-- Header -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h2 class="mb-1 fw-bold"><i class="bi bi-award-fill text-amber me-2"></i>Achievements & Honors</h2>
    <p class="text-muted mb-0">Unlock exclusive badges, level milestones, and coin bonuses by testing your knowledge.</p>
  </div>
  <a href="<?= e(base_url('shop.php')) ?>" class="btn qc-btn-ghost btn-sm shadow-sm">
    <i class="bi bi-shop me-1"></i> Rewards Shop
  </a>
</div>

<!-- Level Progress Card -->
<div class="qc-card p-4 mb-4 shadow-sm" style="background: linear-gradient(135deg, rgba(251, 191, 36, 0.1) 0%, var(--qc-surface) 100%);">
  <div class="row g-3 align-items-center">
    <div class="col-12 col-md-8">
      <div class="d-flex align-items-center gap-3 mb-2">
        <div class="qc-icon mb-0 bg-warning text-dark fw-bold" style="width:48px;height:48px;font-size:1.4rem;">
          <?= $userLevel ?>
        </div>
        <div>
          <h5 class="fw-bold mb-0">Level <?= $userLevel ?> Scholar</h5>
          <div class="text-muted small"><?= $userXp ?> Total XP &middot; <?= (200 - ($userXp % 200)) ?> XP to Level <?= $userLevel + 1 ?></div>
        </div>
      </div>
      <div class="progress" style="height: 10px;">
        <div class="progress-bar bg-warning" role="progressbar" style="width: <?= $levelProgress ?>%;" aria-valuenow="<?= $levelProgress ?>" aria-valuemin="0" aria-valuemax="100"></div>
      </div>
    </div>
    <div class="col-12 col-md-4 text-md-end">
      <div class="d-flex justify-content-md-end gap-2">
        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-3 py-2">
          <i class="bi bi-coin text-amber me-1"></i> <?= (int)($user['coins'] ?? 0) ?> Coins
        </span>
        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2">
          <i class="bi bi-trophy-fill me-1"></i> <?= $unlockedCount ?> / <?= $totalCount ?> Badges
        </span>
      </div>
    </div>
  </div>
</div>

<!-- Filter Tabs -->
<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="fw-bold mb-0"><i class="bi bi-grid text-amber me-2"></i>Badges Roster</h5>
  <div class="btn-group btn-group-sm" role="group">
    <button type="button" class="btn btn-outline-secondary active badge-tab" data-filter="all">All (<?= $totalCount ?>)</button>
    <button type="button" class="btn btn-outline-secondary badge-tab" data-filter="unlocked">Unlocked (<?= $unlockedCount ?>)</button>
    <button type="button" class="btn btn-outline-secondary badge-tab" data-filter="locked">Locked</button>
  </div>
</div>

<!-- Badges Grid -->
<div class="row g-4" id="badgesGrid">
  <?php foreach ($badges as $b): 
    $isUnlocked = $b['unlocked'];
  ?>
    <div class="col-6 col-md-4 col-lg-3 badge-card-item" data-status="<?= $isUnlocked ? 'unlocked' : 'locked' ?>">
      <div class="qc-card h-100 text-center p-4 shadow-sm border-2 <?= $isUnlocked ? 'border-warning border-opacity-50' : 'border-secondary border-opacity-25 opacity-75' ?>" style="<?= $isUnlocked ? 'background: linear-gradient(180deg, rgba(251, 191, 36, 0.08) 0%, var(--qc-surface) 100%);' : '' ?>">
        
        <!-- Badge Icon -->
        <div class="qc-icon mx-auto mb-3 <?= $isUnlocked ? 'bg-warning text-dark shadow-sm' : 'bg-surface-2 text-muted border' ?>" style="width: 58px; height: 58px; font-size: 1.6rem;">
          <i class="bi <?= e($b['icon']) ?>"></i>
        </div>

        <h6 class="fw-bold mb-1 <?= $isUnlocked ? 'text-amber' : 'text-white' ?>"><?= e($b['title']) ?></h6>
        <p class="text-muted small flex-grow-1 mb-3" style="font-size: 0.78rem; line-height: 1.45;">
          <?= e($b['desc']) ?>
        </p>

        <!-- Status & Reward -->
        <div class="mt-auto pt-2 border-top">
          <?php if ($isUnlocked): ?>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 w-100 py-1">
              <i class="bi bi-check2-circle me-1"></i> Unlocked
            </span>
          <?php else: ?>
            <span class="badge bg-surface-2 text-muted border w-100 py-1">
              <i class="bi bi-lock me-1"></i> +<?= $b['xp_reward'] ?> XP Reward
            </span>
          <?php endif; ?>
        </div>

      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>
document.querySelectorAll('.badge-tab').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.badge-tab').forEach(b => b.classList.remove('active', 'btn-primary'));
    this.classList.add('active', 'btn-primary');
    const filter = this.dataset.filter;
    document.querySelectorAll('.badge-card-item').forEach(item => {
      if (filter === 'all' || item.dataset.status === filter) {
        item.classList.remove('d-none');
      } else {
        item.classList.add('d-none');
      }
    });
  });
});
</script>

<?php portal_footer(); ?>
