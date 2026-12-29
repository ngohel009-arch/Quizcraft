<?php
/**
 * QuizCraft - Teacher: Subject-Scoped Knockout Tournaments & Certificates
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/gamification.php';
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/certificates.php';
require_role('Teacher');

$currentUser = current_user();
$teacherId = (int)$currentUser['id'];
$assignedSubjects = qc_teacher_approved_assignments($conn, $teacherId);
$assignedSubjectIds = array_values(array_unique(array_map(static fn($a) => (int)$a['subject_id'], $assignedSubjects)));

$errors = [];
$success = '';
$manageId = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = clean_input($_POST['title'] ?? '');
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $maxP = max(2, (int)($_POST['max_participants'] ?? 16));
        $start = clean_input($_POST['start_date'] ?? '');

        if ($title === '') $errors[] = 'Tournament title is required.';
        if ($subjectId <= 0 || !in_array($subjectId, $assignedSubjectIds, true)) {
            $errors[] = 'You can only create tournaments for your own assigned subjects.';
        }
        if (!$errors) {
            $semId = 0;
            foreach ($assignedSubjects as $as) {
                if ((int)$as['subject_id'] === $subjectId) { $semId = (int)$as['semester_id']; break; }
            }
            $defQid = (int)($_POST['default_quiz_id'] ?? 0);
            $autoStart = !empty($_POST['auto_start']) ? 1 : 0;
            $catId = null;
            if ($defQid > 0) {
                $vq = qc_validate_tournament_quiz($conn, $defQid, $teacherId);
                if (!$vq['ok']) {
                    $errors[] = $vq['error'];
                } else {
                    $catId = !empty($vq['quiz']['category_id']) ? (int)$vq['quiz']['category_id'] : null;
                }
            }
            if (!$errors) {
                $tid = db_exec(
                    $conn,
                    'INSERT INTO tournaments (title, category_id, max_participants, status, current_round, start_date, created_by, subject_id, semester_id, default_quiz_id, auto_start, created_at)
                     VALUES (?, ?, ?, "registration_open", 0, ?, ?, ?, ?, ?, ?, NOW())',
                    'siisiiiii',
                    [$title, $catId, $maxP, $start !== '' ? date('Y-m-d H:i:s', strtotime($start)) : null, $teacherId, $subjectId, $semId ?: null, $defQid > 0 ? $defQid : null, $autoStart]
                );
                $success = 'Subject tournament created! Students can now register.';
                if ($tid) $manageId = $tid;
            }
        }
    }

    if ($action === 'update_quiz') {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $defQid = (int)($_POST['default_quiz_id'] ?? 0);
        $autoStart = !empty($_POST['auto_start']) ? 1 : 0;
        $t = db_one($conn, 'SELECT * FROM tournaments WHERE id = ? AND created_by = ?', 'ii', [$tid, $teacherId]);
        if (!$t || $t['status'] !== 'registration_open') {
            $errors[] = 'Quiz can only be updated while registration is open.';
        } else {
            if ($defQid > 0) {
                $vq = qc_validate_tournament_quiz($conn, $defQid, $teacherId);
                if (!$vq['ok']) $errors[] = $vq['error'];
            }
            if (!$errors) {
                db_exec($conn, 'UPDATE tournaments SET default_quiz_id = ?, auto_start = ? WHERE id = ?', 'iii', [$defQid > 0 ? $defQid : null, $autoStart, $tid]);
                $success = 'Tournament match quiz & auto-start settings updated.';
            }
            $manageId = $tid;
        }
    }

    if ($action === 'start' || $action === 'next') {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $quizId = (int)($_POST['quiz_id'] ?? 0);
        $t = db_one($conn, 'SELECT * FROM tournaments WHERE id = ? AND created_by = ?', 'ii', [$tid, $teacherId]);
        if (!$t) {
            $errors[] = 'Tournament not found in your subject scope.';
        } else {
            if ($action === 'start' && $t['status'] === 'registration_open') {
                if ($quizId <= 0) $quizId = (int)($t['default_quiz_id'] ?? 0);
                $vq = qc_validate_tournament_quiz($conn, $quizId, $teacherId);
                if (!$vq['ok']) {
                    $errors[] = $vq['error'];
                } else {
                    $launch = qc_launch_tournament_round1($conn, $tid, $quizId);
                    if (!empty($launch['ok'])) $success = 'Round 1 started with "' . $vq['quiz']['title'] . '"!';
                    else $errors[] = $launch['error'] ?? 'Could not start Round 1.';
                }
            } elseif ($action === 'next' && $t['status'] === 'in_progress') {
                $round = (int)$t['current_round'];
                $matches = db_all($conn, 'SELECT * FROM tournament_matches WHERE tournament_id = ? AND round_number = ?', 'ii', [$tid, $round]);
                $winners = [];
                foreach ($matches as $m) {
                    if (empty($m['winner_id'])) { $errors[] = 'All matches in the current round must have a winner first.'; break; }
                    $winners[] = (int)$m['winner_id'];
                }
                if (!$errors) {
                    if (count($winners) === 1) {
                        $championId = $winners[0];
                        db_exec($conn, 'UPDATE tournaments SET status = "completed", winner_user_id = ? WHERE id = ?', 'ii', [$championId, $tid]);
                        award_xp($conn, $championId, 200);
                        award_coins($conn, $championId, 100);
                        $allParts = db_all($conn, 'SELECT u.id FROM tournament_participants tp JOIN users u ON u.id = tp.user_id WHERE tp.tournament_id = ?', 'i', [$tid]);
                        foreach ($allParts as $p) {
                            $isChamp = ((int)$p['id'] === $championId);
                            if (!$isChamp) { award_xp($conn, (int)$p['id'], 50); award_coins($conn, (int)$p['id'], 25); }
                            issue_and_email_certificate($conn, (int)$p['id'], $isChamp ? 'tournament_champion' : 'tournament_participant', $tid, $t['title'], $isChamp ? 'Tournament Champion' : 'Tournament Participant', $isChamp ? 'Champion' : 'Participant');
                        }
                        $success = 'Tournament completed! Champion & Participant certificates issued and emailed.';
                    } else {
                        if ($quizId <= 0) $quizId = (int)($t['default_quiz_id'] ?? 0);
                        $vq = qc_validate_tournament_quiz($conn, $quizId, $teacherId);
                        if (!$vq['ok']) {
                            $errors[] = $vq['error'];
                        } else {
                            $next = $round + 1;
                            for ($i = 0; $i < count($winners); $i += 2) {
                                $p1 = $winners[$i];
                                $p2 = $winners[$i + 1] ?? null;
                                if ($p2 === null) {
                                    db_exec($conn, 'INSERT INTO tournament_matches (tournament_id, round_number, player1_id, player2_id, match_quiz_id, winner_id, p1_score, created_at) VALUES (?, ?, ?, NULL, ?, ?, 0, NOW())', 'iiii', [$tid, $next, $p1, $quizId, $p1]);
                                    notify_user($conn, $p1, 'Tournament Bye Advance!', 'You received a Round ' . $next . ' Bye in "' . $t['title'] . '".', base_url('tournaments.php?id=' . $tid), 'tournament');
                                } else {
                                    db_exec($conn, 'INSERT INTO tournament_matches (tournament_id, round_number, player1_id, player2_id, match_quiz_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())', 'iiiii', [$tid, $next, $p1, $p2, $quizId]);
                                }
                            }
                            db_exec($conn, 'UPDATE tournaments SET current_round = ? WHERE id = ?', 'ii', [$next, $tid]);
                            $success = "Round $next generated with \"" . $vq['quiz']['title'] . "\"!";
                        }
                    }
                }
            }
            $manageId = $tid;
        }
    }

    if ($action === 'set_match_winner') {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $mid = (int)($_POST['match_id'] ?? 0);
        $wid = (int)($_POST['winner_id'] ?? 0);
        $t = db_one($conn, 'SELECT id FROM tournaments WHERE id = ? AND created_by = ?', 'ii', [$tid, $teacherId]);
        $m = $t ? db_one($conn, 'SELECT * FROM tournament_matches WHERE id = ? AND tournament_id = ?', 'ii', [$mid, $tid]) : null;
        if ($m && ($wid === (int)$m['player1_id'] || $wid === (int)$m['player2_id'])) {
            db_exec($conn, 'UPDATE tournament_matches SET winner_id = ? WHERE id = ?', 'ii', [$wid, $mid]);
            $success = 'Match winner updated.';
            $manageId = $tid;
        }
    }
}

$myQuizzes = qc_get_tournament_quiz_options($conn, $teacherId);
$myTournaments = db_all(
    $conn,
    'SELECT t.*, s.name AS subject_name, sem.name AS semester_name, w.name AS winner_name,
            dq.title AS default_quiz_title,
            (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = t.default_quiz_id) AS default_quiz_qcount,
            (SELECT COUNT(*) FROM tournament_participants tp WHERE tp.tournament_id = t.id) AS participant_count
     FROM tournaments t
     LEFT JOIN subjects s ON s.id = t.subject_id
     LEFT JOIN semesters sem ON sem.id = t.semester_id
     LEFT JOIN users w ON w.id = t.winner_user_id
     LEFT JOIN quizzes dq ON dq.id = t.default_quiz_id
     WHERE t.created_by = ?
     ORDER BY t.created_at DESC',
    'i',
    [$teacherId]
);

$manage = $manageId ? db_one($conn, 'SELECT t.*, s.name AS subject_name, sem.name AS semester_name, dq.title AS default_quiz_title, dq.timer_minutes AS default_quiz_timer, (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = t.default_quiz_id) AS default_quiz_qcount FROM tournaments t LEFT JOIN subjects s ON s.id = t.subject_id LEFT JOIN semesters sem ON sem.id = t.semester_id LEFT JOIN quizzes dq ON dq.id = t.default_quiz_id WHERE t.id = ? AND t.created_by = ?', 'ii', [$manageId, $teacherId]) : null;
$participants = [];
$matches = [];
$attemptStats = [];
$certs = [];
if ($manage) {
    $participants = db_all($conn, 'SELECT u.id, u.name, u.email, u.class FROM tournament_participants tp JOIN users u ON u.id = tp.user_id WHERE tp.tournament_id = ? ORDER BY tp.id', 'i', [$manageId]);
    $matches = db_all($conn, 'SELECT tm.*, u1.name AS p1_name, COALESCE(u2.name, "BYE (Auto Advance)") AS p2_name, q.title AS quiz_title FROM tournament_matches tm JOIN users u1 ON u1.id = tm.player1_id LEFT JOIN users u2 ON u2.id = tm.player2_id JOIN quizzes q ON q.id = tm.match_quiz_id WHERE tm.tournament_id = ? ORDER BY tm.round_number, tm.id', 'i', [$manageId]);
    foreach (db_all($conn, 'SELECT ta.match_id, ta.user_id, ta.score, ta.total_marks, ta.time_seconds, ta.answers_json FROM tournament_attempts ta JOIN tournament_matches tm ON tm.id = ta.match_id WHERE tm.tournament_id = ?', 'i', [$manageId]) as $ta) {
        $ans = json_decode((string)($ta['answers_json'] ?? ''), true);
        $corr = 0; $wrong = 0;
        if (is_array($ans)) {
            foreach ($ans as $rowA) {
                if (!empty($rowA['ok']) || !empty($rowA['correct']) || !empty($rowA['is_correct'])) $corr++;
                else $wrong++;
            }
        }
        $ta['correct_count'] = $corr;
        $ta['wrong_count'] = $wrong;
        $attemptStats[(int)$ta['match_id']][(int)$ta['user_id']] = $ta;
    }
    $certs = db_all($conn, 'SELECT c.*, u.name AS user_name, u.email AS user_email FROM certificates c JOIN users u ON u.id = c.user_id WHERE c.ref_id = ? AND c.type IN ("tournament_champion","tournament_participant") ORDER BY (c.type = "tournament_champion") DESC, u.name ASC', 'i', [$manageId]);
}

$page_title = 'My Subject Tournaments';
portal_header($page_title, 'teacher');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h3 class="mb-0"><i class="bi bi-trophy text-amber me-2"></i>Subject Tournaments</h3>
    <small class="text-muted">Create and manage knockout tournaments restricted to your assigned subjects.</small>
  </div>
</div>

<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="qc-card p-4 mb-4">
      <h5 class="mb-3">Create Subject Tournament</h5>
      <?php if (!$assignedSubjects): ?>
        <div class="alert alert-warning small mb-0">You have no approved subject assignments yet. Request a subject in <strong>Semesters &amp; Subjects</strong> first.</div>
      <?php else: ?>
        <form method="post" class="row g-3">
          <?= csrf_field() ?><input type="hidden" name="action" value="create">
          <div class="col-12"><label class="form-label small">Tournament Title *</label><input name="title" class="form-control" required placeholder="e.g. PHP Knockout Cup"></div>
          <div class="col-12">
            <label class="form-label small">Assigned Subject *</label>
            <select name="subject_id" class="form-select" required>
              <option value="">-- Select Your Subject --</option>
              <?php foreach ($assignedSubjects as $as): ?>
                <option value="<?= (int)$as['subject_id'] ?>"><?= e($as['subject_name']) ?> (<?= e($as['semester_name']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label small">Match Quiz (Locked for Round 1 &amp; Auto-Start)</label>
            <select name="default_quiz_id" id="tchrCreateQuiz" class="form-select">
              <option value="0">-- Pick Quiz Now (Recommended) --</option>
              <?php foreach ($myQuizzes as $qz):
                $qc = (int)$qz['q_count'];
                $meta = implode(' · ', array_filter([$qz['subject_name'] ?? $qz['category_name'] ?? '', $qc . ' Qs', (int)$qz['timer_minutes'] . 'm']));
              ?>
                <option value="<?= (int)$qz['id'] ?>" data-sub="<?= (int)($qz['subject_id'] ?? 0) ?>" <?= $qc === 0 ? 'disabled' : '' ?>><?= e($qz['title']) ?> [<?= e($meta) ?>]</option>
              <?php endforeach; ?>
            </select>
            <?php if (!$myQuizzes): ?>
              <div class="form-text text-warning">You have no active quizzes yet. <a href="<?= e(base_url('teacher/quiz_edit.php')) ?>">Create a quiz first</a>.</div>
            <?php else: ?>
              <div class="form-text" id="tchrCreateQuizHint">Shows your active quizzes with question count &amp; timer.</div>
            <?php endif; ?>
          </div>
          <div class="col-6"><label class="form-label small">Max Players</label><select name="max_participants" class="form-select"><option value="2">2</option><option value="4">4</option><option value="8" selected>8</option><option value="16">16</option></select></div>
          <div class="col-6"><label class="form-label small">Start Date</label><input type="datetime-local" name="start_date" class="form-control"></div>
          <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="auto_start" id="tchrAutoStart" value="1" checked><label class="form-check-label small" for="tchrAutoStart">Auto-start Round 1 when slots fill</label></div></div>
          <div class="col-12"><button class="btn qc-btn w-100">Create Tournament</button></div>
        </form>
      <?php endif; ?>
    </div>

    <div class="qc-card p-0" style="overflow:hidden">
      <div class="p-3 border-bottom"><h5 class="mb-0">My Tournaments (<?= count($myTournaments) ?>)</h5></div>
      <div class="list-group list-group-flush">
        <?php if (!$myTournaments): ?>
          <div class="p-4 text-center text-muted small">No subject tournaments created yet.</div>
        <?php endif; ?>
        <?php foreach ($myTournaments as $mt): ?>
          <a href="?id=<?= (int)$mt['id'] ?>" class="list-group-item list-group-item-action <?= $manageId===(int)$mt['id'] ? 'active' : '' ?>">
            <div class="d-flex justify-content-between align-items-center">
              <strong><?= e($mt['title']) ?></strong>
              <span class="badge bg-secondary"><?= e($mt['status']) ?></span>
            </div>
            <small class="opacity-75"><?= e($mt['subject_name'] ?: 'Subject') ?> · <?= (int)$mt['participant_count'] ?> players</small>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <?php if (!$manage): ?>
      <div class="qc-card p-5 text-center text-muted">Select a tournament on the left to manage rounds, inspect marks, and view certificates.</div>
    <?php else: ?>
      <div class="qc-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
          <div>
            <h4 class="mb-1"><?= e($manage['title']) ?></h4>
            <span class="badge bg-info-subtle text-info"><?= e($manage['subject_name'] ?: 'Subject') ?></span>
            <?php if (!empty($manage['semester_name'])): ?><span class="badge bg-secondary-subtle text-secondary ms-1"><?= e($manage['semester_name']) ?></span><?php endif; ?>
            <span class="badge bg-secondary ms-1">Round <?= (int)$manage['current_round'] ?></span>
            <?php if (!empty($manage['default_quiz_title'])): ?>
              <div class="small text-primary mt-2 fw-semibold"><i class="bi bi-journal-check me-1"></i>Configured Quiz: <?= e($manage['default_quiz_title']) ?> (<?= (int)($manage['default_quiz_qcount'] ?? 0) ?> Qs &middot; <?= (int)($manage['default_quiz_timer'] ?? 0) ?>m)</div>
            <?php endif; ?>
          </div>
          <span class="badge bg-primary"><?= e($manage['status']) ?></span>
        </div>

        <?php if ($manage['status'] === 'registration_open'): ?>
          <form method="post" class="row g-2 align-items-end mb-3">
            <?= csrf_field() ?><input type="hidden" name="action" value="update_quiz"><input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>">
            <div class="col-md-7">
              <label class="form-label small mb-1">Locked Match Quiz (Before Launch)</label>
              <select name="default_quiz_id" class="form-select form-select-sm">
                <option value="0">-- None Locked --</option>
                <?php foreach($myQuizzes as $qz):
                  $qc = (int)$qz['q_count'];
                  $meta = implode(' · ', array_filter([$qz['subject_name'] ?? $qz['category_name'] ?? '', $qc . ' Qs', (int)$qz['timer_minutes'] . 'm']));
                ?>
                  <option value="<?= (int)$qz['id'] ?>" <?= (int)($manage['default_quiz_id'] ?? 0) === (int)$qz['id'] ? 'selected' : '' ?> <?= $qc === 0 ? 'disabled' : '' ?>><?= e($qz['title']) ?> [<?= e($meta) ?>]</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="auto_start" id="tchrEditAuto" value="1" <?= !empty($manage['auto_start']) ? 'checked' : '' ?>><label class="form-check-label small" for="tchrEditAuto">Auto-start</label></div>
            </div>
            <div class="col-md-2"><button class="btn btn-outline-primary btn-sm w-100">Save</button></div>
          </form>
          <form method="post" class="row g-2 align-items-end">
            <?= csrf_field() ?><input type="hidden" name="action" value="start"><input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>">
            <div class="col-md-8"><label class="form-label small">Round 1 Quiz</label><select name="quiz_id" class="form-select form-select-sm" required><option value="">-- Choose Your Active Quiz --</option><?php foreach($myQuizzes as $qz): $qc=(int)$qz['q_count']; ?><option value="<?= (int)$qz['id'] ?>" <?= (int)($manage['default_quiz_id'] ?? 0) === (int)$qz['id'] ? 'selected' : '' ?> <?= $qc === 0 ? 'disabled' : '' ?>><?= e($qz['title']) ?> (<?= $qc ?> Qs · <?= (int)$qz['timer_minutes'] ?>m)</option><?php endforeach; ?></select></div>
            <div class="col-md-4"><button class="btn qc-btn btn-sm w-100" <?= count($participants)<2?'disabled':'' ?>>Start Round 1</button></div>
          </form>
        <?php elseif ($manage['status'] === 'in_progress'): ?>
          <form method="post" class="row g-2 align-items-end">
            <?= csrf_field() ?><input type="hidden" name="action" value="next"><input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>">
            <div class="col-md-8"><label class="form-label small">Next Round Quiz (if advancing)</label><select name="quiz_id" class="form-select form-select-sm"><option value="0">-- Use Configured Quiz (<?= e($manage['default_quiz_title'] ?: 'Pick Quiz') ?>) --</option><?php foreach($myQuizzes as $qz): $qc=(int)$qz['q_count']; ?><option value="<?= (int)$qz['id'] ?>" <?= (int)($manage['default_quiz_id'] ?? 0) === (int)$qz['id'] ? 'selected' : '' ?> <?= $qc === 0 ? 'disabled' : '' ?>><?= e($qz['title']) ?> (<?= $qc ?> Qs · <?= (int)$qz['timer_minutes'] ?>m)</option><?php endforeach; ?></select></div>
            <div class="col-md-4"><button class="btn btn-success btn-sm w-100">Advance / Complete</button></div>
          </form>
        <?php endif; ?>
      </div>

      <div class="qc-card p-4 mb-4">
        <h5 class="mb-3">Matches &amp; Marks Breakdown</h5>
        <div class="table-responsive">
          <table class="qc-table align-middle mb-0">
            <thead><tr><th>Round</th><th>Players</th><th>Marks (Correct / Wrong)</th><th>Winner</th></tr></thead>
            <tbody>
              <?php if (!$matches): ?><tr><td colspan="4" class="text-center text-muted py-3">No matches yet.</td></tr><?php endif; ?>
              <?php foreach ($matches as $m):
                $s1 = $attemptStats[(int)$m['id']][(int)$m['player1_id']] ?? null;
                $s2 = $attemptStats[(int)$m['id']][(int)$m['player2_id']] ?? null;
              ?>
                <tr>
                  <td>R<?= (int)$m['round_number'] ?></td>
                  <td><?= e($m['p1_name']) ?> vs <?= e($m['p2_name']) ?><div class="small text-muted"><?= e($m['quiz_title']) ?></div></td>
                  <td class="small">
                    <div><?= e($m['p1_name']) ?>: <strong><?= $m['p1_score'] ?? '-' ?></strong> <?= $s1 ? "({$s1['correct_count']}✓ / {$s1['wrong_count']}✗)" : '' ?></div>
                    <div><?= e($m['p2_name']) ?>: <strong><?= $m['p2_score'] ?? '-' ?></strong> <?= $s2 ? "({$s2['correct_count']}✓ / {$s2['wrong_count']}✗)" : '' ?></div>
                  </td>
                  <td>
                    <?php if ($m['winner_id']): ?>
                      <span class="badge bg-success"><?= (int)$m['winner_id']===(int)$m['player1_id'] ? e($m['p1_name']) : e($m['p2_name']) ?></span>
                    <?php else: ?>
                      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="set_match_winner"><input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>"><input type="hidden" name="match_id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="winner_id" value="<?= (int)$m['player1_id'] ?>"><button class="btn btn-xs btn-outline-primary py-0 px-1 small">P1 Wins</button></form>
                      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="set_match_winner"><input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>"><input type="hidden" name="match_id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="winner_id" value="<?= (int)$m['player2_id'] ?>"><button class="btn btn-xs btn-outline-info py-0 px-1 small">P2 Wins</button></form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php if ($certs): ?>
        <div class="qc-card p-4">
          <h5 class="mb-3"><i class="bi bi-award text-amber me-2"></i>Tournament Certificates</h5>
          <div class="table-responsive">
            <table class="qc-table align-middle mb-0">
              <thead><tr><th>Student</th><th>Type</th><th>Code</th><th class="text-end">View / Print</th></tr></thead>
              <tbody>
                <?php foreach ($certs as $c): ?>
                  <tr>
                    <td><strong><?= e($c['user_name']) ?></strong></td>
                    <td><span class="badge <?= $c['type']==='tournament_champion' ? 'bg-warning text-dark' : 'bg-info-subtle text-info' ?>"><?= $c['type']==='tournament_champion' ? 'Champion' : 'Participant' ?></span></td>
                    <td><code><?= e($c['certificate_code']) ?></code></td>
                    <td class="text-end"><a href="<?= e(base_url('certificate.php?id=' . (int)$c['id'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-printer me-1"></i>Print</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const subSel = document.querySelector('form select[name="subject_id"]');
  const quizSel = document.getElementById('tchrCreateQuiz');
  const hint = document.getElementById('tchrCreateQuizHint');
  if (!subSel || !quizSel) return;
  subSel.addEventListener('change', () => {
    const sid = parseInt(subSel.value || '0', 10);
    let matches = 0;
    Array.from(quizSel.options).forEach((opt, i) => {
      if (i === 0) return;
      const os = parseInt(opt.dataset.sub || '0', 10);
      const isMatch = sid === 0 || os === sid;
      if (isMatch) matches++;
      opt.textContent = opt.textContent.replace(/^★ /, '');
      if (sid > 0 && os === sid) opt.textContent = '★ ' + opt.textContent;
    });
    if (hint) {
      hint.innerHTML = (sid > 0 && matches === 0)
        ? '<span class="text-warning fw-semibold">No quiz is linked to this subject yet — you can still pick one of your quizzes above or link a subject in Quiz Edit.</span>'
        : 'Shows your active quizzes (★ = matches selected subject).';
    }
  });
});
</script>
<?php portal_footer(); ?>
