<?php
/**
 * QuizCraft - Premium Scorecard & Answer Review
 * Features animated radial score ring, XP/Coins rewards banner, AI Tutor deep-dive explanation,
 * and review filter (All / Correct / Wrong / Unanswered).
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/quiz_access.php';
require_login();

$user     = current_user();
$resultId = (int) ($_GET['id'] ?? 0);

$result = db_one($conn, '
    SELECT r.*, q.title, q.pass_percentage, q.timer_minutes, q.allow_student_review, q.created_by AS quiz_teacher_id,
           c.name AS category_name, c.icon AS category_icon, u.name AS student_name
    FROM results r
    JOIN quizzes q    ON q.id = r.quiz_id
    LEFT JOIN categories c ON c.id = q.category_id
    JOIN users u      ON u.id = r.user_id
    WHERE r.id = ?', 'i', [$resultId]);

$isStudentOwner = ($result && (int) $result['user_id'] === (int) $user['id']);
$isTeacher = (function_exists('has_role') && has_role('Teacher')) || (function_exists('has_permission') && has_permission('view_results'));
$isAdmin = is_admin();
$isTeacher = $isTeacher && $result && qc_teacher_can_view_quiz($conn, (int)$user['id'], (int)$result['quiz_id']);
$isStaff = $isTeacher || $isAdmin;

if (!$result || (!$isStudentOwner && !$isStaff)) {
    set_flash('danger', 'Result record not found or access denied.');
    redirect(base_url('student/index.php'));
}

// Handle Teacher/Admin Approval Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    csrf_verify();
    if (!$isStaff) {
        set_flash('danger', 'Unauthorized action.');
        redirect(base_url('result.php?id=' . $resultId));
    }
    
    $action = $_POST['action'];
    if ($action === 'approve_result') {
        db_exec($conn, 'UPDATE results SET answers_approved = 1, approved_by = ?, approved_at = NOW() WHERE id = ?', 'ii', [(int)$user['id'], $resultId]);
        require_once __DIR__ . '/includes/notifications.php';
        notify_user(
            $conn,
            (int)$result['user_id'],
            '📋 Quiz Answers Released!',
            'Your teacher has released the solutions for "' . ($result['title'] ?? 'Quiz') . '". You can now review your answers and explanations.',
            base_url('result.php?id=' . $resultId),
            'success'
        );
        set_flash('success', 'Question-wise answers approved and released to the student successfully.');
    } elseif ($action === 'revoke_result') {
        db_exec($conn, 'UPDATE results SET answers_approved = 0, approved_by = NULL, approved_at = NULL WHERE id = ?', 'i', [$resultId]);
        set_flash('info', 'Question-wise answers have been withheld from the student.');
    } elseif ($action === 'toggle_quiz_review') {
        $quizId = (int)$result['quiz_id'];
        $newQuizReview = ((int)($result['allow_student_review'] ?? 0) === 1) ? 0 : 1;
        db_exec($conn, 'UPDATE quizzes SET allow_student_review = ? WHERE id = ?', 'ii', [$newQuizReview, $quizId]);
        if ($newQuizReview === 1) {
            db_exec($conn, 'UPDATE results SET answers_approved = 1, approved_by = ?, approved_at = NOW() WHERE quiz_id = ?', 'ii', [(int)$user['id'], $quizId]);
            set_flash('success', 'Solutions and right/wrong review released for all students of this quiz.');
        } else {
            db_exec($conn, 'UPDATE results SET answers_approved = 0 WHERE quiz_id = ?', 'i', [$quizId]);
            set_flash('info', 'Solutions locked and withheld for all students of this quiz.');
        }
    }
    redirect(base_url('result.php?id=' . $resultId));
}

$quizReviewAllowed = ((int) ($result['allow_student_review'] ?? 0) === 1);
$answersApproved = ((int) ($result['answers_approved'] ?? 0) === 1);
$canViewAnswers = $isStaff || $quizReviewAllowed || $answersApproved;

if ($isStudentOwner && $canViewAnswers) db_exec($conn,'UPDATE results SET is_reviewed=1 WHERE id=? AND user_id=?','ii',[$resultId,(int)$user['id']]);
$review = [];
$bookmarkedQids = [];
if ($canViewAnswers) {
    $review = db_all($conn, '
        SELECT a.user_answer, a.is_correct, q.id AS question_id, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d,
               q.correct_option, q.explanation, q.marks, q.negative_marks
        FROM answers a 
        JOIN questions q ON q.id = a.question_id
        WHERE a.result_id = ? 
        ORDER BY a.id ASC', 'i', [$resultId]);

    // Get bookmarked questions for this student
    $bookmarkedQuestions = db_all($conn, 'SELECT question_id FROM bookmarked_questions WHERE user_id = ?', 'i', [(int) $user['id']]);
    $bookmarkedQids = array_column($bookmarkedQuestions, 'question_id');
}

$certificate = db_one($conn, 'SELECT * FROM certificates WHERE result_id = ?', 'i', [$resultId]);
$resultAttempt = db_one($conn, 'SELECT id FROM quiz_attempts WHERE result_id=? ORDER BY id DESC LIMIT 1', 'i', [$resultId]);
$resultScreenshotCount = $resultAttempt ? (int)db_scalar($conn, 'SELECT COUNT(*) FROM quiz_attempt_screenshots WHERE attempt_id=?', 'i', [(int)$resultAttempt['id']]) : 0;

$pct = (float) $result['percentage'];
$isPass = ($result['status'] === 'PASS');
$ringColor = $isPass ? '#10b981' : '#ef4444';

$page_title = 'Scorecard &middot; ' . e($result['title']);
$portalType = 'student';
if (is_admin()) {
    $portalType = 'superadmin';
} elseif (function_exists('has_role') && has_role('Teacher')) {
    $portalType = 'teacher';
}
portal_header($page_title, $portalType);
$correction=db_one($conn,'SELECT id FROM result_reviews WHERE result_id=? AND state="approved"','i',[$resultId]);
if($correction)echo '<div class="alert alert-info">This score includes an approved re-evaluation. Original question answers and previously issued rewards remain unchanged. <a href="'.e(base_url('learning/index.php?tab=reviews')).'">View review history</a></div>';
?>

<!-- Results Layout -->
<div class="row g-4">
  
  <!-- LEFT: SCORE SUMMARY & REWARDS CARD -->
  <div class="col-lg-4">
    <div class="qc-card text-center p-4 shadow-lg position-sticky qc-result-sticky" style="top: 86px;">
      
      <!-- Status Badge -->
      <div class="mb-3 d-flex flex-column gap-2 align-items-center">
        <?php if ($isPass): ?>
          <span class="badge bg-success px-3 py-2 fs-6 rounded-pill shadow-sm">
            <i class="bi bi-patch-check-fill me-1"></i> PASSED ASSESSMENT
          </span>
        <?php else: ?>
          <span class="badge bg-danger px-3 py-2 fs-6 rounded-pill shadow-sm">
            <i class="bi bi-x-circle-fill me-1"></i> NEEDS IMPROVEMENT
          </span>
        <?php endif; ?>

        <?php if ($canViewAnswers): ?>
          <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill small">
            <i class="bi bi-unlock-fill me-1"></i> Answers Released
          </span>
        <?php else: ?>
          <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1 rounded-pill small">
            <i class="bi bi-lock-fill me-1"></i> Answers Pending Approval
          </span>
        <?php endif; ?>
      </div>

      <!-- Animated Radial Score Ring -->
      <div class="qc-ring my-3 mx-auto" style="--qc-pct: <?= $pct ?>; --qc-ring-color: <?= $ringColor ?>; width: 140px; height: 140px;">
        <div class="qc-ring-inner">
          <div>
            <div class="pct fw-bold" style="font-size: 1.8rem;"><?= round($pct, 1) ?>%</div>
            <small class="text-muted"><?= (int) $result['score'] ?> / <?= (int) $result['total_marks'] ?> marks</small>
          </div>
        </div>
      </div>

      <!-- Quiz Info -->
      <h5 class="fw-bold mb-1"><?= e($result['title']) ?></h5>
      <p class="text-muted small mb-3">
        <i class="bi <?= e($result['category_icon'] ?: 'bi-folder') ?> text-amber me-1"></i><?= e($result['category_name']) ?> &middot; <?= e(nice_date($result['attempted_at'])) ?>
      </p>

      <!-- Reward Chips if Passed / Penalty Chips if Failed -->
      <?php if ($isPass): ?>
        <div class="d-flex justify-content-center gap-2 mb-3">
          <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1">
            <i class="bi bi-trophy-fill text-amber me-1"></i> +50 XP Earned
          </span>
          <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
            <i class="bi bi-coin text-amber me-1"></i> +50 Coins
          </span>
        </div>
      <?php else: ?>
        <div class="d-flex justify-content-center gap-2 mb-3">
          <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
            <i class="bi bi-arrow-down-circle-fill me-1"></i> -25 XP (Exam Failed)
          </span>
          <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
            <i class="bi bi-coin me-1"></i> -15 Coins (Penalty)
          </span>
        </div>
      <?php endif; ?>

      <!-- 3-Col KPI Metrics -->
      <div class="row text-center g-2 mb-4">
        <?php if ($canViewAnswers): ?>
          <div class="col-4">
            <div class="p-2 rounded bg-surface-2">
              <div class="fs-5 fw-bold text-success"><?= (int) $result['correct_answers'] ?></div>
              <div class="text-muted" style="font-size: 0.72rem;">Correct</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-2 rounded bg-surface-2">
              <div class="fs-5 fw-bold text-danger"><?= (int) $result['total_questions'] - (int) $result['correct_answers'] ?></div>
              <div class="text-muted" style="font-size: 0.72rem;">Incorrect</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-2 rounded bg-surface-2">
              <div class="fs-5 fw-bold text-amber"><?= (int) $result['pass_percentage'] ?>%</div>
              <div class="text-muted" style="font-size: 0.72rem;">Required</div>
            </div>
          </div>
        <?php else: ?>
          <div class="col-4">
            <div class="p-2 rounded bg-surface-2">
              <div class="fs-5 fw-bold text-info"><?= (int) $result['total_questions'] ?></div>
              <div class="text-muted" style="font-size: 0.72rem;">Total MCQs</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-2 rounded bg-surface-2">
              <div class="fs-5 fw-bold text-warning"><i class="bi bi-lock-fill"></i></div>
              <div class="text-muted" style="font-size: 0.72rem;">Review Locked</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-2 rounded bg-surface-2">
              <div class="fs-5 fw-bold text-amber"><?= (int) $result['pass_percentage'] ?>%</div>
              <div class="text-muted" style="font-size: 0.72rem;">Required</div>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <!-- Action Buttons -->
      <div class="d-grid gap-2">
        <a href="<?= e(base_url('quiz_report.php?id=' . $resultId)) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm"><i class="bi bi-filetype-html me-1"></i> Open HTML Result Report</a>
        <?php if ($resultAttempt && $resultScreenshotCount > 0): ?><a href="<?= e(base_url('attempt_screenshots.php?attempt_id=' . (int)$resultAttempt['id'])) ?>" class="btn btn-outline-info btn-sm"><i class="bi bi-camera-video me-1"></i> View Screenshots (<?= $resultScreenshotCount ?>)</a><?php endif; ?>
        <?php if ($certificate): ?>
          <a href="<?= e(base_url('certificate.php?id=' . (int) $certificate['id'])) ?>" class="btn qc-btn-amber py-2 shadow-sm">
            <i class="bi bi-award-fill me-1"></i> View Official Certificate
          </a>
        <?php endif; ?>
        <?php if ($isStudentOwner):
          $canReattempt = empty($viewer['quiz_blocked']);
          $attLimit = (int)($result['is_scheduled'] ?? 0) === 1 ? 1 : (int)($result['attempt_limit'] ?? 0);
          if ($canReattempt && $attLimit > 0) {
              $usedCount = (int)db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE user_id=? AND quiz_id=?', 'ii', [(int)$viewer['id'], (int)$result['quiz_id']]);
              if ($usedCount >= $attLimit) $canReattempt = false;
          }
        ?>
          <?php if ($canReattempt): ?>
            <a href="<?= e(base_url('quiz.php?id=' . (int) $result['quiz_id'])) ?>" class="btn <?= $result['status'] === 'FAIL' ? 'qc-btn' : 'qc-btn-ghost' ?> btn-sm">
              <i class="bi bi-arrow-repeat me-1"></i> <?= $result['status'] === 'FAIL' ? 'Reattempt Quiz' : 'Retake Assessment' ?>
            </a>
          <?php endif; ?>
          <a href="<?= e(base_url('student/index.php')) ?>" class="btn qc-btn-ghost btn-sm">
            <i class="bi bi-grid me-1"></i> Student Hub
          </a>
        <?php elseif ($isStaff): ?>
          <a href="<?= e(base_url(is_admin() ? 'superadmin/results.php' : 'teacher/results.php')) ?>" class="btn qc-btn-ghost btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Submissions
          </a>
        <?php endif; ?>
      </div>

    </div>
  </div>

  <!-- RIGHT: DETAILED ANSWER REVIEW & AI EXPLORER -->
  <div class="col-lg-8">

    <?php if ($isStaff): ?>
      <!-- Teacher / Admin Review Control Card -->
      <div class="qc-card p-3 mb-4 border-warning border-opacity-25" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.08) 0%, var(--qc-surface) 100%);">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <span class="badge bg-warning text-dark fw-bold mb-1"><i class="bi bi-shield-check me-1"></i> Faculty Review Portal</span>
            <h6 class="mb-0 text-white fw-bold">Student: <?= e($result['student_name'] ?? 'Student') ?> <small class="text-muted fw-normal">(<?= e($result['user_email'] ?? '') ?>)</small></h6>
            <div class="small mt-1">
              Status for Student: 
              <?php if ($canViewAnswers): ?>
                <span class="text-success fw-semibold"><i class="bi bi-unlock-fill me-1"></i>Answers Released to Student <?= !empty($result['approved_at']) ? '(' . e(nice_date($result['approved_at'])) . ')' : '' ?></span>
              <?php else: ?>
                <span class="text-warning fw-semibold"><i class="bi bi-lock-fill me-1"></i>Withheld &mdash; Pending Your Approval</span>
              <?php endif; ?>
              &bull; Quiz Default: <span class="<?= $quizReviewAllowed ? 'text-success' : 'text-warning' ?>"><?= $quizReviewAllowed ? 'Solutions Enabled' : 'Solutions Withheld' ?></span>
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <form method="post" class="d-inline">
              <?= csrf_field() ?>
              <?php if (!$answersApproved): ?>
                <input type="hidden" name="action" value="approve_result">
                <button type="submit" class="btn btn-success btn-sm px-3 shadow-sm" title="Release solutions for this student only">
                  <i class="bi bi-check-circle-fill me-1"></i> Approve For Student
                </button>
              <?php else: ?>
                <input type="hidden" name="action" value="revoke_result">
                <button type="submit" class="btn btn-outline-warning btn-sm px-3" onclick="return confirm('Lock answers again for this student?')">
                  <i class="bi bi-lock-fill me-1"></i> Withhold From Student
                </button>
              <?php endif; ?>
            </form>
            <form method="post" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_quiz_review">
              <button type="submit" class="btn btn-outline-info btn-sm px-3" title="Toggle solutions release for ALL students of this quiz">
                <i class="bi bi-globe me-1"></i> <?= $quizReviewAllowed ? 'Lock Quiz-Wide' : 'Release Quiz-Wide' ?>
              </button>
            </form>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!$canViewAnswers): ?>
      <!-- STUDENT LOCKED VIEW: Awaiting Teacher Approval -->
      <div class="qc-card p-5 text-center shadow-lg border-2 border-warning border-opacity-25">
        <div class="qc-icon mx-auto mb-3" style="width: 76px; height: 76px; font-size: 2.2rem; background: rgba(245, 158, 11, 0.12); color: #f59e0b; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px dashed rgba(245, 158, 11, 0.35);">
          <i class="bi bi-shield-lock-fill"></i>
        </div>
        <h3 class="fw-bold mb-2">Question-by-Question Review is Locked</h3>
        <p class="text-muted mx-auto mb-4" style="max-width: 540px; font-size: 0.95rem; line-height: 1.6;">
          Your quiz submission and score have been recorded successfully. 
          Detailed question-wise answers, correct solutions, and explanations are withheld until approved by your teacher.
        </p>

        <div class="row g-3 justify-content-center text-start mx-auto mb-4" style="max-width: 520px;">
          <div class="col-sm-6">
            <div class="p-3 rounded bg-surface-2 border text-center">
              <div class="small text-muted mb-1"><i class="bi bi-award text-amber me-1"></i> Your Final Score</div>
              <div class="fs-5 fw-bold text-white"><?= (int)$result['score'] ?> / <?= (int)$result['total_marks'] ?> <small class="text-muted fs-6">(<?= round($pct, 1) ?>%)</small></div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="p-3 rounded bg-surface-2 border text-center">
              <div class="small text-muted mb-1"><i class="bi bi-hourglass-split text-warning me-1"></i> Teacher Approval</div>
              <div class="fs-5 fw-bold text-warning">Pending Review</div>
            </div>
          </div>
        </div>

        <div class="alert alert-info py-2 px-3 d-inline-block small mb-4 border border-info border-opacity-25">
          <i class="bi bi-bell-fill text-amber me-1"></i> You will receive an in-app notification once your teacher approves and releases the solutions.
        </div>

        <div class="d-flex justify-content-center gap-2">
          <a href="<?= e(base_url('result.php?id=' . $resultId)) ?>" class="btn qc-btn-amber btn-sm">
            <i class="bi bi-arrow-clockwise me-1"></i> Check Again
          </a>
          <a href="<?= e(base_url('student/index.php')) ?>" class="btn qc-btn-ghost btn-sm">
            <i class="bi bi-grid me-1"></i> Return to Hub
          </a>
        </div>
      </div>

    <?php else: ?>

      <?php if ($answersApproved && $isStudentOwner): ?>
        <div class="alert alert-success d-flex align-items-center gap-2 mb-3 border border-success border-opacity-25 bg-success bg-opacity-10 text-success small">
          <i class="bi bi-patch-check-fill fs-5"></i>
          <div>
            <strong>Teacher Approved:</strong> Question-wise solutions and explanations have been verified and released by your teacher.
          </div>
        </div>
      <?php endif; ?>

      <!-- Section Header & Filter Tabs -->
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
          <h4 class="fw-bold mb-0"><i class="bi bi-journal-check text-amber me-2"></i>Question-by-Question Review</h4>
          <small class="text-muted">Analyze your solutions, see explanations, or ask AI for step-by-step guidance.</small>
        </div>
        <div class="btn-group btn-group-sm" role="group">
          <button type="button" class="btn btn-outline-secondary active review-filter-btn" data-filter="all">All (<?= count($review) ?>)</button>
          <button type="button" class="btn btn-outline-secondary review-filter-btn" data-filter="correct">Correct</button>
          <button type="button" class="btn btn-outline-secondary review-filter-btn" data-filter="wrong">Incorrect</button>
        </div>
      </div>

      <!-- Review Questions List -->
      <div class="d-flex flex-column gap-3" id="reviewContainer">
      <?php foreach ($review as $i => $r): 
        $isCorrect = (bool)$r['is_correct'];
        $didAnswer = ($r['user_answer'] !== null);
        $filterType = $isCorrect ? 'correct' : 'wrong';
        $isBookmarked = in_array((int)$r['question_id'], $bookmarkedQids);
      ?>
        <div class="qc-card p-4 review-card shadow-sm border-2 <?= $isCorrect ? 'border-success border-opacity-25' : 'border-danger border-opacity-25' ?>" data-type="<?= $filterType ?>">
          
          <!-- Top Row -->
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-2">
              <span class="badge bg-surface-2 text-muted border px-2 py-1 fw-bold">
                Q<?= $i + 1 ?>
              </span>
              <?php if ($isCorrect): ?>
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                  <i class="bi bi-check2 me-1"></i> Correct (+<?= (int) $r['marks'] ?> marks)
                </span>
              <?php else: ?>
                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                  <i class="bi bi-x me-1"></i> Incorrect <?= ($didAnswer && ($r['negative_marks'] ?? 0) > 0) ? '(-' . (int)$r['negative_marks'] . ' marks)' : '(0 marks)' ?>
                </span>
              <?php endif; ?>
            </div>

            <!-- Bookmark Button -->
            <button type="button" class="btn btn-sm <?= $isBookmarked ? 'btn-warning text-dark border-warning' : 'btn-outline-secondary' ?> bookmark-toggle py-1 px-2 d-inline-flex align-items-center gap-1" data-question-id="<?= (int)$r['question_id'] ?>" title="Save question to Bookmarks for revision">
              <i class="bi <?= $isBookmarked ? 'bi-bookmark-fill text-dark' : 'bi-bookmark text-muted' ?>"></i>
              <span class="small fw-semibold ms-1"><?= $isBookmarked ? 'Saved' : 'Save' ?></span>
            </button>
          </div>

          <!-- Question Text -->
          <h5 class="fw-bold mb-3" style="line-height: 1.45;"><?= e($r['question_text']) ?></h5>

          <!-- Options Breakdown -->
          <div class="d-flex flex-column gap-2 mb-3">
            <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $key => $col):
              if (empty($r[$col]) && $r[$col] !== '0') continue;
              $isCorrectOpt = ($key === $r['correct_option']);
              $isChosen     = ($key === $r['user_answer']);

              $optClass = 'border bg-surface-2';
              $badgeClass = 'bg-surface-2 text-muted';
              if ($isCorrectOpt) {
                $optClass = 'border-success bg-success bg-opacity-10 text-success fw-semibold';
                $badgeClass = 'bg-success text-white';
              } elseif ($isChosen && !$isCorrectOpt) {
                $optClass = 'border-danger bg-danger bg-opacity-10 text-danger';
                $badgeClass = 'bg-danger text-white';
              }
            ?>
              <div class="p-2 rounded d-flex align-items-center gap-2 <?= $optClass ?>">
                <span class="badge <?= $badgeClass ?>" style="width: 28px; text-align: center;"><?= $key ?></span>
                <span class="flex-grow-1"><?= e($r[$col]) ?></span>
                <?php if ($isCorrectOpt): ?>
                  <span class="badge bg-success rounded-pill px-2 py-1"><i class="bi bi-check-lg me-1"></i> Correct Answer</span>
                <?php elseif ($isChosen && !$isCorrectOpt): ?>
                  <span class="badge bg-danger rounded-pill px-2 py-1"><i class="bi bi-x-lg me-1"></i> Your Choice</span>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if (!$didAnswer): ?>
            <div class="alert alert-warning py-1 small mb-2">
              <i class="bi bi-dash-circle me-1"></i> You skipped / did not answer this question.
            </div>
          <?php endif; ?>

          <!-- Native Explanation -->
          <?php if (!empty($r['explanation'])): ?>
            <div class="p-3 rounded bg-surface-2 border border-info border-opacity-25 mb-3 small">
              <div class="fw-bold text-amber mb-1"><i class="bi bi-lightbulb me-1"></i> Explanation:</div>
              <div class="text-muted"><?= e($r['explanation']) ?></div>
            </div>
          <?php endif; ?>

          <!-- AI Explanation Button & Output Container -->
          <div>
            <button type="button" class="btn qc-btn-ghost btn-sm qc-ai-explain"
                    data-question="<?= (int) $r['question_id'] ?>" data-result="<?= (int) $resultId ?>">
              <i class="bi bi-robot text-amber me-1"></i> Ask AI Tutor to Explain
            </button>
            <div class="qc-ai-out mt-2"></div>
          </div>

        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  </div>

</div>

<script>
const QC_CSRF = <?= json_encode(csrf_token()) ?>;

// Filter buttons
document.querySelectorAll('.review-filter-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.review-filter-btn').forEach(b => b.classList.remove('active', 'btn-primary'));
    this.classList.add('active', 'btn-primary');
    const f = this.dataset.filter;
    document.querySelectorAll('.review-card').forEach(card => {
      if (f === 'all' || card.dataset.type === f) {
        card.classList.remove('d-none');
      } else {
        card.classList.add('d-none');
      }
    });
  });
});

function updateSidebarBookmarkBadge(count) {
  const badges = document.querySelectorAll('.qc-sidebar-bookmark-badge, #sidebarBookmarkBadge');
  badges.forEach(b => {
    b.textContent = count;
    if (count > 0) {
      b.classList.remove('d-none');
    } else {
      b.classList.add('d-none');
    }
  });
}

// Bookmark Toggle
document.querySelectorAll('.bookmark-toggle').forEach(btn => {
  btn.addEventListener('click', async function() {
    const qid = this.dataset.questionId;
    const icon = this.querySelector('i');
    const label = this.querySelector('span');

    this.disabled = true;

    try {
      const res = await fetch('<?= e(base_url('toggle_bookmark.php')) ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `csrf_token=${encodeURIComponent(QC_CSRF)}&question_id=${qid}`
      });
      const data = await res.json();
      const isSaved = (data.status === 'added' || data.bookmarked === true);
      const isRemoved = (data.status === 'removed' || data.bookmarked === false);

      if (isSaved) {
        this.className = 'btn btn-sm btn-warning text-dark border-warning bookmark-toggle py-1 px-2 d-inline-flex align-items-center gap-1 shadow-sm';
        if (icon) icon.className = 'bi bi-bookmark-fill text-dark';
        if (label) label.textContent = 'Saved';
        if (typeof data.count !== 'undefined') {
          updateSidebarBookmarkBadge(data.count);
        }
      } else if (isRemoved) {
        this.className = 'btn btn-sm btn-outline-secondary bookmark-toggle py-1 px-2 d-inline-flex align-items-center gap-1';
        if (icon) icon.className = 'bi bi-bookmark text-muted';
        if (label) label.textContent = 'Save';
        if (typeof data.count !== 'undefined') {
          updateSidebarBookmarkBadge(data.count);
        }
      }
    } catch (e) {
      console.error(e);
    } finally {
      this.disabled = false;
    }
  });
});

// AI Explain Button
document.querySelectorAll('.qc-ai-explain').forEach(btn => {
  btn.addEventListener('click', async () => {
    const out = btn.parentElement.querySelector('.qc-ai-out');
    btn.disabled = true;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> AI Tutor is thinking...';

    try {
      const res = await fetch('<?= e(base_url('ai_explain.php')) ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `csrf_token=${encodeURIComponent(QC_CSRF)}&question_id=${btn.dataset.question}&result_id=${btn.dataset.result}`
      });
      const data = await res.json();
      if (data.explanation) {
        out.innerHTML = `
          <div class="p-3 rounded bg-surface border border-warning border-opacity-25 shadow-sm mt-2">
            <div class="d-flex align-items-center gap-2 text-amber fw-bold mb-2">
              <i class="bi bi-robot"></i> AI Study Tutor Explanation:
            </div>
            <div class="small text-muted" style="line-height:1.6;">${data.explanation.replace(/\n/g, '<br>')}</div>
          </div>`;
      } else {
        out.innerHTML = `<div class="alert alert-warning py-2 small mt-2">${data.error || 'Could not fetch explanation.'}</div>`;
      }
    } catch (err) {
      out.innerHTML = '<div class="alert alert-danger py-2 small mt-2">Server error generating explanation.</div>';
    } finally {
      btn.disabled = false;
      btn.innerHTML = originalText;
    }
  });
});
</script>

<?php portal_footer(); ?>
