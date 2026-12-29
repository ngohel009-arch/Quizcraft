<?php
/**
 * tournament_match.php — Play a tournament knockout match
 */
require_once __DIR__ . '/includes/auth.php';
require_role('Student');
require_once __DIR__ . '/includes/gamification.php';

$match_id = (int)($_GET['match_id'] ?? $_POST['match_id'] ?? 0);
$userId   = (int)$_SESSION['user_id'];

if ($match_id <= 0) {
    set_flash('danger', 'Invalid tournament match.');
    redirect(base_url('tournaments.php'));
}

$match = db_one($conn, "
    SELECT tm.*, t.title AS tournament_title, t.status AS tournament_status, t.subject_id, t.semester_id,
           q.title AS quiz_title, q.timer_minutes, q.difficulty,
           u1.name AS p1_name, (SELECT avatar FROM user_profiles WHERE user_id=u1.id) AS p1_avatar,
           COALESCE(u2.name, 'BYE (Auto Advance)') AS p2_name, (SELECT avatar FROM user_profiles WHERE user_id=u2.id) AS p2_avatar
    FROM tournament_matches tm
    JOIN tournaments t ON t.id = tm.tournament_id
    JOIN quizzes q ON q.id = tm.match_quiz_id
    JOIN users u1 ON u1.id = tm.player1_id
    LEFT JOIN users u2 ON u2.id = tm.player2_id
    WHERE tm.id = ?
", 'i', [$match_id]);

$audienceQuiz = $match ? db_one($conn, 'SELECT * FROM quizzes WHERE id=?', 'i', [(int)$match['match_quiz_id']]) : null;
if (!$match || !$audienceQuiz || !qc_can_play_tournament_match($conn, current_user(), $match, $audienceQuiz, $match)) {
    set_flash('danger', 'Match not found or quiz is not active yet.');
    redirect(base_url('tournaments.php'));
}

if ($userId !== (int)$match['player1_id'] && $userId !== (int)$match['player2_id']) {
    set_flash('danger', 'You are not a participant in this tournament match.');
    redirect(base_url('tournaments.php?id=' . (int)$match['tournament_id']));
}

$isPlayer1 = $userId === (int)$match['player1_id'];
$myName = $isPlayer1 ? $match['p1_name'] : $match['p2_name'];
$myAvatar = $isPlayer1 ? $match['p1_avatar'] : $match['p2_avatar'];
$oppName = $isPlayer1 ? $match['p2_name'] : $match['p1_name'];
$oppAvatar = $isPlayer1 ? $match['p2_avatar'] : $match['p1_avatar'];

$existing = db_one($conn, 'SELECT * FROM tournament_attempts WHERE match_id = ? AND user_id = ?', 'ii', [$match_id, $userId]);

/* ==========================================================
   1. SHOW MATCH RESULT / WAITING ROOM IF PLAYED OR COMPLETED
   ========================================================== */
$isMatchOver = !empty($match['winner_id']) || $match['tournament_status'] === 'completed';

if (($existing || $isMatchOver) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $match = db_one($conn, "
        SELECT tm.*, t.title AS tournament_title, t.status AS tournament_status,
               q.title AS quiz_title,
               u1.name AS p1_name, (SELECT avatar FROM user_profiles WHERE user_id=u1.id) AS p1_avatar,
               COALESCE(u2.name, 'BYE (Auto Advance)') AS p2_name, (SELECT avatar FROM user_profiles WHERE user_id=u2.id) AS p2_avatar
        FROM tournament_matches tm
        JOIN tournaments t ON t.id = tm.tournament_id
        JOIN quizzes q ON q.id = tm.match_quiz_id
        JOIN users u1 ON u1.id = tm.player1_id
        LEFT JOIN users u2 ON u2.id = tm.player2_id
        WHERE tm.id = ?
    ", 'i', [$match_id]);

    $p1Attempt = db_one($conn, 'SELECT * FROM tournament_attempts WHERE match_id = ? AND user_id = ?', 'ii', [$match_id, (int)$match['player1_id']]);
    $p2Attempt = db_one($conn, 'SELECT * FROM tournament_attempts WHERE match_id = ? AND user_id = ?', 'ii', [$match_id, (int)$match['player2_id']]);

    $isCompleted = !empty($match['winner_id']) || (!empty($p1Attempt) && !empty($p2Attempt));
    $isWinner = (int)($match['winner_id'] ?? 0) === $userId;
    $isTie = $isCompleted && $match['winner_id'] === null;

    $myScore = $isPlayer1 ? ($match['p1_score'] ?? ($existing['score'] ?? '—')) : ($match['p2_score'] ?? ($existing['score'] ?? '—'));
    $oppScore = $isPlayer1 ? ($match['p2_score'] ?? '—') : ($match['p1_score'] ?? '—');
    $myTime = $existing['time_seconds'] ?? 0;
    $oppAttempt = $isPlayer1 ? $p2Attempt : $p1Attempt;
    $oppTime = $oppAttempt['time_seconds'] ?? 0;

    $page_title = 'Match Results';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="container py-5">
      <div class="row justify-content-center">
        <div class="col-lg-8">
          <div class="qc-card text-center p-4 p-md-5">
            <span class="badge bg-primary px-3 py-1 mb-2">Round <?= (int)$match['round_number'] ?> Match</span>
            <h2 class="mb-1"><?= e($match['tournament_title']) ?></h2>
            <p class="text-muted mb-4">Quiz: <strong><?= e($match['quiz_title']) ?></strong></p>

            <?php if (!$isCompleted): ?>
              <!-- WAITING FOR OPPONENT TO FINISH -->
              <div class="alert alert-warning py-4 mb-4 shadow-sm">
                <div class="spinner-border text-warning mb-3" role="status"></div>
                <h4>You finished your match attempt!</h4>
                <p class="mb-1">Your Score: <strong class="fs-5 text-white"><?= e($myScore) ?></strong> (<?= (int)$myTime ?>s)</p>
                <p class="text-muted small mb-0" id="waitingOppText">
                  Waiting for <strong><?= e($oppName) ?></strong> to complete their quiz...
                </p>
              </div>

              <script>
                (function() {
                  const statusUrl = "<?= e(base_url('api/tournament_match_status.php?match_id=' . $match_id)) ?>";
                  const pollInterval = setInterval(() => {
                    fetch(statusUrl)
                      .then(r => r.json())
                      .then(data => {
                        if (data && data.success && data.is_completed) {
                          clearInterval(pollInterval);
                          window.location.reload();
                        }
                      })
                      .catch(err => console.error('Match status poll error:', err));
                  }, 2000);
                })();
              </script>

            <?php else: ?>
              <!-- MATCH FINISHED: DISPLAY WINNER -->
              <div class="mb-4">
                <?php if ($isWinner): ?>
                  <div class="display-4 text-amber mb-2"><i class="bi bi-trophy-fill"></i></div>
                  <h2 class="text-amber">ROUND VICTORY!</h2>
                  <p class="text-muted">You advanced to the next stage of the tournament! +50 XP & +20 Coins awarded!</p>
                <?php elseif ($isTie): ?>
                  <div class="display-4 text-warning mb-2"><i class="bi bi-hand-thumbs-up"></i></div>
                  <h2 class="text-warning">IT'S A TIE!</h2>
                  <p class="text-muted">Both players scored equally.</p>
                <?php else: ?>
                  <div class="display-4 text-danger mb-2"><i class="bi bi-x-circle"></i></div>
                  <h2 class="text-danger">MATCH DEFEAT</h2>
                  <p class="text-muted">You have been knocked out of this tournament round. Great effort!</p>
                <?php endif; ?>
              </div>

              <!-- Side-by-side Scorecard -->
              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <div class="p-3 rounded border <?= $isWinner ? 'border-warning bg-warning bg-opacity-10' : 'border-secondary' ?>">
                    <h6 class="text-muted mb-1">You (<?= e($myName) ?>)</h6>
                    <div class="fs-3 fw-bold text-white"><?= e($myScore) ?> <small class="fs-6 text-muted">pts</small></div>
                    <div class="small text-muted"><i class="bi bi-clock me-1"></i> Time: <?= (int)$myTime ?>s</div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="p-3 rounded border <?= (!$isTie && !$isWinner) ? 'border-warning bg-warning bg-opacity-10' : 'border-secondary' ?>">
                    <h6 class="text-muted mb-1"><?= e($oppName) ?></h6>
                    <div class="fs-3 fw-bold text-white"><?= e($oppScore) ?> <small class="fs-6 text-muted">pts</small></div>
                    <div class="small text-muted"><i class="bi bi-clock me-1"></i> Time: <?= (int)$oppTime ?>s</div>
                  </div>
                </div>
              </div>
            <?php endif; ?>

            <div class="d-flex justify-content-center gap-2 mt-4">
              <a href="<?= e(base_url('tournaments.php?id=' . (int)$match['tournament_id'])) ?>" class="btn qc-btn">
                <i class="bi bi-diagram-3 me-1"></i> View Tournament Bracket
              </a>
              <a href="<?= e(base_url('tournaments.php')) ?>" class="btn qc-btn-ghost">All Tournaments</a>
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
   2. QUESTIONS & ACTIVE MATCH QUIZ
   ========================================================== */
$questions = db_all($conn,
    'SELECT id, question_text, option_a, option_b, option_c, option_d, correct_option, marks
     FROM questions WHERE quiz_id = ? ORDER BY id ASC',
    'i', [(int)$match['match_quiz_id']]
);
if (!$questions) {
    die('No questions available on this quiz.');
}

$timeLimitSeconds = max(60, (int)($match['timer_minutes'] ?? 1) * 60);

/* ---------- SUBMIT MATCH ATTEMPT ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing) {
    csrf_verify();
    $answers  = $_POST['answers'] ?? [];
    $timeUsed = (int)($_POST['time_used'] ?? $timeLimitSeconds);
    if ($timeUsed < 1 || $timeUsed > $timeLimitSeconds + 10) $timeUsed = $timeLimitSeconds;

    $score = 0;
    $total = 0;
    $detail = [];
    foreach ($questions as $q) {
        $marks = max(1, (int)$q['marks']);
        $total += $marks;
        $ans = strtoupper(trim($answers[$q['id']] ?? ''));
        $ok  = in_array($ans, ['A','B','C','D'], true) && $ans === strtoupper($q['correct_option']);
        if ($ok) $score += $marks;
        $detail[] = ['qid' => (int)$q['id'], 'ans' => $ans, 'ok' => $ok ? 1 : 0, 'm' => $ok ? $marks : 0];
    }

    db_exec($conn,
        'INSERT INTO tournament_attempts (match_id, user_id, score, total_marks, time_seconds, answers_json, created_at)
         VALUES (?,?,?,?,?,?,NOW())',
        'iiddis',
        [$match_id, $userId, $score, $total, $timeUsed, json_encode($detail)]
    );

    if ($userId === (int)$match['player1_id']) {
        db_exec($conn, 'UPDATE tournament_matches SET p1_score = ? WHERE id = ?', 'di', [$score, $match_id]);
    } else {
        db_exec($conn, 'UPDATE tournament_matches SET p2_score = ? WHERE id = ?', 'di', [$score, $match_id]);
    }

    // Check if both players completed
    $m2 = db_one($conn, 'SELECT * FROM tournament_matches WHERE id = ?', 'i', [$match_id]);
    if ($m2 && $m2['p1_score'] !== null && $m2['p2_score'] !== null && !$m2['winner_id']) {
        $w = null;
        if ((float)$m2['p1_score'] > (float)$m2['p2_score']) {
            $w = (int)$m2['player1_id'];
        } elseif ((float)$m2['p2_score'] > (float)$m2['p1_score']) {
            $w = (int)$m2['player2_id'];
        } else {
            // Tie break by time
            $att1 = db_one($conn, 'SELECT time_seconds FROM tournament_attempts WHERE match_id = ? AND user_id = ?', 'ii', [$match_id, (int)$m2['player1_id']]);
            $att2 = db_one($conn, 'SELECT time_seconds FROM tournament_attempts WHERE match_id = ? AND user_id = ?', 'ii', [$match_id, (int)$m2['player2_id']]);
            $t1 = (int)($att1['time_seconds'] ?? 9999);
            $t2 = (int)($att2['time_seconds'] ?? 9999);
            if ($t1 < $t2) $w = (int)$m2['player1_id'];
            elseif ($t2 < $t1) $w = (int)$m2['player2_id'];
        }

        if ($w) {
            db_exec($conn, 'UPDATE tournament_matches SET winner_id = ? WHERE id = ?', 'ii', [$w, $match_id]);
            
            // Gamification: Award XP and Coins for match win
            award_xp($conn, (int)$w, 50);
            award_coins($conn, (int)$w, 20);
            check_and_grant_achievements($conn, (int)$w, 'tournament_match_won');

            // Notify participants
            foreach ([(int)$m2['player1_id'], (int)$m2['player2_id']] as $uid) {
                $msg = ($uid === (int)$w)
                    ? 'You won your Round ' . (int)$m2['round_number'] . ' tournament match in "' . $match['tournament_title'] . '"!'
                    : 'Your Round ' . (int)$m2['round_number'] . ' tournament match has concluded.';
                notify_user($conn, $uid, 'Tournament Match Concluded', $msg, base_url('tournaments.php?id=' . (int)$match['tournament_id']), 'tournament');
            }
        }
    }

    redirect(base_url('tournament_match.php?match_id=' . $match_id));
}

$page_title = 'Tournament Match: Round ' . (int)$match['round_number'];
include __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <span class="badge bg-warning text-dark px-3 py-1 mb-2">
        <i class="bi bi-trophy-fill me-1"></i> TOURNAMENT KNOCKOUT &middot; ROUND <?= (int)$match['round_number'] ?>
      </span>
      <h3 class="mb-0"><?= e($match['tournament_title']) ?></h3>
      <small class="text-muted">Quiz: <strong><?= e($match['quiz_title']) ?></strong> &middot; Opponent: <strong><?= e($oppName) ?></strong></small>
    </div>
    <div class="text-end">
      <div class="badge bg-danger fs-4 px-3 py-2" id="timer">--:--</div>
      <div class="small text-muted mt-1">Auto-submits at 00:00</div>
    </div>
  </div>

  <form method="post" id="quiz-form" class="qc-card p-4">
    <?= csrf_field() ?>
    <input type="hidden" name="match_id" value="<?= $match_id ?>">
    <input type="hidden" name="time_used" id="time_used" value="0">

    <?php foreach ($questions as $i => $q): ?>
      <div class="mb-4 pb-3 border-bottom">
        <p class="fw-semibold fs-5 mb-3">Q<?= $i + 1 ?>. <?= e($q['question_text']) ?></p>
        <div class="row g-2">
          <?php foreach (['A'=>'option_a','B'=>'option_b','C'=>'option_c','D'=>'option_d'] as $letter => $col):
            if (trim((string)$q[$col]) === '') continue;
          ?>
            <div class="col-md-6">
              <div class="form-check p-0">
                <input class="btn-check" type="radio" name="answers[<?= (int)$q['id'] ?>]" value="<?= $letter ?>"
                  id="q<?= (int)$q['id'] ?>_<?= $letter ?>" autocomplete="off">
                <label class="btn btn-outline-secondary text-start w-100 py-2 px-3 d-flex align-items-center" for="q<?= (int)$q['id'] ?>_<?= $letter ?>">
                  <strong class="me-2"><?= $letter ?>.</strong>
                  <span><?= e($q[$col]) ?></span>
                </label>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="d-flex justify-content-between align-items-center mt-4">
      <span class="text-muted small">Answer questions carefully and submit before the timer expires!</span>
      <button type="submit" class="btn qc-btn btn-lg px-4" id="submitBtn">
        <i class="bi bi-send-fill me-2"></i> Submit Match
      </button>
    </div>
  </form>
</div>

<script>
  let timeLeft = <?= (int)$timeLimitSeconds ?>;
  let timeUsed = 0;
  const timerEl = document.getElementById('timer');
  const form = document.getElementById('quiz-form');
  const timeUsedInput = document.getElementById('time_used');

  form.addEventListener('submit', function() {
    timeUsedInput.value = timeUsed;
  });

  function tick() {
    const m = String(Math.floor(timeLeft / 60)).padStart(2, '0');
    const s = String(timeLeft % 60).padStart(2, '0');
    timerEl.textContent = m + ':' + s;

    if (timeLeft <= 30) {
      timerEl.classList.remove('bg-danger');
      timerEl.classList.add('bg-danger', 'animate-pulse');
    }

    if (timeLeft <= 0) {
      timeUsedInput.value = <?= (int)$timeLimitSeconds ?>;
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