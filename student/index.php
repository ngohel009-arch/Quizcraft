<?php
/**
 * QuizCraft - Student Gamified Hub & Dashboard
 * Showcase Grade Presentation Standard
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/ai.php';
require_login();

$me = current_user();
if (is_admin() || has_role('Teacher') || has_role('Super Admin')) {
    redirect(role_home_url());
}
$uid = (int) $me['id'];
// Get AI usage info for credit widget
$aiUsage = ai_get_usage_info($conn, $uid);
$aiRemaining = $aiUsage['remaining'];

$attempts = (int) db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE user_id = ?', 'i', [$uid]);
$passed = (int) db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE user_id = ? AND status = "PASS"', 'i', [$uid]);
$avg = (float) (db_scalar($conn, 'SELECT COALESCE(AVG(percentage),0) FROM results WHERE user_id = ?', 'i', [$uid]));
$certCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM certificates WHERE user_id = ?', 'i', [$uid]);
$totalScore = (int) ($me['xp'] ?? 0);

$rank = (int) db_scalar($conn, '
    SELECT COUNT(*) + 1 FROM (
        SELECT u.id, p.xp AS s 
        FROM users u 
        JOIN user_profiles p ON p.user_id = u.id 
        WHERE u.role_id = 3
    ) t WHERE t.s > ?', 'i', [$totalScore]);

$history = db_all($conn, '
    SELECT r.*, q.title, q.allow_student_review, q.status AS quiz_status, q.is_scheduled, q.attempt_limit, c.name AS category_name,
           (SELECT cc.id FROM certificates cc WHERE cc.result_id = r.id) AS certificate_id,
           (SELECT COUNT(*) FROM results r2 WHERE r2.user_id = r.user_id AND r2.quiz_id = r.quiz_id) AS user_attempt_count
    FROM results r
    JOIN quizzes q    ON q.id = r.quiz_id
    JOIN categories c ON c.id = q.category_id
    WHERE r.user_id = ? ORDER BY r.attempted_at DESC LIMIT 5', 'i', [$uid]);

$attemptedIds = array_column($history, 'quiz_id');
$suggested = db_all($conn, '
    SELECT q.*, c.name AS category_name,
           (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.id) AS question_count
    FROM quizzes q JOIN categories c ON c.id = q.category_id
    WHERE q.status = "active" AND (q.class = "All" OR q.class = ?) ORDER BY q.id', 's', [$me['class'] ?: 'All']);
$suggested = array_values(array_filter($suggested, function ($q) use ($attemptedIds, $me) {
    return is_student_eligible_for_quiz($me, $q) && !in_array($q['id'], $attemptedIds);
}));

$unattempted_total = count($suggested);

$unreviewedCount = (int) db_scalar($conn, '
    SELECT COUNT(*) FROM results r 
    JOIN quizzes q ON q.id = r.quiz_id 
    WHERE r.user_id = ? AND r.answers_approved = 1 AND r.is_reviewed = 0 AND q.allow_student_review = 1
', 'i', [$uid]);

$unreviewedQuizzes = db_all($conn, '
    SELECT r.id AS result_id, r.quiz_id, r.score, r.percentage, r.status, r.approved_at, q.title, q.pass_percentage
    FROM results r
    JOIN quizzes q ON q.id = r.quiz_id
    WHERE r.user_id = ? AND r.answers_approved = 1 AND r.is_reviewed = 0 AND q.allow_student_review = 1
    ORDER BY r.approved_at DESC
    LIMIT 3
', 'i', [$uid]);

// 1v1 Battles summary for the student
$activeBattlesCount = (int) db_scalar($conn, '
    SELECT COUNT(*) FROM battles 
    WHERE (challenger_id = ? OR opponent_id = ?) 
      AND status IN ("pending", "in_progress")
', 'ii', [$uid, $uid]);

$myTurnBattlesCount = (int) db_scalar($conn, '
    SELECT COUNT(*) FROM battles 
    WHERE ((challenger_id = ? AND challenger_score IS NULL) OR (opponent_id = ? AND opponent_score IS NULL))
      AND status IN ("pending", "in_progress")
', 'ii', [$uid, $uid]);

$recentBattles = db_all($conn, '
    SELECT b.*, q.title AS quiz_title,
           c.name AS challenger_name, o.name AS opponent_name
    FROM battles b
    JOIN quizzes q ON q.id = b.quiz_id
    JOIN users c ON c.id = b.challenger_id
    JOIN users o ON o.id = b.opponent_id
    WHERE (b.challenger_id = ? OR b.opponent_id = ?)
      AND b.status = "completed"
    ORDER BY b.completed_at DESC
    LIMIT 3
', 'ii', [$uid, $uid]);

// Fetch scheduled quizzes for student
$scheduledQuizzes = db_all($conn, '
    SELECT q.*, c.name AS category_name, c.icon AS category_icon,
           (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.id) AS question_count,
           (SELECT r.id FROM results r WHERE r.quiz_id = q.id AND r.user_id = ? LIMIT 1) AS my_result_id
    FROM quizzes q
    JOIN categories c ON c.id = q.category_id
    WHERE q.status = "active" AND q.is_scheduled = 1
    ORDER BY q.schedule_start ASC', 'i', [$uid]);

$myScheduled = [];
foreach ($scheduledQuizzes as $sq) {
    if (is_student_eligible_for_quiz($me, $sq)) {
        $sq['sched_status'] = get_quiz_schedule_status($sq, $uid);
        if ($sq['sched_status'] === 'live' || $sq['sched_status'] === 'upcoming') {
            $myScheduled[] = $sq;
        }
    }
}

// Recommended Next Mission (based on lowest mastery)
$weakest_category = db_one($conn, '
    SELECT c.id, c.name FROM user_mastery um
    JOIN categories c ON c.id = um.category_id
    WHERE um.user_id = ?
    ORDER BY um.mastery_percentage ASC
    LIMIT 1
', 'i', [$uid]);

$next_mission = null;
if ($weakest_category) {
    foreach ($suggested as $candidate) {
        if ((int)$candidate['category_id'] === (int)$weakest_category['id']) { $next_mission = $candidate; $next_mission['q_count'] = $candidate['question_count']; break; }
    }
}

// Level Progress Calculation
[$currentLevel, $nextLevel, $levelProgress, $nextLevelXp] = get_level_progress($me);

// Check for newly approved payment requests to display celebration popup modal
$approvedPaymentPopup = null;
if (table_exists($conn, 'payment_requests')) {
    ensure_payment_requests_schema($conn);
    $approvedPaymentPopup = db_one($conn, "
        SELECT pr.*, COALESCE(p.coins, 0) AS current_coins 
        FROM payment_requests pr
        LEFT JOIN user_profiles p ON p.user_id = pr.user_id
        WHERE pr.user_id = ? 
          AND pr.status = 'approved' 
          AND (pr.popup_seen = 0 OR pr.popup_seen IS NULL)
        ORDER BY pr.reviewed_at DESC, pr.id DESC 
        LIMIT 1
    ", 'i', [$uid]);

    if ($approvedPaymentPopup) {
        db_exec($conn, 'UPDATE payment_requests SET popup_seen = 1 WHERE id = ?', 'i', [(int)$approvedPaymentPopup['id']]);
    }
}

$siteStats = function_exists('track_visit') ? track_visit($conn, $me) : [0, 0, 0, 0, 0];
[$siteTotalSurfs, $siteUniqueSurfs, $siteStudentSurfs] = $siteStats;

$page_title = 'Student Dashboard';
portal_header($page_title, 'student');
?>

<!-- Profile & Gamification Card -->
<div class="qc-card mb-4 p-4 shadow-sm position-relative overflow-hidden border-primary border-opacity-25">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
    
    <div class="d-flex align-items-center gap-4">
      <div class="d-inline-block position-relative">
        <?= render_avatar($me, 84, ['frame' => $me['avatar_frame'] ?? '', 'show_badge' => true]) ?>
      </div>
      <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
          <h3 class="mb-0 fw-bold">Hi, <?= e($me['name']) ?> 👋</h3>
          <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25"><?= e($me['class'] ?: 'Student') ?></span>
          <?php if (!empty($me['active_badge_name'])): ?>
            <?= render_user_badge($me, ['size' => 'sm']) ?>
          <?php endif; ?>
        </div>
        <p class="text-muted small mb-2"><?= e($me['bio'] ?: 'Level up your skills with quizzes, battles and AI tutoring.') ?></p>
        
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <span class="badge bg-warning text-dark fw-bold px-2 py-1"><i class="bi bi-shield-shaded me-1"></i>Level <?= (int)$currentLevel ?></span>
          <span class="badge bg-primary px-2 py-1"><i class="bi bi-star-fill me-1"></i><?= (int)$me['xp'] ?> XP</span>
          <span class="badge bg-warning bg-opacity-25 text-warning px-2 py-1"><i class="bi bi-coin me-1"></i><?= (int)$me['coins'] ?> Coins</span>
          <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1"><i class="bi bi-trophy-fill me-1"></i>Rank #<?= $rank ?></span>
          <span class="badge bg-surface-2 text-body border px-2 py-1" title="Live Website Surf Counter"><i class="bi bi-eye-fill text-amber me-1"></i>Site Surfs: <?= number_format($siteTotalSurfs) ?> (Student: <?= number_format($siteStudentSurfs) ?>)</span>
        </div>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
  <!-- AI Credits Widget -->
  <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-1">
    <i class="bi bi-lightning-charge-fill me-1"></i> AI Credits: <?= e($aiRemaining) ?>
  </span>
  <!-- Navigation Buttons -->
  <a href="<?= e(base_url('quizzes.php')) ?>" class="btn qc-btn">
    <i class="bi bi-play-circle-fill me-1"></i> Browse Quizzes
  </a>
  <a href="<?= e(base_url('ai_tutor.php')) ?>" class="btn btn-warning text-dark fw-semibold">
    <i class="bi bi-robot me-1"></i> AI Tutor
  </a>
  <a href="<?= e(base_url('profile.php')) ?>" class="btn qc-btn-ghost">
    <i class="bi bi-gear me-1"></i> Profile
  </a>
  <a href="<?= e(base_url('student/customize_appearance.php')) ?>" class="btn btn-info text-dark">
    <i class="bi bi-palette me-1"></i> Customize Appearance
  </a>
  <a href="<?= e(base_url('gallery.php')) ?>" class="btn btn-secondary">
    <i class="bi bi-people me-1"></i> User Gallery
  </a>
</div>
</div>
</div>

<?php
$studentSem = qc_student_effective_semester($conn, $me);
$studentSemId = (int)($studentSem['id'] ?? 0);
$studentSessId = (int)($studentSem['enrolled_session_id'] ?? $studentSem['session_id'] ?? $me['session_id'] ?? 0);
$mySubjects = $studentSemId > 0 ? qc_student_semester_subjects($conn, $studentSemId, (int)($me['department_id'] ?? 0) ?: null) : [];
$mySemesterTeachers = $studentSemId > 0 ? qc_student_semester_teachers($conn, $studentSemId, $studentSessId > 0 ? $studentSessId : null) : [];
?>
<!-- Academic Session & Semester Card -->
<div class="qc-card mb-4 p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <div class="text-muted small">Current Academic Session</div>
      <h5 class="mb-1 fw-bold">
        <?= e($studentSem['session_name'] ?? 'Academic Session') ?>
        <?php if (!empty($studentSem['academic_year'])): ?>
          <small class="text-muted fw-normal">(<?= e($studentSem['academic_year']) ?>)</small>
        <?php endif; ?>
      </h5>
      <?php if ($studentSem): ?>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
          <span class="badge bg-info-subtle text-info"><i class="bi bi-mortarboard me-1"></i><?= e($studentSem['name']) ?></span>
          <?= qc_semester_status_badge($studentSem['effective_status']) ?>
          <?= qc_progression_badge($me['progression_status'] ?? 'active') ?>
          <?php if (!empty($studentSem['start_date']) && !empty($studentSem['end_date'])): ?>
            <span class="small text-muted">
              <?= e(date('d M Y', strtotime($studentSem['start_date']))) ?> &rarr; <?= e(date('d M Y', strtotime($studentSem['end_date']))) ?>
            </span>
          <?php endif; ?>
        </div>
        <?php if (in_array($me['progression_status'] ?? '', ['detained', 'repeating'], true)): ?>
          <div class="alert alert-warning py-2 px-3 small mt-2 mb-0">
            <i class="bi bi-info-circle me-1"></i> You are currently continuing in <strong><?= e($studentSem['name']) ?></strong>. Your previous quiz attempts and results remain intact.
          </div>
        <?php endif; ?>
      <?php else: ?>
        <span class="text-muted small">Semester not assigned yet.</span>
      <?php endif; ?>
    </div>
    <?php if ($studentSem && $studentSem['remaining_days'] !== null): ?>
      <div class="text-end">
        <div class="fs-4 fw-bold text-<?= $studentSem['effective_status'] === 'active' ? 'success' : 'muted' ?>">
          <?= $studentSem['effective_status'] === 'upcoming' ? (int)$studentSem['days_until_start'] . 'd' : (int)$studentSem['remaining_days'] . 'd' ?>
        </div>
        <div class="small text-muted">
          <?= $studentSem['effective_status'] === 'upcoming' ? 'Until semester starts' : ($studentSem['effective_status'] === 'completed' ? 'Semester ended' : 'Days remaining') ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- My Semester Teachers & My Subjects -->
<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="qc-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0 fw-bold"><i class="bi bi-person-video3 text-info me-2"></i>My Semester Teachers</h5>
        <span class="badge bg-info-subtle text-info"><?= e($studentSem['name'] ?? ($me['class'] ?: 'Semester')) ?></span>
      </div>
      <?php if (!$mySemesterTeachers): ?>
        <div class="text-muted small py-3">No approved teachers assigned to your semester yet.</div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($mySemesterTeachers as $t): ?>
            <div class="col-md-6">
              <div class="p-3 rounded border border-secondary border-opacity-25 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center gap-3 mb-2">
                  <img src="<?= e(avatar_url($t['avatar'], $t['teacher_name'])) ?>" class="rounded-circle" width="48" height="48" alt="Teacher">
                  <div class="min-w-0">
                    <div class="fw-bold text-truncate"><?= e($t['teacher_name']) ?></div>
                    <div class="small text-info fw-semibold text-truncate"><?= e($t['subject_name']) ?></div>
                    <div class="text-muted" style="font-size:0.75rem;"><?= e($t['semester_name']) ?><?= $t['department_name'] ? ' · ' . e($t['department_name']) : '' ?></div>
                  </div>
                </div>
                <div class="small text-muted mb-2 text-truncate"><i class="bi bi-envelope me-1"></i><?= e($t['teacher_email']) ?></div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary border-opacity-25">
                  <a href="<?= e(base_url('quizzes.php')) ?>" class="small text-amber text-decoration-none fw-semibold">
                    <?= (int)$t['quiz_count'] ?> Quiz<?= (int)$t['quiz_count'] === 1 ? '' : 'zes' ?>
                  </a>
                  <button type="button" class="btn btn-sm qc-btn-ghost" data-bs-toggle="modal" data-bs-target="#teacherInfoModal<?= (int)$t['assignment_id'] ?>">
                    Profile
                  </button>
                </div>
              </div>
            </div>

            <div class="modal fade" id="teacherInfoModal<?= (int)$t['assignment_id'] ?>" tabindex="-1">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <div class="modal-header"><h5 class="modal-title"><?= e($t['teacher_name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                  <div class="modal-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                      <img src="<?= e(avatar_url($t['avatar'], $t['teacher_name'])) ?>" class="rounded-circle" width="64" height="64" alt="Teacher">
                      <div>
                        <div class="fw-bold fs-5"><?= e($t['teacher_name']) ?></div>
                        <div class="text-info fw-semibold"><?= e($t['subject_name']) ?> (<?= e($t['semester_name']) ?>)</div>
                        <div class="small text-muted"><?= e($t['department_name'] ?? 'Academic Faculty') ?></div>
                      </div>
                    </div>
                    <p class="small mb-2"><i class="bi bi-envelope me-2"></i><?= e($t['teacher_email']) ?></p>
                    <?php if (!empty($t['bio'])): ?><p class="small text-muted mb-0"><?= nl2br(e($t['bio'])) ?></p><?php endif; ?>
                  </div>
                  <div class="modal-footer">
                    <a href="<?= e(base_url('quizzes.php')) ?>" class="btn qc-btn btn-sm">View Quizzes</a>
                    <button type="button" class="btn qc-btn-ghost btn-sm" data-bs-dismiss="modal">Close</button>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="qc-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0 fw-bold"><i class="bi bi-journal-bookmark-fill text-amber me-2"></i>My Subjects</h5>
        <span class="badge bg-warning bg-opacity-10 text-warning"><?= count($mySubjects) ?></span>
      </div>
      <?php if (!$mySubjects): ?>
        <div class="text-muted small py-3">No subjects configured for your semester yet.</div>
      <?php else: ?>
        <div class="list-group list-group-flush">
          <?php foreach ($mySubjects as $sub): ?>
            <div class="list-group-item bg-transparent px-0 d-flex justify-content-between align-items-center">
              <div>
                <div class="fw-semibold"><?= e($sub['name']) ?></div>
                <?php if (!empty($sub['description'])): ?><small class="text-muted"><?= e(mb_strimwidth($sub['description'], 0, 60, '...')) ?></small><?php endif; ?>
              </div>
              <?php if (!empty($sub['code'])): ?><span class="badge bg-secondary-subtle text-secondary"><?= e($sub['code']) ?></span><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Level XP Progression Bar -->
<div class="qc-card mb-4 p-4 shadow-sm">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <span class="fw-bold text-white"><i class="bi bi-graph-up-arrow text-amber me-1"></i> Level <?= $currentLevel ?> Progression</span>
    <span class="text-muted small"><?= $nextLevel ? "Next Level: {$nextLevelXp} XP ({$levelProgress}% done)" : "Max Mastery Reached ⭐" ?></span>
  </div>
  <div class="progress rounded-pill" style="height: 10px;">
    <div class="progress-bar bg-warning progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?= $levelProgress ?>%;" aria-valuenow="<?= $levelProgress ?>" aria-valuemin="0" aria-valuemax="100"></div>
  </div>
</div>

<!-- Quick Arena Jump Tiles -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <a href="<?= e(base_url('my_battles.php')) ?>" class="qc-card qc-card-hover p-3 d-flex align-items-center gap-3 text-decoration-none border-danger border-opacity-25 h-100">
      <div class="qc-icon mb-0 flex-shrink-0 bg-danger bg-opacity-10 text-danger"><i class="bi bi-lightning-charge-fill"></i></div>
      <div>
        <div class="fw-bold text-white">1v1 Quiz Battles</div>
        <small class="text-muted">Challenge classmates in real-time</small>
      </div>
    </a>
  </div>

  <div class="col-md-4">
    <a href="<?= e(base_url('tournaments.php')) ?>" class="qc-card qc-card-hover p-3 d-flex align-items-center gap-3 text-decoration-none border-warning border-opacity-25 h-100">
      <div class="qc-icon mb-0 flex-shrink-0 bg-warning bg-opacity-10 text-warning"><i class="bi bi-trophy-fill"></i></div>
      <div>
        <div class="fw-bold text-white">Knockout Tournaments</div>
        <small class="text-muted">Win championships & +200 XP</small>
      </div>
    </a>
  </div>

  <div class="col-md-4">
    <a href="<?= e(base_url('ai_tutor.php')) ?>" class="qc-card qc-card-hover p-3 d-flex align-items-center gap-3 text-decoration-none border-info border-opacity-25 h-100">
      <div class="qc-icon mb-0 flex-shrink-0 bg-info bg-opacity-10 text-info"><i class="bi bi-robot"></i></div>
      <div>
        <div class="fw-bold text-white">AI Homework Solver</div>
        <small class="text-muted">Step-by-step problem solver & image OCR</small>
      </div>
    </a>
  </div>
</div>

<!-- Scheduled Quizzes for Student's Semester -->
<?php if (!empty($myScheduled)): ?>
  <div class="qc-card mb-4 p-4 border-warning border-opacity-50 shadow-sm" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.06) 0%, var(--qc-surface) 100%);">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h5 class="fw-bold mb-0 text-white"><i class="bi bi-calendar-check text-warning me-2"></i>Scheduled Semester Assessments</h5>
      <a href="<?= e(base_url('quizzes.php')) ?>" class="btn btn-sm btn-outline-warning">View All in Quizzes <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-3">
      <?php foreach ($myScheduled as $sq): 
        $isLive = ($sq['sched_status'] === 'live');
        $startTs = strtotime($sq['schedule_start'] ?? $sq['start_date']);
        $endTs = strtotime($sq['schedule_end'] ?? $sq['end_date']);
      ?>
        <div class="col-md-6">
          <div class="p-3 rounded-3 bg-surface-2 border <?= $isLive ? 'border-danger' : 'border-warning border-opacity-50' ?> d-flex flex-column h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge <?= $isLive ? 'bg-danger' : 'bg-warning text-dark' ?> fw-bold">
                <i class="bi <?= $isLive ? 'bi-broadcast' : 'bi-clock' ?> me-1"></i> <?= $isLive ? 'LIVE NOW' : 'Upcoming' ?>
              </span>
              <span class="badge bg-surface text-muted border small">
                <i class="bi bi-mortarboard me-1"></i> <?= e($sq['target_semester'] ?: 'All') ?>
              </span>
            </div>
            <h6 class="fw-bold text-white mb-1"><?= e($sq['title']) ?></h6>
            <div class="small text-muted mb-3 flex-grow-1">
              <?php if ($isLive): ?>
                <span class="text-danger"><i class="bi bi-stopwatch me-1"></i> Closes at <?= date('h:i A', $endTs) ?></span>
              <?php else: ?>
                <span class="text-warning"><i class="bi bi-calendar-event me-1"></i> <?= date('d M, h:i A', $startTs) ?> &ndash; <?= date('h:i A', $endTs) ?></span>
              <?php endif; ?>
              &middot; <?= (int)$sq['timer_minutes'] ?>m &middot; <?= (int)$sq['question_count'] ?> Qs
            </div>
            <div>
              <?php if ($isLive): ?>
                <a href="<?= e(base_url('quiz.php?id=' . (int)$sq['id'])) ?>" class="btn btn-danger btn-sm w-100 fw-bold">
                  <i class="bi bi-play-fill me-1"></i> Attempt Exam Now
                </a>
              <?php else: ?>
                <button class="btn btn-secondary btn-sm w-100 disabled" disabled>
                  <i class="bi bi-lock me-1"></i> Starts at <?= date('h:i A', $startTs) ?>
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<!-- Recommended Next Mission Card -->
<?php if ($next_mission): ?>
  <div class="qc-card mb-4 p-4 shadow-sm border-warning border-opacity-50 qc-card-hover" style="background: linear-gradient(135deg, rgba(212, 175, 55, 0.08) 0%, var(--qc-surface) 100%);">
    <a href="<?= e(base_url('quiz.php?id=' . (int)$next_mission['id'])) ?>" class="d-flex flex-wrap align-items-center gap-3 text-decoration-none">
      <div class="qc-icon qc-icon-amber mb-0 flex-shrink-0"><i class="bi bi-bullseye"></i></div>
      <div class="flex-grow-1 min-w-0">
        <span class="badge bg-warning text-dark fw-bold mb-1"><i class="bi bi-stars me-1"></i>RECOMMENDED MISSION</span>
        <h5 class="mb-1 text-amber fw-bold"><?= e($next_mission['title']) ?></h5>
        <p class="text-muted small mb-0">Boost your mastery in <strong><?= e($weakest_category['name']) ?></strong> &middot; <?= (int)$next_mission['q_count'] ?> Questions &middot; <?= e($next_mission['difficulty']) ?></p>
      </div>
      <span class="btn qc-btn btn-sm px-3">Start Mission <i class="bi bi-chevron-right ms-1"></i></span>
    </a>
  </div>
<?php endif; ?>

<!-- Main Dashboard Split: Recent Activity & Metric Summary -->
<div class="row g-4">
  
  <!-- Left: Recent Quiz Attempts Table -->
  <div class="col-lg-8">
    <div class="qc-card p-0 shadow-sm overflow-hidden h-100 d-flex flex-column">
      <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-surface-2">
        <h6 class="mb-0 fw-bold d-flex align-items-center gap-2">
          <i class="bi bi-clock-history text-amber"></i> Recent Quiz Attempts
        </h6>
        <a href="<?= e(base_url('results.php')) ?>" class="small text-amber text-decoration-none fw-semibold">
          View All <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>

      <div class="p-0 flex-grow-1">
        <?php if (!$history): ?>
          <div class="text-center py-5 text-muted">
            <i class="bi bi-clipboard-x display-6 d-block mb-2 opacity-50"></i>
            <h6>No quiz attempts yet</h6>
            <p class="small text-muted mb-3">Attempt your first quiz to earn XP, level up, and unlock certificates.</p>
            <a href="<?= e(base_url('quizzes.php')) ?>" class="btn qc-btn btn-sm">Explore Quizzes</a>
          </div>
        <?php else: ?>
          <!-- Mobile-Friendly Attempt Cards (< 768px) -->
          <div class="d-md-none d-flex flex-column gap-3 p-3">
            <?php foreach ($history as $h):
              $isPass = ($h['status'] === 'PASS');
              $isApproved = ((int)($h['answers_approved'] ?? 0) === 1) || ((int)($h['allow_student_review'] ?? 0) === 1);
              $hLimit = (int)($h['is_scheduled'] ?? 0) === 1 ? 1 : (int)($h['attempt_limit'] ?? 0);
              $hCanRetry = !$isPass && empty($me['quiz_blocked']) && ($h['quiz_status'] ?? '') === 'active'
                  && ($hLimit === 0 || (int)($h['user_attempt_count'] ?? 0) < $hLimit);
            ?>
              <div class="p-3 rounded-3 bg-surface-2 border d-flex flex-column gap-2">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div class="fw-bold min-w-0" style="color: var(--qc-text-heading); font-size: 0.96rem; line-height: 1.3;">
                    <?= e($h['title']) ?>
                  </div>
                  <span class="badge flex-shrink-0 <?= $isPass ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' : 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25' ?>">
                    <?= e($h['status']) ?>
                  </span>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 small">
                  <span class="text-muted"><?= e($h['category_name']) ?></span>
                  <?php if ($isApproved): ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size: 0.68rem;">
                      <i class="bi bi-unlock-fill me-1"></i>Answers Available
                    </span>
                  <?php else: ?>
                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25" style="font-size: 0.68rem;">
                      <i class="bi bi-lock-fill me-1"></i>Pending Approval
                    </span>
                  <?php endif; ?>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 mt-1 border-top">
                  <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold fs-5 <?= $isPass ? 'text-success' : 'text-danger' ?>"><?= round($h['percentage'], 1) ?>%</span>
                    <span class="text-muted small">&middot; <?= date('d M Y', strtotime($h['attempted_at'])) ?></span>
                  </div>
                  <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(base_url('result.php?id=' . (int) $h['id'])) ?>" class="btn qc-btn-ghost btn-sm px-3" style="font-size: 0.8rem;">
                      <?= $isApproved ? 'Review' : 'Scorecard' ?>
                    </a>
                    <?php if ($hCanRetry): ?>
                      <a href="<?= e(base_url('quiz.php?id=' . (int)$h['quiz_id'])) ?>" class="btn qc-btn btn-sm px-3" style="font-size: 0.8rem;">
                        <i class="bi bi-arrow-repeat me-1"></i>Reattempt
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Desktop / Tablet Table (>= 768px) -->
          <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
              <thead class="bg-surface-2 text-muted small">
                <tr>
                  <th class="ps-4">Quiz</th>
                  <th class="text-center">Score</th>
                  <th class="text-center">Status</th>
                  <th>Date</th>
                  <th class="text-end pe-4">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($history as $h): 
                  $isPass = ($h['status'] === 'PASS');
                  $isApproved = ((int)($h['answers_approved'] ?? 0) === 1) || ((int)($h['allow_student_review'] ?? 0) === 1);
                ?>
                  <tr>
                    <td class="ps-4">
                      <div class="fw-semibold" style="color: var(--qc-text-heading);"><?= e($h['title']) ?></div>
                      <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                        <small class="text-muted"><?= e($h['category_name']) ?></small>
                        <?php if ($isApproved): ?>
                          <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-1" style="font-size: 0.68rem;">
                            <i class="bi bi-unlock-fill me-1"></i>Answers Available
                          </span>
                        <?php else: ?>
                          <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-1" style="font-size: 0.68rem;">
                            <i class="bi bi-lock-fill me-1"></i>Pending Approval
                          </span>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td class="text-center fw-bold text-nowrap"><?= round($h['percentage'], 1) ?>%</td>
                    <td class="text-center text-nowrap">
                      <span class="badge <?= $isPass ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' : 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25' ?>">
                        <?= e($h['status']) ?>
                      </span>
                    </td>
                    <td class="text-muted small text-nowrap"><?= date('d M, Y', strtotime($h['attempted_at'])) ?></td>
                    <td class="text-end pe-4 text-nowrap">
                      <div class="d-inline-flex gap-1 align-items-center">
                        <a href="<?= e(base_url('result.php?id=' . (int) $h['id'])) ?>" class="btn qc-btn-ghost btn-sm py-1 px-2" style="font-size: 0.78rem;" title="<?= $isApproved ? 'Review Answers & Explanations' : 'View Scorecard (Answers Pending Approval)' ?>">
                          <?= $isApproved ? 'Review' : 'Scorecard' ?>
                        </a>
                        <?php
                          $hLimit = (int)($h['is_scheduled'] ?? 0) === 1 ? 1 : (int)($h['attempt_limit'] ?? 0);
                          $hCanRetry = !$isPass && empty($me['quiz_blocked']) && ($h['quiz_status'] ?? '') === 'active'
                              && ($hLimit === 0 || (int)($h['user_attempt_count'] ?? 0) < $hLimit);
                        ?>
                        <?php if ($hCanRetry): ?>
                          <a href="<?= e(base_url('quiz.php?id=' . (int)$h['quiz_id'])) ?>" class="btn qc-btn btn-sm py-1 px-2" style="font-size: 0.78rem;" title="Reattempt failed quiz">
                            <i class="bi bi-arrow-repeat"></i> Reattempt
                          </a>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Right: 4 Metric Cards & Recommended Quizzes -->
  <div class="col-lg-4">
    
    <!-- 4 Mini Metrics -->
    <div class="row g-3 mb-4">
      <div class="col-6">
        <div class="qc-card p-3 text-center shadow-sm h-100">
          <div class="qc-icon mx-auto mb-1" style="width:36px;height:36px;font-size:1rem"><i class="bi bi-ui-checks"></i></div>
          <div class="fs-4 fw-bold text-white"><?= $attempts ?></div>
          <small class="text-muted">Attempts</small>
        </div>
      </div>
      <div class="col-6">
        <div class="qc-card p-3 text-center shadow-sm h-100">
          <div class="qc-icon qc-icon-amber mx-auto mb-1" style="width:36px;height:36px;font-size:1rem"><i class="bi bi-check2-circle text-success"></i></div>
          <div class="fs-4 fw-bold text-white"><?= $passed ?></div>
          <small class="text-muted">Passed</small>
        </div>
      </div>
      <div class="col-6">
        <div class="qc-card p-3 text-center shadow-sm h-100">
          <div class="qc-icon mx-auto mb-1" style="width:36px;height:36px;font-size:1rem"><i class="bi bi-percent text-info"></i></div>
          <div class="fs-4 fw-bold text-white"><?= round($avg, 1) ?>%</div>
          <small class="text-muted">Avg Score</small>
        </div>
      </div>
      <div class="col-6">
        <div class="qc-card p-3 text-center shadow-sm h-100">
          <div class="qc-icon qc-icon-amber mx-auto mb-1" style="width:36px;height:36px;font-size:1rem"><i class="bi bi-award text-warning"></i></div>
          <div class="fs-4 fw-bold text-white"><?= $certCount ?></div>
          <small class="text-muted">Certificates</small>
        </div>
      </div>
    </div>

    <!-- Suggested Quizzes Card -->
    <div class="qc-card p-4 shadow-sm">
      <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
        <i class="bi bi-compass text-amber"></i> Recommended For You
      </h6>
      <?php if (!$suggested): ?>
        <p class="text-muted small mb-0">You've attempted all available quizzes! Check back soon for new quizzes.</p>
      <?php else: ?>
        <div class="d-flex flex-column gap-2">
          <?php foreach ($suggested as $s): ?>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
              <div class="min-w-0 me-2">
                <div class="small fw-semibold text-white text-truncate"><?= e($s['title']) ?></div>
                <small class="text-muted"><?= e($s['category_name']) ?> &middot; <?= (int)$s['question_count'] ?> Qs</small>
              </div>
              <a href="<?= e(base_url('quiz.php?id=' . (int) $s['id'])) ?>" class="btn qc-btn btn-sm py-1 px-3 flex-shrink-0">
                Start
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

  </div>

</div>

<?php
  $itemTitle = $approvedPaymentPopup['item_title'] ?? 'Coin Pack';
  $paidAmount = number_format((float)($approvedPaymentPopup['amount'] ?? 0), 2);
  $txRef = $approvedPaymentPopup['transaction_ref'] ?? 'N/A';
  $userCoins = (int)($me['coins'] ?? 0);
?>
<!-- Payment Approved Success Celebration Popup Modal -->
<div class="modal fade" id="paymentCreditedModal" tabindex="-1" aria-labelledby="paymentCreditedModalLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content qc-card border-warning border-opacity-50 text-center p-4 position-relative overflow-hidden shadow-lg">
      <!-- Glow background circle -->
      <div class="position-absolute top-0 start-50 translate-middle pointer-events-none" style="width:280px; height:280px; background:radial-gradient(circle, rgba(245,158,11,0.22) 0%, transparent 70%); z-index:0;"></div>
      
      <div class="position-relative" style="z-index:1;">
        <!-- Glowing Coin Icon -->
        <div class="d-inline-flex align-items-center justify-content-center mb-3 rounded-circle shadow-lg" style="width:76px; height:76px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color:#fff;">
          <i class="bi bi-coin fs-1"></i>
        </div>

        <div class="mb-2">
          <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 px-3 py-1 fw-bold text-uppercase" style="font-size:0.75rem;">
            <i class="bi bi-check-circle-fill me-1"></i> Payment Verified &amp; Approved
          </span>
        </div>

        <h3 class="fw-bold text-white mb-2" id="paymentCreditedModalLabel">
          Coins Credited Successfully! 🎉
        </h3>

        <p class="text-muted small mb-4" style="line-height:1.6;">
          Your payment request has been confirmed and approved by the Administrator. Your requested items have been deposited directly into your account!
        </p>

        <!-- Receipt Card -->
        <div class="p-3 rounded-3 mb-4 text-start border border-secondary border-opacity-25" style="background: var(--qc-surface-2);">
          <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
            <span class="text-muted small">Package Credited:</span>
            <span class="fw-bold text-warning d-flex align-items-center gap-1" id="studentCreditedItemTitle">
              <i class="bi bi-stars"></i> <?= e($itemTitle) ?>
            </span>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
            <span class="text-muted small">Amount Paid:</span>
            <span class="fw-semibold text-white" id="studentCreditedAmountPaid">₹<?= e($paidAmount) ?></span>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
            <span class="text-muted small">Transaction Ref:</span>
            <code class="text-info" style="font-size:0.8rem;" id="studentCreditedTxRef"><?= e($txRef) ?></code>
          </div>
          <div class="d-flex justify-content-between align-items-center">
            <span class="text-muted small">Total Wallet Balance:</span>
            <span class="badge bg-warning text-dark fw-bold px-3 py-1 fs-6" id="studentCreditedCoins">
              <i class="bi bi-coin me-1"></i> <?= $userCoins ?> Coins
            </span>
          </div>
        </div>

        <!-- Action Buttons in button format -->
        <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center">
          <button type="button" class="btn qc-btn fw-bold px-4 py-2" data-bs-dismiss="modal">
            <i class="bi bi-check-lg me-1"></i> Awesome, Got It!
          </button>
          <a href="<?= e(base_url('shop.php')) ?>" class="btn qc-btn-ghost fw-semibold px-4 py-2">
            <i class="bi bi-shop me-1"></i> Visit Shop
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function showCelebrationModal(info) {
  if (info) {
    if (info.item_title) {
      var t = document.getElementById('studentCreditedItemTitle');
      if (t) t.innerHTML = '<i class="bi bi-stars me-1"></i>' + info.item_title;
    }
    if (info.amount) {
      var a = document.getElementById('studentCreditedAmountPaid');
      if (a) a.textContent = '₹' + info.amount;
    }
    if (info.tx_ref) {
      var r = document.getElementById('studentCreditedTxRef');
      if (r) r.textContent = info.tx_ref;
    }
    if (info.current_coins !== undefined) {
      var c = document.getElementById('studentCreditedCoins');
      if (c) c.innerHTML = '<i class="bi bi-coin me-1"></i> ' + info.current_coins + ' Coins';
    }
  }
  var paymentModalEl = document.getElementById('paymentCreditedModal');
  if (paymentModalEl && typeof bootstrap !== 'undefined') {
    var paymentModal = new bootstrap.Modal(paymentModalEl, { backdrop: 'static' });
    paymentModal.show();
  }
}

<?php if ($approvedPaymentPopup): ?>
document.addEventListener('DOMContentLoaded', function() {
  showCelebrationModal(null);
});
<?php endif; ?>

// Live Polling: Check if payment was approved by Admin (every 5 seconds)
setInterval(async function() {
  var el = document.getElementById('paymentCreditedModal');
  if (el && el.classList.contains('show')) return;
  try {
    const res = await fetch('<?= base_url("buy_coins.php?action=check_approved&ajax=1") ?>');
    const data = await res.json();
    if (data && data.ok && data.approved && data.request) {
      showCelebrationModal(data.request);
    }
  } catch(e) {}
}, 5000);
</script>

<?php portal_footer(); ?>
