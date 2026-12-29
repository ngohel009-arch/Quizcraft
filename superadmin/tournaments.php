<?php
/**
 * admin/tournaments.php - Create tournaments + generate bracket rounds & manage matches
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/gamification.php';
require_permission('manage_tournaments');

$errors = [];
$success = '';
$manageId = (int) ($_GET['id'] ?? 0);

/* ---------------------------------------------------------
   1. ACTIONS: CREATE, ROUND 1, NEXT ROUND, WINNER OVERRIDE, DELETE
   --------------------------------------------------------- */
// Create tournament
if (($_POST['action'] ?? '') === 'create') {
    csrf_verify();
    $title = clean_input($_POST['title'] ?? '');
    $catId = (int) ($_POST['category_id'] ?? 0);
    $subjectId = (int) ($_POST['subject_id'] ?? 0);
    $semesterId = (int) ($_POST['semester_id'] ?? 0);
    $defaultQuizId = (int) ($_POST['default_quiz_id'] ?? 0);
    $autoStart = !empty($_POST['auto_start']) ? 1 : 0;
    $maxP = max(2, (int) ($_POST['max_participants'] ?? 16));
    $start = clean_input($_POST['start_date'] ?? '');

    if ($title === '') {
        $errors[] = 'Title is required.';
    }
    if ($defaultQuizId > 0) {
        $vq = qc_validate_tournament_quiz($conn, $defaultQuizId);
        if (!$vq['ok']) {
            $errors[] = $vq['error'];
        } else {
            // Auto-fill category/subject/semester from the chosen quiz if left blank so tournament scope always matches!
            if ($catId <= 0 && !empty($vq['quiz']['category_id'])) $catId = (int)$vq['quiz']['category_id'];
            if ($subjectId <= 0 && !empty($vq['quiz']['subject_id'])) $subjectId = (int)$vq['quiz']['subject_id'];
            if ($semesterId <= 0 && !empty($vq['quiz']['semester_id'])) $semesterId = (int)$vq['quiz']['semester_id'];
        }
    }
    if (empty($errors)) {
        $creatorId = (int)(current_user()['id'] ?? 0);
        $tid = db_exec(
            $conn,
            'INSERT INTO tournaments (title, category_id, subject_id, semester_id, max_participants, status, current_round, start_date, created_by, default_quiz_id, auto_start, created_at)
             VALUES (?,?,?,?,?,"registration_open",0,?,?,?,?,NOW())',
            'siiiisiii',
            [
                $title,
                $catId > 0 ? $catId : null,
                $subjectId > 0 ? $subjectId : null,
                $semesterId > 0 ? $semesterId : null,
                $maxP,
                $start !== '' ? date('Y-m-d H:i:s', strtotime($start)) : null,
                $creatorId > 0 ? $creatorId : null,
                $defaultQuizId > 0 ? $defaultQuizId : null,
                $autoStart
            ]
        );
        $success = 'Tournament created successfully! Students can join while registration is open' . ($autoStart ? ' (Round 1 auto-starts when full).' : '.');
        if ($tid) $manageId = $tid;
    }
}

// Update tournament settings (before Round 1 launch)
if (($_POST['action'] ?? '') === 'update_settings') {
    csrf_verify();
    $tid = (int) ($_POST['tournament_id'] ?? 0);
    $t = db_one($conn, 'SELECT * FROM tournaments WHERE id = ?', 'i', [$tid]);
    if (!$t) {
        $errors[] = 'Tournament not found.';
    } elseif ($t['status'] !== 'registration_open') {
        $errors[] = 'Tournament settings can only be changed while registration is open.';
    } else {
        $title = clean_input($_POST['title'] ?? '');
        $catId = (int) ($_POST['category_id'] ?? 0);
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $semesterId = (int) ($_POST['semester_id'] ?? 0);
        $defaultQuizId = (int) ($_POST['default_quiz_id'] ?? 0);
        $autoStart = !empty($_POST['auto_start']) ? 1 : 0;
        $maxP = max(2, (int) ($_POST['max_participants'] ?? 16));
        $start = clean_input($_POST['start_date'] ?? '');

        if ($title === '') $errors[] = 'Title is required.';
        $partCount = (int)db_scalar($conn, 'SELECT COUNT(*) FROM tournament_participants WHERE tournament_id = ?', 'i', [$tid]);
        if ($maxP < $partCount) $errors[] = "Max players cannot be less than already registered players ($partCount).";
        if ($defaultQuizId > 0) {
            $vq = qc_validate_tournament_quiz($conn, $defaultQuizId);
            if (!$vq['ok']) $errors[] = $vq['error'];
        }
        if (empty($errors)) {
            db_exec(
                $conn,
                'UPDATE tournaments SET title=?, category_id=?, subject_id=?, semester_id=?, max_participants=?, start_date=?, default_quiz_id=?, auto_start=? WHERE id=?',
                'siiiisiii',
                [
                    $title,
                    $catId > 0 ? $catId : null,
                    $subjectId > 0 ? $subjectId : null,
                    $semesterId > 0 ? $semesterId : null,
                    $maxP,
                    $start !== '' ? date('Y-m-d H:i:s', strtotime($start)) : null,
                    $defaultQuizId > 0 ? $defaultQuizId : null,
                    $autoStart,
                    $tid
                ]
            );
            $success = 'Tournament settings & match quiz updated successfully!';
        }
        $manageId = $tid;
    }
}

// Remove participant
if (($_POST['action'] ?? '') === 'remove_participant') {
    csrf_verify();
    $tid = (int) ($_POST['tournament_id'] ?? 0);
    $partUserId = (int) ($_POST['user_id'] ?? 0);
    $t = db_one($conn, 'SELECT * FROM tournaments WHERE id = ?', 'i', [$tid]);
    if ($t && $t['status'] === 'registration_open') {
        db_exec($conn, 'DELETE FROM tournament_participants WHERE tournament_id = ? AND user_id = ?', 'ii', [$tid, $partUserId]);
        $success = 'Participant removed from tournament.';
        $manageId = $tid;
    }
}

// Manual match winner override
if (($_POST['action'] ?? '') === 'set_match_winner') {
    csrf_verify();
    $matchId = (int) ($_POST['match_id'] ?? 0);
    $winnerId = (int) ($_POST['winner_id'] ?? 0);
    $tid = (int) ($_POST['tournament_id'] ?? 0);

    $m = db_one($conn, 'SELECT * FROM tournament_matches WHERE id = ? AND tournament_id = ?', 'ii', [$matchId, $tid]);
    if ($m && ($winnerId === (int)$m['player1_id'] || $winnerId === (int)$m['player2_id'])) {
        db_exec($conn, 'UPDATE tournament_matches SET winner_id = ? WHERE id = ?', 'ii', [$winnerId, $matchId]);
        
        // Award XP / Coins for match win
        award_xp($conn, $winnerId, 50);
        award_coins($conn, $winnerId, 20);
        check_and_grant_achievements($conn, $winnerId, 'tournament_match_won');

        $success = 'Match winner updated successfully.';
        $manageId = $tid;
    }
}

