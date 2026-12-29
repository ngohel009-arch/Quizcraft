<?php
/**
 * QuizCraft - AI Study Tutor
 * Full-width, real-time conversational AI study assistant with Image / Photo
 * upload, clipboard image pasting, multi-turn memory, speech-to-text, and audio narration.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/ai.php';
require_login();

$user = current_user();
$uid = (int) $user['id'];
$userClass = $user['class'] ?: 'secondary school';
$usageInfo = ai_get_usage_info($conn, $uid);
$usedToday = (int) $usageInfo['used'];
$dailyLimit = (int) $usageInfo['total_limit'];
$baseLimit = (int) $usageInfo['base_limit'];
$bonusLimit = (int) $usageInfo['bonus'];
$userCoins = (int) $usageInfo['coins'];
$coinPackages = ai_get_coin_packages();
$passPrice = defined('AI_UNLIMITED_PASS_PRICE') ? (int) AI_UNLIMITED_PASS_PRICE : 1;

// Study Modes Definitions
$modes = [
    'explain' => [
        'title' => 'Explain Simply',
        'icon'  => 'bi-lightbulb-fill',
        'badge' => 'Concept',
        'desc'  => 'Simple analogies & 3-point recap',
        'system' => "Explain the concept clearly and intuitively for a student of {$userClass}. Use short paragraphs, a simple relatable real-world example, and finish with a 3-point bulleted recap."
    ],
    'steps' => [
        'title' => 'Step-by-Step Solver',
        'icon'  => 'bi-list-ol',
        'badge' => 'Problem',
        'desc'  => 'Numbered working & final answer',
        'system' => "Solve the problem step-by-step. Number every step clearly (Step 1, Step 2...), show all formulas and mathematical workings, and clearly highlight the Final Answer on a separate line."
    ],
    'summary' => [
        'title' => 'Revision Notes',
        'icon'  => 'bi-journal-bookmark-fill',
        'badge' => 'Summary',
        'desc'  => 'Formulas, high-yield bullets & traps',
        'system' => "Provide concise, high-yield revision notes on the topic. Include: 1) Core Definition, 2) Key Concepts & Formulas, and 3) Common Exam Pitfalls & Mistakes to Avoid."
    ],
    'practice' => [
        'title' => 'Practice MCQs',
        'icon'  => 'bi-patch-question-fill',
        'badge' => 'Quiz',
        'desc'  => '5 custom MCQs with answer keys',
        'system' => "Create 4-5 high-quality multiple choice questions (A, B, C, D) testing key points of this topic. Below all the questions, provide a clear Answer Key with concise explanations for each correct answer."
    ],
    'flashcards' => [
        'title' => 'Flashcard Drill',
        'icon'  => 'bi-card-checklist',
        'badge' => 'Recall',
        'desc'  => 'Rapid Q&A for exam memory',
        'system' => "Create 5 rapid-fire flashcard pairs (Front: Question/Prompt, Back: Concise Answer) designed for rapid memorization and exam revision."
    ]
];

// Handle AJAX Request or Standard Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'chat';
    $isAjax = !empty($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

    // Action: Clear History (Only clears conversation bubbles; NEVER resets daily usage quota)
    if ($action === 'clear') {
        csrf_verify();
        db_exec($conn, 'DELETE FROM ai_chats WHERE user_id = ?', 'i', [$uid]);
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'message' => 'History cleared.']);
            exit;
        }
        set_flash('success', 'AI chat history cleared.');
        redirect(base_url('ai_tutor.php'));
    }

    // Action: Extend AI Limit with Coins
    if ($action === 'extend_limit' || $action === 'buy_quota') {
        if ($isAjax) {
            header('Content-Type: application/json');
        }
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
            $msg = 'Session expired. Please refresh the page.';
            if ($isAjax) {
                http_response_code(419);
                echo json_encode(['ok' => false, 'error' => $msg]);
                exit;
            }
            set_flash('danger', $msg);
            redirect(base_url('ai_tutor.php'));
        }

        $packageKey = trim($_POST['package'] ?? '');
        $res = ai_buy_bonus_limit($conn, $uid, $packageKey);
        if ($isAjax) {
            echo json_encode($res);
            exit;
        }
        if ($res['ok']) {
            set_flash('success', $res['message']);
        } else {
            set_flash('danger', $res['error']);
        }
        redirect(base_url('ai_tutor.php'));
    }

    // Action: Chat Prompt
    if ($action === 'chat') {
        if ($isAjax) {
            header('Content-Type: application/json');
        }

        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
            $msg = 'Session expired. Please refresh the page.';
            if ($isAjax) {
                http_response_code(419);
                echo json_encode(['ok' => false, 'error' => $msg]);
                exit;
            }
            set_flash('danger', $msg);
            redirect(base_url('ai_tutor.php'));
        }

        $prompt = trim($_POST['prompt'] ?? '');
        $imageBase64 = trim($_POST['image_data'] ?? '');
        $selectedMode = trim($_POST['mode'] ?? 'explain');
        if (!isset($modes[$selectedMode])) {
            $selectedMode = 'explain';
        }

        $currentUsage = ai_get_usage_info($conn, $uid);

        if ($prompt === '' && $imageBase64 === '') {
            $msg = 'Please type a question or attach an image.';
            if ($isAjax) {
                echo json_encode(['ok' => false, 'error' => $msg]);
                exit;
            }
            $error = $msg;
        } elseif (!$currentUsage['can_ask']) {
            $limitNum = $currentUsage['total_limit'];
            $msg = "You have reached today's limit of {$limitNum} questions. You can unlock extra questions easily with your Coins!";
            if ($isAjax) {
                echo json_encode([
                    'ok'            => false,
                    'limit_reached' => true,
                    'error'         => $msg,
                    'used_today'    => $currentUsage['used'],
                    'daily_limit'   => $currentUsage['total_limit'],
                    'coins'         => $currentUsage['coins']
                ]);
                exit;
            }
            $error = $msg;
        } else {
            // Build Contextual Messages with Multi-Turn Memory
            $systemInstruction = "You are QuizCraft AI Study Tutor, an expert, encouraging, and patient teacher for a {$userClass} student. "
                . $modes[$selectedMode]['system']
                . " Use clean markdown with code blocks, bold highlights, and clear structure. Be accurate, motivating, and easy to understand.";

            $chatMessages = [
                ['role' => 'system', 'content' => $systemInstruction]
            ];

            // Load last 4 conversation turns for conversational context
            $pastTurns = db_all($conn, '
                SELECT role, content FROM ai_chats 
                WHERE user_id = ? 
                ORDER BY id DESC LIMIT 4', 'i', [$uid]);
            $pastTurns = array_reverse($pastTurns);

            foreach ($pastTurns as $turn) {
                // Strip image markup if stored in text
                $cleanContent = preg_replace('/<img[^>]+>/i', '', $turn['content']);
                $chatMessages[] = [
                    'role'    => ($turn['role'] === 'user' ? 'user' : 'assistant'),
                    'content' => trim($cleanContent)
                ];
            }

            // Build current prompt content
            $userQuery = $prompt ?: 'Please analyze the attached homework problem/diagram and explain or solve it step by step.';
            if (!empty($imageBase64)) {
                $userQuery .= "\n[Student attached a homework / diagram image for this problem]";
            }

            $chatMessages[] = ['role' => 'user', 'content' => $userQuery];

            // Execute AI call
            $aiResponse = ai_chat($chatMessages);

            if ($aiResponse['ok']) {
                $answerText = $aiResponse['text'];
                $isDemo = !empty($aiResponse['demo']);

                // Prepare user message content for DB logging (with image thumbnail if uploaded)
                $dbUserContent = $prompt;
                if (!empty($imageBase64)) {
                    // Check if image data is valid data URL
                    if (strpos($imageBase64, 'data:image/') === 0 && strlen($imageBase64) < 1500000) {
                        $dbUserContent = '<div class="qc-chat-attached-img mb-2"><img src="' . htmlspecialchars($imageBase64, ENT_QUOTES) . '" class="img-thumbnail rounded-3 shadow-sm" style="max-height:180px;object-fit:cover;"></div>' . htmlspecialchars($prompt, ENT_QUOTES);
                    }
                }

                // Persist chat logs
                ai_log($conn, $uid, 'user', $dbUserContent, $selectedMode);
                ai_log($conn, $uid, 'assistant', $answerText, $selectedMode);

                // Record persistent usage (cannot be reset by deleting chats)
                $updatedUsage = ai_record_usage($conn, $uid);

                if ($isAjax) {
                    echo json_encode([
                        'ok'          => true,
                        'text'        => $answerText,
                        'demo'        => $isDemo,
                        'used_today'  => $updatedUsage['used'],
                        'daily_limit' => $updatedUsage['total_limit'],
                        'remaining'   => $updatedUsage['remaining'],
                        'coins'       => $updatedUsage['coins'],
                        'mode'        => $selectedMode,
                        'timestamp'   => date('h:i A')
                    ]);
                    exit;
                }
                $answer = $answerText;
            } else {
                $msg = $aiResponse['error'] ?: 'AI response could not be generated. Please try again.';
                if ($isAjax) {
                    echo json_encode(['ok' => false, 'error' => $msg]);
                    exit;
                }
                $error = $msg;
            }
        }
    }
}

// Fetch user's conversation history
$chatHistory = db_all($conn, '
    SELECT * FROM ai_chats WHERE user_id = ? ORDER BY id ASC LIMIT 50', 'i', [$uid]);

$page_title = 'AI Study Tutor';
portal_header($page_title, 'student');
?>

<!-- ==============================================================
     AI STUDY TUTOR - FULL-WIDTH IMMERSIVE STUDIO
     ============================================================== -->
<div class="qc-tutor-wrapper w-100">
  <div class="qc-card p-0 d-flex flex-column qc-chat-main-card shadow-sm w-100">
    
    <!-- Tutor Top Header Bar -->
    <div class="p-3 px-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 gap-md-3 qc-chat-header bg-surface-2">
      
      <!-- Left: Tutor Branding & Info -->
      <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
        <div class="qc-tutor-avatar-box position-relative flex-shrink-0">
          <span class="qc-logo"><i class="bi bi-robot"></i></span>
          <span class="position-absolute bottom-0 end-0 p-1 bg-success border border-2 border-dark rounded-circle" title="Online & Ready"></span>
        </div>
        <div class="min-w-0">
          <div class="d-flex flex-wrap align-items-center gap-1 gap-sm-2">
            <h5 class="mb-0 fw-bold text-truncate">QuizCraft AI Tutor</h5>
            <span class="badge bg-warning text-dark fw-bold px-2" style="font-size: 0.65rem;">
              <i class="bi bi-stars me-1"></i>PRO
            </span>
          </div>
          <small class="text-muted d-none d-sm-block">Tuned for <strong class="text-amber"><?= e($userClass) ?></strong> &middot; Multi-turn Memory &middot; Image Solver</small>
        </div>
      </div>

      <!-- Right: Quota & Quick Actions -->
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <!-- Daily Limit Badge -->
        <?php if (!empty($usageInfo['is_unlimited'])): ?>
          <div class="qc-usage-badge px-2 px-md-3 py-1 rounded-pill border d-none d-sm-flex align-items-center bg-success bg-opacity-10 border-success border-opacity-25 shadow-sm text-success fw-bold small" id="qcUsageBadge">
            <i class="bi bi-infinity text-success me-1"></i>
            <span>Unlimited</span>
            <span class="badge bg-success text-white ms-2 px-2" style="font-size:0.68rem;"><?= (int)$usedToday ?> Asked</span>
          </div>
        <?php else: ?>
          <div class="qc-usage-badge px-2 px-md-3 py-1 rounded-pill border d-none d-sm-flex align-items-center bg-surface-1 shadow-sm small" id="qcUsageBadge">
            <i class="bi bi-lightning-charge-fill text-amber me-1"></i>
            <span id="usageCounter" class="fw-bold user-used-val"><?= (int)$usedToday ?></span>
            <span class="text-muted ms-1">/ <span id="dailyLimitCounter" class="user-limit-val"><?= (int)$dailyLimit ?></span> Qs</span>
            <span id="bonusBadgeContainer" class="<?= $bonusLimit > 0 ? '' : 'd-none' ?>">
              <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 ms-2 px-2" style="font-size:0.68rem;" id="bonusBadgeText">+<?= (int)$bonusLimit ?></span>
            </span>
          </div>
        <?php endif; ?>

        <!-- Extend with Coins Button -->
        <button type="button" class="btn btn-sm btn-outline-warning d-flex align-items-center gap-1 px-2 px-sm-3 rounded-pill shadow-sm" onclick="openRefillModal()" title="Unlock extra AI questions with Coins">
          <i class="bi bi-coin text-warning"></i>
          <span class="fw-semibold d-none d-sm-inline">Extend</span>
          <span class="badge bg-warning text-dark ms-1 user-coins-val" id="headerCoinBalance"><?= (int)$userCoins ?></span>
        </button>

        <!-- Start New Chat -->
        <button type="button" class="btn qc-btn-ghost btn-sm px-2 px-md-3" onclick="startNewChat()" title="Start a fresh topic">
          <i class="bi bi-plus-circle"></i> <span class="d-none d-md-inline ms-1">New Topic</span>
        </button>

        <!-- Clear Chat History -->
        <form method="post" class="m-0" onsubmit="return confirm('Clear current conversation history on screen? (Your daily question limit will NOT be affected)')">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="clear">
          <button type="submit" class="btn btn-sm btn-outline-danger px-2" title="Clear chat history">
            <i class="bi bi-trash"></i>
          </button>
        </form>
      </div>

    </div>

    <!-- Chat Messages Scroll Container -->
    <div class="qc-chat-messages p-3 p-md-4 flex-grow-1" id="chatMessages">
      
      <!-- Welcome Greeting Bubble -->
      <div class="qc-chat-message qc-chat-ai d-flex gap-3 mb-4">
        <div class="qc-chat-avatar flex-shrink-0">
          <span class="qc-logo-sm"><i class="bi bi-robot"></i></span>
        </div>
        <div class="qc-chat-bubble p-3 rounded-4 shadow-sm" style="max-width: 85%;">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold small text-amber"><i class="bi bi-stars me-1"></i>AI Study Tutor</span>
            <span class="text-muted small">Just now</span>
          </div>
          <div class="qc-chat-content small" style="line-height: 1.6;">
            <p class="mb-2">Hello, <strong><?= e($user['name']) ?></strong>! 👋 I'm your interactive AI study tutor.</p>
            <p class="mb-2">You can ask questions, paste problems, request revision notes, or <strong>attach a photo of a textbook problem/diagram 📷</strong> for step-by-step help!</p>
            
            <!-- Quick starter prompts chips -->
            <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top border-secondary border-opacity-25">
              <button type="button" class="btn btn-sm qc-prompt-chip" onclick="quickSend('Explain Newton\'s three laws with real-life examples', 'explain')">
                ⚡ Newton's Laws
              </button>
              <button type="button" class="btn btn-sm qc-prompt-chip" onclick="quickSend('Solve step by step: Find roots of 2x^2 - 7x + 3 = 0', 'steps')">
                📐 Solve 2x² - 7x + 3 = 0
              </button>
              <button type="button" class="btn btn-sm qc-prompt-chip" onclick="quickSend('Give me high-yield revision notes and formulas on Photosynthesis', 'summary')">
                🌿 Photosynthesis Notes
              </button>
              <button type="button" class="btn btn-sm qc-prompt-chip" onclick="quickSend('Generate 5 practice MCQs on Indian Constitution', 'practice')">
                🎯 5 MCQs on Constitution
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Historic Chat Messages -->
      <?php foreach ($chatHistory as $msg): 
        $isAi = ($msg['role'] === 'assistant');
      ?>
        <div class="qc-chat-message <?= $isAi ? 'qc-chat-ai' : 'qc-chat-user' ?> d-flex gap-3 mb-4 <?= $isAi ? '' : 'flex-row-reverse' ?>">
          <div class="qc-chat-avatar flex-shrink-0">
            <?php if ($isAi): ?>
              <span class="qc-logo-sm"><i class="bi bi-robot"></i></span>
            <?php else: ?>
              <img src="<?= e(avatar_url($user['avatar'], $user['name'])) ?>" class="qc-avatar-sm" alt="">
            <?php endif; ?>
          </div>
          <div class="qc-chat-bubble p-3 rounded-4 shadow-sm <?= $isAi ? '' : 'bg-primary text-white' ?>" style="max-width: 85%;">
            <div class="d-flex justify-content-between align-items-center mb-2 gap-3">
              <span class="fw-bold small <?= $isAi ? 'text-amber' : 'text-white-50' ?>">
                <?= $isAi ? '<i class="bi bi-robot me-1"></i>AI Tutor' : '<i class="bi bi-person-fill me-1"></i>You' ?>
              </span>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted small" style="font-size: 0.72rem;"><?= date('h:i A', strtotime($msg['created_at'])) ?></span>
                <?php if ($isAi): ?>
                  <button class="btn btn-sm btn-link p-0 text-muted hover-amber copy-btn" title="Copy text" onclick="copyBubbleText(this)">
                    <i class="bi bi-clipboard"></i>
                  </button>
                  <button class="btn btn-sm btn-link p-0 text-muted hover-amber speak-btn" title="Listen aloud" onclick="speakText(this)">
                    <i class="bi bi-volume-up"></i>
                  </button>
                <?php endif; ?>
              </div>
            </div>
            <div class="qc-chat-content markdown-body small" style="line-height: 1.6;">
              <?php if ($isAi): ?>
                <?= ai_markdown($msg['content']) ?>
              <?php else: ?>
                <?= strpos($msg['content'], '<div class="qc-chat-attached-img') !== false ? $msg['content'] : nl2br(e($msg['content'])) ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <!-- Live Typing Indicator (Hidden by default) -->
      <div class="qc-chat-message qc-chat-ai d-flex gap-3 mb-4 d-none" id="typingIndicator">
        <div class="qc-chat-avatar flex-shrink-0">
          <span class="qc-logo-sm"><i class="bi bi-robot"></i></span>
        </div>
        <div class="qc-chat-bubble p-3 rounded-4">
          <div class="d-flex align-items-center gap-2">
            <span class="small text-muted fw-semibold">AI Tutor is solving & generating answer</span>
            <div class="qc-typing-dots">
              <span></span><span></span><span></span>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- Sticky Chat Input Container -->
    <div class="p-3 px-md-4 border-top qc-chat-input-box bg-surface">
      
      <!-- Study Mode Selector Pills (Horizontal Swipe on Mobile) -->
      <div class="qc-mode-strip d-flex gap-2 mb-3 align-items-center" id="modeSelector">
        <span class="small text-muted fw-semibold me-1 flex-shrink-0"><i class="bi bi-sliders me-1"></i>Mode:</span>
        <?php foreach ($modes as $k => $m): ?>
          <button type="button" 
                  class="btn btn-sm qc-mode-pill flex-shrink-0 <?= $k === 'explain' ? 'active' : '' ?>"
                  data-mode="<?= e($k) ?>"
                  title="<?= e($m['desc']) ?>">
            <i class="bi <?= e($m['icon']) ?> me-1"></i><?= e($m['title']) ?>
          </button>
        <?php endforeach; ?>
      </div>

      <!-- Image Preview Container (Hidden when no image is attached) -->
      <div id="imagePreviewContainer" class="d-none mb-2 p-2 rounded-3 border d-flex align-items-center gap-3 bg-surface-2" style="max-width: 100%;">
        <img id="imagePreviewThumbnail" src="" class="rounded-2 shadow-sm" style="width: 50px; height: 50px; object-fit: cover;" alt="Preview">
        <div class="flex-grow-1 min-w-0">
          <div class="small fw-semibold text-truncate" id="imagePreviewName">photo.jpg</div>
          <small class="text-success"><i class="bi bi-check-circle me-1"></i>Photo ready to send</small>
        </div>
        <button type="button" class="btn btn-sm btn-link text-danger p-1" onclick="removeAttachedImage()" title="Remove image">
          <i class="bi bi-x-circle-fill fs-5"></i>
        </button>
      </div>

      <!-- Prompt Form -->
      <form id="aiChatForm" class="position-relative">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="chat">
        <input type="hidden" name="ajax" value="1">
        <input type="hidden" name="mode" id="selectedModeInput" value="explain">
        <input type="hidden" name="image_data" id="imageDataInput" value="">

        <!-- Hidden File Input for Image Upload / Camera -->
        <input type="file" id="imageFileInput" accept="image/*" class="d-none">

        <div class="qc-input-wrapper qc-composer-box rounded-3 border bg-surface-2">
          <textarea name="prompt" 
                    id="promptInput" 
                    rows="2" 
                    class="form-control qc-chat-textarea border-0 bg-transparent shadow-none" 
                    placeholder="Ask a question or paste a homework photo..." 
                    required></textarea>
          
          <div class="qc-input-actions d-flex align-items-center justify-content-between gap-2 px-2 pb-2">
            <div class="d-flex align-items-center gap-1">
              <!-- Image Attachment Button -->
              <button type="button" 
                      id="attachImageBtn" 
                      class="btn btn-sm btn-link text-muted p-2 hover-amber" 
                      title="Attach homework photo or diagram (Image/Camera)">
                <i class="bi bi-image fs-5"></i>
              </button>

              <!-- Voice-to-Text Button -->
              <button type="button" 
                      id="voiceInputBtn" 
                      class="btn btn-sm btn-link text-muted p-2 hover-amber" 
                      title="Voice Input (Speech to Text)">
                <i class="bi bi-mic fs-5"></i>
              </button>
            </div>

            <!-- Send Button -->
            <button type="submit" 
                    id="sendBtn" 
                    class="btn qc-btn btn-sm px-3 rounded-pill">
              <span>Send</span> <i class="bi bi-send-fill ms-1"></i>
            </button>
          </div>
        </div>
      </form>

      <div class="d-none d-sm-flex justify-content-between align-items-center mt-2 px-1 text-muted" style="font-size: 0.72rem;">
        <div>
          <i class="bi bi-shield-check me-1"></i>Tuned for <?= e($userClass) ?> curriculum &middot; Press <kbd class="px-1 py-0 bg-dark text-white border rounded">Enter</kbd> to send
        </div>
        <div>
          <span>Paste screenshot with <kbd class="px-1 py-0 bg-dark text-white border rounded">Ctrl+V</kbd></span>
        </div>
      </div>

    </div>

  </div>
</div>

<!-- Load Marked.js and DOMPurify -->
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.0.6/dist/purify.min.js"></script>

<script>
const QC_CSRF = <?= json_encode(csrf_token()) ?>;
const TUTOR_URL = <?= json_encode(base_url('ai_tutor.php')) ?>;
const BUY_COINS_URL = <?= json_encode(base_url('buy_coins.php')) ?>;
document.addEventListener('DOMContentLoaded', function() {
  const form = document.getElementById('aiChatForm');
  const promptInput = document.getElementById('promptInput');
  const chatMessages = document.getElementById('chatMessages');
  const typingIndicator = document.getElementById('typingIndicator');
  const modeButtons = document.querySelectorAll('.qc-mode-pill');
  const selectedModeInput = document.getElementById('selectedModeInput');
  const usageCounter = document.getElementById('usageCounter');
  const voiceBtn = document.getElementById('voiceInputBtn');
  const sendBtn = document.getElementById('sendBtn');
  const attachBtn = document.getElementById('attachImageBtn');
  const fileInput = document.getElementById('imageFileInput');
  const imageDataInput = document.getElementById('imageDataInput');
  const imagePreviewContainer = document.getElementById('imagePreviewContainer');
  const imagePreviewThumbnail = document.getElementById('imagePreviewThumbnail');
  const imagePreviewName = document.getElementById('imagePreviewName');
  const userAvatar = <?= json_encode(avatar_url($user['avatar'], $user['name'])) ?>;

  // Auto-scroll chat to bottom
  function scrollToBottom() {
    chatMessages.scrollTop = chatMessages.scrollHeight;
  }
  scrollToBottom();

  // Mode Selection
  modeButtons.forEach(btn => {
    btn.addEventListener('click', function() {
      modeButtons.forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      selectedModeInput.value = this.dataset.mode;
    });
  });

  // Image Upload / Attachment Trigger
  attachBtn.addEventListener('click', function() {
    fileInput.click();
  });

  fileInput.addEventListener('change', function() {
    if (this.files && this.files[0]) {
      handleImageFile(this.files[0]);
    }
  });

  // Clipboard Paste Support (Ctrl+V for Screenshots)
  window.addEventListener('paste', function(e) {
    if (e.clipboardData && e.clipboardData.items) {
      for (let i = 0; i < e.clipboardData.items.length; i++) {
        const item = e.clipboardData.items[i];
        if (item.type.indexOf('image') !== -1) {
          const blob = item.getAsFile();
          handleImageFile(blob, 'pasted_screenshot.png');
          break;
        }
      }
    }
  });

  function handleImageFile(file, customName) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const base64Data = e.target.result;
      imageDataInput.value = base64Data;
      imagePreviewThumbnail.src = base64Data;
      imagePreviewName.textContent = customName || file.name || 'image.png';
      imagePreviewContainer.classList.remove('d-none');
      promptInput.required = false;
      promptInput.placeholder = "Add instructions or question about this image (optional)...";
      promptInput.focus();
    };
    reader.readAsDataURL(file);
  }

  window.removeAttachedImage = function() {
    imageDataInput.value = '';
    imagePreviewThumbnail.src = '';
    imagePreviewContainer.classList.add('d-none');
    fileInput.value = '';
    promptInput.required = true;
    promptInput.placeholder = "Type your question, homework problem, or paste an image (Ctrl+V)...";
  };

  // Handle Keyboard Submit (Enter without Shift)
  promptInput.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      if (promptInput.value.trim().length > 0 || imageDataInput.value) {
        form.dispatchEvent(new Event('submit'));
      }
    }
  });

  // AJAX Chat Submission
  form.addEventListener('submit', async function(e) {
    e.preventDefault();
    const promptText = promptInput.value.trim();
    const attachedImage = imageDataInput.value;

    if (!promptText && !attachedImage) return;

    const currentMode = selectedModeInput.value;

    // Append User Message with Image if present
    appendUserBubble(promptText, attachedImage);
    
    // Clear Input
    promptInput.value = '';
    promptInput.style.height = 'auto';
    removeAttachedImage();

    // Show Typing Indicator
    typingIndicator.classList.remove('d-none');
    scrollToBottom();
    sendBtn.disabled = true;

    try {
      const formData = new FormData(form);
      formData.set('prompt', promptText);
      formData.set('mode', currentMode);
      if (attachedImage) {
        formData.set('image_data', attachedImage);
      }

      const response = await fetch(TUTOR_URL, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
      });

      const data = await response.json();

      typingIndicator.classList.add('d-none');
      sendBtn.disabled = false;

      if (data.ok) {
        appendAiBubble(data.text, data.timestamp || 'Just now');
        if (data.used_today !== undefined) {
          updateUsageDisplay(data.used_today, data.daily_limit);
        }
        if (data.coins !== undefined) {
          updateCoinsDisplay(data.coins);
        }
      } else {
        if (data.limit_reached) {
          appendAiBubble(`🔒 **Daily Limit Reached**: ${data.error}\n\n👉 <button type="button" class="btn btn-sm btn-warning fw-bold mt-2 px-3 rounded-pill shadow-sm" onclick="openRefillModal()"><i class="bi bi-coin me-1"></i> Extend Limit with Coins</button>`, 'Just now', true);
          openRefillModal();
        } else {
          appendAiBubble('⚠️ **Error**: ' + (data.error || 'Failed to get response. Please try again.'), 'Just now', true);
        }
      }
    } catch (err) {
      typingIndicator.classList.add('d-none');
      sendBtn.disabled = false;
      appendAiBubble('⚠️ **Network Error**: Could not connect to AI Tutor service. Please check your connection.', 'Just now', true);
    }

    scrollToBottom();
  });

  function appendUserBubble(text, imageSrc) {
    const bubble = document.createElement('div');
    bubble.className = 'qc-chat-message qc-chat-user d-flex gap-3 mb-4 flex-row-reverse';
    let imageHtml = '';
    if (imageSrc) {
      imageHtml = `<div class="mb-2"><img src="${imageSrc}" class="rounded-3 shadow-sm img-thumbnail" style="max-height: 180px; object-fit: cover;" alt="Uploaded Homework"></div>`;
    }

    bubble.innerHTML = `
      <div class="qc-chat-avatar flex-shrink-0">
        <img src="${userAvatar}" class="qc-avatar-sm" alt="">
      </div>
      <div class="qc-chat-bubble p-3 rounded-4 bg-primary text-white shadow-sm" style="max-width: 85%;">
        <div class="d-flex justify-content-between align-items-center mb-2 gap-3">
          <span class="fw-bold small text-white-50"><i class="bi bi-person-fill me-1"></i>You</span>
          <span class="text-white-50 small" style="font-size: 0.72rem;">Just now</span>
        </div>
        ${imageHtml}
        <div class="qc-chat-content small" style="line-height: 1.6; white-space: pre-wrap;">${escapeHtml(text)}</div>
      </div>
    `;
    chatMessages.insertBefore(bubble, typingIndicator);
  }

  function appendAiBubble(markdownText, timeStr, isError = false) {
    const rawHtml = typeof marked !== 'undefined' ? marked.parse(markdownText) : markdownText;
    const cleanHtml = typeof DOMPurify !== 'undefined' ? DOMPurify.sanitize(rawHtml) : rawHtml;

    const bubble = document.createElement('div');
    bubble.className = 'qc-chat-message qc-chat-ai d-flex gap-3 mb-4';
    bubble.innerHTML = `
      <div class="qc-chat-avatar flex-shrink-0">
        <span class="qc-logo-sm"><i class="bi bi-robot"></i></span>
      </div>
      <div class="qc-chat-bubble p-3 rounded-4 shadow-sm ${isError ? 'border border-danger' : ''}" style="max-width: 85%;">
        <div class="d-flex justify-content-between align-items-center mb-2 gap-3">
          <span class="fw-bold small text-amber"><i class="bi bi-robot me-1"></i>AI Tutor</span>
          <div class="d-flex align-items-center gap-2">
            <span class="text-muted small" style="font-size: 0.72rem;">${timeStr}</span>
            <button class="btn btn-sm btn-link p-0 text-muted hover-amber copy-btn" title="Copy text" onclick="copyBubbleText(this)">
              <i class="bi bi-clipboard"></i>
            </button>
            <button class="btn btn-sm btn-link p-0 text-muted hover-amber speak-btn" title="Listen aloud" onclick="speakText(this)">
              <i class="bi bi-volume-up"></i>
            </button>
          </div>
        </div>
        <div class="qc-chat-content markdown-body small" style="line-height: 1.6;">${cleanHtml}</div>
      </div>
    `;
    chatMessages.insertBefore(bubble, typingIndicator);
  }

  function escapeHtml(str) {
    const p = document.createElement('p');
    p.textContent = str;
    return p.innerHTML;
  }

  function updateUsageDisplay(used, total) {
    document.querySelectorAll('.user-used-val').forEach(el => el.textContent = used);
    if (total !== undefined) {
      document.querySelectorAll('.user-limit-val').forEach(el => el.textContent = total);
    }
  }

  function updateCoinsDisplay(coins) {
    document.querySelectorAll('.user-coins-val').forEach(el => el.textContent = coins);
  }

  // Voice Input (Web Speech Recognition API)
  if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const recognizer = new SpeechRecognition();
    recognizer.continuous = false;
    recognizer.interimResults = false;
    recognizer.lang = 'en-US';

    let isListening = false;

    voiceBtn.addEventListener('click', function() {
      if (!isListening) {
        recognizer.start();
        voiceBtn.innerHTML = '<i class="bi bi-mic-fill text-danger animate-pulse fs-5"></i>';
        voiceBtn.title = 'Listening... Speak now';
        isListening = true;
      } else {
        recognizer.stop();
        resetMic();
      }
    });

    recognizer.onresult = function(event) {
      const speechResult = event.results[0][0].transcript;
      promptInput.value += (promptInput.value ? ' ' : '') + speechResult;
      resetMic();
      promptInput.focus();
    };

    recognizer.onerror = function() { resetMic(); };
    recognizer.onend = function() { resetMic(); };

    function resetMic() {
      voiceBtn.innerHTML = '<i class="bi bi-mic fs-5"></i>';
      voiceBtn.title = 'Voice Input (Speech to Text)';
      isListening = false;
    }
  } else {
    voiceBtn.style.display = 'none';
  }

  // Global Quick Prompt Helpers
  window.quickSend = function(text, modeKey) {
    if (modeKey) {
      modeButtons.forEach(b => {
        if (b.dataset.mode === modeKey) {
          b.click();
        }
      });
    }
    promptInput.value = text;
    form.dispatchEvent(new Event('submit'));
  };

  window.startNewChat = function() {
    promptInput.value = '';
    removeAttachedImage();
    promptInput.focus();
    appendAiBubble("Started a fresh topic! What problem, formula, or concept should we tackle next?", "Just now");
    scrollToBottom();
  };

  window.copyBubbleText = function(btn) {
    const bubble = btn.closest('.qc-chat-bubble');
    const content = bubble.querySelector('.qc-chat-content');
    if (content) {
      navigator.clipboard.writeText(content.innerText).then(() => {
        const icon = btn.querySelector('i');
        icon.className = 'bi bi-check2 text-success';
        setTimeout(() => { icon.className = 'bi bi-clipboard'; }, 2000);
      });
    }
  };

  // Text-to-Speech Narration
  window.speakText = function(btn) {
    if (!('speechSynthesis' in window)) {
      alert('Text-to-speech is not supported by your browser.');
      return;
    }
    const bubble = btn.closest('.qc-chat-bubble');
    const content = bubble.querySelector('.qc-chat-content');
    if (!content) return;

    if (window.speechSynthesis.speaking) {
      window.speechSynthesis.cancel();
      btn.querySelector('i').className = 'bi bi-volume-up';
      return;
    }

    const utterance = new SpeechSynthesisUtterance(content.innerText);
    utterance.rate = 1.0;
    utterance.pitch = 1.0;

    btn.querySelector('i').className = 'bi bi-pause-fill text-amber';

    utterance.onend = function() {
      btn.querySelector('i').className = 'bi bi-volume-up';
    };
    utterance.onerror = function() {
      btn.querySelector('i').className = 'bi bi-volume-up';
    };

    window.speechSynthesis.speak(utterance);
  };

  // Open Quota Refill Modal
  window.openRefillModal = function() {
    const modalEl = document.getElementById('refillQuotaModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
      const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      modal.show();
    }
  };

  let currentCoinPack = 'pass_1day';
  let currentTxId = 'QC' + Date.now();
  let qrTimerInterval = null;
  let paymentPollInterval = null;
  let isPaymentCompleted = false;

  // Open UPI QR Code Payment Modal directly
  window.openBuyCoinsModal = function(preferredPack) {
    const targetPack = preferredPack || 'pass_1day';
    isPaymentCompleted = false;

    // Hide refill modal if open
    const refillModal = document.getElementById('refillQuotaModal');
    if (refillModal && typeof bootstrap !== 'undefined') {
      const modalInstance = bootstrap.Modal.getInstance(refillModal);
      if (modalInstance) modalInstance.hide();
    }

    const qrModalEl = document.getElementById('buyCoinsQrModal');
    if (qrModalEl && typeof bootstrap !== 'undefined') {
      const qrModal = bootstrap.Modal.getOrCreateInstance(qrModalEl);
      qrModal.show();
    }
    const pill = document.querySelector(`.qc-coin-pack-pill[data-pack="${targetPack}"]`) || document.querySelector('.qc-coin-pack-pill.active');
    selectCoinPackage(targetPack, pill);
    startQrCountdown();
  };

  // Fallback QR Modal alias
  window.openFallbackQrModal = function(preferredPack) {
    window.openBuyCoinsModal(preferredPack);
  };


  // Select Coin Pack inside QR Modal
  window.selectCoinPackage = async function(packageKey, pillEl) {
    if (!packageKey) return;
    currentCoinPack = packageKey;

    document.querySelectorAll('.qc-coin-pack-pill').forEach(p => p.classList.remove('active'));
    if (pillEl) pillEl.classList.add('active');

    try {
      const formData = new FormData();
      formData.append('csrf_token', QC_CSRF);
      formData.append('action', 'initiate_qr');
      formData.append('package', packageKey);
      formData.append('ajax', '1');

      const res = await fetch(BUY_COINS_URL, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
      });
      const data = await res.json();

      if (data.ok) {
        currentTxId = data.tx_id;
        document.getElementById('qrAmountDisplay').textContent = `₹${data.amount_inr}.00`;
        document.getElementById('qrTxId').textContent = data.tx_id;
        
        const qrImg = document.getElementById('qrCodeImg');
        if (qrImg) {
          qrImg.onerror = function() {
            this.onerror = null;
            this.src = 'https://quickchart.io/qr?size=260&text=' + encodeURIComponent(data.upi_url);
          };
          qrImg.src = data.qr_image;
        }
        document.getElementById('qrUpiId').textContent = data.upi_id;
      }
    } catch (e) {
      console.error('Failed to initiate QR:', e);
    }
  };

  // Handle successful payment verification (Auto or manual)
  function handlePaymentSuccess(json) {
    if (paymentPollInterval) clearInterval(paymentPollInterval);
    if (qrTimerInterval) clearInterval(qrTimerInterval);

    const alertBox = document.getElementById('qrAlertBox');
    const statusEl = document.getElementById('qrAutoDetectStatus');
    const confirmBtn = document.getElementById('confirmPaymentBtn');

    if (json.status === 'pending') {
      if (statusEl) {
        statusEl.innerHTML = '<span class="badge bg-warning text-dark px-3 py-1.5 fs-6 shadow-sm"><i class="bi bi-hourglass-split me-1"></i> Pending Admin Verification</span>';
      }
      if (confirmBtn) {
        confirmBtn.disabled = true;
        confirmBtn.className = 'btn btn-warning text-dark fw-bold px-4 py-2.5 rounded-pill shadow-sm d-flex align-items-center justify-content-center gap-2';
        confirmBtn.innerHTML = '<i class="bi bi-hourglass-split fs-5"></i> <span>Pending Admin Verification</span>';
      }
      if (alertBox) {
        alertBox.className = 'alert alert-warning border border-warning border-opacity-25 d-flex align-items-center gap-2 mb-3 py-2 px-3';
        alertBox.innerHTML = `<i class="bi bi-hourglass-split text-warning fs-4"></i> <div><strong>Payment Confirmation Sent!</strong> ${json.message}</div>`;
      }
      appendAiBubble(`⏳ **Payment Request Submitted!**\n\nYour payment for **${json.item_title || 'AI Pass'}** (Ref: \`${json.tx_id}\`) has been sent to the Administrator for verification. Once approved, your unlimited pass or coins will be unlocked immediately!`, 'Just now');
      return;
    }

    if (statusEl) {
      statusEl.innerHTML = '<span class="badge bg-success text-white px-3 py-1.5 fs-6 shadow-sm"><i class="bi bi-check-circle-fill me-1"></i> Payment Received &amp; Verified!</span>';
    }
    if (confirmBtn) {
      confirmBtn.disabled = true;
      confirmBtn.className = 'btn btn-success fw-bold px-4 py-2.5 rounded-pill shadow-sm d-flex align-items-center justify-content-center gap-2';
      confirmBtn.innerHTML = '<i class="bi bi-check2-circle fs-5"></i> <span>Payment Completed</span>';
    }
    if (alertBox) {
      alertBox.className = 'alert alert-success d-flex align-items-center gap-2 mb-3 py-2 px-3';
      alertBox.innerHTML = `<i class="bi bi-check-circle-fill text-success fs-5"></i> <div><strong>Payment Verified!</strong> ${json.message}</div>`;
    }

    if (json.is_unlimited) {
      const usageBadge = document.getElementById('qcUsageBadge');
      if (usageBadge) {
        usageBadge.className = 'qc-usage-badge px-3 py-1.5 rounded-pill border d-none d-sm-flex align-items-center bg-success bg-opacity-10 border-success border-opacity-25 shadow-sm text-success fw-bold';
        usageBadge.innerHTML = '<i class="bi bi-infinity text-success me-1 fs-5"></i> <span>Unlimited AI Active Today</span>';
      }
      appendAiBubble(`🎉 **Payment Verified Successfully!**\n\nYour **₹${json.amount_paid}** payment has been confirmed (Ref: \`${json.tx_id}\`). Your **1-Day Unlimited AI Chat Pass** is now active for today! Feel free to ask any question!`, 'Just now');
      promptInput.focus();

      setTimeout(() => {
        const qrModalEl = document.getElementById('buyCoinsQrModal');
        if (qrModalEl && typeof bootstrap !== 'undefined') {
          const qrModal = bootstrap.Modal.getInstance(qrModalEl);
          if (qrModal) qrModal.hide();
        }
      }, 1500);
    } else {
      updateCoinsDisplay(json.new_balance);
      appendAiBubble(`🎉 **Payment Verified Successfully!** You added **+${json.coins_added} Quiz Coins** (Ref: \`${json.tx_id}\`). Your new balance is **${json.new_balance} Coins**. You can now extend your AI question limit!`, 'Just now');

      setTimeout(() => {
        const qrModalEl = document.getElementById('buyCoinsQrModal');
        if (qrModalEl && typeof bootstrap !== 'undefined') {
          const qrModal = bootstrap.Modal.getInstance(qrModalEl);
          if (qrModal) qrModal.hide();
        }
        openRefillModal();
      }, 1500);
    }
  }

  // Start 5-minute QR Countdown Timer
  function startQrCountdown() {
    if (qrTimerInterval) clearInterval(qrTimerInterval);
    let secondsLeft = 300;
    const timerSpan = document.getElementById('qrCountdown');

    qrTimerInterval = setInterval(() => {
      secondsLeft--;
      if (secondsLeft <= 0) {
        clearInterval(qrTimerInterval);
        if (timerSpan) timerSpan.textContent = '00:00 (Expired)';
        return;
      }
      const m = Math.floor(secondsLeft / 60).toString().padStart(2, '0');
      const s = (secondsLeft % 60).toString().padStart(2, '0');
      if (timerSpan) timerSpan.textContent = `${m}:${s}`;
    }, 1000);
  }

  // Copy UPI ID
  window.copyUpiId = function(btn) {
    const text = document.getElementById('qrUpiId').textContent;
    navigator.clipboard.writeText(text).then(() => {
      const icon = btn.querySelector('i');
      icon.className = 'bi bi-check2 text-success';
      setTimeout(() => { icon.className = 'bi bi-clipboard'; }, 2000);
    });
  };

  // Manual Confirmation Button Handler
  window.confirmDemoPayment = async function(btnEl) {
    if (isPaymentCompleted) return;

    const alertBox = document.getElementById('qrAlertBox');
    if (alertBox) {
      alertBox.className = 'd-none';
      alertBox.innerHTML = '';
    }

    const originalHtml = btnEl ? btnEl.innerHTML : '';
    if (btnEl) {
      btnEl.disabled = true;
      btnEl.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Verifying Transaction...';
    }

    try {
      const formData = new FormData();
      formData.append('csrf_token', QC_CSRF);
      formData.append('action', 'confirm_payment');
      formData.append('package', currentCoinPack);
      formData.append('tx_id', currentTxId);
      formData.append('ajax', '1');

      const res = await fetch(BUY_COINS_URL, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
      });
      
      const rawText = await res.text();
      let json = null;
      try {
        json = JSON.parse(rawText);
      } catch (parseErr) {
        console.error('Invalid server response:', rawText);
      }

      if (btnEl) {
        btnEl.disabled = false;
        btnEl.innerHTML = originalHtml;
      }

      if (json && json.ok) {
        isPaymentCompleted = true;
        handlePaymentSuccess(json);
      } else {
        const errorMsg = (json && json.error) ? json.error : 'Payment could not be verified. Please refresh the page and try again.';
        if (alertBox) {
          alertBox.className = 'alert alert-danger d-flex align-items-center gap-2 mb-3 py-2 px-3';
          alertBox.innerHTML = `<i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i> <div><strong>Notice:</strong> ${errorMsg}</div>`;
        }
      }
    } catch (err) {
      console.error('Confirmation fetch error:', err);
      if (btnEl) {
        btnEl.disabled = false;
        btnEl.innerHTML = originalHtml;
      }
      if (alertBox) {
        alertBox.className = 'alert alert-danger d-flex align-items-center gap-2 mb-3 py-2 px-3';
        alertBox.innerHTML = `<i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i> <div><strong>Error:</strong> Failed to connect to server. Please check your connection and reload.</div>`;
      }
    }
  };

  // Clean up polling when modal is closed
  const qrModalEl = document.getElementById('buyCoinsQrModal');
  if (qrModalEl) {
    qrModalEl.addEventListener('hidden.bs.modal', function() {
      if (paymentPollInterval) clearInterval(paymentPollInterval);
      if (qrTimerInterval) clearInterval(qrTimerInterval);
    });
  }

  // Buy Bonus AI Limit with Coins
  window.buyQuota = async function(packageKey, btnEl) {
    if (!packageKey) return;
    const alertBox = document.getElementById('refillAlertBox');
    if (alertBox) {
      alertBox.className = 'd-none';
      alertBox.innerHTML = '';
    }

    const originalHtml = btnEl ? btnEl.innerHTML : '';
    if (btnEl) {
      btnEl.disabled = true;
      btnEl.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Unlocking...';
    }

    try {
      const formData = new FormData();
      formData.append('csrf_token', QC_CSRF);
      formData.append('action', 'extend_limit');
      formData.append('package', packageKey);
      formData.append('ajax', '1');

      const res = await fetch(TUTOR_URL, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
      });
      const json = await res.json();

      if (btnEl) {
        btnEl.disabled = false;
        btnEl.innerHTML = originalHtml;
      }

      if (json.ok) {
        if (alertBox) {
          alertBox.className = 'alert alert-success d-flex align-items-center gap-2 mb-3 py-2 px-3';
          alertBox.innerHTML = `<i class="bi bi-check-circle-fill text-success fs-5"></i> <div><strong>Success!</strong> ${json.message}</div>`;
        }

        // Update live counters
        updateUsageDisplay(json.used, json.total_limit);
        updateCoinsDisplay(json.coins_left);
        
        // Show bonus badge in header
        const bonusBadgeContainer = document.getElementById('bonusBadgeContainer');
        const bonusBadgeText = document.getElementById('bonusBadgeText');
        if (bonusBadgeContainer && bonusBadgeText) {
          bonusBadgeContainer.classList.remove('d-none');
          bonusBadgeText.textContent = `+${json.bonus_added} Bonus`;
        }

        // Append notification bubble in chat
        appendAiBubble(`🎉 **Limit Extended!** You unlocked **+${json.bonus_added} extra AI questions** for **${json.coins_spent} Coins**.\n\nYou now have **${json.remaining} question(s) remaining** today. Feel free to continue asking your questions!`, 'Just now');

        // Focus prompt input
        promptInput.focus();

        // Auto close modal after 1.2s
        setTimeout(() => {
          const modalEl = document.getElementById('refillQuotaModal');
          if (modalEl && typeof bootstrap !== 'undefined') {
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
          }
        }, 1200);

      } else {
        if (alertBox) {
          alertBox.className = 'alert alert-warning border border-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 py-2 px-3';
          alertBox.innerHTML = `
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-coin text-warning fs-4"></i>
              <div><strong>Not enough coins:</strong> ${json.error || 'You need more coins to unlock this pack.'}</div>
            </div>
            <button type="button" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 shadow-sm" onclick="openBuyCoinsModal('pack_500')">
              <i class="bi bi-qr-code me-1"></i> Top-Up Coins (QR Code)
            </button>
          `;
        }
      }
    } catch (err) {
      console.error('buyQuota error:', err);
      if (btnEl) {
        btnEl.disabled = false;
        btnEl.innerHTML = originalHtml;
      }
      if (alertBox) {
        alertBox.className = 'alert alert-danger d-flex align-items-center gap-2 mb-3 py-2 px-3';
        alertBox.innerHTML = `<i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i> <div><strong>Notice:</strong> ${err.message || 'Failed to process request.'}</div>`;
      }
    }
  };

});
</script>

<!-- ==============================================================
     MODAL: EXTEND AI DAILY LIMIT WITH COINS
     ============================================================== -->
<div class="modal fade" id="refillQuotaModal" tabindex="-1" aria-labelledby="refillQuotaModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg bg-surface-1 rounded-4">
      
      <!-- Modal Header -->
      <div class="modal-header border-bottom border-secondary border-opacity-25 pb-3">
        <div class="d-flex align-items-center gap-2">
          <div class="p-2 rounded-circle bg-warning bg-opacity-10 text-warning">
            <i class="bi bi-lightning-charge-fill fs-4"></i>
          </div>
          <div>
            <h5 class="modal-title fw-bold mb-0" id="refillQuotaModalLabel">Unlock Extra AI Questions</h5>
            <small class="text-muted">Use your quiz coins to instantly boost your AI question limit today</small>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body p-4">
        
        <!-- 1-Day Unlimited AI Chat Pass Featured Card (₹5) -->
        <div class="card border border-warning bg-warning bg-opacity-10 rounded-4 p-3 mb-4 shadow-sm">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
              <div class="p-3 rounded-circle bg-warning text-dark fw-bold fs-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:52px;height:52px;">
                <i class="bi bi-infinity"></i>
              </div>
              <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                  <h5 class="fw-bold mb-0 text-white">1-Day Unlimited AI Chat Pass</h5>
                  <span class="badge bg-danger text-white rounded-pill px-2 py-0.5" style="font-size:0.7rem;">🔥 Only ₹<?= $passPrice ?> / Day</span>
                </div>
                <p class="text-muted small mb-0 mt-1">Unlock 24 hours of completely unlimited AI study questions & instant step-by-step problem solving!</p>
              </div>
            </div>
            <button type="button" class="btn btn-warning text-dark fw-bold px-4 py-2 rounded-pill shadow-sm" onclick="openBuyCoinsModal('pass_1day')">
              <i class="bi bi-qr-code me-1"></i> Get Pass (₹<?= $passPrice ?>)
            </button>
          </div>
        </div>

        <!-- User Balance Banner with Top-Up Button -->
        <div class="p-3 rounded-4 bg-surface-2 border d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
          <div class="d-flex align-items-center gap-3">
            <div class="qc-coin-icon-box p-3 rounded-circle bg-warning text-dark fw-bold fs-4 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
              <i class="bi bi-coin"></i>
            </div>
            <div>
              <div class="text-muted small">Your Available Coins</div>
              <h4 class="mb-0 fw-bold text-warning"><span class="user-coins-val"><?= (int)$userCoins ?></span> <span class="fs-6 text-muted fw-normal">Coins</span></h4>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-warning fw-bold px-3 rounded-pill shadow-sm" onclick="openBuyCoinsModal('pack_500')" title="Buy coins via Demo QR Code payment">
              <i class="bi bi-qr-code me-1"></i> + Top-Up Coins
            </button>
            <div class="text-end border-start ps-3 ms-1 d-none d-sm-block">
              <div class="text-muted small">Today's Usage</div>
              <div class="fw-bold"><span class="user-used-val"><?= (int)$usedToday ?></span> / <span class="user-limit-val"><?= (int)$dailyLimit ?></span> questions</div>
            </div>
          </div>
        </div>

        <!-- Alert container for feedback -->
        <div id="refillAlertBox" class="d-none mb-3"></div>

        <!-- Coin Exchange Packages Grid -->
        <h6 class="fw-bold text-muted text-uppercase small mb-3"><i class="bi bi-arrow-repeat me-1"></i> Or Exchange Coins for Question Boosts:</h6>
        <div class="row g-3">
          <?php foreach ($coinPackages as $pkg): ?>
            <div class="col-md-4">
              <div class="card h-100 border rounded-4 p-3 qc-refill-card text-center d-flex flex-column justify-content-between position-relative <?= $pkg['key'] === 'pack_15' ? 'border-warning shadow-sm' : 'border-secondary border-opacity-25' ?> bg-surface-2">
                <?php if (!empty($pkg['badge'])): ?>
                  <span class="position-absolute top-0 start-50 translate-middle badge rounded-pill <?= e($pkg['badge_color']) ?> px-3 py-1 shadow-sm" style="font-size:0.72rem;">
                    <?= e($pkg['badge']) ?>
                  </span>
                <?php endif; ?>

                <div class="pt-2">
                  <div class="p-3 rounded-circle bg-surface-1 d-inline-flex align-items-center justify-content-center text-amber mb-2" style="width:54px;height:54px;">
                    <i class="bi <?= e($pkg['icon']) ?> fs-3"></i>
                  </div>
                  <h6 class="fw-bold mb-1"><?= e($pkg['name']) ?></h6>
                  <div class="display-6 fw-bold text-amber my-1">+<?= (int)$pkg['questions'] ?></div>
                  <div class="small text-muted mb-2"><?= e($pkg['desc']) ?></div>
                </div>

                <div class="pt-3 border-top border-secondary border-opacity-10 mt-2">
                  <div class="d-flex align-items-center justify-content-center gap-1 mb-3">
                    <i class="bi bi-coin text-warning fs-5"></i>
                    <span class="fs-5 fw-bold text-warning"><?= (int)$pkg['cost'] ?></span>
                    <span class="text-muted small">Coins</span>
                  </div>
                  <button type="button" 
                          class="btn <?= $pkg['key'] === 'pack_15' ? 'btn-warning' : 'btn-outline-warning' ?> w-100 fw-bold rounded-pill shadow-sm" 
                          onclick="buyQuota('<?= e($pkg['key']) ?>', this)">
                    Unlock Pack
                  </button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="mt-4 p-3 rounded-3 bg-surface-2 border small text-muted d-flex align-items-start gap-2">
          <i class="bi bi-info-circle-fill text-info mt-0.5"></i>
          <div>
            <strong>How does this work?</strong> Unlocked question boosts are added directly to your daily question quota for today. You can earn more coins anytime by completing quizzes, winning multiplayer battles, or topping up with UPI QR code!
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<!-- ==============================================================
     MODAL: UPI PAYMENT (BUY COINS / UNLIMITED PASS)
     ============================================================== -->
<div class="modal fade" id="buyCoinsQrModal" tabindex="-1" aria-labelledby="buyCoinsQrModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg bg-surface-1 rounded-4">
      
      <!-- Modal Header -->
      <div class="modal-header border-bottom border-secondary border-opacity-25 pb-3">
        <div class="d-flex align-items-center gap-2">
          <div class="p-2 rounded-circle bg-warning text-dark fw-bold fs-4 d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
            <i class="bi bi-qr-code"></i>
          </div>
          <div>
            <h5 class="modal-title fw-bold mb-0" id="buyCoinsQrModalLabel">Scan & Pay with UPI (Instant Verification)</h5>
            <small class="text-muted">Scan the QR code with any UPI App (GPay, PhonePe, Paytm, BHIM)</small>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body p-4">
        
        <!-- Step 1: Select Pack -->
        <label class="form-label fw-bold small text-muted text-uppercase mb-2">1. Choose Plan or Coin Pack</label>
        <div class="row g-2 mb-4" id="qrPackSelectGroup">
          <div class="col-6 col-md-3">
            <div class="p-2.5 rounded-3 bg-surface-2 border qc-coin-pack-pill active text-center" data-pack="pass_1day" onclick="selectCoinPackage('pass_1day', this)">
              <span class="badge bg-danger text-white rounded-pill px-2 py-0.5" style="font-size:0.65rem;">🔥 1-Day Pass</span>
              <div class="fw-bold fs-6 text-white my-1"><i class="bi bi-infinity text-warning me-1"></i>Unlimited</div>
              <div class="fw-bold text-warning fs-5">₹<?= $passPrice ?></div>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="p-2.5 rounded-3 bg-surface-2 border qc-coin-pack-pill text-center" data-pack="pack_100" onclick="selectCoinPackage('pack_100', this)">
              <span class="badge bg-info text-dark rounded-pill px-2 py-0.5" style="font-size:0.65rem;">Starter</span>
              <div class="fw-bold fs-6 text-warning my-1">+100 Coins</div>
              <div class="fw-bold text-white small">₹19</div>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="p-2.5 rounded-3 bg-surface-2 border qc-coin-pack-pill text-center" data-pack="pack_500" onclick="selectCoinPackage('pack_500', this)">
              <span class="badge bg-warning text-dark rounded-pill px-2 py-0.5" style="font-size:0.65rem;">Popular</span>
              <div class="fw-bold fs-6 text-warning my-1">+500 Coins</div>
              <div class="fw-bold text-white small">₹49</div>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="p-2.5 rounded-3 bg-surface-2 border qc-coin-pack-pill text-center" data-pack="pack_1200" onclick="selectCoinPackage('pack_1200', this)">
              <span class="badge bg-success text-white rounded-pill px-2 py-0.5" style="font-size:0.65rem;">Best Value</span>
              <div class="fw-bold fs-6 text-warning my-1">+1200 Coins</div>
              <div class="fw-bold text-white small">₹99</div>
            </div>
          </div>
        </div>

        <!-- Step 2: Live QR Code Card -->
        <div class="p-4 rounded-4 bg-surface-2 border text-center position-relative">
          <div class="d-flex justify-content-between align-items-center mb-3 text-muted small flex-wrap gap-2">
            <div><i class="bi bi-shield-check text-success me-1"></i>100% Secure Instant UPI Payment Gateway</div>
            <div class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1" id="qrTimerBadge">
              <i class="bi bi-clock-history me-1"></i>Session expires in: <span id="qrCountdown">04:59</span>
            </div>
          </div>

          <!-- Dynamic QR Image Box -->
          <div class="my-3">
            <div class="qc-qr-container position-relative">
              <?php
                $initialUpi = defined('UPI_PAYMENT_ID') ? UPI_PAYMENT_ID : '';
                $initialUpiUrl = 'upi://pay?pa=' . $initialUpi . '&pn=QuizCraft&am=' . $passPrice . '&cu=INR&tn=QuizCraft_1Day_Unlimited_AI';
              ?>
              <img id="qrCodeImg" 
                   src="https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=8&data=<?= urlencode($initialUpiUrl) ?>" 
                   onerror="this.onerror=null;this.src='https://quickchart.io/qr?size=260&text=<?= urlencode($initialUpiUrl) ?>';"
                   alt="Payment QR Code"
                   style="width: 100%; max-width: 240px; height: auto; border-radius: 12px; background: #fff; padding: 6px; box-shadow: 0 4px 15px rgba(0,0,0,0.15);">
              <div class="mt-2 small fw-bold text-dark d-flex align-items-center justify-content-center gap-1">
                <i class="bi bi-phone"></i> Scan with GPay / PhonePe / Paytm / BHIM
              </div>
            </div>
            <!-- Payment Helper Status -->
            <div id="qrAutoDetectStatus" class="small text-muted d-flex align-items-center justify-content-center gap-1.5 mt-2.5">
              <i class="bi bi-info-circle text-info"></i>
              <span class="text-white small">Scan the QR code with any UPI app, then click verify below</span>
            </div>
          </div>

          <!-- Amount to pay -->
          <div class="my-2">
            <span class="text-muted small">Payable Amount:</span>
            <span class="display-6 fw-bold text-warning ms-1" id="qrAmountDisplay">₹<?= $passPrice ?>.00</span>
            <div class="text-muted small mt-1">Ref ID: <code class="text-amber" id="qrTxId">QC<?= date('YmdHis') ?></code></div>
          </div>

          <!-- UPI ID Copy Box -->
          <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill bg-surface-1 border mt-2">
            <span class="small text-muted">UPI ID:</span>
            <strong class="small text-amber font-monospace" id="qrUpiId"><?= defined('UPI_PAYMENT_ID') ? e(UPI_PAYMENT_ID) : '' ?></strong>
            <button type="button" class="btn btn-sm btn-link p-0 text-muted hover-amber" onclick="copyUpiId(this)" title="Copy UPI ID">
              <i class="bi bi-clipboard"></i>
            </button>
          </div>

          <!-- Alert Container in QR Modal -->
          <div id="qrAlertBox" class="d-none mt-3"></div>

          <!-- Action Buttons -->
          <div class="mt-4 pt-3 border-top border-secondary border-opacity-10 d-flex flex-column flex-sm-row justify-content-center gap-3">
            <button type="button" class="btn btn-success fw-bold px-4 py-2.5 rounded-pill shadow-sm d-flex align-items-center justify-content-center gap-2" id="confirmPaymentBtn" onclick="confirmDemoPayment(this)">
              <i class="bi bi-check2-circle fs-5"></i>
              <span>I Have Paid &amp; Verify Payment</span>
            </button>
            <button type="button" class="btn btn-outline-secondary px-4 py-2.5 rounded-pill" data-bs-dismiss="modal">
              Cancel
            </button>
          </div>

        </div>

      </div>
    </div>
  </div>
</div>

<?php portal_footer(); ?>
