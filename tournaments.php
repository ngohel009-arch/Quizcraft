<?php
/**
 * tournaments.php — Student tournaments (list, join, bracket)
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if (has_role('Teacher')) redirect(role_home_url());
if (is_admin()) {
    redirect(base_url('superadmin/tournaments.php'));
}

$userId = (int) $_SESSION['user_id'];
$errors = [];
$success = '';
$viewId = (int) ($_GET['id'] ?? 0);
$statusFilter = trim($_GET['filter'] ?? '');

/* ==========================================================
   1. HANDLE JOIN / LEAVE TOURNAMENT
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $tid = (int) ($_POST['tournament_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $t = db_one($conn, 'SELECT * FROM tournaments WHERE id = ?', 'i', [$tid]);

    if (!$t || $t['status'] !== 'registration_open') {
        $errors[] = 'Registration is closed for this tournament.';
    } elseif ($action === 'join' && !qc_tournament_eligible($conn, current_user(), $tid)) {
        $errors[] = 'This tournament includes quizzes outside your class.';
    } elseif ($action === 'join') {
        $cnt = (int) db_scalar($conn, 'SELECT COUNT(*) FROM tournament_participants WHERE tournament_id = ?', 'i', [$tid]);
        $exists = db_one($conn, 'SELECT id FROM tournament_participants WHERE tournament_id = ? AND user_id = ?', 'ii', [$tid, $userId]);
        if ($exists) {
            $errors[] = 'You are already registered.';
        } elseif ($cnt >= (int) $t['max_participants']) {
            $errors[] = 'This tournament is full.';
        } else {
            db_exec($conn, 'INSERT INTO tournament_participants (tournament_id, user_id, registered_at) VALUES (?,?,NOW())', 'ii', [$tid, $userId]);
            
            $me = current_user();
            if ($me && function_exists('send_mail')) {
                send_mail(
                    $me['email'],
                    'Registered: ' . $t['title'],
                    tournament_join_email($me['name'], $t['title'])
                );
            }
            notify_user(
                $conn,
                $userId,
                'Tournament Joined',
                'You registered for "' . $t['title'] . '". Get ready for knockout rounds!',
                base_url('tournaments.php?id=' . $tid),
                'tournament'
            );
            $newCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM tournament_participants WHERE tournament_id = ?', 'i', [$tid]);
            if (!empty($t['auto_start']) && $newCount >= (int)$t['max_participants']) {
                $launchRes = qc_launch_tournament_round1($conn, $tid, (int)($t['default_quiz_id'] ?? 0));
                if (!empty($launchRes['ok'])) {
                    $success = 'You joined and the tournament is now FULL — Round 1 matches have started! Click "Play Match Now" below.';
                    $viewId = $tid;
                } else {
                    $success = 'You successfully joined the tournament! (' . ($launchRes['error'] ?? 'Waiting for match start.') . ')';
                }
            } else {
                $success = 'You successfully joined the tournament! (' . $newCount . '/' . (int)$t['max_participants'] . ' players registered). Matches will start once players fill up or the organizer launches Round 1.';
            }
        }
    } elseif ($action === 'leave') {
        db_exec($conn, 'DELETE FROM tournament_participants WHERE tournament_id = ? AND user_id = ?', 'ii', [$tid, $userId]);
        $success = 'You left the tournament.';
    }
}

/* ==========================================================
   2. FETCH TOURNAMENTS LIST
   ========================================================== */
$listWhere = "WHERE t.status IN ('registration_open','in_progress','completed')";
$listParams = [$userId];
$listTypes = 'i';

if (in_array($statusFilter, ['registration_open', 'in_progress', 'completed'], true)) {
    $listWhere .= " AND t.status = ?";
    $listParams[] = $statusFilter;
    $listTypes .= 's';
}

