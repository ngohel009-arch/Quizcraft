<?php
/**
 * QuizCraft - Premium Live Quiz Engine
 * Features sticky HUD, digital countdown, keyboard shortcuts (A/B/C/D), question flagging, 
 * fullscreen mode, anti-cheat tab monitoring, and summary confirmation.
 */
require_once __DIR__ . '/includes/auth.php';
require_role('Student');
require_once __DIR__ . '/includes/quiz_attempts.php';
$quizId=(int)($_GET['id']??0);
$me=current_user();
if (!empty($me['quiz_blocked'])) {
    $page_title='Quiz Access Blocked'; include __DIR__.'/includes/header.php';
    $blkReason = trim((string)($me['quiz_block_reason'] ?? ''));
    echo '<main class="container py-5"><section class="qc-card p-4 border-danger border-opacity-50"><h3 class="text-danger mb-2"><i class="bi bi-shield-x me-2"></i>Quiz Access Blocked</h3><p class="mb-2">Your teacher or administrator has temporarily blocked you from taking quizzes.</p>' . ($blkReason !== '' ? '<div class="alert alert-danger py-2"><strong>Reason:</strong> ' . e($blkReason) . '</div>' : '') . '<p class="text-muted small">You can still view your previous quiz results and certificates.</p><a href="' . e(base_url('results.php')) . '" class="btn qc-btn">View My Results</a></section></main>';
    include __DIR__.'/includes/footer.php'; exit;
}
$attempt=db_one($conn,'SELECT * FROM quiz_attempts WHERE user_id=? AND quiz_id=? AND status="in_progress" ORDER BY id DESC LIMIT 1','ii',[(int)$me['id'],$quizId]);
if (!$attempt && ($_SERVER['REQUEST_METHOD']??'GET') !== 'POST') {
    $page_title='Start quiz'; include __DIR__.'/includes/header.php';
    echo '<main class="container py-5"><section class="qc-card p-4"><h1>Ready to begin?</h1><p>Your timer starts when you select Start quiz. Answers are saved while you work.</p><form method="post">'.csrf_field().'<button class="btn qc-btn" type="submit">Start quiz</button></form></section></main>';
    include __DIR__.'/includes/footer.php'; exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
}
try {
    $attempt=qc_start_attempt($conn,$me,$quizId);
    if(time()>=strtotime($attempt['deadline'])) redirect(base_url('result.php?id='.qc_finish_attempt($conn,(int)$me['id'],(int)$attempt['id'],[],'timeout')));
}catch(InvalidArgumentException $ex){set_flash('warning',$ex->getMessage());redirect(base_url('quizzes.php'));}
$snapshot=json_decode($attempt['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
$quiz=$snapshot['quiz'];
$securityStored = json_decode((string)($attempt['security_settings'] ?? ''), true);
if (!is_array($securityStored)) $securityStored = $snapshot['security'] ?? $quiz;
$securitySettings = qc_exam_security_settings($securityStored, qc_exam_security_defaults());
$baseQuestions = $snapshot['questions'];
$questionOrderValue = !empty($attempt['question_order']) ? $attempt['question_order'] : ($snapshot['question_order'] ?? null);
$questions = qc_exam_order_questions($baseQuestions, $questionOrderValue);
$optionOrders = json_decode((string)($attempt['option_orders'] ?? ''), true);
if (!is_array($optionOrders)) $optionOrders = $snapshot['option_orders'] ?? [];
$category=db_one($conn,'SELECT name,icon FROM categories WHERE id=?','i',[(int)$quiz['category_id']]);
$quiz['category_name']=$category['name']??'Quiz';$quiz['category_icon']=$category['icon']??'bi-folder';
$savedAnswers=json_decode($attempt['answers_json']?:'{}',true)?:[];
// Legacy in-progress attempts store original answer letters; normalize them to stable option IDs for rendering.
foreach ($savedAnswers as $savedQid => $savedValue) {
    $stable = qc_exam_option_key($savedValue);
    if ($stable !== null) $savedAnswers[$savedQid] = $stable;
}
$eventCount = 0;
$screenshotEventCount = 0;
if ($securitySettings['tab_monitor_enabled']) {
    $eventCount = (int)db_scalar($conn,'SELECT COUNT(*) FROM quiz_exam_security_events WHERE attempt_id=? AND event_type IN ("tab_hidden","window_blur")','s',[(string)$attempt['id']]);
}
$screenshotEventCount = (int)db_scalar($conn,'SELECT COUNT(*) FROM quiz_exam_security_events WHERE attempt_id=? AND event_type="print_screen_key"','s',[(string)$attempt['id']]);
$bookmarkedQids = [];
foreach (db_all($conn, 'SELECT question_id FROM bookmarked_questions WHERE user_id=?', 'i', [(int)$me['id']]) as $__bm) {
    $bookmarkedQids[(int)$__bm['question_id']] = true;
}
$_SESSION['attempt'][$quizId]=['deadline'=>strtotime($attempt['deadline']),'started_at'=>strtotime($attempt['started_at'])];
$totalMarks = array_sum(array_column($baseQuestions, 'marks'));

$page_title = 'Live Quiz &middot; ' . e($quiz['title']);
include __DIR__ . '/includes/header.php';
?>

<style>
.qc-palette-btn {
  position: relative !important;
  overflow: visible !important;
  width: 42px !important;
  height: 42px !important;
  font-weight: 700 !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  padding: 0 !important;
  border-radius: 10px !important;
  transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease !important;
}
.qc-palette-btn:hover {
  transform: translateY(-2px) !important;
}
.qc-palette-btn .qc-flag-star {
  position: absolute;
  top: -8px;
  left: 50%;
  transform: translateX(-50%);
  font-size: 0.72rem;
  color: #fbbf24;
  line-height: 1;
  filter: drop-shadow(0 0 3px rgba(251, 191, 36, 0.95));
  z-index: 5;
  pointer-events: none;
  display: none;
}
.qc-palette-btn.is-flagged .qc-flag-star {
  display: block !important;
  animation: qcStarPop 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.qc-palette-btn.is-flagged {
  border-color: #f59e0b !important;
  box-shadow: 0 0 0 1.5px rgba(245, 158, 11, 0.75) !important;
}
.qc-palette-btn.is-flagged.btn-primary {
  box-shadow: 0 0 0 2px #f59e0b, 0 0 12px var(--qc-primary-glow) !important;
}
@keyframes qcStarPop {
  0% { transform: translate(-50%, -5px) scale(0.3); opacity: 0; }
  100% { transform: translate(-50%, 0) scale(1); opacity: 1; }
}
.qc-exam-watermark {
  position: fixed; inset: 0; display: flex; align-items: center; justify-content: center;
  pointer-events: none; z-index: 1030; overflow: hidden; opacity: .075;
  transform: rotate(-24deg); color: currentColor; font-size: clamp(1.1rem, 2.2vw, 2rem);
  font-weight: 800; letter-spacing: .12em; text-align: center; user-select: none;
}
.qc-exam-watermark span { padding: 1rem 2rem; border: 2px solid currentColor; border-radius: 8px; }
.qc-flag-filter-tab {
  cursor: pointer;
  transition: all 0.2s ease;
  border: 1px solid rgba(255, 255, 255, 0.08);
}
.qc-flag-filter-tab.active {
  background: rgba(245, 158, 11, 0.2) !important;
  border-color: rgba(245, 158, 11, 0.6) !important;
  color: #fbbf24 !important;
}
.qc-flag-filter-all.active {
  background: var(--qc-surface-2) !important;
  border-color: rgba(255, 255, 255, 0.2) !important;
  color: #fff !important;
}
.cursor-pointer {
  cursor: pointer;
}
</style>

<div class="container-fluid px-lg-4 py-4" id="quizStudioContainer" data-one-question-mode="<?= (int)$securitySettings['one_question_per_page'] ?>">
  <?php if ($securitySettings['enable_watermark']): ?>
    <div class="qc-exam-watermark" aria-hidden="true"><span><?= e($me['name']) ?> · Attempt #<?= (int)$attempt['id'] ?></span></div>
  <?php endif; ?>
  
  <!-- Sticky Live Exam HUD -->
  <div class="qc-card p-3 mb-4 sticky-top shadow-lg qc-quiz-hud">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      
      <!-- Quiz Title & Tags -->
      <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">
        <span class="badge bg-surface-2 text-muted border px-2 py-1 flex-shrink-0">
          <i class="bi <?= e($quiz['category_icon'] ?: 'bi-folder') ?> text-amber me-1"></i><?= e($quiz['category_name']) ?>
        </span>
        <h5 class="fw-bold mb-0 text-truncate"><?= e($quiz['title']) ?></h5>
      </div>

      <!-- Controls: Fullscreen & Timer -->
      <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3">
        <button type="button" id="fullscreenToggleBtn" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-flex align-items-center gap-1" title="Toggle Fullscreen">
          <i class="bi bi-fullscreen" id="fsIcon"></i> <span class="small">Fullscreen</span>
        </button>

        <div class="d-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-surface-2 border border-warning border-opacity-25 shadow-sm">
          <i class="bi bi-clock-history text-amber fs-5"></i>
          <div>
            <div class="qc-timer fw-bold text-amber" id="qcTimer" style="font-family: monospace; font-size: 1.25rem; letter-spacing: 0.05em;">--:--</div>
          </div>
        </div>

        <button type="button" class="btn qc-btn-amber btn-sm shadow" data-bs-toggle="modal" data-bs-target="#confirmModal">
          <i class="bi bi-send-check me-1"></i> Submit
        </button>
      </div>

    </div>
    <div class="mt-3">
      <div class="d-flex justify-content-between small text-muted mb-1"><span id="qcCurrentQuestion">Question 1 of <?= count($questions) ?></span><span><?= count($questions) ?> questions</span></div>
      <div class="progress" style="height:5px;background:var(--qc-surface-2,rgba(128,128,128,.2))"><div id="qcQuestionProgress" class="progress-bar" role="progressbar" style="width:<?= count($questions) ? (100/count($questions)) : 0 ?>%" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= count($questions) ? round(100/count($questions)) : 0 ?>"></div></div>
    </div>
  </div>

  <form method="post" action="<?= e(base_url('submit_quiz.php')) ?>" id="quizForm" data-save-url="<?= e(base_url('ajax/save_answers.php')) ?>" data-event-url="<?= e(base_url('ajax/log_exam_event.php')) ?>" data-screenshot-url="<?= e(base_url('ajax/save_screenshot.php')) ?>" data-attempt-id="<?= (int)$attempt['id'] ?>" data-result-url="<?= e(base_url('result.php')) ?>" data-tab-monitor="<?= (int)$securitySettings['tab_monitor_enabled'] ?>" data-tab-threshold="<?= (int)$securitySettings['tab_monitor_threshold'] ?>" data-screenshot-deterrence="<?= (int)$securitySettings['enable_watermark'] ?>" data-webcam-enabled="<?= (int)$securitySettings['enable_webcam'] ?>" data-require-screen-share="<?= (int)($securitySettings['require_screen_share'] ?? 1) ?>">
    <input type="hidden" name="attempt_id" value="<?= (int)$attempt['id'] ?>">
    <?php if (!empty($securitySettings['enable_webcam'])): ?>
      <div class="qc-card p-3 mb-3 border-warning border-opacity-25">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div class="d-flex align-items-center gap-3">
            <video id="webcamPreview" autoplay muted playsinline class="rounded border d-none" style="width:88px;height:66px;object-fit:cover;background:#000;"></video>
            <div>
              <div class="fw-semibold"><i class="bi bi-webcam me-1 text-warning"></i> Webcam Proctoring Active</div>
              <div class="small text-muted">Periodic camera snapshots are saved securely for staff review during this assessment.</div>
              <div id="webcamStatus" class="small text-muted">Requesting camera access...</div>
            </div>
          </div>
          <button type="button" class="btn btn-outline-warning btn-sm d-none" id="enableWebcamBtn"><i class="bi bi-webcam me-1"></i> Enable Camera</button>
        </div>
      </div>
    <?php endif; ?>
    <?php $reqScreenShare = !empty($securitySettings['require_screen_share']); ?>
    <div class="qc-card p-3 mb-3 <?= $reqScreenShare ? 'border-warning border-opacity-50' : 'border-info border-opacity-25' ?>">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="flex-grow-1">
          <div class="fw-semibold">
            <i class="bi bi-display me-1 <?= $reqScreenShare ? 'text-warning' : 'text-info' ?>"></i>
            <?= $reqScreenShare ? 'Required Screen-Sharing Permission' : 'Optional screen capture' ?>
          </div>
          <div class="small text-muted">
            <?= $reqScreenShare
              ? 'Screen-sharing permission is required to view and answer questions in this assessment. Stopping screen sharing will pause and lock the exam.'
              : 'Screenshots are captured only after you choose Enable and approve the browser\'s screen-sharing prompt.' ?>
          </div>
          <div class="small text-muted mt-1">Status: <span id="screenCaptureState">Not enabled</span> · <span id="screenCaptureStatus">No screen is being captured.</span></div>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn <?= $reqScreenShare ? 'btn-warning text-dark fw-semibold' : 'btn-outline-info' ?> btn-sm" id="enableScreenCapture"><i class="bi bi-display me-1"></i> <?= $reqScreenShare ? 'Grant Screen Permission' : 'Enable' ?></button>
          <button type="button" class="btn btn-outline-secondary btn-sm d-none" id="stopScreenCapture">Stop sharing</button>
        </div>
      </div>
    </div>

    <?php if ($reqScreenShare): ?>
      <div id="qcScreenGate" class="qc-card p-4 p-md-5 text-center border-warning border-2 mb-4 shadow">
        <div class="qc-icon mx-auto mb-3 bg-warning bg-opacity-10 text-warning" style="width:64px;height:64px;font-size:1.8rem;">
          <i class="bi bi-display-fill"></i>
        </div>
        <h4 class="fw-bold mb-2">Screen-Sharing Permission Required</h4>
        <p class="text-muted mx-auto mb-3" style="max-width:520px;" id="qcScreenGateMsg">
          To start or continue this quiz, click the button below and select your screen/window in your browser's permission prompt.
        </p>
        <button type="button" class="btn qc-btn btn-lg px-4" id="qcStartScreenShareBtn">
          <i class="bi bi-shield-check me-2"></i>Allow Screen Sharing &amp; Open Quiz
        </button>
      </div>
    <?php endif; ?>

    <div id="qcQuizWorkspace" class="<?= $reqScreenShare ? 'd-none' : '' ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
      <p id="saveStatus" role="status" aria-live="polite" class="small text-muted mb-1">Answers are saved automatically.</p>
      <div class="d-flex flex-wrap gap-3 align-items-center">
        <?php if ($securitySettings['tab_monitor_enabled']): ?><span class="small text-muted" id="qcSecurityEvents">Tab/focus signals: <strong id="qcSecurityEventCount"><?= $eventCount ?></strong> / 2 (auto-submit on 2nd)</span><?php endif; ?>
        <?php if ($securitySettings['enable_watermark']): ?><span class="small text-muted">Screenshot/PrintScreen signals: <strong id="qcScreenshotAttemptCount"><?= $screenshotEventCount ?></strong> / 2</span><?php endif; ?>
      </div>
    </div>
    <?php if ($securitySettings['enable_policy_notice']): ?>
      <div class="alert alert-info py-2 px-3 small mb-3"><i class="bi bi-shield-lock me-1"></i> Examination policy: personal screenshots and unauthorized external recording are prohibited. QuizCraft screen captures are optional and are saved only after the student explicitly enables screen sharing and approves the browser prompt. Browser monitoring may record tab visibility or a reported Print Screen key, but cannot block operating-system screenshots or external recording applications.</div>
    <?php endif; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="quiz_id" value="<?= (int) $quiz['id'] ?>">
    <input type="hidden" name="auto_submitted" id="autoSubmitted" value="0">
    <input type="hidden" name="cheat_reason" id="cheatReason" value="">
    <input type="hidden" name="submit_source" id="submitSource" value="manual">

    <div class="row g-4">
      
      <!-- MAIN QUESTION CARD AREA -->
      <div class="col-lg-8">
        <?php foreach ($questions as $index => $q): ?>
          <div class="qc-card p-4 qc-question position-relative shadow-sm" data-index="<?= $index ?>" style="<?= (!$securitySettings['one_question_per_page'] || $index === 0) ? '' : 'display:none' ?>">
            
            <!-- Question Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1 fw-bold">
                  Question <?= $index + 1 ?> of <?= count($questions) ?>
                </span>
                <button type="button" class="btn btn-sm btn-outline-warning qc-flag-btn py-1 px-2 d-inline-flex align-items-center gap-1" data-index="<?= $index ?>" title="Mark / Flag for review">
                  <i class="bi bi-star qc-flag-icon"></i> <span class="flag-text">Flag for Review</span>
                </button>
                <?php $isBm = !empty($bookmarkedQids[(int)$q['id']]); ?>
                <button type="button" class="btn btn-sm <?= $isBm ? 'btn-info text-dark' : 'btn-outline-info' ?> qc-bookmark-btn py-1 px-2 d-inline-flex align-items-center gap-1" data-qid="<?= (int)$q['id'] ?>" title="Bookmark question for later review">
                  <i class="bi <?= $isBm ? 'bi-bookmark-fill' : 'bi-bookmark' ?>"></i> <span class="bm-text"><?= $isBm ? 'Bookmarked' : 'Bookmark' ?></span>
                </button>
              </div>
              <div class="d-flex gap-2 align-items-center">
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">+<?= (int) $q['marks'] ?> marks</span>
                <?php if (($q['negative_marks'] ?? 0) > 0): ?>
                  <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">-<?= (int) $q['negative_marks'] ?> negative</span>
                <?php endif; ?>
              </div>
            </div>

            <!-- Question Prompt Text -->
            <h4 class="fw-bold mb-4" style="line-height: 1.45;"><?= e($q['question_text']) ?></h4>

            <!-- Options Grid -->
            <div class="d-flex flex-column gap-3 mb-4">
              <?php $questionOptionOrder = qc_exam_option_order($q, $optionOrders[(string)(int)$q['id']] ?? $optionOrders[(int)$q['id']] ?? null); ?>
              <?php foreach ($questionOptionOrder as $displayIndex => $col):
                $displayKey = chr(65 + $displayIndex);
                $optionId = 'answer_' . (int) $q['id'] . '_' . $displayKey;
              ?>
                <label class="qc-option p-3 rounded d-flex align-items-center gap-3 cursor-pointer" for="<?= e($optionId) ?>">
                  <input id="<?= e($optionId) ?>" type="radio" class="form-check-input" name="answers[<?= (int) $q['id'] ?>]" value="<?= e($col) ?>" <?= ($savedAnswers[$q['id']] ?? null) === $col ? 'checked' : '' ?> aria-label="Option <?= $displayKey ?>">
                  <span class="key badge bg-surface-2 text-muted border fw-bold px-2 py-1" style="width: 32px; text-align: center; font-size: 0.95rem;"><?= $displayKey ?></span>
                  <span class="option-text fs-6 flex-grow-1"><?= e($q[$col]) ?></span>
                </label>
              <?php endforeach; ?>
            </div>

            <!-- Navigation & Actions Bar -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
              <div class="d-flex gap-2 align-items-center flex-wrap">
                <button type="button" class="btn qc-btn-ghost btn-sm qc-prev" <?= $index === 0 ? 'disabled' : '' ?>>
                  <i class="bi bi-arrow-left me-1"></i> Previous
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary qc-clear-btn" data-qid="<?= (int)$q['id'] ?>" title="Clear your selected answer for this question">
                  <i class="bi bi-x-circle me-1"></i> Clear
                </button>
                <button type="button" class="btn btn-sm btn-outline-warning qc-review-next-btn d-none" title="Jump to next flagged question to review">
                  <i class="bi bi-star-fill text-warning me-1"></i> Next Flagged <i class="bi bi-arrow-right ms-1"></i>
                </button>
              </div>

              <div>
                <?php if ($index === count($questions) - 1): ?>
                  <button type="button" class="btn qc-btn-amber btn-sm shadow" data-bs-toggle="modal" data-bs-target="#confirmModal">
                    <i class="bi bi-check2-circle me-1"></i> Review & Submit
                  </button>
                <?php else: ?>
                  <button type="button" class="btn qc-btn btn-sm qc-next">
                    Next <i class="bi bi-arrow-right ms-1"></i>
                  </button>
                <?php endif; ?>
              </div>
            </div>

          </div>
        <?php endforeach; ?>
      </div>

      <!-- SIDEBAR QUESTION PALETTE & INSTRUCTIONS -->
      <div class="col-lg-4">
        
        <div class="qc-card p-4 mb-4 shadow-sm">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-grid-3x3-gap text-amber me-2"></i>Question Palette</h6>
            <span class="badge bg-surface-2 text-muted border small"><span id="qcAnswered">0</span>/<?= count($questions) ?></span>
          </div>

          <!-- Quick Filter Tabs: All vs Flagged to Review -->
          <div class="d-flex align-items-center gap-1 mb-3 p-1 rounded bg-surface-2" style="border: 1px solid rgba(255,255,255,0.06);">
            <button type="button" class="btn btn-sm py-1 px-2 flex-grow-1 qc-flag-filter-all active fw-semibold text-white" id="filterAllBtn" style="font-size: 0.78rem;">
              All (<?= count($questions) ?>)
            </button>
            <button type="button" class="btn btn-sm py-1 px-2 flex-grow-1 qc-flag-filter-tab fw-semibold text-warning" id="filterFlaggedBtn" style="font-size: 0.78rem;" title="View flagged questions to review">
              <i class="bi bi-star-fill text-warning me-1"></i>Flagged to Review (<span id="qcFilterFlaggedCount">0</span>)
            </button>
          </div>

          <!-- Alert shown when filtering flagged questions and none exist -->
          <div id="noFlaggedAlert" class="alert alert-warning py-2 px-3 small mb-3 d-none text-center" style="font-size: 0.78rem;">
            <i class="bi bi-info-circle me-1"></i> No questions flagged yet. Click <strong class="text-white">Flag for Review</strong> on any question.
          </div>

          <div class="qc-palette d-flex flex-wrap gap-2 mb-3" id="qcPalette">
            <?php foreach ($questions as $index => $q): ?>
              <button type="button" 
                      class="btn btn-sm btn-outline-secondary qc-palette-btn" 
                      data-goto="<?= $index ?>" 
                      data-qid="<?= (int) $q['id'] ?>"
                      title="Question <?= $index + 1 ?>">
                <!-- Small star positioned directly above the question number -->
                <span class="qc-flag-star" title="Flagged for review">
                  <i class="bi bi-star-fill"></i>
                </span>
                <span class="qc-palette-num"><?= $index + 1 ?></span>
              </button>
            <?php endforeach; ?>
          </div>

          <!-- Quick action button to review flagged questions -->
          <div id="quickReviewAction" class="mb-3 d-none">
            <button type="button" class="btn btn-sm btn-warning w-100 py-1 text-dark fw-bold d-flex align-items-center justify-content-center gap-2 shadow-sm" id="quickReviewBtn">
              <i class="bi bi-star-fill"></i> Review Flagged Questions (<span id="quickReviewCount">0</span>)
            </button>
          </div>

          <!-- Palette Legend -->
          <div class="p-2 rounded bg-surface-2 small mb-3">
            <div class="row g-2 text-muted" style="font-size: 0.76rem;">
              <div class="col-6"><span class="d-inline-block rounded-circle bg-success me-1" style="width:8px;height:8px;"></span> Answered (<span id="legendAnswered">0</span>)</div>
              <div class="col-6"><span class="d-inline-block rounded-circle bg-secondary me-1" style="width:8px;height:8px;"></span> Unanswered (<span id="legendUnanswered"><?= count($questions) ?></span>)</div>
              <div class="col-6 cursor-pointer" id="legendFlaggedClickable" title="Click to review flagged questions">
                <i class="bi bi-star-fill text-warning me-1" style="font-size:0.75rem;"></i> Flagged (<span id="legendFlagged" class="text-warning fw-bold">0</span>)
              </div>
              <div class="col-6"><span class="d-inline-block rounded-circle bg-primary me-1" style="width:8px;height:8px;"></span> Active</div>
            </div>
          </div>

          <!-- Summary Metrics -->
          <div class="d-flex justify-content-between small text-muted mb-1">
            <span>Total Marks:</span><span class="fw-bold text-white"><?= (int) $totalMarks ?></span>
          </div>
          <div class="d-flex justify-content-between small text-muted mb-3">
            <span>Passing Grade:</span><span class="fw-bold text-success"><?= (int) $quiz['pass_percentage'] ?>%</span>
          </div>

          <button type="button" class="btn qc-btn-amber w-100 py-2 shadow" data-bs-toggle="modal" data-bs-target="#confirmModal">
            <i class="bi bi-send-check me-1"></i> Submit Assessment
          </button>
        </div>

        <!-- Shortcuts Card -->
        <div class="qc-card p-3 text-muted small shadow-sm">
          <h6 class="fw-bold mb-2 text-white"><i class="bi bi-keyboard text-amber me-2"></i>Keyboard Shortcuts</h6>
          <ul class="list-unstyled mb-0 d-flex flex-column gap-1" style="font-size: 0.78rem;">
            <li><kbd class="bg-dark text-white border">A</kbd> <kbd class="bg-dark text-white border">B</kbd> <kbd class="bg-dark text-white border">C</kbd> <kbd class="bg-dark text-white border">D</kbd> &rarr; Select Option</li>
            <li><kbd class="bg-dark text-white border">&rarr;</kbd> Next &middot; <kbd class="bg-dark text-white border">&larr;</kbd> Previous</li>
            <li><kbd class="bg-dark text-white border">F</kbd> &rarr; Flag / Mark for Review</li>
          </ul>
        </div>

      </div>

    </div>

    <!-- Submit Confirmation Modal -->
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-body p-4 text-center">
            <div class="qc-icon qc-icon-amber mx-auto mb-3" style="width: 58px; height: 58px; font-size: 1.6rem;">
              <i class="bi bi-question-diamond-fill text-amber"></i>
            </div>
            <h4 class="fw-bold mb-2">Submit Quiz Assessment?</h4>
            <p class="text-muted small mb-3">
              You have answered <strong id="qcModalAnswered" class="text-success">0</strong> of <strong class="text-white"><?= count($questions) ?></strong> questions.<br>
              (<span id="qcModalUnanswered" class="text-warning">0</span> remaining &middot; <span id="qcModalFlagged" class="text-info">0</span> flagged)
            </p>
            <div id="modalFlaggedAlert" class="alert alert-warning py-2 px-3 small mb-3 text-start d-none" style="border-left: 4px solid #f59e0b;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <i class="bi bi-star-fill text-warning me-1"></i>
                  <span>You have <strong id="modalFlaggedNum">0</strong> question(s) flagged for review.</span>
                </div>
                <button type="button" class="btn btn-warning btn-sm py-1 px-2 text-dark fw-bold" id="modalReviewFlaggedBtn" data-bs-dismiss="modal">
                  <i class="bi bi-eye me-1"></i> Review Now
                </button>
              </div>
            </div>
            <p class="text-muted small mb-4">You cannot change your answers after submission. Your score, XP, and detailed explanations will be calculated immediately.</p>
            <div class="d-flex gap-2 justify-content-center">
              <button type="button" class="btn qc-btn-ghost btn-sm px-3" data-bs-dismiss="modal">Keep Working</button>
              <button type="submit" form="quizForm" class="btn qc-btn btn-sm px-4 shadow">Confirm & Submit</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tab / App Switch Anti-Cheat Modal -->
    <div class="modal fade" id="tabWarningModal" tabindex="-1" data-bs-backdrop="static">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger border-2">
          <div class="modal-body p-4 text-center">
            <div class="qc-icon mx-auto mb-3 bg-danger bg-opacity-10 text-danger" style="width: 58px; height: 58px; font-size: 1.6rem;">
              <i class="bi bi-shield-slash-fill"></i>
            </div>
            <h5 class="fw-bold text-danger mb-2">Security Warning: Tab Switch Detected</h5>
            <p class="text-muted small mb-3">
              Warning: You switched away from the examination window. This activity signal has been recorded for your teacher to review. Switching tabs does not automatically submit or disqualify your examination.
            </p>
            <button type="button" class="btn btn-danger btn-sm px-4" data-bs-dismiss="modal">I Understand</button>
          </div>
        </div>
      </div>
    </div>

  </div><!-- /#qcQuizWorkspace -->
  </form>
</div>

<script>
(function () {
  var cards = Array.prototype.slice.call(document.querySelectorAll('.qc-question'));
  var palette = Array.prototype.slice.call(document.querySelectorAll('#qcPalette button'));
  var flaggedQuestions = {};
  var current = 0;
  var currentFilter = 'all';
  var oneQuestionMode = document.getElementById('quizStudioContainer').dataset.oneQuestionMode === '1';

  var deadlineMs = <?= (int) $_SESSION['attempt'][$quizId]['deadline'] ?> * 1000;
  var serverNow  = <?= time() ?> * 1000;
  var offset     = Date.now() - serverNow;

  var form = document.getElementById('quizForm');
  var timerEl = document.getElementById('qcTimer');

  var submitting = false;
  var tabWarnings = 0;
  var leaveLocked = false;
  var warningModal = null;

  function autoSubmit(reason) {
    if (submitting) return;
    submitting = true;
    document.getElementById('autoSubmitted').value = '1';
    var cr = document.getElementById('cheatReason');
    if (cr) cr.value = reason || 'auto';
    var source = document.getElementById('submitSource');
    if (source) {
      source.value = (reason === 'timeout') ? 'timeout' : 'auto';
    }
    if (typeof form.requestSubmit === 'function') form.requestSubmit();
    else form.submit();
  }

  function getFlaggedIndices() {
    return Object.keys(flaggedQuestions)
      .map(function(k){ return parseInt(k, 10); })
      .filter(function(idx){ return !!flaggedQuestions[idx]; })
      .sort(function(a,b){ return a - b; });
  }

  /* Question Navigation */
  function show(index) {
    if (index < 0 || index >= cards.length) return;
    if (window.qcSaveAnswers) window.qcSaveAnswers();
    if (oneQuestionMode && cards[current]) cards[current].style.display = 'none';
    current = index;
    if (oneQuestionMode) cards[current].style.display = '';
    else {
      cards.forEach(function(card) { card.style.display = ''; });
      cards[current].scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    var progressLabel = document.getElementById('qcCurrentQuestion');
    var progressBar = document.getElementById('qcQuestionProgress');
    if (progressLabel) progressLabel.textContent = 'Question ' + (current + 1) + ' of ' + cards.length;
    if (progressBar) {
      var pct = Math.round(((current + 1) / cards.length) * 100);
      progressBar.style.width = pct + '%';
      progressBar.setAttribute('aria-valuenow', String(pct));
    }

    palette.forEach(function (btn, i) {
      var isCurrent = (i === current);
      btn.classList.toggle('btn-primary', isCurrent);
      if (isCurrent) {
        btn.style.boxShadow = '0 0 12px var(--qc-primary-glow)';
      } else {
        btn.style.boxShadow = '';
      }
    });

    // Update flag button on active card
    var currentFlagBtn = cards[current].querySelector('.qc-flag-btn');
    if (currentFlagBtn) {
      var isFlagged = !!flaggedQuestions[current];
      currentFlagBtn.classList.toggle('btn-warning', isFlagged);
      currentFlagBtn.classList.toggle('text-dark', isFlagged);
      currentFlagBtn.classList.toggle('fw-bold', isFlagged);
      currentFlagBtn.classList.toggle('btn-outline-warning', !isFlagged);
      var icon = currentFlagBtn.querySelector('.qc-flag-icon');
      if (icon) icon.className = isFlagged ? 'bi bi-star-fill qc-flag-icon' : 'bi bi-star qc-flag-icon';
      var text = currentFlagBtn.querySelector('.flag-text');
      if (text) text.textContent = isFlagged ? 'Flagged for Review' : 'Flag for Review';
    }

    // Toggle next flagged button visibility on cards
    var flaggedIndices = getFlaggedIndices();
    document.querySelectorAll('.qc-review-next-btn').forEach(function(btn){
      if (flaggedIndices.length > 0) {
        btn.classList.remove('d-none');
      } else {
        btn.classList.add('d-none');
      }
    });

    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function applyPaletteFilter(filter) {
    currentFilter = filter;
    var flaggedIndices = getFlaggedIndices();

    var filterAllBtn = document.getElementById('filterAllBtn');
    var filterFlaggedBtn = document.getElementById('filterFlaggedBtn');
    var noFlaggedAlert = document.getElementById('noFlaggedAlert');

    if (filter === 'flagged') {
      if (filterAllBtn) {
        filterAllBtn.classList.remove('active', 'text-white');
        filterAllBtn.classList.add('text-muted');
      }
      if (filterFlaggedBtn) {
        filterFlaggedBtn.classList.add('active');
      }
      
      if (flaggedIndices.length === 0) {
        if (noFlaggedAlert) noFlaggedAlert.classList.remove('d-none');
        palette.forEach(function (btn) { btn.style.display = 'none'; });
      } else {
        if (noFlaggedAlert) noFlaggedAlert.classList.add('d-none');
        palette.forEach(function (btn, i) {
          btn.style.display = flaggedQuestions[i] ? '' : 'none';
        });
      }
    } else {
      if (filterAllBtn) {
        filterAllBtn.classList.add('active', 'text-white');
        filterAllBtn.classList.remove('text-muted');
      }
      if (filterFlaggedBtn) {
        filterFlaggedBtn.classList.remove('active');
      }
      if (noFlaggedAlert) noFlaggedAlert.classList.add('d-none');
      palette.forEach(function (btn) { btn.style.display = ''; });
    }
  }

  function jumpToFirstFlagged() {
    var flaggedIndices = getFlaggedIndices();
    if (flaggedIndices.length > 0) {
      show(flaggedIndices[0]);
    }
  }

  function jumpToNextFlagged() {
    var flaggedIndices = getFlaggedIndices();
    if (flaggedIndices.length === 0) return;
    for (var i = 0; i < flaggedIndices.length; i++) {
      if (flaggedIndices[i] > current) {
        show(flaggedIndices[i]);
        return;
      }
    }
    // Loop back to the first flagged question
    show(flaggedIndices[0]);
  }

  function refreshProgress() {
    var answered = 0;
    var flaggedCount = 0;

    palette.forEach(function (btn, i) {
      var qid = btn.getAttribute('data-qid');
      var checked = document.querySelector('input[name="answers[' + qid + ']"]:checked');
      var isFlagged = !!flaggedQuestions[i];
      var starSpan = btn.querySelector('.qc-flag-star');

      if (checked) answered++;
      if (isFlagged) flaggedCount++;

      // Show/hide star above the question number
      if (starSpan) {
        starSpan.style.display = isFlagged ? 'block' : 'none';
      }

      btn.classList.toggle('is-flagged', isFlagged);
      btn.classList.remove('btn-success', 'btn-outline-secondary');

      if (checked) {
        btn.classList.add('btn-success');
      } else {
        btn.classList.add('btn-outline-secondary');
      }

      if (isFlagged) {
        btn.style.borderColor = '#f59e0b';
      } else {
        btn.style.borderColor = '';
      }
    });

    var remaining = cards.length - answered;
    document.getElementById('qcAnswered').textContent = answered;
    document.getElementById('legendAnswered').textContent = answered;
    document.getElementById('legendUnanswered').textContent = remaining;
    document.getElementById('legendFlagged').textContent = flaggedCount;

    var filterFlaggedCount = document.getElementById('qcFilterFlaggedCount');
    if (filterFlaggedCount) filterFlaggedCount.textContent = flaggedCount;

    var quickReviewAction = document.getElementById('quickReviewAction');
    var quickReviewCount = document.getElementById('quickReviewCount');
    if (quickReviewAction && quickReviewCount) {
      if (flaggedCount > 0) {
        quickReviewAction.classList.remove('d-none');
        quickReviewCount.textContent = flaggedCount;
      } else {
        quickReviewAction.classList.add('d-none');
      }
    }

    var modalFlaggedAlert = document.getElementById('modalFlaggedAlert');
    var modalFlaggedNum = document.getElementById('modalFlaggedNum');
    if (modalFlaggedAlert && modalFlaggedNum) {
      if (flaggedCount > 0) {
        modalFlaggedAlert.classList.remove('d-none');
        modalFlaggedNum.textContent = flaggedCount;
      } else {
        modalFlaggedAlert.classList.add('d-none');
      }
    }

    var modalAnswered = document.getElementById('qcModalAnswered');
    if (modalAnswered) modalAnswered.textContent = answered;
    var modalUnanswered = document.getElementById('qcModalUnanswered');
    if (modalUnanswered) modalUnanswered.textContent = remaining;
    var modalFlagged = document.getElementById('qcModalFlagged');
    if (modalFlagged) modalFlagged.textContent = flaggedCount;

    // Update next flagged buttons on cards
    document.querySelectorAll('.qc-review-next-btn').forEach(function(btn){
      if (flaggedCount > 0) {
        btn.classList.remove('d-none');
      } else {
        btn.classList.add('d-none');
      }
    });

    if (currentFilter === 'flagged') {
      applyPaletteFilter('flagged');
    }
  }

  // Radio input change
  document.querySelectorAll('.qc-option input').forEach(function (input) {
    input.addEventListener('change', function () {
      document.querySelectorAll('input[name="' + input.name + '"]').forEach(function (i) {
        var op = i.closest('.qc-option');
        if (op) {
          op.classList.remove('border-primary', 'bg-surface-2');
          var keyBadge = op.querySelector('.key');
          if (keyBadge) { keyBadge.classList.remove('bg-primary', 'text-white'); keyBadge.classList.add('bg-surface-2', 'text-muted'); }
        }
      });
      var selectedOp = input.closest('.qc-option');
      if (selectedOp) {
        selectedOp.classList.add('border-primary', 'bg-surface-2');
        var keyBadge = selectedOp.querySelector('.key');
        if (keyBadge) { keyBadge.classList.remove('bg-surface-2', 'text-muted'); keyBadge.classList.add('bg-primary', 'text-white'); }
      }
      refreshProgress();
    });
  });

  // Make the full option row select its radio, including on browsers that
  // treat visually-hidden inputs inconsistently inside labels.
  document.querySelectorAll('.qc-option').forEach(function (option) {
    option.addEventListener('click', function (event) {
      if (event.target.closest('button, a')) return;
      var input = option.querySelector('input[type="radio"]');
      if (input && !input.checked) {
        input.checked = true;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      }
    });
  });

  // Clear answer
  document.querySelectorAll('.qc-clear-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var qid = btn.getAttribute('data-qid');
      var checked = document.querySelector('input[name="answers[' + qid + ']"]:checked');
      if (checked) {
        checked.checked = false;
        var op = checked.closest('.qc-option');
        if (op) {
          op.classList.remove('border-primary', 'bg-surface-2');
          var keyBadge = op.querySelector('.key');
          if (keyBadge) { keyBadge.classList.remove('bg-primary', 'text-white'); keyBadge.classList.add('bg-surface-2', 'text-muted'); }
        }
        refreshProgress();
        if (window.qcSaveAnswers) window.qcSaveAnswers();
      }
    });
  });

  // Flag toggle button on question card
  document.querySelectorAll('.qc-flag-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var idx = parseInt(btn.getAttribute('data-index'), 10);
      flaggedQuestions[idx] = !flaggedQuestions[idx];
      var isFlagged = !!flaggedQuestions[idx];

      btn.classList.toggle('btn-warning', isFlagged);
      btn.classList.toggle('text-dark', isFlagged);
      btn.classList.toggle('fw-bold', isFlagged);
      btn.classList.toggle('btn-outline-warning', !isFlagged);
      var icon = btn.querySelector('.qc-flag-icon');
      if (icon) icon.className = isFlagged ? 'bi bi-star-fill qc-flag-icon' : 'bi bi-star qc-flag-icon';
      var flagText = btn.querySelector('.flag-text');
      if (flagText) flagText.textContent = isFlagged ? 'Flagged for Review' : 'Flag for Review';

      refreshProgress();
    });
  });

  // Next / Previous navigation
  document.querySelectorAll('.qc-next').forEach(function (b) {
    b.addEventListener('click', function () { show(current + 1); });
  });
  document.querySelectorAll('.qc-prev').forEach(function (b) {
    b.addEventListener('click', function () { show(current - 1); });
  });

  // Review next flagged question buttons
  document.querySelectorAll('.qc-review-next-btn').forEach(function (b) {
    b.addEventListener('click', function () { jumpToNextFlagged(); });
  });

  // Question palette click
  palette.forEach(function (btn) {
    btn.addEventListener('click', function () {
      show(parseInt(btn.getAttribute('data-goto'), 10));
    });
  });

  // Filter Buttons
  var filterAllBtn = document.getElementById('filterAllBtn');
  if (filterAllBtn) {
    filterAllBtn.addEventListener('click', function () {
      applyPaletteFilter('all');
    });
  }
  var filterFlaggedBtn = document.getElementById('filterFlaggedBtn');
  if (filterFlaggedBtn) {
    filterFlaggedBtn.addEventListener('click', function () {
      applyPaletteFilter('flagged');
      jumpToFirstFlagged();
    });
  }
  var legendFlaggedClickable = document.getElementById('legendFlaggedClickable');
  if (legendFlaggedClickable) {
    legendFlaggedClickable.addEventListener('click', function () {
      applyPaletteFilter('flagged');
      jumpToFirstFlagged();
    });
  }

  // Quick Review button in palette card
  var quickReviewBtn = document.getElementById('quickReviewBtn');
  if (quickReviewBtn) {
    quickReviewBtn.addEventListener('click', function () {
      applyPaletteFilter('flagged');
      jumpToFirstFlagged();
    });
  }

  // Review Flagged from Submit Modal
  var modalReviewFlaggedBtn = document.getElementById('modalReviewFlaggedBtn');
  if (modalReviewFlaggedBtn) {
    modalReviewFlaggedBtn.addEventListener('click', function () {
      applyPaletteFilter('flagged');
      jumpToFirstFlagged();
    });
  }

  // Fullscreen toggle
  var fsBtn = document.getElementById('fullscreenToggleBtn');
  if (fsBtn) {
    fsBtn.addEventListener('click', function () {
      if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen().catch(function(){});
        document.getElementById('fsIcon').className = 'bi bi-fullscreen-exit';
      } else {
        document.exitFullscreen().catch(function(){});
        document.getElementById('fsIcon').className = 'bi bi-fullscreen';
      }
    });
  }

  // Keyboard Shortcuts
  document.addEventListener('keydown', function (e) {
    if (['INPUT', 'TEXTAREA'].indexOf(e.target.tagName) !== -1) return;
    var k = e.key.toUpperCase();
    if (['A', 'B', 'C', 'D'].indexOf(k) !== -1) {
      var currentCard = cards[current];
      if (currentCard) {
        var targetRadio = null;
        currentCard.querySelectorAll('input[type="radio"]').forEach(function(radio) {
          var label = radio.closest('label');
          var visibleKey = label && label.querySelector('.key') ? label.querySelector('.key').textContent.trim() : '';
          if (visibleKey === k) targetRadio = radio;
        });
        if (targetRadio) {
          targetRadio.checked = true;
          targetRadio.dispatchEvent(new Event('change', { bubbles: true }));
        }
      }
    } else if (e.key === 'ArrowRight') {
      show(current + 1);
    } else if (e.key === 'ArrowLeft') {
      show(current - 1);
    } else if (k === 'F') {
      var currentCard = cards[current];
      if (currentCard) {
        var flagBtn = currentCard.querySelector('.qc-flag-btn');
        if (flagBtn) flagBtn.click();
      }
    }
  });

  // Timer Countdown
  function tick() {
    if (submitting) return;
    var remaining = Math.max(0, Math.floor((deadlineMs + offset - Date.now()) / 1000));
    var m = String(Math.floor(remaining / 60)).padStart(2, '0');
    var s = String(remaining % 60).padStart(2, '0');
    timerEl.textContent = m + ':' + s;
    if (remaining <= 120) {
      timerEl.className = 'qc-timer fw-bold text-danger animate-pulse';
    }

    if (remaining <= 0) {
      autoSubmit('timeout');
      return;
    }
    setTimeout(tick, 1000);
  }

  // Browser visibility/focus are activity signals, not proof of misconduct.
  var tabMonitoringEnabled = form.dataset.tabMonitor === '1';
  var screenshotDeterrenceEnabled = form.dataset.screenshotDeterrence === '1';
  var eventCountEl = document.getElementById('qcSecurityEventCount');
  var eventCount = eventCountEl ? parseInt(eventCountEl.textContent, 10) || 0 : 0;
  var lastHiddenAt = 0;
  var lastEventAt = {};
  var warningModal = null;
  var pageLeaving = false;
  var hiddenSignalTimer = null;
  var blurSignalTimer = null;

  // A normal form submission or page navigation is not a tab-switch event.
  form.addEventListener('submit', function () {
    submitting = true;
    pageLeaving = true;
    if (hiddenSignalTimer) clearTimeout(hiddenSignalTimer);
    if (blurSignalTimer) clearTimeout(blurSignalTimer);
  });
  window.addEventListener('pagehide', function () {
    pageLeaving = true;
    if (hiddenSignalTimer) clearTimeout(hiddenSignalTimer);
    if (blurSignalTimer) clearTimeout(blurSignalTimer);
  });

  async function recordExamEvent(eventType, metadata) {
    if (submitting) return;
    var now = Date.now();
    if (lastEventAt[eventType] && (now - lastEventAt[eventType]) < 1800) return;
    lastEventAt[eventType] = now;
    try {
      var response = await fetch(form.dataset.eventUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        keepalive: true,
        body: JSON.stringify({
          csrf_token: form.querySelector('input[name="csrf_token"]').value,
          attempt_id: Number(form.dataset.attemptId),
          event_type: eventType,
          metadata: metadata || {}
        })
      });
      var result = await response.json();
      if (response.ok && result.success) {
        eventCount = Number(result.event_count || eventCount);
        if (eventCountEl) eventCountEl.textContent = String(eventCount);
      }
    } catch (err) {
      // Monitoring failures must never interrupt answer autosave or the examination.
    }
  }

  function showTabWarning(count) {
    try {
      var modalEl = document.getElementById('tabWarningModal');
      if (modalEl) {
        var bodyEl = modalEl.querySelector('.modal-body p');
        if (bodyEl) bodyEl.textContent = 'Warning (' + count + '/2): Tab switching is not allowed during this quiz. On the 2nd tab switch, your quiz will be automatically submitted.';
        if (!warningModal) warningModal = new bootstrap.Modal(modalEl);
        warningModal.show();
      }
    } catch (err) {}
  }

  // Privacy blackout overlay for screenshot / PrintScreen deterrence
  var blackoutEl = document.createElement('div');
  blackoutEl.id = 'qcPrivacyBlackout';
  blackoutEl.style.cssText = 'position:fixed;inset:0;background:#000;color:#fff;z-index:99999;display:none;align-items:center;justify-content:center;text-align:center;padding:2rem;';
  blackoutEl.innerHTML = '<div style="max-width:460px;"><i class="bi bi-shield-exclamation text-warning" style="font-size:3rem;"></i><h3 class="mt-3">Screenshot Detected</h3><p class="text-light" id="qcBlackoutMsg">Screenshots are prohibited during this exam. A 2nd attempt will auto-submit your quiz.</p><button type="button" class="btn btn-warning mt-2" id="qcBlackoutClose">Resume Exam</button></div>';
  document.body.appendChild(blackoutEl);
  document.getElementById('qcBlackoutClose').addEventListener('click', function () {
    blackoutEl.style.display = 'none';
  });

  var tabSwitchStrikes = eventCount;
  var screenshotStrikes = Number(document.getElementById('qcScreenshotAttemptCount')?.textContent || 0);
  function isExamGateLocked() {
    var g = document.getElementById('qcScreenGate');
    return !!(g && !g.classList.contains('d-none'));
  }

  if (tabMonitoringEnabled) {
    document.addEventListener('visibilitychange', function () {
      if (isExamGateLocked() || window.__qcPermissionPromptActive) return;
      if (document.visibilityState === 'hidden') {
        if (hiddenSignalTimer) clearTimeout(hiddenSignalTimer);
        hiddenSignalTimer = setTimeout(function () {
          if (!pageLeaving && !isExamGateLocked() && !window.__qcPermissionPromptActive && document.visibilityState === 'hidden') {
            lastHiddenAt = Date.now();
            tabSwitchStrikes++;
            if (eventCountEl) eventCountEl.textContent = String(tabSwitchStrikes);
            recordExamEvent('tab_hidden', { signal: 'page_visibility' });
            if (tabSwitchStrikes >= 2) {
              document.getElementById('autoSubmitted').value = '1';
              document.getElementById('cheatReason').value = 'Tab switch limit exceeded (2/2)';
              autoSubmit('auto');
            }
          }
        }, 300);
      } else {
        if (hiddenSignalTimer) clearTimeout(hiddenSignalTimer);
        if (lastHiddenAt > 0) {
          if (tabSwitchStrikes < 2) showTabWarning(tabSwitchStrikes);
          lastHiddenAt = 0;
        }
      }
    });
    window.addEventListener('blur', function () {
      if (isExamGateLocked() || window.__qcPermissionPromptActive) return;
      if (blurSignalTimer) clearTimeout(blurSignalTimer);
      blurSignalTimer = setTimeout(function () {
        if (!pageLeaving && !isExamGateLocked() && !window.__qcPermissionPromptActive && document.visibilityState === 'visible') {
          // Record supplementary blur signal without auto-submitting on browser dialogs/notifications.
          recordExamEvent('window_blur', { signal: 'window_blur' });
        }
      }, 450);
    });
    window.addEventListener('focus', function () {
      if (blurSignalTimer) clearTimeout(blurSignalTimer);
    });
  }

  if (screenshotDeterrenceEnabled) {
    function handleScreenshotStrike() {
      screenshotStrikes++;
      var ssEl = document.getElementById('qcScreenshotAttemptCount');
      if (ssEl) ssEl.textContent = String(screenshotStrikes);
      recordExamEvent('print_screen_key', { signal: 'browser_keydown' });
      if (screenshotStrikes >= 2) {
        blackoutEl.style.display = 'flex';
        document.getElementById('qcBlackoutMsg').textContent = '2nd screenshot attempt detected. Submitting your quiz automatically...';
        document.getElementById('autoSubmitted').value = '1';
        document.getElementById('cheatReason').value = 'Screenshot attempt limit exceeded (2/2)';
        setTimeout(function () { autoSubmit('auto'); }, 600);
      } else {
        blackoutEl.style.display = 'flex';
      }
    }
    document.addEventListener('keydown', function (e) {
      if (e.key === 'PrintScreen' || (e.ctrlKey && e.shiftKey && e.key.toUpperCase() === 'S') || (e.metaKey && e.shiftKey && (e.key === '3' || e.key === '4' || e.key.toUpperCase() === 'S'))) {
        e.preventDefault();
        handleScreenshotStrike();
      }
    });
  }

  // Mid-quiz bookmark toggle
  document.querySelectorAll('.qc-bookmark-btn').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      var qid = btn.dataset.qid;
      var csrf = form.querySelector('input[name="csrf_token"]').value;
      var fd = new FormData();
      fd.append('question_id', qid);
      fd.append('csrf_token', csrf);
      try {
        var r = await fetch(<?= json_encode(base_url('toggle_bookmark.php')) ?>, { method: 'POST', body: fd });
        var j = await r.json();
        if (j && j.ok) {
          var icon = btn.querySelector('i');
          var txt = btn.querySelector('.bm-text');
          if (j.bookmarked) {
            btn.className = 'btn btn-sm btn-info text-dark qc-bookmark-btn py-1 px-2 d-inline-flex align-items-center gap-1';
            if (icon) icon.className = 'bi bi-bookmark-fill';
            if (txt) txt.textContent = 'Bookmarked';
          } else {
            btn.className = 'btn btn-sm btn-outline-info qc-bookmark-btn py-1 px-2 d-inline-flex align-items-center gap-1';
            if (icon) icon.className = 'bi bi-bookmark';
            if (txt) txt.textContent = 'Bookmark';
          }
        }
      } catch (e) {}
    });
  });

  // No JavaScript handler can block OS screenshots or external screen-recording software.
  // Refresh and normal page navigation do not force submission; the server retains the deadline.

  show(0);
  refreshProgress();
  tick();
})();
</script>

<script src="<?= e(base_url('assets/js/quiz-save.js')) ?>?v=<?= filemtime(__DIR__ . '/assets/js/quiz-save.js') ?>"></script>
<script src="<?= e(base_url('assets/js/quiz-capture.js')) ?>?v=<?= filemtime(__DIR__ . '/assets/js/quiz-capture.js') ?>"></script>
<script src="<?= e(base_url('assets/js/quiz-webcam.js')) ?>?v=<?= filemtime(__DIR__ . '/assets/js/quiz-webcam.js') ?>"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
