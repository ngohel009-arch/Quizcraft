<?php
/**
 * take_quiz_battle.php - 1v1 Quiz Battle Screen
 */
require_once __DIR__ . '/includes/auth.php';
require_role('Student');
require_once __DIR__ . '/includes/gamification.php';

$battle_id = (int) ($_GET['battle_id'] ?? $_POST['battle_id'] ?? 0);
$userId = (int) $_SESSION['user_id'];

if ($battle_id <= 0) {
  set_flash('danger', 'Invalid battle selected.');
  redirect(base_url('my_battles.php'));
}

$battle = db_one($conn, '
    SELECT b.*,
           q.title AS quiz_title, q.timer_minutes, q.total_marks, q.difficulty,
           c.name AS challenger_name, (SELECT avatar FROM user_profiles WHERE user_id=c.id) AS challenger_avatar, (SELECT avatar_frame FROM user_profiles WHERE user_id=c.id) AS challenger_avatar_frame,
           o.name AS opponent_name, (SELECT avatar FROM user_profiles WHERE user_id=o.id) AS opponent_avatar, (SELECT avatar_frame FROM user_profiles WHERE user_id=o.id) AS opponent_avatar_frame
    FROM battles b
    JOIN quizzes q ON q.id = b.quiz_id
    JOIN users c ON c.id = b.challenger_id
    JOIN users o ON o.id = b.opponent_id
    WHERE b.id = ?
', 'i', [$battle_id]);

$audienceQuiz = $battle ? db_one($conn, 'SELECT * FROM quizzes WHERE id=?', 'i', [(int)$battle['quiz_id']]) : null;
if (!$battle || !$audienceQuiz || !qc_can_compete(current_user(), $audienceQuiz)) {
  set_flash('danger', 'Battle not found.');
  redirect(base_url('my_battles.php'));
}

if ($userId !== (int) $battle['challenger_id'] && $userId !== (int) $battle['opponent_id']) {
  set_flash('danger', 'You are not part of this battle.');
  redirect(base_url('my_battles.php'));
}

$iAmChallenger = $userId === (int) $battle['challenger_id'];
$oppName = $iAmChallenger
    ? ($battle['is_anonymous'] ? 'Anonymous' : $battle['opponent_name'])
    : ($battle['is_anonymous'] ? 'Anonymous' : $battle['challenger_name']);
$oppAvatar = $iAmChallenger ? $battle['opponent_avatar'] : $battle['challenger_avatar'];
$oppFrame = $iAmChallenger ? ($battle['opponent_avatar_frame'] ?? '') : ($battle['challenger_avatar_frame'] ?? '');
$myName = current_user()['name'];
$myAvatar = current_user()['avatar'] ?? '';
$myFrame = current_user()['avatar_frame'] ?? '';

/* ==========================================================
   1. BATTLE STATUS: PENDING (Waiting for Opponent Acceptance)
   ========================================================== */
if ($battle['status'] === 'pending') {
  $page_title = 'Battle Challenge';
  include __DIR__ . '/includes/header.php';
  ?>
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        
        <?php if ($iAmChallenger): ?>
          <!-- CHALLENGER WAITING ROOM -->
          <div class="qc-card text-center position-relative overflow-hidden p-4 p-md-5">
            <div class="mb-4">
              <span class="badge bg-warning text-dark px-3 py-2 fs-6 rounded-pill">
                <i class="bi bi-hourglass-split me-1"></i> Waiting for Opponent to Accept
              </span>
            </div>

            <!-- VS Avatars display -->
            <div class="d-flex justify-content-center align-items-center gap-4 my-4 qc-battle-vs">
              <div class="text-center">
                <div class="d-inline-block">
                  <?= render_avatar($myAvatar, 75, ['frame' => $myFrame, 'name' => $myName]) ?>
                </div>
                <div class="fw-bold mt-2 small"><?= e($myName) ?></div>
                <span class="badge bg-primary-subtle text-primary">Challenger (You)</span>
              </div>
              <div class="fs-2 fw-bold text-amber px-2">VS</div>
              <div class="text-center position-relative">
                <div class="d-inline-block">
                  <?= render_avatar($oppAvatar, 75, ['frame' => $oppFrame, 'name' => $oppName]) ?>
                </div>
                <div class="fw-bold mt-2 small"><?= e($oppName) ?></div>
                <span class="badge bg-secondary-subtle text-secondary">Opponent</span>
              </div>
            </div>

            <h4 class="mb-2">Challenge Sent!</h4>
            <p class="text-muted mb-4">
              Quiz: <strong><?= e($battle['quiz_title']) ?></strong><br>
              The 60-second battle will start automatically as soon as <strong><?= e($oppName) ?></strong> accepts.
            </p>

            <!-- Pulse Radar / Live Status Indicator -->
            <div class="d-flex justify-content-center align-items-center gap-2 mb-4 text-amber">
              <div class="spinner-grow spinner-grow-sm text-warning" role="status"></div>
              <span class="small fw-semibold" id="waitingStatusText">Live checking for opponent acceptance...</span>
            </div>

            <!-- Countdown Overlay (Hidden until accepted) -->
            <div id="battleStartingOverlay" class="alert alert-success d-none py-3 shadow">
              <h5 class="mb-1 text-success"><i class="bi bi-check-circle-fill me-2"></i> Challenge Accepted!</h5>
              <p class="mb-0">Battle starting in <span class="fw-bold fs-4 text-amber" id="startCountdown">3</span> seconds...</p>
            </div>

            <div class="d-flex justify-content-center gap-3 mt-4">
              <form method="post" action="<?= e(base_url('battle_decline.php')) ?>" onsubmit="return confirm('Cancel this challenge?');">
                <?= csrf_field() ?>
                <input type="hidden" name="battle_id" value="<?= (int) $battle_id ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">
                  <i class="bi bi-x-circle me-1"></i> Cancel Challenge
                </button>
              </form>
              <a href="<?= e(base_url('my_battles.php')) ?>" class="btn qc-btn-ghost btn-sm">
                <i class="bi bi-arrow-left me-1"></i> My Battles
              </a>
            </div>
          </div>

          <!-- Real-time Status Polling Script -->
          <script>
            (function() {
              const battleId = <?= (int) $battle_id ?>;
              const statusUrl = "<?= e(base_url('api/battle_status.php?battle_id=' . $battle_id)) ?>";
              const statusText = document.getElementById('waitingStatusText');
              const overlay = document.getElementById('battleStartingOverlay');
              const countEl = document.getElementById('startCountdown');
              let pollInterval = null;
              let isTransitioning = false;

              function checkBattleStatus() {
                if (isTransitioning) return;
                fetch(statusUrl)
                  .then(r => r.json())
                  .then(data => {
                    if (data && data.success) {
                      if (data.status === 'active') {
                        isTransitioning = true;
                        clearInterval(pollInterval);
                        if (overlay) overlay.classList.remove('d-none');
                        if (statusText) statusText.textContent = "Accepted! Loading battle...";
                        
                        let countdown = 3;
                        const timer = setInterval(() => {
                          countdown--;
                          if (countEl) countEl.textContent = countdown;
                          if (countdown <= 0) {
                            clearInterval(timer);
                            window.location.reload();
                          }
                        }, 1000);
                      } else if (data.status === 'declined') {
                        isTransitioning = true;
                        clearInterval(pollInterval);
                        alert('Your opponent declined the battle challenge.');
                        window.location.href = "<?= e(base_url('my_battles.php')) ?>";
                      }
                    }
                  })
                  .catch(err => console.error('Error checking battle status:', err));
              }

              pollInterval = setInterval(checkBattleStatus, 2000);
            })();
          </script>

        <?php else: ?>
          <!-- OPPONENT ACCEPT / DECLINE INVITATION SCREEN -->
          <div class="qc-card text-center p-4 p-md-5">
            <div class="mb-4">
              <span class="badge bg-primary px-3 py-2 fs-6 rounded-pill">
                <i class="bi bi-lightning-charge-fill me-1"></i> 1v1 Battle Invitation
              </span>
            </div>

            <!-- VS Avatars display -->
            <div class="d-flex justify-content-center align-items-center gap-4 my-4 qc-battle-vs">
              <div class="text-center">
                <div class="d-inline-block">
                  <?= render_avatar($battle['challenger_avatar'], 75, ['frame' => $battle['challenger_avatar_frame'] ?? '', 'name' => $battle['challenger_name']]) ?>
                </div>
                <div class="fw-bold mt-2 small"><?= e($battle['challenger_name']) ?></div>
                <span class="badge bg-warning-subtle text-warning">Challenger</span>
              </div>
              <div class="fs-2 fw-bold text-amber px-2">VS</div>
              <div class="text-center">
                <div class="d-inline-block">
                  <?= render_avatar($myAvatar, 75, ['frame' => $myFrame, 'name' => $myName]) ?>
                </div>
                <div class="fw-bold mt-2 small"><?= e($myName) ?></div>
                <span class="badge bg-primary-subtle text-primary">You</span>
              </div>
            </div>

            <h3 class="mb-2"><?= e($battle['challenger_name']) ?> challenged you!</h3>
            <p class="text-muted mb-4">
              Quiz: <strong><?= e($battle['quiz_title']) ?></strong><br>
              Time Limit: <strong>60 Seconds Blitz</strong> &middot; Difficulty: <strong><?= e($battle['difficulty'] ?? 'Medium') ?></strong>
            </p>

            <div class="alert alert-info py-2 small mb-4">
              <i class="bi bi-info-circle me-1"></i> Once you click <strong>Accept Challenge</strong>, the battle will start immediately for both players!
            </div>

            <div class="d-flex justify-content-center gap-3 qc-battle-actions">
              <form method="post" action="<?= e(base_url('battle_join.php')) ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="battle_id" value="<?= (int) $battle_id ?>">
                <button type="submit" class="btn qc-btn btn-lg px-4">
                  <i class="bi bi-play-circle-fill me-2"></i> Accept & Start Battle
                </button>
              </form>
              <form method="post" action="<?= e(base_url('battle_decline.php')) ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="battle_id" value="<?= (int) $battle_id ?>">
                <button type="submit" class="btn btn-outline-danger btn-lg px-4">
                  <i class="bi bi-x-circle me-2"></i> Decline
                </button>
              </form>
            </div>

            <div class="mt-4">
              <a href="<?= e(base_url('my_battles.php')) ?>" class="text-muted small">← Back to My Battles</a>
            </div>
          </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
  <?php
  include __DIR__ . '/includes/footer.php';
  exit;
}

/* ==========================================================
   2. BATTLE STATUS: DECLINED
   ========================================================== */
if ($battle['status'] === 'declined') {
  $page_title = 'Battle Declined';
  include __DIR__ . '/includes/header.php';
  ?>
  <div class="container py-5 text-center">
    <div class="qc-card mx-auto p-5" style="max-width: 540px;">
      <div class="text-danger fs-1 mb-3"><i class="bi bi-x-octagon"></i></div>
      <h3 class="mb-2">Battle Challenge Declined</h3>
      <p class="text-muted mb-4">
        This battle challenge on "<strong><?= e($battle['quiz_title']) ?></strong>" was declined or cancelled.
      </p>
      <a href="<?= e(base_url('my_battles.php')) ?>" class="btn qc-btn">My Battles</a>
    </div>
  </div>
  <?php
  include __DIR__ . '/includes/footer.php';
  exit;
}

/* ==========================================================
   3. CHECK USER ATTEMPT & SHOW RESULTS (If already played)
   ========================================================== */
$existing = db_one(
  $conn,
  'SELECT * FROM battle_attempts WHERE battle_id = ? AND user_id = ?',
  'ii',
  [$battle_id, $userId]
);

$timeLimitSeconds = 60; // 60s fixed battle blitz

if ($existing && $_SERVER['REQUEST_METHOD'] !== 'POST') {
  $battle = db_one($conn, '
    SELECT b.*, q.title AS quiz_title,
           c.name AS challenger_name, (SELECT avatar FROM user_profiles WHERE user_id=c.id) AS challenger_avatar,
           o.name AS opponent_name, (SELECT avatar FROM user_profiles WHERE user_id=o.id) AS opponent_avatar
    FROM battles b
    JOIN quizzes q ON q.id = b.quiz_id
    JOIN users c ON c.id = b.challenger_id
    JOIN users o ON o.id = b.opponent_id
    WHERE b.id = ?
  ', 'i', [$battle_id]);

  $iAmChallenger = $userId === (int) $battle['challenger_id'];
  $myScore = $iAmChallenger ? $battle['challenger_score'] : $battle['opponent_score'];
  $oppScore = $iAmChallenger ? $battle['opponent_score'] : $battle['challenger_score'];
  $myTime = $iAmChallenger ? $battle['challenger_time_seconds'] : $battle['opponent_time_seconds'];
  $oppTime = $iAmChallenger ? $battle['opponent_time_seconds'] : $battle['challenger_time_seconds'];
  $oppDisplayName = $iAmChallenger
      ? ($battle['is_anonymous'] ? 'Anonymous' : $battle['opponent_name'])
      : ($battle['is_anonymous'] ? 'Anonymous' : $battle['challenger_name']);

  $page_title = 'Battle Results';
  include __DIR__ . '/includes/header.php';
  ?>
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="qc-card text-center p-4 p-md-5">
          <h2 class="mb-1">Battle Results</h2>
          <p class="text-muted mb-4">Quiz: <strong><?= e($battle['quiz_title']) ?></strong></p>

          <?php if ($battle['status'] !== 'completed'): ?>
            <!-- USER COMPLETED, WAITING FOR OPPONENT -->
            <div class="alert alert-warning py-4 mb-4 shadow-sm">
              <div class="spinner-border text-warning mb-3" role="status"></div>
              <h4>You finished your attempt!</h4>
              <p class="mb-1">Your Score: <strong class="fs-5 text-white"><?= e($myScore) ?></strong> in <?= (int) $myTime ?>s</p>
              <p class="text-muted small mb-0" id="waitingOppText">
                Waiting for <strong><?= e($oppDisplayName) ?></strong> to complete their quiz...
              </p>
            </div>

            <!-- Auto-refresh polling script when opponent finishes -->
            <script>
              (function() {
                const statusUrl = "<?= e(base_url('api/battle_status.php?battle_id=' . $battle_id)) ?>";
                const pollInterval = setInterval(() => {
                  fetch(statusUrl)
                    .then(r => r.json())
                    .then(data => {
                      if (data && data.success && data.status === 'completed') {
                        clearInterval(pollInterval);
                        window.location.reload();
                      }
                    })
                    .catch(err => console.error('Status poll error:', err));
                }, 2000);
              })();
            </script>

          <?php else: ?>
            <!-- BATTLE COMPLETED: SHOW WINNER -->
            <?php
              $isWinner = (int) $battle['winner_user_id'] === $userId;
              $isTie = $battle['winner_user_id'] === null;
            ?>
            <div class="mb-4">
              <?php if ($isTie): ?>
                <div class="display-4 text-warning mb-2"><i class="bi bi-hand-thumbs-up"></i></div>
                <h2 class="text-warning">IT'S A TIE!</h2>
                <p class="text-muted">Both players scored equally in marks and time.</p>
              <?php elseif ($isWinner): ?>
                <div class="display-4 text-amber mb-2"><i class="bi bi-trophy-fill"></i></div>
                <h2 class="text-amber">VICTORY! YOU WON!</h2>
                <p class="text-muted">Congratulations on winning the head-to-head battle! +75 XP & +30 Coins awarded!</p>
              <?php else: ?>
                <div class="display-4 text-danger mb-2"><i class="bi bi-shield-x"></i></div>
                <h2 class="text-danger">DEFEAT</h2>
                <p class="text-muted">Better luck next time! Keep practicing to claim victory.</p>
              <?php endif; ?>
            </div>

            <!-- Side-by-side Scorecard -->
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <div class="p-3 rounded-4 border <?= $isWinner ? 'border-warning bg-warning bg-opacity-10' : 'bg-surface-2' ?>">
                  <h6 class="text-muted mb-1">You (<?= e($myName) ?>)</h6>
                  <div class="fs-3 fw-bold" style="color:var(--qc-text-heading);"><?= e($myScore) ?> <small class="fs-6 text-muted">pts</small></div>
                  <div class="small text-muted"><i class="bi bi-clock me-1"></i> Time: <?= (int) $myTime ?>s</div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="p-3 rounded-4 border <?= (!$isTie && !$isWinner) ? 'border-warning bg-warning bg-opacity-10' : 'bg-surface-2' ?>">
                  <h6 class="text-muted mb-1"><?= e($oppDisplayName) ?></h6>
                  <div class="fs-3 fw-bold" style="color:var(--qc-text-heading);"><?= e($oppScore) ?> <small class="fs-6 text-muted">pts</small></div>
                  <div class="small text-muted"><i class="bi bi-clock me-1"></i> Time: <?= (int) $oppTime ?>s</div>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <div class="d-flex justify-content-center gap-2 mt-4">
            <a href="<?= e(base_url('my_battles.php')) ?>" class="btn qc-btn">My Battles</a>
            <a href="<?= e(base_url('quizzes.php')) ?>" class="btn qc-btn-ghost">Available Quizzes</a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php
  include __DIR__ . '/includes/footer.php';
  exit;
}

/* ==========================================================
   4. ACTIVE BATTLE: LOAD QUESTIONS & PROCESS SUBMISSION
   ========================================================== */
$questions = db_all(
  $conn,
  'SELECT id, question_text, option_a, option_b, option_c, option_d, correct_option, marks
     FROM questions WHERE quiz_id = ? ORDER BY id ASC',
  'i',
  [(int) $battle['quiz_id']]
);
if (!$questions) {
  die('This quiz has no questions.');
}

/* ---------- HANDLE QUIZ SUBMISSION ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing) {
  csrf_verify();

  // Guard: Battle MUST be active
  if ($battle['status'] !== 'active') {
    set_flash('danger', 'Battle is not active.');
    redirect(base_url('take_quiz_battle.php?battle_id=' . $battle_id));
  }

  $answers = $_POST['answers'] ?? [];
  $timeUsed = (int) ($_POST['time_used'] ?? $timeLimitSeconds);
  if ($timeUsed <= 0 || $timeUsed > $timeLimitSeconds + 5) {
    $timeUsed = $timeLimitSeconds;
  }

  $score = 0;
  $total = 0;
  $correct = 0;
  $wrong = 0;
  $detail = [];

  foreach ($questions as $q) {
    $marks = max(1, (int) $q['marks']);
    $total += $marks;
    $userAns = strtoupper(trim($answers[$q['id']] ?? ''));
    $isOk = in_array($userAns, ['A', 'B', 'C', 'D'], true) && $userAns === strtoupper($q['correct_option']);
    if ($userAns === '') {
      // unanswered
    } elseif ($isOk) {
      $score += $marks;
      $correct++;
    } else {
      $wrong++;
    }
    $detail[] = [
      'qid' => (int) $q['id'],
      'ans' => $userAns,
      'ok' => $isOk ? 1 : 0,
      'm' => $isOk ? $marks : 0,
    ];
  }

  // Save attempt
  db_exec(
    $conn,
    'INSERT INTO battle_attempts
         (battle_id, user_id, score, total_marks, correct_count, wrong_count, time_seconds, answers_json, created_at)
         VALUES (?,?,?,?,?,?,?,?,NOW())',
    'iidiiiis',
    [$battle_id, $userId, $score, $total, $correct, $wrong, $timeUsed, json_encode($detail)]
  );

  // Update battle score for the user
  if ($userId === (int) $battle['challenger_id']) {
    db_exec(
      $conn,
      'UPDATE battles SET challenger_score=?, challenger_time_seconds=? WHERE id=?',
      'dii',
      [$score, $timeUsed, $battle_id]
    );
  } else {
    db_exec(
      $conn,
      'UPDATE battles SET opponent_score=?, opponent_time_seconds=? WHERE id=?',
      'dii',
      [$score, $timeUsed, $battle_id]
    );
  }

  // Check if both players have now completed
  $b2 = db_one($conn, 'SELECT * FROM battles WHERE id = ?', 'i', [$battle_id]);
  if ($b2 && $b2['challenger_score'] !== null && $b2['opponent_score'] !== null && $b2['status'] !== 'completed') {
    $winner = null;
    if ((float) $b2['challenger_score'] > (float) $b2['opponent_score']) {
      $winner = (int) $b2['challenger_id'];
    } elseif ((float) $b2['opponent_score'] > (float) $b2['challenger_score']) {
      $winner = (int) $b2['opponent_id'];
    } else {
      $ct = (int) $b2['challenger_time_seconds'];
      $ot = (int) $b2['opponent_time_seconds'];
      if ($ct < $ot) {
        $winner = (int) $b2['challenger_id'];
      } elseif ($ot < $ct) {
        $winner = (int) $b2['opponent_id'];
      }
    }

    db_exec(
      $conn,
      'UPDATE battles SET winner_user_id=?, status="completed", completed_at=NOW() WHERE id=?',
      'ii',
      [$winner, $battle_id]
    );

    // Award XP and Coins to winner
    if ($winner !== null) {
      $xp_to_award = 75;
      $coins_to_award = 30;
      award_xp($conn, (int)$winner, $xp_to_award);
      award_coins($conn, (int)$winner, $coins_to_award);
      check_and_grant_achievements($conn, (int)$winner, 'battle_won');
    }

    $cId = (int) $battle['challenger_id'];
    $oId = (int) $battle['opponent_id'];

    foreach ([$cId, $oId] as $uid) {
      $msg = $winner === null
        ? 'Your battle ended in a tie.'
        : ($uid === (int) $winner ? 'You won the quiz battle!' : 'You lost the quiz battle.');
      notify_user(
        $conn,
        $uid,
        'Battle Result',
        $msg,
        base_url('take_quiz_battle.php?battle_id=' . $battle_id),
        'battle'
      );
    }

    // Issue victory certificate
    if (!empty($winner)) {
      require_once __DIR__ . '/includes/certificates.php';
      issue_and_email_certificate(
        $conn,
        (int) $winner,
        'battle',
        (int) $battle_id,
        $battle['quiz_title'] ?? 'Quiz Battle',
        'Won a head-to-head quiz battle.',
        'Victory certificate'
      );
    }
  }

  redirect(base_url('take_quiz_battle.php?battle_id=' . $battle_id));
}

/* ---------- DISPLAY ACTIVE BATTLE FORM ---------- */
$page_title = 'Battle: ' . $battle['quiz_title'];
$totalQuestions = count($questions);
include __DIR__ . '/includes/header.php';
?>
<div class="container py-3 py-md-4 qc-battle-arena-wrap" style="max-width: 980px;">

  <!-- Sticky VS Battle HUD -->
  <div class="qc-card p-3 p-md-4 mb-4 qc-battle-hud">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      <!-- Left: Match Identity & VS Mini Strip -->
      <div class="min-w-0 flex-grow-1">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
          <span class="badge bg-danger px-2 py-1 rounded-pill">
            <i class="bi bi-lightning-charge-fill me-1"></i>LIVE 1V1
          </span>
          <span class="qc-qstudio-chip is-teal">
            <i class="bi bi-list-check"></i> <span id="answeredCount">0</span> / <?= $totalQuestions ?> Answered
          </span>
          <span class="qc-qstudio-chip d-none d-sm-inline-flex">
            <?= e($battle['difficulty'] ?? 'Medium') ?>
          </span>
        </div>
        <h3 class="fw-bold mb-2 text-truncate"><?= e($battle['quiz_title']) ?></h3>
        <div class="d-flex flex-wrap align-items-center gap-2 small">
          <span class="d-inline-flex align-items-center gap-1 fw-semibold">
            <?= render_avatar($myAvatar, 26, ['frame' => $myFrame, 'name' => $myName]) ?>
            <span>You</span>
          </span>
          <span class="badge bg-warning text-dark fw-bold px-2 py-0" style="font-size:0.68rem;">VS</span>
          <span class="d-inline-flex align-items-center gap-1 fw-semibold">
            <?= render_avatar($oppAvatar, 26, ['frame' => $oppFrame, 'name' => $oppName]) ?>
            <span><?= e($oppName) ?></span>
          </span>
        </div>
      </div>

      <!-- Right: Live Countdown Timer -->
      <div class="text-end flex-shrink-0">
        <div class="qc-battle-timer-pill bg-success text-white" id="timer">01:00</div>
        <div class="small text-muted mt-1" id="timerSubText">Auto-submits at 00:00</div>
      </div>
    </div>

    <!-- Shrinking Time Progress Bar -->
    <div class="progress mt-3" style="height: 6px; border-radius: 999px;">
      <div class="progress-bar bg-success" id="timerBar" style="width: 100%; transition: width 0.5s linear;"></div>
    </div>

    <!-- Quick Jump Question Palette -->
    <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top">
      <span class="small text-muted fw-semibold me-1">Jump:</span>
      <?php foreach ($questions as $i => $q): ?>
        <button type="button"
                class="qc-battle-qdot"
                id="qdot-<?= (int)$q['id'] ?>"
                onclick="document.getElementById('qcard-<?= (int)$q['id'] ?>')?.scrollIntoView({behavior:'smooth', block:'center'});"
                title="Go to Question <?= $i + 1 ?>">
          <?= $i + 1 ?>
        </button>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Battle Questions Form -->
  <form method="post" id="quiz-form">
    <?= csrf_field() ?>
    <input type="hidden" name="battle_id" value="<?= $battle_id ?>">
    <input type="hidden" name="time_used" id="time_used" value="0">

    <div class="d-flex flex-column gap-3 gap-md-4">
      <?php foreach ($questions as $i => $q): ?>
        <section class="qc-card p-3 p-md-4 qc-battle-qcard" id="qcard-<?= (int)$q['id'] ?>" data-qid="<?= (int)$q['id'] ?>">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <span class="qc-qstudio-chip is-teal fw-bold">Question <?= $i + 1 ?> of <?= $totalQuestions ?></span>
            <span class="small text-muted fw-semibold">
              <i class="bi bi-award text-amber me-1"></i><?= max(1, (int)$q['marks']) ?> Mark<?= max(1, (int)$q['marks']) === 1 ? '' : 's' ?>
            </span>
          </div>

          <h5 class="fw-bold mb-3 mb-md-4" style="color:var(--qc-text-heading);line-height:1.48;">
            <?= e($q['question_text']) ?>
          </h5>

          <div class="row g-2 g-md-3">
            <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $col):
              if (trim((string) $q[$col]) === '') continue;
            ?>
              <div class="col-12 col-md-6">
                <input class="btn-check qc-battle-radio" type="radio" name="answers[<?= (int) $q['id'] ?>]" value="<?= $letter ?>"
                       id="q<?= (int) $q['id'] ?>_<?= $letter ?>" data-qid="<?= (int)$q['id'] ?>" autocomplete="off">
                <label class="qc-battle-opt" for="q<?= (int) $q['id'] ?>_<?= $letter ?>">
                  <span class="qc-battle-opt-key"><?= $letter ?></span>
                  <span class="qc-battle-opt-text"><?= e($q[$col]) ?></span>
                  <i class="bi bi-check-circle-fill qc-battle-opt-check ms-auto"></i>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    </div>

    <!-- Clean Submit Footer Bar -->
    <div class="qc-card p-3 p-md-4 mt-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <div class="fw-bold small" id="footerProgressText">0 of <?= $totalQuestions ?> questions answered</div>
        <div class="small text-muted">Fastest accurate finish wins XP &amp; Coins!</div>
      </div>
      <div class="d-grid d-sm-flex">
        <button type="submit" class="btn qc-btn btn-lg px-4" id="submitBtn">
          <i class="bi bi-send-fill me-2"></i> Submit Battle
        </button>
      </div>
    </div>
  </form>
</div>

<style>
.qc-battle-hud {
  position: sticky;
  top: 72px;
  z-index: 25;
  backdrop-filter: blur(12px);
  box-shadow: 0 10px 28px rgba(0, 0, 0, 0.22);
}
.qc-battle-timer-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 96px;
  padding: 0.45rem 1rem;
  border-radius: 12px;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 1.5rem;
  font-weight: 800;
  letter-spacing: 0.04em;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
}
.qc-battle-qdot {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  border: 1px solid var(--qc-line-strong);
  background: var(--qc-surface-2);
  color: var(--qc-text);
  font-size: 0.82rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: all 0.16s ease;
}
.qc-battle-qdot:hover {
  border-color: var(--qc-primary);
  color: var(--qc-primary);
}
.qc-battle-qdot.is-answered {
  background: var(--qc-primary);
  border-color: var(--qc-primary);
  color: #082522;
}
html[data-bs-theme="light"] .qc-battle-qdot.is-answered {
  color: #ffffff;
}
.qc-battle-qcard {
  border-left: 4px solid var(--qc-line);
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.qc-battle-qcard.is-answered {
  border-left-color: var(--qc-primary);
}
.qc-battle-opt {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  width: 100%;
  min-height: 54px;
  padding: 0.75rem 0.95rem;
  border-radius: 12px;
  border: 1.5px solid var(--qc-line-strong);
  background: var(--qc-surface-2);
  color: var(--qc-text);
  cursor: pointer;
  transition: all 0.16s ease;
  text-align: left;
  line-height: 1.4;
}
.qc-battle-opt:hover {
  border-color: var(--qc-primary);
  transform: translateY(-1px);
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
}
.qc-battle-opt-key {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: var(--qc-surface);
  border: 1px solid var(--qc-line-strong);
  color: var(--qc-text);
  font-weight: 800;
  font-size: 0.85rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: all 0.16s ease;
}
.qc-battle-opt-text {
  font-weight: 500;
  font-size: 0.96rem;
  word-break: break-word;
}
.qc-battle-opt-check {
  opacity: 0;
  color: var(--qc-primary);
  font-size: 1.15rem;
  flex-shrink: 0;
  transition: opacity 0.16s ease;
}
.qc-battle-radio:checked + .qc-battle-opt {
  border-color: var(--qc-primary);
  background: var(--qc-primary-soft, rgba(77, 214, 195, 0.14));
  box-shadow: 0 0 0 2px rgba(77, 214, 195, 0.18);
}
.qc-battle-radio:checked + .qc-battle-opt .qc-battle-opt-key {
  background: var(--qc-primary);
  border-color: var(--qc-primary);
  color: #082522;
}
html[data-bs-theme="light"] .qc-battle-radio:checked + .qc-battle-opt .qc-battle-opt-key {
  color: #ffffff;
}
.qc-battle-radio:checked + .qc-battle-opt .qc-battle-opt-text {
  font-weight: 700;
}
.qc-battle-radio:checked + .qc-battle-opt .qc-battle-opt-check {
  opacity: 1;
}
.qc-battle-radio:focus-visible + .qc-battle-opt {
  outline: 3px solid var(--qc-primary);
  outline-offset: 2px;
}
@media (max-width: 767.98px) {
  .qc-battle-hud {
    top: 58px;
  }
  .qc-battle-timer-pill {
    font-size: 1.25rem;
    min-width: 82px;
    padding: 0.35rem 0.75rem;
  }
  .qc-battle-opt {
    min-height: 50px;
    padding: 0.65rem 0.8rem;
  }
}
</style>

<script>
  const totalTime = <?= (int) $timeLimitSeconds ?>;
  const totalQ = <?= (int) $totalQuestions ?>;
  let timeLeft = totalTime;
  let timeUsed = 0;
  let autoSubmitting = false;

  const timerEl = document.getElementById('timer');
  const timerBar = document.getElementById('timerBar');
  const timerSubText = document.getElementById('timerSubText');
  const form = document.getElementById('quiz-form');
  const timeUsedInput = document.getElementById('time_used');
  const answeredCountEl = document.getElementById('answeredCount');
  const footerProgressText = document.getElementById('footerProgressText');

  function updateBattleProgress() {
    const answeredIds = new Set();
    document.querySelectorAll('.qc-battle-radio:checked').forEach(r => answeredIds.add(r.dataset.qid));
    const count = answeredIds.size;
    if (answeredCountEl) answeredCountEl.textContent = count;
    if (footerProgressText) footerProgressText.textContent = `${count} of ${totalQ} questions answered`;

    document.querySelectorAll('.qc-battle-qcard').forEach(card => {
      const done = answeredIds.has(card.dataset.qid);
      card.classList.toggle('is-answered', done);
      const dot = document.getElementById('qdot-' + card.dataset.qid);
      if (dot) dot.classList.toggle('is-answered', done);
    });
  }
  document.querySelectorAll('.qc-battle-radio').forEach(r => r.addEventListener('change', updateBattleProgress));

  form.addEventListener('submit', function(e) {
    if (!autoSubmitting) {
      const answeredIds = new Set();
      document.querySelectorAll('.qc-battle-radio:checked').forEach(r => answeredIds.add(r.dataset.qid));
      if (answeredIds.size < totalQ) {
        const left = totalQ - answeredIds.size;
        if (!confirm(`You still have ${left} unanswered question(s). Submit your battle anyway?`)) {
          e.preventDefault();
          return;
        }
      }
    }
    timeUsedInput.value = Math.max(1, timeUsed);
    const btn = document.getElementById('submitBtn');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting…';
    }
  });

  function tick() {
    const m = String(Math.floor(timeLeft / 60)).padStart(2, '0');
    const s = String(timeLeft % 60).padStart(2, '0');
    timerEl.textContent = m + ':' + s;

    const pct = Math.max(0, Math.min(100, (timeLeft / totalTime) * 100));
    if (timerBar) timerBar.style.width = pct + '%';

    timerEl.classList.remove('bg-success', 'bg-warning', 'bg-danger', 'text-dark', 'text-white', 'animate-pulse');
    if (timerBar) timerBar.classList.remove('bg-success', 'bg-warning', 'bg-danger');

    if (timeLeft <= 10) {
      timerEl.classList.add('bg-danger', 'text-white', 'animate-pulse');
      if (timerBar) timerBar.classList.add('bg-danger');
      if (timerSubText) timerSubText.textContent = 'Hurry! Auto-submitting soon';
    } else if (timeLeft <= 25) {
      timerEl.classList.add('bg-warning', 'text-dark');
      if (timerBar) timerBar.classList.add('bg-warning');
    } else {
      timerEl.classList.add('bg-success', 'text-white');
      if (timerBar) timerBar.classList.add('bg-success');
    }

    if (timeLeft <= 0) {
      autoSubmitting = true;
      timeUsedInput.value = totalTime;
      form.submit();
      return;
    }
    timeLeft--;
    timeUsed++;
    setTimeout(tick, 1000);
  }
  tick();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
