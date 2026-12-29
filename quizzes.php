<?php
/**
 * QuizCraft - Student: Explore & Attempt Quizzes
 * Features Scheduled Quizzes (Live, Upcoming, Ended/Completed),
 * Live Countdown Timers (Server-time synced), Search & Category Filters, and 1v1 Battles.
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$studentSemester = get_student_semester_label($user) ?: ($user['class'] ?? 'General');

// Fetch potential opponents (other students in the same class/semester)
$opponents = [];
if ((int)($user['role_id'] ?? 0) === 3) {
    $opponents = db_all(
        $conn,
        'SELECT u.id, u.name, COALESCE(p.avatar, "default.png") AS avatar 
         FROM users u 
         LEFT JOIN user_profiles p ON p.user_id = u.id 
         WHERE u.role_id = 3 AND u.class = ? AND u.department_id = ? AND u.id != ? AND u.college_id = ? 
         ORDER BY u.name',
        'siii',
        [$user['class'] ?? '', (int)($user['department_id'] ?? 0), (int)$user['id'], (int)($user['college_id'] ?? 0)]
    );
}

// Fetch categories for filtering
$categories = db_all($conn, 'SELECT id, name, icon FROM categories ORDER BY name ASC');

// Fetch active quizzes
$allActiveQuizzes = db_all(
    $conn,
    'SELECT q.*,
            c.id AS category_id, c.name AS category_name, c.icon AS category_icon,
            (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.id) AS question_count,
            (SELECT COUNT(*) FROM results r WHERE r.quiz_id = q.id) AS total_attempts,
            (SELECT r2.id FROM results r2 WHERE r2.quiz_id = q.id AND r2.user_id = ? ORDER BY r2.id DESC LIMIT 1) AS my_latest_result_id,
            (SELECT MAX(r2.percentage) FROM results r2 WHERE r2.quiz_id = q.id AND r2.user_id = ?) AS my_best_score
     FROM quizzes q
     JOIN categories c ON c.id = q.category_id
     WHERE q.status = "active"
     ORDER BY q.is_scheduled DESC, q.schedule_start ASC, q.id DESC',
    'ii',
    [(int)$user['id'], (int)$user['id']]
);

// Filter by student eligibility
$eligibleQuizzes = [];
foreach ($allActiveQuizzes as $q) {
    if (is_student_eligible_for_quiz($user, $q)) {
        $eligibleQuizzes[] = $q;
    }
}

// Categorize into Live, Upcoming, Completed/Ended, and Regular
$liveQuizzes = [];
$upcomingQuizzes = [];
$completedEndedQuizzes = [];
$regularQuizzes = [];

foreach ($eligibleQuizzes as $q) {
    $status = get_quiz_schedule_status($q, (int)$user['id']);
    $q['computed_status'] = $status;

    if ($status === 'live') {
        $liveQuizzes[] = $q;
    } elseif ($status === 'upcoming') {
        $upcomingQuizzes[] = $q;
    } elseif ($status === 'ended' || $status === 'completed') {
        $completedEndedQuizzes[] = $q;
    } else {
        $regularQuizzes[] = $q;
    }
}

$page_title = 'Explore Quizzes';
portal_header($page_title, 'student');
?>

<!-- Header Banner -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h2 class="mb-1 fw-bold"><i class="bi bi-ui-checks-grid text-warning me-2"></i>Assessments & Quizzes</h2>
    <p class="text-muted mb-0">Attempt scheduled semester exams, track live countdowns, and sharpen your skills.</p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-3 py-2 small text-wrap text-start">
      <i class="bi bi-mortarboard me-1"></i> Your Semester: <strong><?= e($studentSemester) ?></strong>
    </span>
  </div>
</div>

<!-- Category & Search Filter Bar -->
<div class="qc-card p-3 mb-4">
  <div class="row g-3 align-items-center">
    <div class="col-12 col-md-5">
      <div class="input-group">
        <span class="input-group-text bg-surface-2 border-end-0 text-muted"><i class="bi bi-search"></i></span>
        <input type="text" id="quizSearchInput" class="form-control border-start-0" placeholder="Search by quiz title, topic, or semester...">
      </div>
    </div>
    <div class="col-6 col-md-4">
      <select id="categoryFilterSelect" class="form-select">
        <option value="all">All Categories (<?= count($eligibleQuizzes) ?>)</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat['name']) ?>"><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-3">
      <select id="difficultyFilterSelect" class="form-select">
        <option value="all">All Difficulties</option>
        <option value="easy">Easy</option>
        <option value="medium">Medium</option>
        <option value="hard">Hard</option>
      </select>
    </div>
  </div>
</div>

<!-- ==================== 1. LIVE QUIZZES SECTION ==================== -->
<?php if (!empty($liveQuizzes)): ?>
  <div class="mb-5" id="liveQuizzesSection">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
      <span class="badge bg-danger p-2 rounded-circle" style="animation: pulse 1.5s infinite;"></span>
      <h4 class="fw-bold mb-0 text-white"><i class="bi bi-broadcast text-danger me-2"></i>Live Now &mdash; Attempt Available</h4>
      <span class="badge bg-danger text-white ms-sm-2"><?= count($liveQuizzes) ?> Active</span>
    </div>

    <div class="row g-4">
      <?php foreach ($liveQuizzes as $quiz): 
        $endTs = strtotime((string)($quiz['schedule_end'] ?? $quiz['end_date'] ?? ''));
        $startTs = strtotime($quiz['schedule_start'] ?? $quiz['start_date']);
      ?>
        <div class="col-md-6 col-lg-4 quiz-card-item"
             data-title="<?= strtolower(e($quiz['title'])) ?>"
             data-desc="<?= strtolower(e($quiz['description'])) ?>"
             data-category="<?= e($quiz['category_name']) ?>"
             data-difficulty="<?= strtolower(e($quiz['difficulty'])) ?>">
          
          <div class="qc-card h-100 d-flex flex-column border-danger border-opacity-50 shadow-lg" style="background: linear-gradient(180deg, rgba(220, 53, 69, 0.08) 0%, var(--qc-surface) 100%);">
            
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <span class="badge bg-danger text-white fw-bold px-2 py-1">
                <i class="bi bi-broadcast me-1"></i> LIVE NOW
              </span>
              <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">
                <i class="bi bi-mortarboard me-1"></i> <?= e($quiz['target_semester'] ?: 'All') ?>
              </span>
            </div>

            <h5 class="fw-bold text-white mb-2"><?= e($quiz['title']) ?></h5>
            <p class="text-muted small flex-grow-1 mb-3">
              <?= e(mb_strimwidth($quiz['description'] ?: 'Scheduled quiz assessment for your semester.', 0, 100, '...')) ?>
            </p>

            <!-- Dynamic Live Countdown Timer -->
            <div class="p-3 rounded-3 bg-surface-2 border border-danger border-opacity-25 mb-3 text-center">
              <div class="text-muted small mb-1"><i class="bi bi-stopwatch text-danger me-1"></i> Time Remaining:</div>
              <div class="countdown-timer fw-bold text-danger fs-5 font-monospace"
                   data-type="live"
                   data-end-ts="<?= $endTs ?>"
                   data-quiz-id="<?= (int)$quiz['id'] ?>">
                Calculating...
              </div>
              <div class="text-muted small mt-1">
                Closes: <?= date('h:i A (d M)', $endTs) ?>
              </div>
            </div>

            <div class="d-flex justify-content-between small text-muted pt-2 border-top mb-3">
              <span><i class="bi bi-question-circle text-primary me-1"></i> <?= (int)$quiz['question_count'] ?> Qs</span>
              <span><i class="bi bi-clock text-info me-1"></i> <?= (int)$quiz['timer_minutes'] ?>m</span>
              <span><i class="bi bi-check2-circle text-success me-1"></i> <?= (int)$quiz['pass_percentage'] ?>% Pass</span>
            </div>

            <a href="<?= e(base_url('quiz.php?id=' . (int)$quiz['id'])) ?>" class="btn btn-danger w-100 fw-bold shadow">
              <i class="bi bi-play-circle-fill me-1"></i> Start Quiz Now
            </a>

          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<!-- ==================== 2. UPCOMING QUIZZES SECTION ==================== -->
<?php if (!empty($upcomingQuizzes)): ?>
  <div class="mb-5" id="upcomingQuizzesSection">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
      <h4 class="fw-bold mb-0 text-white"><i class="bi bi-calendar-event text-warning me-2"></i>Upcoming Scheduled Quizzes</h4>
      <span class="badge bg-warning text-dark ms-sm-2"><?= count($upcomingQuizzes) ?> Scheduled</span>
    </div>

    <div class="row g-4">
      <?php foreach ($upcomingQuizzes as $quiz): 
        $startTs = strtotime($quiz['schedule_start'] ?? $quiz['start_date']);
        $endTs = strtotime((string)($quiz['schedule_end'] ?? $quiz['end_date'] ?? ''));
      ?>
        <div class="col-md-6 col-lg-4 quiz-card-item"
             data-title="<?= strtolower(e($quiz['title'])) ?>"
             data-desc="<?= strtolower(e($quiz['description'])) ?>"
             data-category="<?= e($quiz['category_name']) ?>"
             data-difficulty="<?= strtolower(e($quiz['difficulty'])) ?>">
          
          <div class="qc-card h-100 d-flex flex-column border-warning border-opacity-25 shadow-sm">
            
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <span class="badge bg-warning text-dark fw-bold px-2 py-1">
                <i class="bi bi-clock me-1"></i> Upcoming
              </span>
              <span class="badge bg-surface-2 text-muted border">
                <i class="bi bi-mortarboard me-1"></i> <?= e($quiz['target_semester'] ?: 'All') ?>
              </span>
            </div>

            <h5 class="fw-bold text-white mb-2"><?= e($quiz['title']) ?></h5>
            <p class="text-muted small flex-grow-1 mb-3">
              <?= e(mb_strimwidth($quiz['description'] ?: 'Upcoming assessment. Attempt will open at the scheduled start time.', 0, 100, '...')) ?>
            </p>

            <!-- Dynamic Upcoming Countdown Timer -->
            <div class="p-3 rounded-3 bg-surface-2 border border-warning border-opacity-25 mb-3 text-center">
              <div class="text-muted small mb-1"><i class="bi bi-hourglass-split text-warning me-1"></i> Starts in:</div>
              <div class="countdown-timer fw-bold text-warning fs-5 font-monospace"
                   data-type="upcoming"
                   data-start-ts="<?= $startTs ?>"
                   data-end-ts="<?= $endTs ?>"
                   data-quiz-id="<?= (int)$quiz['id'] ?>">
                Calculating...
              </div>
              <div class="text-muted small mt-1">
                Opens: <?= date('d M Y, h:i A', $startTs) ?>
              </div>
            </div>

            <div class="d-flex justify-content-between small text-muted pt-2 border-top mb-3">
              <span><i class="bi bi-calendar3 text-primary me-1"></i> <?= date('d M', $startTs) ?></span>
              <span><i class="bi bi-clock text-info me-1"></i> <?= (int)$quiz['timer_minutes'] ?>m</span>
              <span><i class="bi bi-check2-circle text-success me-1"></i> <?= (int)$quiz['pass_percentage'] ?>% Pass</span>
            </div>

            <!-- Start Button Disabled Until Start Time -->
            <button class="btn btn-secondary w-100 disabled" id="btn-quiz-<?= (int)$quiz['id'] ?>" disabled title="Starts at <?= date('h:i A', $startTs) ?>">
              <i class="bi bi-lock-fill me-1"></i> Starts at <?= date('h:i A', $startTs) ?>
            </button>

          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<!-- ==================== 3. REGULAR / PRACTICE QUIZZES ==================== -->
<?php if (!empty($regularQuizzes)): ?>
  <div class="mb-5" id="regularQuizzesSection">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
      <h4 class="fw-bold mb-0 text-white"><i class="bi bi-journal-bookmark text-primary me-2"></i>Open Practice Assessments</h4>
      <span class="badge bg-primary bg-opacity-10 text-primary ms-sm-2"><?= count($regularQuizzes) ?> Available</span>
    </div>

    <div class="row g-4">
      <?php foreach ($regularQuizzes as $quiz): 
        $hasAttempted = ($quiz['my_best_score'] !== null);
      ?>
        <div class="col-md-6 col-lg-4 quiz-card-item"
             data-title="<?= strtolower(e($quiz['title'])) ?>"
             data-desc="<?= strtolower(e($quiz['description'])) ?>"
             data-category="<?= e($quiz['category_name']) ?>"
             data-difficulty="<?= strtolower(e($quiz['difficulty'])) ?>">
          
          <div class="qc-card qc-card-hover h-100 d-flex flex-column shadow-sm">
            
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <span class="badge bg-surface-2 text-muted border px-2 py-1">
                <i class="bi <?= e($quiz['category_icon'] ?: 'bi-folder') ?> text-amber me-1"></i><?= e($quiz['category_name']) ?>
              </span>
              <span class="badge bg-primary bg-opacity-10 text-primary text-uppercase" style="font-size:0.7rem;">
                <?= e($quiz['difficulty']) ?>
              </span>
            </div>

            <h5 class="fw-bold text-white mb-2"><?= e($quiz['title']) ?></h5>
            <p class="text-muted small flex-grow-1 mb-3">
              <?= e(mb_strimwidth($quiz['description'] ?: 'Self-paced practice assessment to build topic mastery.', 0, 110, '...')) ?>
            </p>

            <?php if ($hasAttempted): ?>
              <div class="d-flex align-items-center justify-content-between p-2 rounded bg-surface-2 mb-3 small">
                <span class="text-muted"><i class="bi bi-trophy text-amber me-1"></i> Best Score:</span>
                <span class="fw-bold text-success"><?= round($quiz['my_best_score'], 1) ?>%</span>
              </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between small text-muted pt-2 border-top mb-3">
              <span><i class="bi bi-question-circle text-primary me-1"></i> <?= (int)$quiz['question_count'] ?> Qs</span>
              <span><i class="bi bi-clock text-info me-1"></i> <?= (int)$quiz['timer_minutes'] ?>m</span>
              <span><i class="bi bi-check2-circle text-success me-1"></i> <?= (int)$quiz['pass_percentage'] ?>% Pass</span>
            </div>

            <div class="d-flex gap-2">
              <a href="<?= e(base_url('quiz.php?id=' . (int)$quiz['id'])) ?>" class="btn qc-btn btn-sm flex-grow-1">
                <i class="bi bi-play-fill me-1"></i> <?= $hasAttempted ? 'Retake Quiz' : 'Start Quiz' ?>
              </a>
              <?php if (!empty($opponents)): ?>
                <button type="button" class="btn btn-sm btn-outline-warning" 
                        data-bs-toggle="modal" data-bs-target="#challengeModal" 
                        data-quiz-id="<?= (int)$quiz['id'] ?>" 
                        data-quiz-title="<?= e($quiz['title']) ?>"
                        title="Challenge a classmate to a 1v1 Battle">
                  <i class="bi bi-lightning-charge-fill"></i>
                </button>
              <?php endif; ?>
            </div>

          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<!-- ==================== 4. COMPLETED / ENDED QUIZZES ==================== -->
<?php if (!empty($completedEndedQuizzes)): ?>
  <div class="mb-5" id="endedQuizzesSection">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
      <h4 class="fw-bold mb-0 text-muted"><i class="bi bi-calendar-check text-muted me-2"></i>Completed & Past Scheduled Quizzes</h4>
      <span class="badge bg-secondary ms-sm-2"><?= count($completedEndedQuizzes) ?></span>
    </div>

    <div class="row g-4">
      <?php foreach ($completedEndedQuizzes as $quiz): 
        $hasResult = !empty($quiz['my_latest_result_id']);
        $endTs = strtotime((string)($quiz['schedule_end'] ?? $quiz['end_date'] ?? ''));
        $isCompleted = ($quiz['computed_status'] === 'completed' || $hasResult);
      ?>
        <div class="col-md-6 col-lg-4 quiz-card-item"
             data-title="<?= strtolower(e($quiz['title'])) ?>"
             data-desc="<?= strtolower(e($quiz['description'])) ?>"
             data-category="<?= e($quiz['category_name']) ?>"
             data-difficulty="<?= strtolower(e($quiz['difficulty'])) ?>">
          
          <div class="qc-card h-100 d-flex flex-column opacity-75 border-secondary shadow-sm">
            
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <?php if ($isCompleted): ?>
                <span class="badge bg-success text-white fw-bold px-2 py-1"><i class="bi bi-check-circle me-1"></i> Completed</span>
              <?php else: ?>
                <span class="badge bg-secondary text-white fw-bold px-2 py-1"><i class="bi bi-calendar-x me-1"></i> Quiz Ended</span>
              <?php endif; ?>
              <span class="badge bg-surface-2 text-muted border">
                <?= e($quiz['target_semester'] ?: 'All') ?>
              </span>
            </div>

            <h5 class="fw-bold text-white mb-2"><?= e($quiz['title']) ?></h5>
            <p class="text-muted small flex-grow-1 mb-3">
              <?= e(mb_strimwidth($quiz['description'] ?: 'Scheduled quiz window has concluded.', 0, 100, '...')) ?>
            </p>

            <div class="p-2 rounded bg-surface-2 mb-3 small d-flex flex-wrap justify-content-between gap-2 text-muted">
              <span>Ended: <?= date('d M Y, h:i A', $endTs) ?></span>
              <?php if ($quiz['my_best_score'] !== null): ?>
                <span class="text-success fw-bold">Score: <?= round($quiz['my_best_score'], 1) ?>%</span>
              <?php endif; ?>
            </div>

            <?php if ($hasResult): ?>
              <a href="<?= e(base_url('result.php?id=' . (int)$quiz['my_latest_result_id'])) ?>" class="btn btn-outline-info btn-sm w-100">
                <i class="bi bi-bar-chart me-1"></i> View Result & Review
              </a>
            <?php else: ?>
              <button class="btn btn-outline-secondary btn-sm w-100 disabled" disabled>
                <i class="bi bi-slash-circle me-1"></i> Quiz Ended (Not Attempted)
              </button>
            <?php endif; ?>

          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<!-- Empty State when nothing matches -->
<?php if (empty($eligibleQuizzes)): ?>
  <div class="qc-card text-center py-5">
    <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width:64px;height:64px;font-size:1.8rem;">
      <i class="bi bi-journal-x"></i>
    </div>
    <h4>No Active Quizzes Available</h4>
    <p class="text-muted mb-0">There are currently no active quizzes assigned to <strong><?= e($studentSemester) ?></strong>. Check back soon!</p>
  </div>
<?php endif; ?>

<!-- No Match Card for Search -->
<div id="noMatchCard" class="qc-card text-center py-5 d-none">
  <div class="qc-icon mx-auto text-muted mb-3" style="width:54px;height:54px;font-size:1.5rem;">
    <i class="bi bi-search"></i>
  </div>
  <h5>No quizzes match your search filter</h5>
  <p class="text-muted mb-3">Try adjusting your search keyword or selected category.</p>
  <button class="btn qc-btn-ghost btn-sm" onclick="resetQuizFilters()">
    <i class="bi bi-arrow-clockwise me-1"></i> Reset Filters
  </button>
</div>

<!-- 1v1 Battle Challenge Modal -->
<div class="modal fade" id="challengeModal" tabindex="-1" aria-labelledby="challengeModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="<?= e(base_url('initiate_battle.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="quiz_id" id="challengeQuizId">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="challengeModalLabel">
            <i class="bi bi-lightning-charge-fill text-warning"></i> Challenge Classmate
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted small mb-3">
            Selected Quiz: <strong id="modalQuizTitle" class="text-white"></strong>
          </p>
          <div class="mb-3">
            <label for="opponentSelect" class="form-label small fw-semibold">Choose Opponent</label>
            <select class="form-select" id="opponentSelect" name="opponent_id" required>
              <option value="">-- Choose a student from your class/semester --</option>
              <?php foreach ($opponents as $opponent): ?>
                <option value="<?= (int)$opponent['id'] ?>"><?= e($opponent['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="alert alert-info py-2 small mb-0">
            <i class="bi bi-info-circle me-1"></i> Both players answer simultaneously. Highest score wins XP & Coins!
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn qc-btn btn-sm">
            <i class="bi bi-send-fill me-1"></i> Launch Challenge
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ==================== REAL-TIME COUNTDOWN & SEARCH SCRIPT ==================== -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Synchronize with server time
  const serverTimeMs = <?= time() * 1000 ?>;
  const clientStartMs = Date.now();
  const timeOffset = serverTimeMs - clientStartMs;

  function getServerNow() {
    return Math.floor((Date.now() + timeOffset) / 1000);
  }

  function formatDuration(seconds) {
    if (seconds <= 0) return '00h 00m 00s';
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = seconds % 60;
    return `${String(h).padStart(2, '0')}h ${String(m).padStart(2, '0')}m ${String(s).padStart(2, '0')}s`;
  }

  function tickCountdowns() {
    const now = getServerNow();
    const timers = document.querySelectorAll('.countdown-timer');

    timers.forEach(timer => {
      const type = timer.dataset.type;
      const startTs = parseInt(timer.dataset.startTs || '0', 10);
      const endTs = parseInt(timer.dataset.endTs || '0', 10);
      const quizId = timer.dataset.quizId;

      if (type === 'upcoming') {
        const diff = startTs - now;
        if (diff <= 0) {
          timer.textContent = 'Starting Now...';
          timer.classList.remove('text-warning');
          timer.classList.add('text-success');
          // Reload page to shift card to Live section
          setTimeout(() => { window.location.reload(); }, 1500);
        } else {
          timer.textContent = formatDuration(diff);
        }
      } else if (type === 'live') {
        const diff = endTs - now;
        if (diff <= 0) {
          timer.textContent = 'Quiz Concluded';
          timer.classList.remove('text-danger');
          timer.classList.add('text-muted');
          // Reload page to shift card to Ended section
          setTimeout(() => { window.location.reload(); }, 1500);
        } else {
          timer.textContent = formatDuration(diff);
        }
      }
    });
  }

  tickCountdowns();
  setInterval(tickCountdowns, 1000);

  // Search & Filter
  const searchInput = document.getElementById('quizSearchInput');
  const catFilter = document.getElementById('categoryFilterSelect');
  const diffFilter = document.getElementById('difficultyFilterSelect');
  const quizCards = document.querySelectorAll('.quiz-card-item');
  const noMatch = document.getElementById('noMatchCard');

  function filterQuizzes() {
    const q = (searchInput ? searchInput.value.toLowerCase().trim() : '');
    const cat = (catFilter ? catFilter.value : 'all');
    const diff = (diffFilter ? diffFilter.value : 'all');
    let visibleCount = 0;

    quizCards.forEach(item => {
      const title = item.dataset.title || '';
      const desc = item.dataset.desc || '';
      const itemCat = item.dataset.category || '';
      const itemDiff = item.dataset.difficulty || '';

      const matchesSearch = !q || title.includes(q) || desc.includes(q);
      const matchesCat = (cat === 'all' || itemCat === cat);
      const matchesDiff = (diff === 'all' || itemDiff === diff);

      if (matchesSearch && matchesCat && matchesDiff) {
        item.classList.remove('d-none');
        visibleCount++;
      } else {
        item.classList.add('d-none');
      }
    });

    if (noMatch) {
      if (visibleCount === 0 && quizCards.length > 0) {
        noMatch.classList.remove('d-none');
      } else {
        noMatch.classList.add('d-none');
      }
    }
  }

  if (searchInput) searchInput.addEventListener('input', filterQuizzes);
  if (catFilter) catFilter.addEventListener('change', filterQuizzes);
  if (diffFilter) diffFilter.addEventListener('change', filterQuizzes);

  window.resetQuizFilters = function() {
    if (searchInput) searchInput.value = '';
    if (catFilter) catFilter.value = 'all';
    if (diffFilter) diffFilter.value = 'all';
    filterQuizzes();
  };

  // 1v1 Modal Binding
  const challengeModal = document.getElementById('challengeModal');
  if (challengeModal) {
    challengeModal.addEventListener('show.bs.modal', function(event) {
      const button = event.relatedTarget;
      if (!button) return;
      const quizId = button.getAttribute('data-quiz-id');
      const quizTitle = button.getAttribute('data-quiz-title');
      challengeModal.querySelector('#challengeQuizId').value = quizId;
      challengeModal.querySelector('#modalQuizTitle').textContent = quizTitle;
    });
  }
});
</script>

<style>
@keyframes pulse {
  0% { transform: scale(0.95); opacity: 0.8; }
  50% { transform: scale(1.15); opacity: 1; }
  100% { transform: scale(0.95); opacity: 0.8; }
}
</style>

<?php portal_footer(); ?>