$tournaments = db_all($conn, "
    SELECT t.*, c.name AS category_name, c.icon AS category_icon, w.name AS winner_name, COALESCE(wp.avatar, 'default.png') AS winner_avatar,
           sb.name AS subject_name, sem.name AS semester_name,
           dq.title AS default_quiz_title, dq.timer_minutes AS default_quiz_timer, dq.difficulty AS default_quiz_diff,
           (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = t.default_quiz_id) AS default_quiz_qcount,
           (SELECT COUNT(*) FROM tournament_participants tp WHERE tp.tournament_id = t.id) AS participant_count,
           (SELECT 1 FROM tournament_participants tp2 WHERE tp2.tournament_id = t.id AND tp2.user_id = ?) AS is_joined
    FROM tournaments t
    LEFT JOIN categories c ON c.id = t.category_id
    LEFT JOIN subjects sb ON sb.id = t.subject_id
    LEFT JOIN semesters sem ON sem.id = t.semester_id
    LEFT JOIN quizzes dq ON dq.id = t.default_quiz_id
    LEFT JOIN users w ON w.id = t.winner_user_id
    LEFT JOIN user_profiles wp ON wp.user_id = w.id
    $listWhere
    ORDER BY t.created_at DESC
", $listTypes, $listParams);

/* ==========================================================
   3. FETCH SPECIFIC TOURNAMENT & BRACKET VIEW
   ========================================================== */
$view = null;
$matchesByRound = [];
$myMatches = [];
$participants = [];

if ($viewId > 0) {
    $view = db_one($conn, "
        SELECT t.*, c.name AS category_name, c.icon AS category_icon, w.name AS winner_name, COALESCE(wp.avatar, 'default.png') AS winner_avatar,
               sb.name AS subject_name, sem.name AS semester_name,
               dq.title AS default_quiz_title, dq.timer_minutes AS default_quiz_timer, dq.difficulty AS default_quiz_diff,
               (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = t.default_quiz_id) AS default_quiz_qcount
        FROM tournaments t
        LEFT JOIN categories c ON c.id = t.category_id
        LEFT JOIN subjects sb ON sb.id = t.subject_id
        LEFT JOIN semesters sem ON sem.id = t.semester_id
        LEFT JOIN quizzes dq ON dq.id = t.default_quiz_id
        LEFT JOIN users w ON w.id = t.winner_user_id
        LEFT JOIN user_profiles wp ON wp.user_id = w.id
        WHERE t.id = ?
    ", 'i', [$viewId]);

    if ($view) {
        $participants = db_all($conn, "
            SELECT u.id, u.name, COALESCE(p.avatar, 'default.png') AS avatar, u.class
            FROM tournament_participants tp
            JOIN users u ON u.id = tp.user_id
            LEFT JOIN user_profiles p ON p.user_id = u.id
            WHERE tp.tournament_id = ?
            ORDER BY tp.registered_at ASC
        ", 'i', [$viewId]);

        $matches = db_all($conn, "
            SELECT tm.*, 
                   u1.name AS p1_name, COALESCE(p1.avatar, 'default.png') AS p1_avatar,
                   COALESCE(u2.name, 'BYE (Auto Advance)') AS p2_name, COALESCE(p2.avatar, 'default.png') AS p2_avatar,
                   q.title AS quiz_title
            FROM tournament_matches tm
            JOIN users u1 ON u1.id = tm.player1_id
            LEFT JOIN user_profiles p1 ON p1.user_id = u1.id
            LEFT JOIN users u2 ON u2.id = tm.player2_id
            LEFT JOIN user_profiles p2 ON p2.user_id = u2.id
            JOIN quizzes q ON q.id = tm.match_quiz_id
            WHERE tm.tournament_id = ?
            ORDER BY tm.round_number ASC, tm.id ASC
        ", 'i', [$viewId]);

        foreach ($matches as $m) {
            $q=db_one($conn,'SELECT * FROM quizzes WHERE id=?','i',[(int)$m['match_quiz_id']]);
            if (!$q) $m['quiz_title']='Tournament Quiz';
            $matchesByRound[$m['round_number']][] = $m;
        }

        $myMatches = db_all($conn, "
            SELECT tm.*, q.title AS quiz_title,
                   u1.name AS p1_name, COALESCE(u2.name, 'BYE (Auto Advance)') AS p2_name
            FROM tournament_matches tm
            JOIN quizzes q ON q.id = tm.match_quiz_id
            JOIN users u1 ON u1.id = tm.player1_id
            LEFT JOIN users u2 ON u2.id = tm.player2_id
            WHERE tm.tournament_id = ? AND (tm.player1_id = ? OR tm.player2_id = ?)
            ORDER BY tm.round_number DESC
        ", 'iii', [$viewId, $userId, $userId]);
    }
}

$myMatches = array_values(array_filter($myMatches ?? [], function($m) use($conn, $view) { $q=db_one($conn,'SELECT * FROM quizzes WHERE id=?','i',[(int)$m['match_quiz_id']]); return $q && qc_can_play_tournament_match($conn, current_user(), $m, $q, $view); }));
$page_title = $view ? e($view['title']) . ' - Tournament Bracket' : 'Tournaments';
portal_header($page_title, 'student');
?>

<?php foreach ($errors as $e): ?>
    <div class="alert alert-danger py-2 small mb-3"><?= e($e) ?></div>
<?php endforeach; ?>
<?php if ($success): ?>
    <div class="alert alert-success py-2 small mb-3"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($view): ?>
    <!-- ==========================================================
         VIEW: TOURNAMENT BRACKET & MATCH DETAILS
         ========================================================== -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="<?= e(base_url('tournaments.php')) ?>" class="btn qc-btn-ghost btn-sm mb-2">
                <i class="bi bi-arrow-left me-1"></i> All Tournaments
            </a>
            <h2 class="mb-1 d-flex align-items-center gap-2">
                <i class="bi bi-trophy-fill text-amber"></i> <?= e($view['title']) ?>
            </h2>
            <p class="text-muted mb-0">
                <?= e($view['category_name'] ?? 'General') ?>
                <?php if (!empty($view['subject_name'])): ?> &middot; <strong><?= e($view['subject_name']) ?></strong><?php endif; ?>
                <?php if (!empty($view['semester_name'])): ?> &middot; <?= e($view['semester_name']) ?><?php endif; ?>
                &middot;
                <?php
                $statusBadge = [
                    'registration_open' => 'bg-warning text-dark',
                    'in_progress' => 'bg-success',
                    'completed' => 'bg-primary'
                ][$view['status']] ?? 'bg-secondary';
                ?>
                <span class="badge <?= $statusBadge ?>"><?= ucfirst(str_replace('_', ' ', e($view['status']))) ?></span>
                &middot; Max <?= (int)$view['max_participants'] ?> Players
            </p>
            <?php if (!empty($view['default_quiz_title'])): ?>
                <div class="small mt-2 d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill" style="background:var(--qc-primary-soft); color:var(--qc-primary); font-weight:600;">
                    <i class="bi bi-journal-check"></i>
                    <span>Match Quiz: <?= e($view['default_quiz_title']) ?> (<?= (int)($view['default_quiz_qcount'] ?? 0) ?> Qs &middot; <?= (int)($view['default_quiz_timer'] ?? 0) ?>m &middot; <?= e($view['default_quiz_diff'] ?? '') ?>)</span>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($view['status'] === 'registration_open'): 
            $isJoined = db_one($conn, 'SELECT 1 FROM tournament_participants WHERE tournament_id = ? AND user_id = ?', 'ii', [$viewId, $userId]);
        ?>
            <form method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="tournament_id" value="<?= (int) $view['id'] ?>">
                <?php if ($isJoined): ?>
                    <input type="hidden" name="action" value="leave">
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i> Leave Tournament</button>
                <?php else: ?>
                    <input type="hidden" name="action" value="join">
                    <button class="btn qc-btn btn-sm"><i class="bi bi-plus-circle me-1"></i> Join Tournament</button>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>

    <!-- Champion Banner (if completed) -->
    <?php if ($view['status'] === 'completed' && $view['winner_name']): ?>
        <div class="qc-card mb-4 p-4 text-center border-warning border-2" style="background: linear-gradient(135deg, rgba(251,191,36,0.12) 0%, rgba(99,102,241,0.08) 100%);">
            <div class="display-5 text-amber mb-2"><i class="bi bi-trophy-fill"></i></div>
            <h3 class="text-amber mb-1">Tournament Champion</h3>
            <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                <img src="<?= e(avatar_url($view['winner_avatar'], $view['winner_name'])) ?>" class="rounded-circle border border-2 border-warning" width="48" height="48" alt="">
                <h4 class="mb-0 text-white"><?= e($view['winner_name']) ?></h4>
            </div>
            <p class="text-muted small mb-0">Crowned champion of <?= e($view['title']) ?>! +200 XP & Victory Certificate issued.</p>
        </div>
    <?php endif; ?>

    <!-- User's Active Matches Section -->
    <?php if ($myMatches): ?>
        <div class="qc-card mb-4 p-4">
            <h5 class="mb-3 d-flex align-items-center gap-2">
                <i class="bi bi-lightning-charge-fill text-amber"></i> Your Matches
            </h5>
            <div class="row g-3">
                <?php foreach ($myMatches as $mm):
                    $isP1 = (int)$mm['player1_id'] === $userId;
                    $oppDisplayName = $isP1 ? $mm['p2_name'] : $mm['p1_name'];
                    $played = db_one($conn, 'SELECT id, score, time_seconds FROM tournament_attempts WHERE match_id = ? AND user_id = ?', 'ii', [$mm['id'], $userId]);
                    $isMatchWinner = (int)($mm['winner_id'] ?? 0) === $userId;
                    $isMatchCompleted = !empty($mm['winner_id']);
                ?>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 border <?= $isMatchWinner ? 'border-success bg-success bg-opacity-10' : 'border-secondary' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary">Round <?= (int) $mm['round_number'] ?></span>
                                <small class="text-muted"><?= e($mm['quiz_title']) ?></small>
                            </div>
                            <div class="fw-bold fs-5 mb-1">
                                You <span class="text-muted">vs</span> <?= e($oppDisplayName) ?>
                            </div>
                            <div class="small text-muted mb-3">
                                Score: <?= $isP1 ? ($mm['p1_score'] ?? '—') : ($mm['p2_score'] ?? '—') ?> 
                                vs 
                                <?= $isP1 ? ($mm['p2_score'] ?? '—') : ($mm['p1_score'] ?? '—') ?>
                                <?php if ($isMatchCompleted): ?>
                                    &middot; <?= $isMatchWinner ? '<span class="text-success fw-bold">Won</span>' : '<span class="text-danger">Knocked out</span>' ?>
                                <?php endif; ?>
                            </div>

                            <?php if (!$played && $view['status'] === 'in_progress' && !$isMatchCompleted): ?>
                                <a href="<?= e(base_url('tournament_match.php?match_id=' . $mm['id'])) ?>" class="btn qc-btn btn-sm w-100">
                                    <i class="bi bi-play-circle-fill me-1"></i> Play Match Now
                                </a>
                            <?php else: ?>
                                <a href="<?= e(base_url('tournament_match.php?match_id=' . $mm['id'])) ?>" class="btn qc-btn-ghost btn-sm w-100">
                                    <i class="bi bi-eye me-1"></i> View Match
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Knockout Bracket Visualizer -->
    <div class="qc-card mb-4 p-4">
        <h5 class="mb-4 d-flex align-items-center gap-2">
            <i class="bi bi-diagram-3-fill text-amber"></i> Knockout Tournament Bracket
        </h5>

        <?php if (!$matchesByRound): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-people display-6 d-block mb-2 opacity-50"></i>
                <h6>Bracket will be generated once registration closes</h6>
                <p class="small text-muted mb-0"><?= count($participants) ?> / <?= (int)$view['max_participants'] ?> players registered so far.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($matchesByRound as $roundNum => $rMatches): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="p-3 rounded-3" style="background: var(--qc-surface-2); border: 1px solid var(--qc-line);">
                            <h6 class="text-amber fw-bold mb-3 border-bottom pb-2">
                                Round <?= (int) $roundNum ?>
                            </h6>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($rMatches as $m): 
                                    $p1Win = ((int)$m['winner_id'] === (int)$m['player1_id']);
                                    $p2Win = ((int)$m['winner_id'] === (int)$m['player2_id']);
                                    $isMyMatch = ((int)$m['player1_id'] === $userId || (int)$m['player2_id'] === $userId);
                                ?>
                                    <div class="p-3 rounded border <?= $isMyMatch ? 'border-warning shadow-sm' : 'border-secondary' ?>" style="background: var(--qc-surface);">
                                        <div class="small text-muted mb-2 text-truncate"><?= e($m['quiz_title']) ?></div>
                                        
                                        <!-- Player 1 -->
                                        <div class="d-flex justify-content-between align-items-center py-1 <?= $p1Win ? 'fw-bold text-amber' : '' ?>">
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= e(avatar_url($m['p1_avatar'], $m['p1_name'])) ?>" class="rounded-circle" width="22" height="22" alt="">
                                                <span class="small"><?= e($m['p1_name']) ?></span>
                                            </div>
                                            <span class="badge <?= $p1Win ? 'bg-warning text-dark' : 'bg-secondary bg-opacity-25 text-white' ?>">
                                                <?= $m['p1_score'] !== null ? e($m['p1_score']) : '—' ?>
                                            </span>
                                        </div>

                                        <!-- Player 2 -->
                                        <div class="d-flex justify-content-between align-items-center py-1 border-top mt-1 pt-1 <?= $p2Win ? 'fw-bold text-amber' : '' ?>">
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= e(avatar_url($m['p2_avatar'], $m['p2_name'])) ?>" class="rounded-circle" width="22" height="22" alt="">
                                                <span class="small"><?= e($m['p2_name']) ?></span>
                                            </div>
                                            <span class="badge <?= $p2Win ? 'bg-warning text-dark' : 'bg-secondary bg-opacity-25 text-white' ?>">
                                                <?= $m['p2_score'] !== null ? e($m['p2_score']) : '—' ?>
                                            </span>
                                        </div>

                                        <?php if ($isMyMatch): ?>
                                            <div class="mt-2 pt-2 border-top text-end">
                                                <a href="<?= e(base_url('tournament_match.php?match_id=' . $m['id'])) ?>" class="btn qc-btn btn-sm py-0 px-2" style="font-size:0.75rem;">
                                                    <?= empty($m['winner_id']) ? 'Play / View' : 'Match Result' ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Registered Participants List -->
    <div class="qc-card p-4">
        <h5 class="mb-3 d-flex align-items-center gap-2">
            <i class="bi bi-people-fill text-amber"></i> Registered Participants (<?= count($participants) ?>)
        </h5>
        <?php if (!$participants): ?>
            <p class="text-muted small mb-0">No participants registered yet.</p>
        <?php else: ?>
            <div class="row g-2">
                <?php foreach ($participants as $p): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="d-flex align-items-center gap-2 p-2 rounded border" style="background: var(--qc-surface-2); border-color: var(--qc-line)!important;">
                            <img src="<?= e(avatar_url($p['avatar'], $p['name'])) ?>" class="rounded-circle" width="32" height="32" alt="">
                            <div class="text-truncate">
                                <div class="small fw-semibold text-truncate"><?= e($p['name']) ?></div>
                                <small class="text-muted"><?= e($p['class'] ?: 'Student') ?></small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

<?php else: ?>
    <!-- ==========================================================
         VIEW: TOURNAMENTS LIST & OVERVIEW
         ========================================================== -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-trophy-fill text-amber me-2"></i>Tournaments</h2>
            <p class="text-muted mb-0">Join knockout brackets, battle opponents, and win championship honors</p>
        </div>
        <div class="d-flex gap-2">
            <a href="?filter=" class="btn btn-sm <?= $statusFilter === '' ? 'qc-btn' : 'qc-btn-ghost' ?>">All</a>
            <a href="?filter=registration_open" class="btn btn-sm <?= $statusFilter === 'registration_open' ? 'qc-btn' : 'qc-btn-ghost' ?>">Open for Join</a>
            <a href="?filter=in_progress" class="btn btn-sm <?= $statusFilter === 'in_progress' ? 'qc-btn' : 'qc-btn-ghost' ?>">Live (In Progress)</a>
            <a href="?filter=completed" class="btn btn-sm <?= $statusFilter === 'completed' ? 'qc-btn' : 'qc-btn-ghost' ?>">Completed</a>
        </div>
    </div>

    <?php if (!$tournaments): ?>
        <div class="qc-card text-center py-5">
            <div class="qc-icon-amber qc-icon mx-auto"><i class="bi bi-trophy"></i></div>
            <h5>No tournaments found</h5>
            <p class="text-muted mb-0">Check back later or change your filter selection.</p>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($tournaments as $t): 
                $percent = $t['max_participants'] > 0 ? min(100, round(($t['participant_count'] / $t['max_participants']) * 100)) : 0;
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="qc-card qc-card-hover h-100 d-flex flex-column p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge <?= $t['status'] === 'registration_open' ? 'bg-warning text-dark' : ($t['status'] === 'in_progress' ? 'bg-success' : 'bg-primary') ?>">
                                <?= ucfirst(str_replace('_', ' ', e($t['status']))) ?>
                            </span>
                            <span class="text-muted small fw-semibold">
                                <i class="bi bi-people me-1"></i><?= (int)$t['participant_count'] ?> / <?= (int)$t['max_participants'] ?>
                            </span>
                        </div>

                        <h4 class="mb-2"><?= e($t['title']) ?></h4>
                        <p class="text-muted small mb-3">
                            Category: <strong><?= e($t['category_name'] ?? 'General Knowledge') ?></strong><br>
                            <?php if (!empty($t['subject_name'])): ?>
                                Subject: <strong><?= e($t['subject_name']) ?></strong><?= !empty($t['semester_name']) ? ' (' . e($t['semester_name']) . ')' : '' ?><br>
                            <?php endif; ?>
                            <?php if (!empty($t['default_quiz_title'])): ?>
                                Quiz: <strong><?= e($t['default_quiz_title']) ?></strong> (<?= (int)($t['default_quiz_qcount'] ?? 0) ?> Qs &middot; <?= (int)($t['default_quiz_timer'] ?? 0) ?>m)<br>
                            <?php endif; ?>
                            Stakes: <span class="text-amber fw-semibold"><i class="bi bi-trophy me-1"></i>+200 XP & 100 Coins Champion Prize</span>
                        </p>

                        <!-- Participant Progress Bar -->
                        <div class="progress mb-4" style="height: 6px;">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: <?= $percent ?>%;" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>

                        <?php if ($t['status'] === 'completed' && $t['winner_name']): ?>
                            <div class="alert alert-warning py-2 small mb-3 d-flex align-items-center gap-2">
                                <i class="bi bi-trophy-fill text-amber"></i>
                                <span>Champion: <strong><?= e($t['winner_name']) ?></strong></span>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex gap-2 mt-auto">
                            <a href="?id=<?= (int) $t['id'] ?>" class="btn qc-btn-ghost btn-sm flex-grow-1">
                                <i class="bi bi-diagram-3 me-1"></i> View Bracket
                            </a>
                            <?php if ($t['status'] === 'registration_open'): ?>
                                <form method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="tournament_id" value="<?= (int) $t['id'] ?>">
                                    <?php if ($t['is_joined']): ?>
                                        <input type="hidden" name="action" value="leave">
                                        <button class="btn btn-outline-danger btn-sm">Leave</button>
                                    <?php else: ?>
                                        <input type="hidden" name="action" value="join">
                                        <button class="btn qc-btn btn-sm"><i class="bi bi-plus-circle me-1"></i> Join</button>
                                    <?php endif; ?>
                                </form>
                            <?php elseif ($t['status'] === 'in_progress' && $t['is_joined']): ?>
                                <a href="?id=<?= (int) $t['id'] ?>" class="btn qc-btn btn-sm">
                                    <i class="bi bi-play-circle-fill me-1"></i> My Matches
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php portal_footer(); ?>