// Delete tournament
if (($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $tid = (int) ($_POST['tournament_id'] ?? 0);
    if ($tid > 0) {
        db_exec($conn, 'DELETE FROM tournament_attempts WHERE match_id IN (SELECT id FROM tournament_matches WHERE tournament_id = ?)', 'i', [$tid]);
        db_exec($conn, 'DELETE FROM tournament_matches WHERE tournament_id = ?', 'i', [$tid]);
        db_exec($conn, 'DELETE FROM tournament_participants WHERE tournament_id = ?', 'i', [$tid]);
        db_exec($conn, 'DELETE FROM certificates WHERE type IN ("tournament_champion", "tournament_participant") AND ref_id = ?', 'i', [$tid]);
        db_exec($conn, 'DELETE FROM tournaments WHERE id = ?', 'i', [$tid]);
        $success = 'Tournament deleted successfully.';
        $manageId = 0;
    }
}

// Generate Round 1 / Next round
if (in_array($_POST['action'] ?? '', ['round1', 'next'], true)) {
    csrf_verify();
    $tid = (int) ($_POST['tournament_id'] ?? 0);
    $quizId = (int) ($_POST['quiz_id'] ?? 0);
    $t = db_one($conn, 'SELECT * FROM tournaments WHERE id = ?', 'i', [$tid]);

    if (!$t) {
        $errors[] = 'Invalid tournament selected.';
    } elseif ($_POST['action'] === 'round1') {
        $launch = qc_launch_tournament_round1($conn, $tid, $quizId);
        if (!empty($launch['ok'])) {
            $success = 'Round 1 generated successfully (' . (int)$launch['matches'] . ' match(es))! Matches are live.';
        } else {
            $errors[] = $launch['error'] ?? 'Could not launch Round 1.';
        }
    } else {
        // Next round
        if ($quizId <= 0) $quizId = qc_pick_tournament_quiz_id($conn, $t);
        $round = (int) $t['current_round'];
        $winners = array_column(db_all(
            $conn,
            'SELECT winner_id FROM tournament_matches WHERE tournament_id=? AND round_number=? AND winner_id IS NOT NULL ORDER BY id',
            'ii',
            [$tid, $round]
        ), 'winner_id');
        $totalM = (int) db_scalar($conn, 'SELECT COUNT(*) FROM tournament_matches WHERE tournament_id=? AND round_number=?', 'ii', [$tid, $round]);

        if ($t['status'] !== 'in_progress') {
            $errors[] = 'Tournament is not in progress.';
        } elseif (count($winners) < $totalM) {
            $errors[] = 'Not all matches have winners yet. Resolve incomplete matches first.';
        } elseif (count($winners) === 1) {
            $championId = (int) $winners[0];
            db_exec(
                $conn,
                'UPDATE tournaments SET status="completed", winner_user_id=?, current_round=? WHERE id=?',
                'iii',
                [$championId, $round, $tid]
            );

            // Award Gamification Rewards to Champion
            award_xp($conn, $championId, 200);
            award_coins($conn, $championId, 100);
            check_and_grant_achievements($conn, $championId, 'tournament_champion');

            // Load tournament + all participants
            $tRow = db_one($conn, 'SELECT * FROM tournaments WHERE id=?', 'i', [$tid]);
            $allParts = db_all($conn, "
                SELECT u.id, u.name, u.email
                FROM tournament_participants tp
                JOIN users u ON u.id = tp.user_id
                WHERE tp.tournament_id = ?
            ", 'i', [$tid]);

            $sentChamp = 0;
            $sentPart = 0;

            require_once __DIR__ . '/../includes/certificates.php';

            foreach ($allParts as $p) {
                $isChamp = ((int) $p['id'] === (int) $championId);
                
                // Participant rewards
                if (!$isChamp) {
                    award_xp($conn, (int)$p['id'], 50);
                    award_coins($conn, (int)$p['id'], 25);
                }

                $certificate = issue_and_email_certificate(
                    $conn,
                    (int) $p['id'],
                    $isChamp ? 'tournament_champion' : 'tournament_participant',
                    (int) $tid,
                    $tRow['title'],
                    $isChamp ? 'Crowned tournament champion.' : 'Competed with skill and sportsmanship.',
                    $isChamp ? 'Champion' : 'Participant'
                );
                if ($certificate) {
                    if ($isChamp) $sentChamp++;
                    else $sentPart++;
                }

                notify_user(
                    $conn,
                    (int)$p['id'],
                    'Tournament Completed!',
                    $isChamp ? 'Congratulations! You won "' . $tRow['title'] . '"! +200 XP & Victory Certificate awarded!' : 'Tournament "' . $tRow['title'] . '" has concluded. +50 XP & Certificate awarded!',
                    base_url('tournaments.php?id=' . $tid),
                    'tournament'
                );
            }

            $success = "Tournament completed! Champion crowned. Issued {$sentChamp} Champion and {$sentPart} Participant certificates.";
        } else {
            if ($quizId > 0) {
                $vq = qc_validate_tournament_quiz($conn, $quizId);
                if (!$vq['ok']) {
                    $errors[] = $vq['error'];
                    $quizId = 0;
                }
            }
            if (empty($errors)) {
            if ($quizId <= 0) {
                $errors[] = 'No active quiz with questions matches this tournament\'s category/subject. Please select a quiz for the next round.';
            } else {
                $next = $round + 1;
                for ($i = 0; $i < count($winners); $i += 2) {
                    $player1Id = (int) $winners[$i];
                    $player2Id = isset($winners[$i + 1]) ? (int) $winners[$i + 1] : null;
                    if ($player2Id === null) {
                        db_exec(
                            $conn,
                            'INSERT INTO tournament_matches (tournament_id, round_number, player1_id, player2_id, match_quiz_id, winner_id, p1_score, created_at)
                             VALUES (?,?,?,NULL,?,?,0,NOW())',
                            'iiii',
                            [$tid, $next, $player1Id, $quizId, $player1Id]
                        );
                        notify_user($conn, $player1Id, 'Tournament Bye Advance!', 'You received a Round ' . $next . ' Bye in "' . $t['title'] . '".', base_url('tournaments.php?id=' . $tid), 'tournament');
                    } else {
                        db_exec(
                            $conn,
                            'INSERT INTO tournament_matches (tournament_id, round_number, player1_id, player2_id, match_quiz_id, created_at)
                             VALUES (?,?,?,?,?,NOW())',
                            'iiiii',
                            [$tid, $next, $player1Id, $player2Id, $quizId]
                        );
                        foreach ([$player1Id, $player2Id] as $uid) {
                            notify_user($conn, $uid, 'Tournament match ready!', 'Your Round ' . $next . ' match is ready in "' . $t['title'] . '". Play now!', base_url('tournaments.php?id=' . $tid), 'tournament');
                        }
                    }
                }
                db_exec($conn, 'UPDATE tournaments SET current_round=? WHERE id=?', 'ii', [$next, $tid]);
                $success = "Round $next generated successfully! Next round matches are live.";
            }
            }
        }
    }
    if ($tid) $manageId = $tid;
}

$categories = db_all($conn, 'SELECT id, name FROM categories ORDER BY name');
$subjectsList = db_all($conn, 'SELECT id, name, code, department_id, semester_id FROM subjects ORDER BY name');
$semestersList = db_all($conn, 'SELECT id, name, number FROM semesters ORDER BY number');
$quizzes = qc_get_tournament_quiz_options($conn);
$list = db_all($conn, "
    SELECT t.*, c.name AS category_name, w.name AS winner_name, cr.name AS creator_name, cr.role AS creator_role,
           sb.name AS subject_name, sem.name AS semester_name,
           dq.title AS default_quiz_title, dq.timer_minutes AS default_quiz_timer,
           (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = t.default_quiz_id) AS default_quiz_qcount,
           (SELECT COUNT(*) FROM tournament_participants tp WHERE tp.tournament_id=t.id) AS participant_count
    FROM tournaments t
    LEFT JOIN categories c ON c.id = t.category_id
    LEFT JOIN users w ON w.id = t.winner_user_id
    LEFT JOIN users cr ON cr.id = t.created_by
    LEFT JOIN subjects sb ON sb.id = t.subject_id
    LEFT JOIN semesters sem ON sem.id = t.semester_id
    LEFT JOIN quizzes dq ON dq.id = t.default_quiz_id
    ORDER BY t.created_at DESC
");

// Stats for KPI
$stats = [
    'total' => count($list),
    'open' => count(array_filter($list, fn($t) => $t['status'] === 'registration_open')),
    'in_progress' => count(array_filter($list, fn($t) => $t['status'] === 'in_progress')),
    'completed' => count(array_filter($list, fn($t) => $t['status'] === 'completed')),
];

$manage = $manageId ? db_one($conn, '
    SELECT t.*, c.name AS category_name, cr.name AS creator_name, sb.name AS subject_name, sem.name AS semester_name,
           dq.title AS default_quiz_title, dq.timer_minutes AS default_quiz_timer, dq.difficulty AS default_quiz_diff,
           (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = t.default_quiz_id) AS default_quiz_qcount
    FROM tournaments t
    LEFT JOIN categories c ON c.id = t.category_id
    LEFT JOIN users cr ON cr.id = t.created_by
    LEFT JOIN subjects sb ON sb.id = t.subject_id
    LEFT JOIN semesters sem ON sem.id = t.semester_id
    LEFT JOIN quizzes dq ON dq.id = t.default_quiz_id
    WHERE t.id=?', 'i', [$manageId]) : null;

$matchingQuizzes = [];
$otherQuizzes = [];
if ($manage) {
    $mCat = (int)($manage['category_id'] ?? 0);
    $mSub = (int)($manage['subject_id'] ?? 0);
    foreach ($quizzes as $qz) {
        $isMatch = false;
        if ($mSub > 0 && (int)$qz['subject_id'] === $mSub) $isMatch = true;
        elseif ($mCat > 0 && (int)$qz['category_id'] === $mCat) $isMatch = true;
        elseif ($mSub === 0 && $mCat === 0) $isMatch = true;
        if ($isMatch) $matchingQuizzes[] = $qz;
        else $otherQuizzes[] = $qz;
    }
}
$participants = [];
$matchesByRound = [];
$tournamentCerts = [];
$matchAttemptStats = [];
if ($manage) {
    $participants = db_all($conn, "
        SELECT u.id, u.name, u.email, COALESCE(p.avatar, 'default.png') AS avatar, u.class FROM tournament_participants tp
        JOIN users u ON u.id = tp.user_id 
        LEFT JOIN user_profiles p ON p.user_id = u.id
        WHERE tp.tournament_id=? ORDER BY tp.id
    ", 'i', [$manageId]);
    $ms = db_all($conn, "
        SELECT tm.*, 
               u1.name AS p1_name, COALESCE(p1.avatar, 'default.png') AS p1_avatar,
               COALESCE(u2.name, 'BYE (Auto Advance)') AS p2_name, COALESCE(p2.avatar, 'default.png') AS p2_avatar,
               q.title AS quiz_title
        FROM tournament_matches tm
        JOIN users u1 ON u1.id=tm.player1_id 
        LEFT JOIN user_profiles p1 ON p1.user_id=u1.id
        LEFT JOIN users u2 ON u2.id=tm.player2_id
        LEFT JOIN user_profiles p2 ON p2.user_id=u2.id
        JOIN quizzes q ON q.id=tm.match_quiz_id
        WHERE tm.tournament_id=? ORDER BY tm.round_number, tm.id
    ", 'i', [$manageId]);
    foreach ($ms as $m) {
        $matchesByRound[$m['round_number']][] = $m;
    }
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
        $matchAttemptStats[(int)$ta['match_id']][(int)$ta['user_id']] = $ta;
    }
    $tournamentCerts = db_all($conn, 'SELECT c.*, u.name AS user_name, u.email AS user_email FROM certificates c JOIN users u ON u.id = c.user_id WHERE c.ref_id = ? AND c.type IN ("tournament_champion","tournament_participant") ORDER BY (c.type = "tournament_champion") DESC, u.name ASC', 'i', [$manageId]);
}

$page_title = 'Tournaments Studio';
$pageTitle = 'Tournaments';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">
            <!-- Hero Header -->
            <section class="qc-qstudio-hero mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <div class="qc-qstudio-breadcrumb">
                            <a href="<?= e(base_url('superadmin/index.php')) ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
                            <i class="bi bi-chevron-right opacity-50"></i>
                            <span>Arena</span>
                            <i class="bi bi-chevron-right opacity-50"></i>
                            <span>Tournaments</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h1 class="qc-qstudio-title mb-0"><i class="bi bi-trophy-fill text-warning me-2"></i>Knockout Tournaments</h1>
                            <span class="qc-qstudio-chip is-teal"><i class="bi bi-lightning-charge"></i> Live Bracket Studio</span>
                        </div>
                        <p class="text-muted small mb-0">Launch knockout championships, monitor match scores &amp; accuracy, crown winners, and auto-issue certificates.</p>
                    </div>
                    <div class="qc-qstudio-actions">
                        <button type="button" class="btn qc-btn px-4" data-bs-toggle="modal" data-bs-target="#createTournamentModal">
                            <i class="bi bi-plus-circle-fill me-1"></i> Create Tournament
                        </button>
                        <a href="<?= e(base_url('superadmin/certificates.php')) ?>" class="btn qc-btn-ghost">
                            <i class="bi bi-award me-1"></i> Certificates
                        </a>
                    </div>
                </div>

                <!-- KPI Strip -->
                <div class="qc-qstudio-kpi-grid">
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-indigo"><i class="bi bi-trophy"></i></div>
                        <div>
                            <div class="qc-qstudio-kpi-val"><?= $stats['total'] ?></div>
                            <div class="qc-qstudio-kpi-label">Total Events</div>
                        </div>
                    </div>
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-amber"><i class="bi bi-person-plus"></i></div>
                        <div>
                            <div class="qc-qstudio-kpi-val"><?= $stats['open'] ?></div>
                            <div class="qc-qstudio-kpi-label">Open Reg.</div>
                        </div>
                    </div>
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-emerald"><i class="bi bi-lightning-charge-fill"></i></div>
                        <div>
                            <div class="qc-qstudio-kpi-val"><?= $stats['in_progress'] ?></div>
                            <div class="qc-qstudio-kpi-label">In Progress</div>
                        </div>
                    </div>
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-teal"><i class="bi bi-award-fill"></i></div>
                        <div>
                            <div class="qc-qstudio-kpi-val"><?= $stats['completed'] ?></div>
                            <div class="qc-qstudio-kpi-label">Completed</div>
                        </div>
                    </div>
                </div>
            </section>

            <?php if ($success): ?>
                <div class="alert alert-success border-0 shadow-sm mb-4 rounded-3"><i class="bi bi-check-circle-fill me-2"></i><?= e($success) ?></div>
            <?php endif; ?>
            <?php foreach ($errors as $err): ?>
                <div class="alert alert-danger border-0 shadow-sm mb-3 rounded-3"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($err) ?></div>
            <?php endforeach; ?>

            <div class="row g-4">
                <!-- Left Column: Filterable Tournaments List -->
                <div class="col-lg-4">
                    <div class="qc-qstudio-card p-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0"><i class="bi bi-collection text-amber me-2"></i>All Tournaments</h6>
                            <span class="qc-qstudio-chip is-teal"><?= count($list) ?></span>
                        </div>

                        <div class="position-relative mb-2">
                            <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted small"></i>
                            <input type="search" id="tournSearchInput" class="form-control form-control-sm ps-5" placeholder="Filter tournaments..." style="min-height:38px;">
                        </div>

                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <button type="button" class="btn btn-sm qc-btn py-1 px-2 tourn-filter-btn" data-status="all" style="font-size:0.75rem;">All</button>
                            <button type="button" class="btn btn-sm qc-btn-ghost py-1 px-2 tourn-filter-btn" data-status="registration_open" style="font-size:0.75rem;">Open</button>
                            <button type="button" class="btn btn-sm qc-btn-ghost py-1 px-2 tourn-filter-btn" data-status="in_progress" style="font-size:0.75rem;">Live</button>
                            <button type="button" class="btn btn-sm qc-btn-ghost py-1 px-2 tourn-filter-btn" data-status="completed" style="font-size:0.75rem;">Done</button>
                        </div>

                        <div class="d-flex flex-column gap-2" style="max-height: 620px; overflow-y: auto;" id="tournListWrap">
                            <?php if (!$list): ?>
                                <div class="p-4 text-center text-muted small">
                                    <i class="bi bi-trophy fs-2 d-block mb-2 opacity-50"></i>
                                    No tournaments yet.<br>Click <strong>Create Tournament</strong> to launch one!
                                </div>
                            <?php else: foreach ($list as $tItem):
                                $isSelected = ($manageId === (int)$tItem['id']);
                                $pCount = (int)$tItem['participant_count'];
                                $pMax = max(1, (int)$tItem['max_participants']);
                                $pct = min(100, round(($pCount / $pMax) * 100));
                                $stChip = $tItem['status'] === 'registration_open' ? 'is-warning' : ($tItem['status'] === 'in_progress' ? 'is-success' : 'is-indigo');
                                $stLabel = $tItem['status'] === 'registration_open' ? 'Open' : ($tItem['status'] === 'in_progress' ? 'Live' : 'Completed');
                            ?>
                                <a href="?id=<?= (int)$tItem['id'] ?>"
                                   class="qc-qstudio-bcard text-decoration-none p-3 tourn-item <?= $isSelected ? 'is-selected' : '' ?>"
                                   data-status="<?= e($tItem['status']) ?>"
                                   data-title="<?= e(strtolower($tItem['title'] . ' ' . ($tItem['category_name'] ?? '') . ' ' . ($tItem['subject_name'] ?? ''))) ?>">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <strong class="text-truncate" style="color: var(--qc-text-heading);"><?= e($tItem['title']) ?></strong>
                                        <span class="qc-qstudio-chip <?= $stChip ?> flex-shrink-0"><?= $stLabel ?></span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        <span class="qc-qstudio-chip"><?= e($tItem['category_name'] ?? 'General') ?></span>
                                        <?php if (!empty($tItem['subject_name'])): ?>
                                            <span class="qc-qstudio-chip is-indigo"><?= e($tItem['subject_name']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($tItem['semester_name'])): ?>
                                            <span class="qc-qstudio-chip is-teal"><?= e($tItem['semester_name']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($tItem['default_quiz_title'])): ?>
                                        <div class="small text-muted text-truncate mb-2" style="font-size:0.74rem;">
                                            <i class="bi bi-journal-check me-1 text-primary"></i><?= e($tItem['default_quiz_title']) ?> (<?= (int)($tItem['default_quiz_qcount'] ?? 0) ?> Qs)
                                        </div>
                                    <?php endif; ?>
                                    <div class="d-flex justify-content-between align-items-center small text-muted mb-1">
                                        <span><i class="bi bi-people me-1"></i><?= $pCount ?> / <?= $pMax ?> players</span>
                                        <span><?= $pct ?>%</span>
                                    </div>
                                    <div class="progress" style="height: 5px; border-radius: 999px;">
                                        <div class="progress-bar <?= $tItem['status'] === 'completed' ? 'bg-success' : 'bg-warning' ?>" style="width: <?= $pct ?>%"></div>
                                    </div>
                                    <?php if (!empty($tItem['winner_name'])): ?>
                                        <div class="small text-amber mt-2 fw-semibold text-truncate">
                                            <i class="bi bi-trophy-fill me-1"></i>Champion: <?= e($tItem['winner_name']) ?>
                                        </div>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Tournament Management Workspace -->
                <div class="col-lg-8 d-flex flex-column gap-4">
                    <?php if (!$manage): ?>
                        <div class="qc-qstudio-card text-center py-5">
                            <div class="qc-lock-emblem mb-3" style="background:var(--qc-primary-soft); border-color:var(--qc-primary); color:var(--qc-primary);">
                                <i class="bi bi-trophy-fill"></i>
                            </div>
                            <h4 class="fw-bold mb-2">Select a Tournament to Manage</h4>
                            <p class="text-muted small mb-4 mx-auto" style="max-width:420px;">Pick a championship from the list on the left to inspect brackets, manage participants, override ties, or view issued certificates.</p>
                            <button type="button" class="btn qc-btn px-4" data-bs-toggle="modal" data-bs-target="#createTournamentModal">
                                <i class="bi bi-plus-circle-fill me-1"></i> Create New Tournament
                            </button>
                        </div>
                    <?php else:
                        $mChip = $manage['status'] === 'registration_open' ? 'is-warning' : ($manage['status'] === 'in_progress' ? 'is-success' : 'is-indigo');
                        $mLabel = ucfirst(str_replace('_', ' ', (string)$manage['status']));
                    ?>
                        <!-- Selected Tournament Header Card -->
                        <div class="qc-qstudio-card">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                                <div class="min-w-0">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                        <h3 class="fw-bold mb-0"><?= e($manage['title']) ?></h3>
                                        <span class="qc-qstudio-chip <?= $mChip ?>"><?= e($mLabel) ?></span>
                                    </div>
                                    <div class="qc-qstudio-meta">
                                        <span class="qc-qstudio-meta-item"><i class="bi bi-diagram-3"></i> Round <strong><?= (int)$manage['current_round'] ?></strong></span>
                                        <span class="qc-qstudio-meta-item"><i class="bi bi-people"></i> <strong><?= count($participants) ?></strong> / <?= (int)$manage['max_participants'] ?> players</span>
                                        <span class="qc-qstudio-meta-item"><i class="bi bi-tag"></i> <?= e($manage['category_name'] ?: 'Any Category') ?></span>
                                        <?php if (!empty($manage['subject_name'])): ?>
                                            <span class="qc-qstudio-meta-item"><i class="bi bi-book"></i> <?= e($manage['subject_name']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($manage['semester_name'])): ?>
                                            <span class="qc-qstudio-meta-item"><i class="bi bi-calendar3"></i> <?= e($manage['semester_name']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($manage['creator_name'])): ?>
                                            <span class="qc-qstudio-meta-item"><i class="bi bi-person-badge"></i> By <?= e($manage['creator_name']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($manage['default_quiz_title'])): ?>
                                        <div class="mt-2 small d-inline-flex flex-wrap align-items-center gap-2 px-3 py-1 rounded-pill" style="background:var(--qc-primary-soft); color:var(--qc-primary); font-weight:600;">
                                            <i class="bi bi-journal-check"></i>
                                            <span>Configured Quiz: <?= e($manage['default_quiz_title']) ?></span>
                                            <span class="opacity-75">&middot; <?= (int)($manage['default_quiz_qcount'] ?? 0) ?> Qs &middot; <?= (int)($manage['default_quiz_timer'] ?? 0) ?>m &middot; <?= e($manage['default_quiz_diff'] ?? '') ?></span>
                                        </div>
                                    <?php elseif ($manage['status'] === 'registration_open'): ?>
                                        <div class="mt-2 small text-danger fw-semibold"><i class="bi bi-exclamation-circle me-1"></i>No quiz locked yet — click Edit Settings or pick a quiz below before launching.</div>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex gap-2">
                                    <?php if ($manage['status'] === 'registration_open'): ?>
                                        <button type="button" class="btn qc-btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#editTournamentModal">
                                            <i class="bi bi-sliders me-1"></i> Edit Settings
                                        </button>
                                    <?php endif; ?>
                                    <form method="post" class="m-0" onsubmit="return confirm('Delete this tournament and all its matches permanently?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Delete</button>
                                    </form>
                                </div>
                            </div>

                            <!-- Action Panel by Status -->
                            <?php if ($manage['status'] === 'registration_open'): ?>
                                <div class="qc-qstudio-toggle-box" style="border-color: rgba(245, 158, 11, 0.45); background: rgba(245, 158, 11, 0.08);">
                                    <h6 class="text-warning fw-bold mb-1"><i class="bi bi-play-circle-fill me-1"></i> Launch Tournament (Round 1)</h6>
                                    <p class="small text-muted mb-3">Choose a quiz for Round 1 and generate the opening knockout match pairings. Requires at least 2 participants.</p>
                                    <form method="post" class="row g-2 align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="round1">
                                        <input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>">
                                        <div class="col-md-8">
                                            <select name="quiz_id" class="form-select" required>
                                                <option value="0">-- Select Match Quiz for Round 1 --</option>
                                                <?php if ($matchingQuizzes): ?>
                                                    <optgroup label="Matching Category / Subject Quizzes (<?= count($matchingQuizzes) ?>)">
                                                        <?php foreach ($matchingQuizzes as $qz):
                                                            $qc = (int)$qz['q_count'];
                                                            $meta = implode(' · ', array_filter([$qz['category_name'] ?? '', $qz['subject_name'] ?? '', $qc . ' Qs', (int)$qz['timer_minutes'] . 'm']));
                                                        ?>
                                                            <option value="<?= (int)$qz['id'] ?>" <?= (int)($manage['default_quiz_id'] ?? 0) === (int)$qz['id'] ? 'selected' : '' ?> <?= $qc === 0 ? 'disabled' : '' ?>><?= e($qz['title']) ?> [<?= e($meta) ?>]</option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                <?php endif; ?>
                                                <?php if ($otherQuizzes): ?>
                                                    <optgroup label="Other Active Quizzes (<?= count($otherQuizzes) ?>)">
                                                        <?php foreach ($otherQuizzes as $qz):
                                                            $qc = (int)$qz['q_count'];
                                                            $meta = implode(' · ', array_filter([$qz['category_name'] ?? '', $qz['subject_name'] ?? '', $qc . ' Qs', (int)$qz['timer_minutes'] . 'm']));
                                                        ?>
                                                            <option value="<?= (int)$qz['id'] ?>" <?= (int)($manage['default_quiz_id'] ?? 0) === (int)$qz['id'] ? 'selected' : '' ?> <?= $qc === 0 ? 'disabled' : '' ?>><?= e($qz['title']) ?> [<?= e($meta) ?>]</option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                <?php endif; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="submit" class="btn qc-btn w-100" <?= count($participants) < 2 ? 'disabled' : '' ?>>
                                                <i class="bi bi-lightning-charge me-1"></i> Generate Round 1
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            <?php elseif ($manage['status'] === 'in_progress'): ?>
                                <div class="qc-qstudio-toggle-box" style="border-color: rgba(16, 185, 129, 0.45); background: rgba(16, 185, 129, 0.08);">
                                    <h6 class="text-success fw-bold mb-1"><i class="bi bi-arrow-right-circle-fill me-1"></i> Advance Round / Crown Champion</h6>
                                    <p class="small text-muted mb-3">Once all Round <?= (int)$manage['current_round'] ?> matches have winners, advance using the selected quiz below or crown the champion.</p>
                                    <form method="post" class="row g-2 align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="next">
                                        <input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>">
                                        <div class="col-md-8">
                                            <select name="quiz_id" class="form-select">
                                                <option value="0">-- Use Configured Quiz (<?= e($manage['default_quiz_title'] ?: 'Auto Match Scope') ?>) --</option>
                                                <?php if ($matchingQuizzes): ?>
                                                    <optgroup label="Matching Category / Subject Quizzes (<?= count($matchingQuizzes) ?>)">
                                                        <?php foreach ($matchingQuizzes as $qz):
                                                            $qc = (int)$qz['q_count'];
                                                            $meta = implode(' · ', array_filter([$qz['category_name'] ?? '', $qz['subject_name'] ?? '', $qc . ' Qs', (int)$qz['timer_minutes'] . 'm']));
                                                        ?>
                                                            <option value="<?= (int)$qz['id'] ?>" <?= (int)($manage['default_quiz_id'] ?? 0) === (int)$qz['id'] ? 'selected' : '' ?> <?= $qc === 0 ? 'disabled' : '' ?>><?= e($qz['title']) ?> [<?= e($meta) ?>]</option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                <?php endif; ?>
                                                <?php if ($otherQuizzes): ?>
                                                    <optgroup label="Other Active Quizzes (<?= count($otherQuizzes) ?>)">
                                                        <?php foreach ($otherQuizzes as $qz):
                                                            $qc = (int)$qz['q_count'];
                                                            $meta = implode(' · ', array_filter([$qz['category_name'] ?? '', $qz['subject_name'] ?? '', $qc . ' Qs', (int)$qz['timer_minutes'] . 'm']));
                                                        ?>
                                                            <option value="<?= (int)$qz['id'] ?>" <?= (int)($manage['default_quiz_id'] ?? 0) === (int)$qz['id'] ? 'selected' : '' ?> <?= $qc === 0 ? 'disabled' : '' ?>><?= e($qz['title']) ?> [<?= e($meta) ?>]</option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                <?php endif; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="submit" class="btn btn-success w-100 fw-semibold">
                                                <i class="bi bi-trophy me-1"></i> Advance / Complete
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="qc-qstudio-toggle-box d-flex align-items-center gap-3" style="border-color: rgba(99, 102, 241, 0.4); background: rgba(99, 102, 241, 0.08);">
                                    <div class="qc-qstudio-kpi-icon is-indigo"><i class="bi bi-award-fill"></i></div>
                                    <div class="small">
                                        <div class="fw-bold">Tournament Completed</div>
                                        <span class="text-muted">Champion &amp; Participant certificates have been issued and emailed automatically.</span>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Matches & Bracket Cards -->
                        <?php if ($matchesByRound): ?>
                            <div class="qc-qstudio-card">
                                <div class="qc-qstudio-card-head">
                                    <h5 class="qc-qstudio-card-title">
                                        <span class="qc-qstudio-card-icon is-amber"><i class="bi bi-diagram-3"></i></span>
                                        Knockout Matches by Round
                                    </h5>
                                    <span class="qc-qstudio-chip is-teal"><?= count($matchesByRound) ?> Round<?= count($matchesByRound) === 1 ? '' : 's' ?></span>
                                </div>

                                <?php foreach ($matchesByRound as $rNum => $mList): ?>
                                    <div class="mb-4">
                                        <div class="d-flex align-items-center gap-2 mb-3">
                                            <span class="qc-qstudio-qnum">Round <?= (int)$rNum ?></span>
                                            <span class="small text-muted"><?= count($mList) ?> match<?= count($mList) === 1 ? '' : 'es' ?></span>
                                        </div>

                                        <div class="row g-3">
                                            <?php foreach ($mList as $mItem):
                                                $st1 = $matchAttemptStats[(int)$mItem['id']][(int)$mItem['player1_id']] ?? null;
                                                $st2 = !empty($mItem['player2_id']) ? ($matchAttemptStats[(int)$mItem['id']][(int)$mItem['player2_id']] ?? null) : null;
                                                $p1Won = $mItem['winner_id'] && (int)$mItem['winner_id'] === (int)$mItem['player1_id'];
                                                $p2Won = $mItem['winner_id'] && (int)$mItem['winner_id'] === (int)$mItem['player2_id'];
                                            ?>
                                                <div class="col-md-6">
                                                    <div class="qc-qstudio-qcard h-100 d-flex flex-column justify-content-between gap-3">
                                                        <div>
                                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                                                <span class="qc-qstudio-chip text-truncate" style="max-width:65%;"><i class="bi bi-journal-text"></i> <?= e($mItem['quiz_title']) ?></span>
                                                                <?php if ($mItem['winner_id']): ?>
                                                                    <span class="qc-qstudio-chip is-success"><i class="bi bi-check-circle-fill"></i> Done</span>
                                                                <?php else: ?>
                                                                    <span class="qc-qstudio-chip is-warning"><i class="bi bi-hourglass-split"></i> Pending</span>
                                                                <?php endif; ?>
                                                            </div>

                                                            <!-- Player 1 -->
                                                            <div class="qc-qstudio-opt mb-2 <?= $p1Won ? 'is-correct' : '' ?>">
                                                                <img src="<?= e(avatar_url($mItem['p1_avatar'], $mItem['p1_name'])) ?>" class="rounded-circle flex-shrink-0" width="26" height="26" alt="">
                                                                <div class="flex-grow-1 min-w-0">
                                                                    <div class="text-truncate small fw-semibold"><?= e($mItem['p1_name']) ?><?php if ($p1Won): ?> <i class="bi bi-trophy-fill text-warning ms-1"></i><?php endif; ?></div>
                                                                    <?php if ($st1): ?>
                                                                        <div class="text-muted" style="font-size:0.7rem;">
                                                                            <span class="text-success"><?= (int)$st1['correct_count'] ?>&#10003;</span> / <span class="text-danger"><?= (int)$st1['wrong_count'] ?>&#10007;</span> &middot; <?= (int)$st1['time_seconds'] ?>s
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <span class="fw-bold"><?= $mItem['p1_score'] !== null ? e($mItem['p1_score']) : '—' ?></span>
                                                            </div>

                                                            <!-- Player 2 -->
                                                            <div class="qc-qstudio-opt <?= $p2Won ? 'is-correct' : '' ?>">
                                                                <?php if (!empty($mItem['player2_id'])): ?>
                                                                    <img src="<?= e(avatar_url($mItem['p2_avatar'], $mItem['p2_name'])) ?>" class="rounded-circle flex-shrink-0" width="26" height="26" alt="">
                                                                <?php else: ?>
                                                                    <span class="qc-qstudio-opt-key">BYE</span>
                                                                <?php endif; ?>
                                                                <div class="flex-grow-1 min-w-0">
                                                                    <div class="text-truncate small fw-semibold"><?= e($mItem['p2_name']) ?><?php if ($p2Won): ?> <i class="bi bi-trophy-fill text-warning ms-1"></i><?php endif; ?></div>
                                                                    <?php if ($st2): ?>
                                                                        <div class="text-muted" style="font-size:0.7rem;">
                                                                            <span class="text-success"><?= (int)$st2['correct_count'] ?>&#10003;</span> / <span class="text-danger"><?= (int)$st2['wrong_count'] ?>&#10007;</span> &middot; <?= (int)$st2['time_seconds'] ?>s
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <span class="fw-bold"><?= $mItem['p2_score'] !== null ? e($mItem['p2_score']) : '—' ?></span>
                                                            </div>
                                                        </div>

                                                        <?php if (!$mItem['winner_id'] && !empty($mItem['player2_id'])): ?>
                                                            <div class="d-flex justify-content-end">
                                                                <div class="dropdown">
                                                                    <button class="btn btn-sm qc-btn-ghost dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                                        <i class="bi bi-award me-1"></i> Set Winner
                                                                    </button>
                                                                    <ul class="dropdown-menu dropdown-menu-end shadow">
                                                                        <li>
                                                                            <form method="post" class="m-0">
                                                                                <?= csrf_field() ?>
                                                                                <input type="hidden" name="action" value="set_match_winner">
                                                                                <input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>">
                                                                                <input type="hidden" name="match_id" value="<?= (int)$mItem['id'] ?>">
                                                                                <input type="hidden" name="winner_id" value="<?= (int)$mItem['player1_id'] ?>">
                                                                                <button type="submit" class="dropdown-item small"><i class="bi bi-trophy text-warning me-1"></i><?= e($mItem['p1_name']) ?> wins</button>
                                                                            </form>
                                                                        </li>
                                                                        <li>
                                                                            <form method="post" class="m-0">
                                                                                <?= csrf_field() ?>
                                                                                <input type="hidden" name="action" value="set_match_winner">
                                                                                <input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>">
                                                                                <input type="hidden" name="match_id" value="<?= (int)$mItem['id'] ?>">
                                                                                <input type="hidden" name="winner_id" value="<?= (int)$mItem['player2_id'] ?>">
                                                                                <button type="submit" class="dropdown-item small"><i class="bi bi-trophy text-warning me-1"></i><?= e($mItem['p2_name']) ?> wins</button>
                                                                            </form>
                                                                        </li>
                                                                    </ul>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Issued Certificates -->
                        <?php if (!empty($tournamentCerts)): ?>
                            <div class="qc-qstudio-card">
                                <div class="qc-qstudio-card-head">
                                    <h5 class="qc-qstudio-card-title">
                                        <span class="qc-qstudio-card-icon"><i class="bi bi-award"></i></span>
                                        Issued Tournament Certificates
                                    </h5>
                                    <span class="qc-qstudio-chip is-success"><?= count($tournamentCerts) ?></span>
                                </div>
                                <div class="table-responsive">
                                    <table class="qc-table align-middle mb-0">
                                        <thead><tr><th>Student</th><th>Type</th><th>Code</th><th class="text-end">Action</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($tournamentCerts as $tc): ?>
                                                <tr>
                                                    <td><strong><?= e($tc['user_name']) ?></strong><div class="small text-muted"><?= e($tc['user_email']) ?></div></td>
                                                    <td><span class="qc-qstudio-chip <?= $tc['type'] === 'tournament_champion' ? 'is-warning' : 'is-indigo' ?>"><?= $tc['type'] === 'tournament_champion' ? 'Champion (Victory)' : 'Participant' ?></span></td>
                                                    <td><code class="small"><?= e($tc['certificate_code']) ?></code></td>
                                                    <td class="text-end">
                                                        <a href="<?= e(base_url('certificate.php?id=' . (int)$tc['id'])) ?>" target="_blank" class="btn btn-sm qc-btn-ghost"><i class="bi bi-printer me-1"></i>View / Print</a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Registered Participants -->
                        <div class="qc-qstudio-card">
                            <div class="qc-qstudio-card-head">
                                <h5 class="qc-qstudio-card-title">
                                    <span class="qc-qstudio-card-icon is-indigo"><i class="bi bi-people"></i></span>
                                    Registered Participants
                                </h5>
                                <span class="qc-qstudio-chip is-teal"><?= count($participants) ?> / <?= (int)$manage['max_participants'] ?></span>
                            </div>
                            <?php if (!$participants): ?>
                                <div class="text-center py-4 text-muted small">
                                    <i class="bi bi-person-plus fs-2 d-block mb-2 opacity-50"></i>
                                    No participants registered yet. Share this tournament so students can join!
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="qc-table align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>Email</th>
                                                <th>Class</th>
                                                <?php if ($manage['status'] === 'registration_open'): ?>
                                                    <th class="text-end">Action</th>
                                                <?php endif; ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($participants as $p): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <img src="<?= e(avatar_url($p['avatar'], $p['name'])) ?>" class="rounded-circle" width="30" height="30" alt="">
                                                            <span class="fw-semibold small"><?= e($p['name']) ?></span>
                                                        </div>
                                                    </td>
                                                    <td><small class="text-muted"><?= e($p['email']) ?></small></td>
                                                    <td><span class="qc-qstudio-chip"><?= e($p['class'] ?: 'Student') ?></span></td>
                                                    <?php if ($manage['status'] === 'registration_open'): ?>
                                                        <td class="text-end">
                                                            <form method="post" class="d-inline" onsubmit="return confirm('Remove student from tournament?');">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="action" value="remove_participant">
                                                                <input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>">
                                                                <input type="hidden" name="user_id" value="<?= (int)$p['id'] ?>">
                                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Remove"><i class="bi bi-x-lg"></i></button>
                                                            </form>
                                                        </td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Create Tournament Modal -->
<div class="modal fade" id="createTournamentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="post" class="modal-content" data-tourn-form="create">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-trophy-fill text-warning me-2"></i>Create New Tournament</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="newTournTitle">Tournament Title <span class="text-danger">*</span></label>
                        <input id="newTournTitle" type="text" name="title" class="form-control" placeholder="e.g. Spring Blitz Championship" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="newTournCat">Category</label>
                        <select id="newTournCat" name="category_id" class="form-select tourn-cat-select">
                            <option value="0">Any Category (General)</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="newTournSub">Subject (Optional)</label>
                        <select id="newTournSub" name="subject_id" class="form-select tourn-sub-select">
                            <option value="0">All Subjects / Open</option>
                            <?php foreach ($subjectsList as $sb): ?>
                                <option value="<?= (int)$sb['id'] ?>" data-sem="<?= (int)($sb['semester_id'] ?? 0) ?>"><?= e($sb['name']) ?><?= !empty($sb['code']) ? ' (' . e($sb['code']) . ')' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="newTournSem">Semester (Optional)</label>
                        <select id="newTournSem" name="semester_id" class="form-select tourn-sem-select">
                            <option value="0">All Semesters</option>
                            <?php foreach ($semestersList as $sm): ?>
                                <option value="<?= (int)$sm['id'] ?>"><?= e($sm['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label mb-0" for="newTournQuiz">Match Quiz (Locked for Round 1 &amp; Auto-Start)</label>
                            <label class="small text-muted d-flex align-items-center gap-1" style="cursor:pointer;">
                                <input type="checkbox" class="form-check-input m-0 tourn-filter-only" checked>
                                Only matching category/subject
                            </label>
                        </div>
                        <select id="newTournQuiz" name="default_quiz_id" class="form-select tourn-quiz-select">
                            <option value="0">-- Pick Specific Quiz (Recommended) --</option>
                            <?php foreach ($quizzes as $qz):
                                $qc = (int)$qz['q_count'];
                                $meta = implode(' · ', array_filter([$qz['category_name'] ?? 'Uncategorized', $qz['subject_name'] ?? '', $qc . ' Qs', (int)$qz['timer_minutes'] . 'm', $qz['difficulty'] ?? '']));
                            ?>
                                <option value="<?= (int)$qz['id'] ?>"
                                        data-cat="<?= (int)($qz['category_id'] ?? 0) ?>"
                                        data-sub="<?= (int)($qz['subject_id'] ?? 0) ?>"
                                        data-sem="<?= (int)($qz['semester_id'] ?? 0) ?>"
                                        data-qcnt="<?= $qc ?>"
                                        data-timer="<?= (int)$qz['timer_minutes'] ?>"
                                        <?= $qc === 0 ? 'disabled' : '' ?>>
                                    <?= e($qz['title']) ?> [<?= e($meta) ?>]
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text tourn-quiz-preview">Select a quiz to guarantee Round 1 uses those exact questions (no random fallback).</div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="newTournMax">Max Players</label>
                        <input id="newTournMax" type="number" name="max_participants" class="form-control" value="8" min="2" step="2">
                        <div class="form-text">Recommended: 2, 4, 8, 16</div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="newTournStart">Start Date</label>
                        <input id="newTournStart" type="datetime-local" name="start_date" class="form-control">
                    </div>
                    <div class="col-12">
                        <div class="qc-qstudio-toggle-box">
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" name="auto_start" id="admAutoStart" value="1" checked>
                                <label class="form-check-label small fw-semibold" for="admAutoStart">Auto-start Round 1 matches as soon as slots fill</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn qc-btn px-4"><i class="bi bi-plus-lg me-1"></i> Create Tournament</button>
            </div>
        </form>
    </div>
</div>

<?php if ($manage && $manage['status'] === 'registration_open'): ?>
<!-- Edit Tournament Settings Modal -->
<div class="modal fade" id="editTournamentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="post" class="modal-content" data-tourn-form="edit">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_settings">
            <input type="hidden" name="tournament_id" value="<?= (int)$manage['id'] ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-sliders text-primary me-2"></i>Edit Tournament Settings</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Tournament Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" value="<?= e($manage['title']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select tourn-cat-select">
                            <option value="0">Any Category (General)</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= (int)($manage['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Subject (Optional)</label>
                        <select name="subject_id" class="form-select tourn-sub-select">
                            <option value="0">All Subjects / Open</option>
                            <?php foreach ($subjectsList as $sb): ?>
                                <option value="<?= (int)$sb['id'] ?>" data-sem="<?= (int)($sb['semester_id'] ?? 0) ?>" <?= (int)($manage['subject_id'] ?? 0) === (int)$sb['id'] ? 'selected' : '' ?>><?= e($sb['name']) ?><?= !empty($sb['code']) ? ' (' . e($sb['code']) . ')' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Semester (Optional)</label>
                        <select name="semester_id" class="form-select tourn-sem-select">
                            <option value="0">All Semesters</option>
                            <?php foreach ($semestersList as $sm): ?>
                                <option value="<?= (int)$sm['id'] ?>" <?= (int)($manage['semester_id'] ?? 0) === (int)$sm['id'] ? 'selected' : '' ?>><?= e($sm['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label mb-0">Locked Match Quiz</label>
                            <label class="small text-muted d-flex align-items-center gap-1" style="cursor:pointer;">
                                <input type="checkbox" class="form-check-input m-0 tourn-filter-only">
                                Only matching category/subject
                            </label>
                        </div>
                        <select name="default_quiz_id" class="form-select tourn-quiz-select">
                            <option value="0">-- Pick Specific Quiz --</option>
                            <?php foreach ($quizzes as $qz):
                                $qc = (int)$qz['q_count'];
                                $meta = implode(' · ', array_filter([$qz['category_name'] ?? 'Uncategorized', $qz['subject_name'] ?? '', $qc . ' Qs', (int)$qz['timer_minutes'] . 'm', $qz['difficulty'] ?? '']));
                            ?>
                                <option value="<?= (int)$qz['id'] ?>"
                                        data-cat="<?= (int)($qz['category_id'] ?? 0) ?>"
                                        data-sub="<?= (int)($qz['subject_id'] ?? 0) ?>"
                                        data-sem="<?= (int)($qz['semester_id'] ?? 0) ?>"
                                        data-qcnt="<?= $qc ?>"
                                        data-timer="<?= (int)$qz['timer_minutes'] ?>"
                                        <?= (int)($manage['default_quiz_id'] ?? 0) === (int)$qz['id'] ? 'selected' : '' ?>
                                        <?= $qc === 0 ? 'disabled' : '' ?>>
                                    <?= e($qz['title']) ?> [<?= e($meta) ?>]
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text tourn-quiz-preview"></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Max Players</label>
                        <input type="number" name="max_participants" class="form-control" value="<?= (int)$manage['max_participants'] ?>" min="<?= max(2, count($participants)) ?>">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Start Date</label>
                        <input type="datetime-local" name="start_date" class="form-control" value="<?= !empty($manage['start_date']) ? date('Y-m-d\TH:i', strtotime($manage['start_date'])) : '' ?>">
                    </div>
                    <div class="col-12">
                        <div class="qc-qstudio-toggle-box">
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" name="auto_start" id="editAutoStart" value="1" <?= !empty($manage['auto_start']) ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold" for="editAutoStart">Auto-start Round 1 matches as soon as slots fill</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn qc-btn px-4"><i class="bi bi-check-lg me-1"></i> Save Settings</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const search = document.getElementById('tournSearchInput');
    const btns = document.querySelectorAll('.tourn-filter-btn');
    let activeStatus = 'all';

    function applyFilter() {
        const q = (search ? search.value : '').trim().toLowerCase();
        document.querySelectorAll('#tournListWrap .tourn-item').forEach(item => {
            const st = item.getAttribute('data-status') || '';
            const txt = item.getAttribute('data-title') || '';
            const matchSt = activeStatus === 'all' || st === activeStatus;
            const matchQ = !q || txt.includes(q);
            item.style.display = (matchSt && matchQ) ? '' : 'none';
        });
    }

    if (search) search.addEventListener('input', applyFilter);
    btns.forEach(btn => {
        btn.addEventListener('click', () => {
            activeStatus = btn.getAttribute('data-status') || 'all';
            btns.forEach(b => {
                const isAct = b === btn;
                b.classList.toggle('qc-btn', isAct);
                b.classList.toggle('qc-btn-ghost', !isAct);
            });
            applyFilter();
        });
    });

    // Smart cascading Category -> Subject -> Quiz filtering for Create & Edit forms
    document.querySelectorAll('form[data-tourn-form]').forEach(form => {
        const catSel = form.querySelector('.tourn-cat-select');
        const subSel = form.querySelector('.tourn-sub-select');
        const semSel = form.querySelector('.tourn-sem-select');
        const quizSel = form.querySelector('.tourn-quiz-select');
        const onlyChk = form.querySelector('.tourn-filter-only');
        const preview = form.querySelector('.tourn-quiz-preview');
        if (!quizSel) return;

        function updateQuizList() {
            const cat = parseInt(catSel?.value || '0', 10);
            const sub = parseInt(subSel?.value || '0', 10);
            const onlyMatch = !!onlyChk?.checked;
            let visibleCount = 0;

            Array.from(quizSel.options).forEach((opt, idx) => {
                if (idx === 0) return;
                const oc = parseInt(opt.dataset.cat || '0', 10);
                const os = parseInt(opt.dataset.sub || '0', 10);
                const matchesCat = (cat === 0) || (oc === cat);
                const matchesSub = (sub === 0) || (os === sub);
                const show = !onlyMatch || (matchesCat && matchesSub);
                opt.hidden = !show;
                opt.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });

            const curOpt = quizSel.options[quizSel.selectedIndex];
            if (quizSel.value !== '0' && curOpt && curOpt.hidden) {
                quizSel.value = '0';
            }
            updatePreview(visibleCount);
        }

        function updatePreview(visibleCount) {
            if (!preview) return;
            const opt = quizSel.options[quizSel.selectedIndex];
            if (quizSel.value === '0' || !opt) {
                if ((parseInt(catSel?.value || '0', 10) > 0 || parseInt(subSel?.value || '0', 10) > 0) && visibleCount === 0) {
                    preview.innerHTML = '<span class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i>No active quiz matches this Category/Subject filter. Uncheck "Only matching" or create a quiz first.</span>';
                } else {
                    preview.textContent = visibleCount + ' matching active quiz(zes) available. Pick one to lock exact questions for Round 1.';
                }
                return;
            }
            const qcnt = parseInt(opt.dataset.qcnt || '0', 10);
            const timer = parseInt(opt.dataset.timer || '0', 10);
            const warn = qcnt < 5 ? ' <span class="text-warning fw-semibold">(Short quiz — consider adding more questions)</span>' : '';
            preview.innerHTML = '<span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Locked:</span> ' + qcnt + ' questions · ' + timer + ' min timer.' + warn;
        }

        catSel?.addEventListener('change', updateQuizList);
        subSel?.addEventListener('change', () => {
            const subOpt = subSel.options[subSel.selectedIndex];
            const sem = parseInt(subOpt?.dataset?.sem || '0', 10);
            if (sem > 0 && semSel && semSel.value === '0') semSel.value = String(sem);
            updateQuizList();
        });
        onlyChk?.addEventListener('change', updateQuizList);
        quizSel.addEventListener('change', () => {
            const opt = quizSel.options[quizSel.selectedIndex];
            if (quizSel.value !== '0' && opt) {
                const oc = parseInt(opt.dataset.cat || '0', 10);
                const os = parseInt(opt.dataset.sub || '0', 10);
                const om = parseInt(opt.dataset.sem || '0', 10);
                if (oc > 0 && catSel && catSel.value === '0') catSel.value = String(oc);
                if (os > 0 && subSel && subSel.value === '0') subSel.value = String(os);
                if (om > 0 && semSel && semSel.value === '0') semSel.value = String(om);
            }
            updateQuizList();
        });

        updateQuizList();
    });
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

