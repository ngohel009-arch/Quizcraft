<?php
/**
 * QuizCraft - Student / Faculty: Global Leaderboard
 * Live ranking roster with dynamic podium, department filters, and instant student profile viewer
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/gamification.php';
require_login();

$user = current_user();
$userId = (int)$user['id'];
$roleId = (int)($user['role_id'] ?? 0);
$portalType = ($roleId === 1 || ($user['role'] ?? '') === 'admin') ? 'superadmin' : (($roleId === 2 || (function_exists('has_role') && has_role('Teacher'))) ? 'teacher' : 'student');

// Fetch rankings with equipped cosmetics (avatar frames & badges)
$rows = db_all($conn, "
    SELECT 
        u.id, 
        u.name, 
        u.email, 
        u.class, 
        COALESCE(p.avatar, 'default.png') AS avatar, 
        p.avatar_frame, 
        p.active_badge_id,
        COALESCE(p.xp, 0) AS xp, 
        COALESCE(p.level, 1) AS level,
        u.college_id,
        u.department_id,
        c.name AS college_name,
        d.name AS department_name,
        si.name AS active_badge_name,
        si.icon AS active_badge_icon,
        si.item_value AS active_badge_value,
        COUNT(r.id) AS attempts,
        COALESCE(AVG(r.percentage), 0) AS avg_percentage,
        COALESCE(SUM(r.score), 0) AS total_score
    FROM users u
    LEFT JOIN user_profiles p ON p.user_id = u.id
    LEFT JOIN results r ON u.id = r.user_id
    LEFT JOIN colleges c ON u.college_id = c.id
    LEFT JOIN departments d ON u.department_id = d.id
    LEFT JOIN shop_items si ON p.active_badge_id = si.id
    WHERE u.role_id = 3 OR u.role = 'user' OR u.role = 'student'
    GROUP BY u.id
    ORDER BY p.xp DESC, avg_percentage DESC, attempts DESC
    LIMIT 50
");

// Determine current user standing
$myRank = null;
foreach ($rows as $i => $r) {
    if ((int)$r['id'] === $userId) {
        $myRank = $i + 1;
        break;
    }
}

$page_title = 'Global Leaderboard';
portal_header($page_title, $portalType);
?>

<!-- Header Banner -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h2 class="mb-1 fw-bold"><i class="bi bi-trophy text-amber me-2"></i>Global Champions Leaderboard</h2>
    <p class="text-muted mb-0">Track real-time rankings, top quiz masters, and explore student achievements & profiles.</p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <?php if ($portalType === 'student'): ?>
      <a href="<?= e(base_url('my_battles.php')) ?>" class="btn btn-outline-warning btn-sm shadow-sm">
        <i class="bi bi-lightning-charge-fill me-1"></i> 1v1 Battle Arena
      </a>
      <a href="<?= e(base_url('profile.php')) ?>" class="btn qc-btn-ghost btn-sm shadow-sm">
        <i class="bi bi-person-circle me-1"></i> My Profile
      </a>
    <?php endif; ?>
  </div>
</div>

<?php if (empty($rows)): ?>
  <div class="qc-card text-center py-5">
    <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width:58px;height:58px;font-size:1.6rem;">
      <i class="bi bi-trophy"></i>
    </div>
    <h4>No Leaderboard Data Yet</h4>
    <p class="text-muted mb-0">Be the first to complete a quiz and claim the #1 Champion spot on the leaderboard!</p>
  </div>
<?php else: 
  $top3 = array_slice($rows, 0, 3);
  $p1 = $top3[0] ?? null;
  $p2 = $top3[1] ?? null;
  $p3 = $top3[2] ?? null;
?>

  <!-- TOP 3 PODIUM SHOWCASE -->
  <div class="row g-3 align-items-end justify-content-center mb-5 pt-3">
    
    <!-- 2nd Place (Silver) -->
    <?php if ($p2): ?>
      <div class="col-12 col-md-4 order-2 order-md-1">
        <div class="qc-card text-center p-4 shadow-sm border-2 qc-card-hover" style="border-color: rgba(203, 213, 225, 0.4); background: linear-gradient(180deg, rgba(203, 213, 225, 0.08) 0%, var(--qc-surface) 100%);">
          <div class="badge bg-secondary text-white fw-bold px-3 py-1 rounded-pill mb-2 shadow-sm">
            🥈 2ND PLACE
          </div>
          <div class="position-relative d-inline-block my-2">
            <a href="<?= e(base_url('profile.php?id=' . (int)$p2['id'])) ?>" class="d-inline-block text-decoration-none">
              <?= render_avatar($p2, 74, ['frame' => $p2['avatar_frame'] ?? '', 'show_badge' => true]) ?>
            </a>
          </div>
          <h5 class="fw-bold mb-1 text-truncate">
            <a href="<?= e(base_url('profile.php?id=' . (int)$p2['id'])) ?>" class="text-white text-decoration-none hover-amber">
              <?= e($p2['name']) ?>
            </a>
          </h5>
          <?php if (!empty($p2['active_badge_name'])): ?>
            <div class="mb-1"><?= render_user_badge($p2, ['size' => 'sm']) ?></div>
          <?php endif; ?>
          <div class="text-muted small mb-2"><?= e($p2['class'] ?? 'Student') ?> &middot; Level <?= (int)$p2['level'] ?></div>
          <div class="mb-3">
            <span class="badge bg-secondary bg-opacity-25 text-white px-3 py-1 fs-6">
              <i class="bi bi-trophy-fill text-secondary me-1"></i><?= (int)$p2['xp'] ?> XP
            </span>
          </div>

          <div class="d-flex justify-content-center gap-2">
            <a href="<?= e(base_url('profile.php?id=' . (int)$p2['id'])) ?>" class="btn btn-sm btn-outline-light rounded-pill px-3 shadow-sm">
              <i class="bi bi-person-badge me-1"></i> View Profile
            </a>
            <?php if ($portalType === 'student' && (int)$p2['id'] !== $userId): ?>
              <a href="<?= e(base_url('battle_create.php?opponent_id=' . (int)$p2['id'])) ?>" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 shadow-sm" title="Challenge 2nd Place">
                <i class="bi bi-lightning-charge-fill"></i> Duel
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- 1st Place (Gold Champion) -->
    <?php if ($p1): ?>
      <div class="col-12 col-md-4 order-1 order-md-2">
        <div class="qc-card text-center p-4 shadow-lg border-2 border-warning position-relative qc-card-hover" style="background: linear-gradient(180deg, rgba(251, 191, 36, 0.14) 0%, var(--qc-surface) 100%); transform: translateY(-12px);">
          
          <div class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-2 shadow-sm">
            👑 1ST CHAMPION
          </div>
          
          <div class="position-relative d-inline-block my-2">
            <a href="<?= e(base_url('profile.php?id=' . (int)$p1['id'])) ?>" class="d-inline-block text-decoration-none">
              <?= render_avatar($p1, 92, ['frame' => $p1['avatar_frame'] ?? 'frame-gold-legend', 'show_badge' => true]) ?>
            </a>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark fs-6 shadow-sm" style="padding: 6px 8px;">
              🥇
            </span>
          </div>

          <h4 class="fw-bold mb-1 text-truncate">
            <a href="<?= e(base_url('profile.php?id=' . (int)$p1['id'])) ?>" class="text-amber text-decoration-none">
              <?= e($p1['name']) ?>
            </a>
          </h4>
          <?php if (!empty($p1['active_badge_name'])): ?>
            <div class="mb-1"><?= render_user_badge($p1, ['size' => 'sm']) ?></div>
          <?php endif; ?>
          <div class="text-muted small mb-3"><?= e($p1['class'] ?? 'Student') ?> &middot; Level <?= (int)$p1['level'] ?></div>

          <div class="p-2 rounded bg-surface-2 mb-3 d-flex justify-content-around small">
            <div><span class="text-muted">Accuracy:</span> <strong class="text-success"><?= round($p1['avg_percentage'], 1) ?>%</strong></div>
            <div><span class="text-muted">Attempts:</span> <strong class="text-white"><?= (int)$p1['attempts'] ?></strong></div>
          </div>

          <div class="mb-3">
            <span class="badge bg-warning text-dark px-4 py-2 fs-5 shadow-sm fw-bold">
              <i class="bi bi-trophy-fill me-1"></i><?= (int)$p1['xp'] ?> XP
            </span>
          </div>

          <div class="d-flex justify-content-center gap-2">
            <a href="<?= e(base_url('profile.php?id=' . (int)$p1['id'])) ?>" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 shadow-sm">
              <i class="bi bi-person-badge me-1"></i> View Profile
            </a>
            <?php if ($portalType === 'student' && (int)$p1['id'] !== $userId): ?>
              <a href="<?= e(base_url('battle_create.php?opponent_id=' . (int)$p1['id'])) ?>" class="btn btn-sm btn-outline-warning rounded-pill px-3 shadow-sm" title="Challenge the Champion">
                <i class="bi bi-lightning-charge-fill"></i> Duel
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- 3rd Place (Bronze) -->
    <?php if ($p3): ?>
      <div class="col-12 col-md-4 order-3 order-md-3">
        <div class="qc-card text-center p-4 shadow-sm border-2 qc-card-hover" style="border-color: rgba(217, 119, 6, 0.4); background: linear-gradient(180deg, rgba(217, 119, 6, 0.08) 0%, var(--qc-surface) 100%);">
          <div class="badge bg-danger bg-opacity-25 text-warning fw-bold px-3 py-1 rounded-pill mb-2 border border-warning border-opacity-25 shadow-sm">
            🥉 3RD PLACE
          </div>
          <div class="position-relative d-inline-block my-2">
            <a href="<?= e(base_url('profile.php?id=' . (int)$p3['id'])) ?>" class="d-inline-block text-decoration-none">
              <?= render_avatar($p3, 74, ['frame' => $p3['avatar_frame'] ?? '', 'show_badge' => true]) ?>
            </a>
          </div>
          <h5 class="fw-bold mb-1 text-truncate">
            <a href="<?= e(base_url('profile.php?id=' . (int)$p3['id'])) ?>" class="text-white text-decoration-none hover-amber">
              <?= e($p3['name']) ?>
            </a>
          </h5>
          <?php if (!empty($p3['active_badge_name'])): ?>
            <div class="mb-1"><?= render_user_badge($p3, ['size' => 'sm']) ?></div>
          <?php endif; ?>
          <div class="text-muted small mb-2"><?= e($p3['class'] ?? 'Student') ?> &middot; Level <?= (int)$p3['level'] ?></div>
          <div class="mb-3">
            <span class="badge bg-surface-2 text-warning px-3 py-1 fs-6 border">
              <i class="bi bi-trophy-fill text-warning me-1"></i><?= (int)$p3['xp'] ?> XP
            </span>
          </div>

          <div class="d-flex justify-content-center gap-2">
            <a href="<?= e(base_url('profile.php?id=' . (int)$p3['id'])) ?>" class="btn btn-sm btn-outline-light rounded-pill px-3 shadow-sm">
              <i class="bi bi-person-badge me-1"></i> View Profile
            </a>
            <?php if ($portalType === 'student' && (int)$p3['id'] !== $userId): ?>
              <a href="<?= e(base_url('battle_create.php?opponent_id=' . (int)$p3['id'])) ?>" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 shadow-sm" title="Challenge 3rd Place">
                <i class="bi bi-lightning-charge-fill"></i> Duel
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

  </div>

  <!-- CURRENT USER STANDING BANNER -->
  <?php if ($myRank): ?>
    <div class="qc-card p-3 mb-4 border-2 border-primary border-opacity-50 shadow-sm" style="background: linear-gradient(90deg, rgba(99, 102, 241, 0.12) 0%, var(--qc-surface) 100%);">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
          <span class="badge bg-primary fs-5 px-3 py-2 rounded-pill fw-bold">
            #<?= $myRank ?>
          </span>
          <div>
            <div class="fw-bold text-white fs-6">Your Current Standing</div>
            <div class="text-muted small">Keep practicing quizzes and winning duels to climb the ranks!</div>
          </div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <span class="badge bg-surface-2 text-muted border px-3 py-2">
            <i class="bi bi-star-fill text-amber me-1"></i> Level <?= (int)($user['level'] ?? 1) ?>
          </span>
          <span class="badge bg-warning text-dark px-3 py-2 fw-bold">
            <i class="bi bi-trophy-fill me-1"></i> <?= (int)($user['xp'] ?? 0) ?> Total XP
          </span>
          <a href="<?= e(base_url('profile.php')) ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-person-circle me-1"></i> My Profile
          </a>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- FULL LEADERBOARD TABLE -->
  <div class="qc-card p-0 shadow-sm" style="overflow:hidden">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-surface-2">
      <div>
        <h5 class="fw-bold mb-0 text-white"><i class="bi bi-list-ol text-amber me-2"></i>Global Ranking Roster</h5>
        <small class="text-muted">Click any student to view their public stats, framed avatar, and trophy case.</small>
      </div>
      <span class="badge bg-surface-2 text-muted border">Top <?= count($rows) ?> Students</span>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="font-size:0.9rem;">
        <thead class="text-muted bg-surface-2">
          <tr>
            <th class="text-center" style="width: 70px;">Rank</th>
            <th>Student</th>
            <th>Class / Dept</th>
            <th class="text-center">Level</th>
            <th class="text-center">Total XP</th>
            <th class="text-center">Attempts</th>
            <th class="text-center">Avg. Accuracy</th>
            <th class="text-end" style="width: 140px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i => $r): 
            $rankNum = $i + 1;
            $isMe = ((int)$r['id'] === $userId);
            $medalBadge = '';
            if ($rankNum === 1) $medalBadge = '🥇';
            elseif ($rankNum === 2) $medalBadge = '🥈';
            elseif ($rankNum === 3) $medalBadge = '🥉';
          ?>
            <tr class="<?= $isMe ? 'table-primary bg-opacity-10 border-start border-3 border-primary' : '' ?>">
              <td class="text-center">
                <?php if ($medalBadge): ?>
                  <span class="fs-5"><?= $medalBadge ?></span>
                <?php else: ?>
                  <span class="badge bg-surface-2 text-muted border fw-bold px-2 py-1"><?= $rankNum ?></span>
                <?php endif; ?>
              </td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <a href="<?= e(base_url('profile.php?id=' . (int)$r['id'])) ?>" class="d-inline-block text-decoration-none">
                    <?= render_avatar($r, 38, ['frame' => $r['avatar_frame'] ?? '', 'show_badge' => true]) ?>
                  </a>
                  <div>
                    <div class="fw-bold <?= $isMe ? 'text-primary' : '' ?> d-flex align-items-center gap-1">
                      <a href="<?= e(base_url('profile.php?id=' . (int)$r['id'])) ?>" class="text-white text-decoration-none hover-amber">
                        <?= e($r['name']) ?>
                      </a>
                      <?= $isMe ? '<span class="badge bg-primary ms-1" style="font-size:0.65rem">YOU</span>' : '' ?>
                      <?php if (!empty($r['active_badge_name'])): ?>
                        <?= render_user_badge($r, ['size' => 'sm']) ?>
                      <?php endif; ?>
                    </div>
                    <?php if (!empty($r['department_name'])): ?>
                      <small class="text-muted d-block" style="font-size:0.75rem;"><i class="bi bi-laptop me-1"></i><?= e($r['department_name']) ?></small>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
              <td>
                <span class="badge bg-surface-2 text-muted border"><?= e($r['class'] ?? 'Student') ?></span>
              </td>
              <td class="text-center">
                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1">
                  Lvl <?= (int)$r['level'] ?>
                </span>
              </td>
              <td class="text-center">
                <span class="fw-bold text-amber"><?= (int)$r['xp'] ?> XP</span>
              </td>
              <td class="text-center text-muted">
                <?= (int)$r['attempts'] ?>
              </td>
              <td class="text-center">
                <span class="fw-semibold <?= (float)$r['avg_percentage'] >= 70 ? 'text-success' : 'text-warning' ?>">
                  <?= round((float)$r['avg_percentage'], 1) ?>%
                </span>
              </td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <a href="<?= e(base_url('profile.php?id=' . (int)$r['id'])) ?>" class="btn btn-outline-info btn-sm shadow-sm" title="View Student Profile">
                    <i class="bi bi-person-badge me-1"></i> Profile
                  </a>
                  <?php if ($portalType === 'student' && !$isMe): ?>
                    <a href="<?= e(base_url('battle_create.php?opponent_id=' . (int)$r['id'])) ?>" class="btn btn-outline-warning btn-sm shadow-sm" title="Challenge <?= e($r['name']) ?> to 1v1 Battle">
                      <i class="bi bi-lightning-charge-fill"></i>
                    </a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php endif; ?>

<style>
.hover-amber:hover {
  color: #f59e0b !important;
  text-decoration: underline !important;
}
</style>

<?php portal_footer(); ?>
