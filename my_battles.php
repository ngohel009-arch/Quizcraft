<?php
/**
 * QuizCraft - Student: 1v1 Real-Time Quiz Battles Hub
 * Features battle stats, incoming invitations with instant Accept/Decline, and battle history
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_role('Student');

$userId = (int)$_SESSION['user_id'];
$user = current_user();

$battles = db_all($conn, "
    SELECT b.*,
           q.title AS quiz_title, q.timer_minutes,
           c.name AS challenger_name, (SELECT avatar FROM user_profiles WHERE user_id=c.id) AS challenger_avatar,
           o.name AS opponent_name, (SELECT avatar FROM user_profiles WHERE user_id=o.id) AS opponent_avatar
    FROM battles b
    JOIN quizzes q ON q.id = b.quiz_id
    JOIN users c ON c.id = b.challenger_id
    JOIN users o ON o.id = b.opponent_id
    WHERE b.challenger_id = ? OR b.opponent_id = ?
    ORDER BY b.created_at DESC
", 'ii', [$userId, $userId]);

$battles = array_values(array_filter($battles, function ($b) use ($conn, $user) { $q=db_one($conn,'SELECT * FROM quizzes WHERE id=?','i',[(int)$b['quiz_id']]); return $q && qc_can_compete($user,$q); }));

// Calculate Battle Statistics
$totalBattles = count($battles);
$completedBattles = array_filter($battles, fn($b) => $b['status'] === 'completed');
$wins = count(array_filter($completedBattles, fn($b) => (int)($b['winner_user_id'] ?? 0) === $userId));
$losses = count(array_filter($completedBattles, fn($b) => (int)($b['winner_user_id'] ?? 0) > 0 && (int)$b['winner_user_id'] !== $userId));
$winRate = count($completedBattles) > 0 ? round(($wins / count($completedBattles)) * 100) : 0;

// Fetch Available Quizzes and Opponents for Challenge Modal
$activeQuizzes = db_all(
    $conn,
    'SELECT q.*, (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.id) AS question_count
     FROM quizzes q
     WHERE q.status = "active" AND q.is_scheduled = 0
     ORDER BY q.title'
);
$activeQuizzes = array_values(array_filter(
    $activeQuizzes,
    fn($q) => (int)($q['question_count'] ?? 0) > 0 && qc_can_compete($user, $q)
));
$classOpponents = db_all($conn, 'SELECT u.id, u.name, COALESCE(p.avatar, "default.png") AS avatar FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id WHERE u.role_id = 3 AND u.account_status = "approved" AND u.class = ? AND u.id != ? AND u.college_id = ? AND u.department_id = ? ORDER BY u.name', 'siii', [$user['class'] ?? '', $userId, (int)$user['college_id'], (int)$user['department_id']]);

$page_title = '1v1 Quiz Battles';
portal_header($page_title, 'student');
?>

<!-- Header -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h2 class="mb-1 fw-bold"><i class="bi bi-lightning-charge-fill text-amber me-2"></i>1v1 Quiz Battles</h2>
    <p class="text-muted mb-0">Challenge classmates to head-to-head live quiz duels and climb the duel rank leaderboard.</p>
  </div>
  <button type="button" class="btn qc-btn btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#newBattleModal">
    <i class="bi bi-plus-lg me-1"></i> Challenge Classmate
  </button>
</div>

<!-- Battle Telemetry KPIs -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon mb-0 bg-primary bg-opacity-10 text-primary" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-lightning-charge-fill"></i>
      </div>
      <div>
        <div class="fs-4 fw-bold"><?= $totalBattles ?></div>
        <div class="text-muted small">Total Duels</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon mb-0 bg-success bg-opacity-10 text-success" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-trophy-fill"></i>
      </div>
      <div>
        <div class="fs-4 fw-bold text-success"><?= $wins ?></div>
        <div class="text-muted small">Victories</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon mb-0 bg-danger bg-opacity-10 text-danger" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-shield-x"></i>
      </div>
      <div>
        <div class="fs-4 fw-bold text-danger"><?= $losses ?></div>
        <div class="text-muted small">Defeats</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon mb-0 bg-warning bg-opacity-10 text-warning" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-percent"></i>
      </div>
      <div>
        <div class="fs-4 fw-bold text-amber"><?= $winRate ?>%</div>
        <div class="text-muted small">Win Rate</div>
      </div>
    </div>
  </div>
</div>

<!-- Battles List -->
<div class="qc-card p-0" style="overflow:hidden">
  <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
    <h5 class="fw-bold mb-0"><i class="bi bi-swords text-amber me-2"></i>Battle Arena Matches</h5>
    <span class="badge bg-surface-2 text-muted border"><?= count($battles) ?> Records</span>
  </div>

  <?php if (empty($battles)): ?>
    <div class="text-center py-5">
      <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width:58px;height:58px;font-size:1.6rem;">
        <i class="bi bi-lightning-charge"></i>
      </div>
      <h5>No battles recorded yet</h5>
      <p class="text-muted mb-3">Send a direct challenge to a fellow student to start your battle streak!</p>
      <button type="button" class="btn qc-btn btn-sm" data-bs-toggle="modal" data-bs-target="#newBattleModal">
        Launch First Duel
      </button>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="qc-table">
        <thead>
          <tr>
            <th>Quiz Subject</th>
            <th>Competitors (VS)</th>
            <th class="text-center">Status</th>
            <th class="text-center">Scores & Outcome</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($battles as $b):
            $iAmChallenger = ((int)$b['challenger_id'] === $userId);
            $oppName = $iAmChallenger ? ($b['is_anonymous'] ? 'Anonymous Player' : $b['opponent_name']) : ($b['is_anonymous'] ? 'Anonymous Player' : $b['challenger_name']);
            $oppAvatar = $iAmChallenger ? $b['opponent_avatar'] : $b['challenger_avatar'];
            
            $myScore  = $iAmChallenger ? $b['challenger_score'] : $b['opponent_score'];
            $oppScore = $iAmChallenger ? $b['opponent_score'] : $b['challenger_score'];

            $isCompleted = ($b['status'] === 'completed');
            $isWinner = ($isCompleted && (int)($b['winner_user_id'] ?? 0) === $userId);
            $isLoser  = ($isCompleted && (int)($b['winner_user_id'] ?? 0) > 0 && (int)$b['winner_user_id'] !== $userId);
            $isTie    = ($isCompleted && $b['winner_user_id'] === null);
          ?>
            <tr>
              <td>
                <div class="fw-bold"><?= e($b['quiz_title']) ?></div>
                <small class="text-muted"><?= e(nice_date($b['created_at'])) ?></small>
              </td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1">You</span>
                  <span class="text-amber fw-bold" style="font-size:0.8rem;">VS</span>
                  <div class="d-flex align-items-center gap-1">
                    <img src="<?= e(base_url('uploads/avatars/' . ($oppAvatar ?: 'default.png'))) ?>" class="rounded-circle" width="24" height="24" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($oppName) ?>&background=random'" alt="Avatar">
                    <span class="small fw-semibold"><?= e($oppName) ?></span>
                  </div>
                </div>
              </td>
              <td class="text-center">
                <?php if ($b['status'] === 'pending'): ?>
                  <span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-hourglass-split me-1"></i>Pending Invitation</span>
                <?php elseif ($b['status'] === 'active'): ?>
                  <span class="badge bg-success px-2 py-1 animate-pulse"><i class="bi bi-play-circle-fill me-1"></i>Live Match</span>
                <?php elseif ($isCompleted): ?>
                  <span class="badge bg-secondary px-2 py-1">Completed</span>
                <?php else: ?>
                  <span class="badge bg-danger px-2 py-1">Declined</span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <?php if ($isCompleted): ?>
                  <div class="small fw-bold">
                    You: <span class="<?= $isWinner ? 'text-success' : ($isLoser ? 'text-danger' : 'text-amber') ?>"><?= $myScore !== null ? (int)$myScore : 0 ?></span>
                    &middot; Opp: <span><?= $oppScore !== null ? (int)$oppScore : 0 ?></span>
                  </div>
                  <?php if ($isWinner): ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 mt-1">🏆 Victory (+50 XP)</span>
                  <?php elseif ($isLoser): ?>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 mt-1">Defeat</span>
                  <?php elseif ($isTie): ?>
                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 mt-1">Draw (+20 XP)</span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="text-muted small">—</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <?php if ($b['status'] === 'pending'): ?>
                  <?php if (!$iAmChallenger): ?>
                    <form method="post" action="<?= e(base_url('battle_join.php')) ?>" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="battle_id" value="<?= (int) $b['id'] ?>">
                      <button class="btn btn-sm btn-success shadow-sm" type="submit"><i class="bi bi-check2 me-1"></i> Accept</button>
                    </form>
                    <form method="post" action="<?= e(base_url('battle_decline.php')) ?>" class="d-inline ms-1">
                      <?= csrf_field() ?>
                      <input type="hidden" name="battle_id" value="<?= (int) $b['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-x me-1"></i> Decline</button>
                    </form>
                  <?php else: ?>
                    <a class="btn btn-sm btn-outline-warning" href="<?= e(base_url('take_quiz_battle.php?battle_id=' . $b['id'])) ?>">
                      <i class="bi bi-hourglass-split me-1"></i> Lobby
                    </a>
                    <form method="post" action="<?= e(base_url('battle_decline.php')) ?>" class="d-inline ms-1" onsubmit="return confirm('Cancel this challenge?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="battle_id" value="<?= (int) $b['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger" type="submit" title="Cancel Challenge"><i class="bi bi-x"></i></button>
                    </form>
                  <?php endif; ?>
                <?php elseif ($b['status'] === 'active'): ?>
                  <a class="btn btn-sm qc-btn shadow" href="<?= e(base_url('take_quiz_battle.php?battle_id=' . $b['id'])) ?>">
                    <i class="bi bi-play-fill me-1"></i> Enter Arena
                  </a>
                <?php elseif ($isCompleted): ?>
                  <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('take_quiz_battle.php?battle_id=' . $b['id'])) ?>">
                    <i class="bi bi-bar-chart me-1"></i> Match Summary
                  </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Challenge Modal -->
<div class="modal fade" id="newBattleModal" tabindex="-1" aria-labelledby="newBattleModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="<?= e(base_url('initiate_battle.php')) ?>">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="newBattleModalLabel">
            <i class="bi bi-lightning-charge-fill text-amber"></i> Challenge a Classmate
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <?php if (empty($activeQuizzes)): ?>
            <div class="alert alert-warning small mb-3">
              <i class="bi bi-info-circle-fill me-1"></i>
              No 1v1 Battle quizzes are released for <strong><?= e($user['class'] ?: 'your semester') ?></strong> yet. Ask your teacher or admin to turn on <strong>"Allow in 1v1 Battles &amp; Practice"</strong> inside an active quiz's settings.
            </div>
          <?php endif; ?>
          <?php if (empty($classOpponents)): ?>
            <div class="alert alert-info small mb-3">
              <i class="bi bi-people-fill me-1"></i>
              No other approved students found in <strong><?= e($user['class'] ?: 'your semester') ?></strong> right now.
            </div>
          <?php endif; ?>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Select Quiz Topic</label>
            <select class="form-select" name="quiz_id" required <?= empty($activeQuizzes) ? 'disabled' : '' ?>>
              <option value="">-- Choose Quiz --</option>
              <?php foreach ($activeQuizzes as $q): ?>
                <option value="<?= (int)$q['id'] ?>"><?= e($q['title']) ?> (<?= (int)($q['question_count'] ?? 0) ?> Qs)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Choose Opponent</label>
            <select class="form-select" name="opponent_id" required <?= empty($classOpponents) ? 'disabled' : '' ?>>
              <option value="">-- Choose a student from <?= e($user['class'] ?? 'Class') ?> --</option>
              <?php foreach ($classOpponents as $opp): ?>
                <option value="<?= (int)$opp['id'] ?>"><?= e($opp['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="is_anonymous" value="1" id="anonCheck">
            <label class="form-check-label small text-muted" for="anonCheck">
              Hide my name (Play in Anonymous Mode)
            </label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn qc-btn btn-sm" <?= (empty($activeQuizzes) || empty($classOpponents)) ? 'disabled' : '' ?>>
            <i class="bi bi-send-fill me-1"></i> Send Challenge
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php portal_footer(); ?>
