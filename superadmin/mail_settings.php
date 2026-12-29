<?php
/**
 * QuizCraft - Super Admin: Gmail & Gemini AI Settings
 * Simple, editable configuration strictly for Gmail SMTP and Google Gemini API.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/env_editor.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/ai.php';
require_once __DIR__ . '/../includes/portal.php';
require_admin();

$me = current_user();
$adminId = (int) ($me['id'] ?? 0);

$currentGmail = (string) (getenv('QC_SMTP_USER') !== false ? getenv('QC_SMTP_USER') : '');
$currentPass  = (string) (getenv('QC_SMTP_PASS') !== false ? getenv('QC_SMTP_PASS') : '');
$currentFromName = (string) (getenv('QC_MAIL_FROM_NAME') !== false && trim((string) getenv('QC_MAIL_FROM_NAME')) !== '' ? getenv('QC_MAIL_FROM_NAME') : 'QuizCraft');

$currentAiUrl   = (string) (getenv('QC_AI_URL') !== false ? getenv('QC_AI_URL') : '');
$currentAiKey   = (string) (getenv('QC_AI_KEY') !== false ? getenv('QC_AI_KEY') : '');
$currentAiModel = (string) (getenv('QC_AI_MODEL') !== false ? getenv('QC_AI_MODEL') : 'gemini-2.5-flash');
$isGeminiUrl    = str_contains(strtolower($currentAiUrl), 'generativelanguage.googleapis.com');
$isGeminiReady  = $isGeminiUrl && trim($currentAiKey) !== '';
$selectedGeminiModel = array_key_exists($currentAiModel, QC_GEMINI_MODELS) ? $currentAiModel : 'gemini-2.5-flash';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $action = (string) ($_POST['action'] ?? '');

    // 1. Save Gmail Settings ONLY
    if ($action === 'save_gmail') {
        $gmailEmail = strtolower(trim((string) ($_POST['gmail_email'] ?? '')));
        $gmailName  = trim((string) ($_POST['gmail_name'] ?? 'QuizCraft')) ?: 'QuizCraft';
        // Strip spaces because Google displays 16-char App Passwords in groups of 4.
        $gmailPassInput = preg_replace('/\s+/', '', trim((string) ($_POST['gmail_app_password'] ?? '')));
        $finalPass = $gmailPassInput !== '' ? $gmailPassInput : $currentPass;

        if (!filter_var($gmailEmail, FILTER_VALIDATE_EMAIL) || !str_ends_with($gmailEmail, '@gmail.com')) {
            set_flash('danger', 'Please enter a valid Gmail address ending with @gmail.com.');
        } elseif ($finalPass === '') {
            set_flash('danger', 'Please enter your 16-character Gmail App Password.');
        } else {
            [$ok, $msg] = qc_env_update([
                'QC_MAIL_MODE'      => 'smtp',
                'QC_SMTP_HOST'      => 'smtp.gmail.com',
                'QC_SMTP_PORT'      => 587,
                'QC_SMTP_SECURE'    => 'tls',
                'QC_SMTP_USER'      => $gmailEmail,
                'QC_SMTP_PASS'      => $finalPass,
                'QC_MAIL_FROM'      => $gmailEmail,
                'QC_MAIL_FROM_NAME' => $gmailName,
            ]);
            if ($ok) {
                audit_log($conn, 'GMAIL_SETTINGS_UPDATED', $adminId, 'settings', 0, 'Updated Gmail SMTP sender to ' . $gmailEmail);
                set_flash('success', 'Gmail settings saved! You can now click "Send Test Email" to verify.');
            } else {
                set_flash('danger', $msg);
            }
        }
        redirect(base_url('superadmin/mail_settings.php'));
    }

    // 2. Test Gmail Delivery
    if ($action === 'test_email') {
        $to = trim((string) ($_POST['test_recipient'] ?? ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Please enter a valid recipient email address for the test.');
        } elseif (!SMTP_CONFIGURED) {
            set_flash('warning', 'Please save your Gmail address and App Password first.');
        } else {
            [$ok, $msg] = send_mail(
                $to,
                'QuizCraft Gmail Test Email',
                '<div style="font-family:Arial,sans-serif;padding:20px;border:1px solid #e2e8f0;border-radius:10px;max-width:520px;"><h2 style="margin-top:0;color:#0d9488;">QuizCraft Gmail Test</h2><p>Your Gmail SMTP setup is working properly!</p><p style="color:#64748b;font-size:12px;">Sender: ' . e(MAIL_FROM_NAME . ' <' . MAIL_FROM . '>') . '<br>Triggered by: ' . e($me['name'] ?? 'Admin') . ' at ' . date('d M Y, h:i A') . '</p></div>'
            );
            set_flash($ok ? 'success' : 'danger', ($ok ? 'Test email sent successfully: ' : 'Gmail test failed: ') . $msg);
        }
        redirect(base_url('superadmin/mail_settings.php'));
    }

    // 3. Save Gemini API Key Settings ONLY
    if ($action === 'save_gemini') {
        $apiKeyInput = trim((string) ($_POST['gemini_api_key'] ?? ''));
        $modelInput  = trim((string) ($_POST['gemini_model'] ?? 'gemini-2.5-flash'));
        if (!array_key_exists($modelInput, QC_GEMINI_MODELS)) {
            $modelInput = 'gemini-2.5-flash';
        }
        $finalKey = $apiKeyInput !== '' ? $apiKeyInput : ($isGeminiUrl ? $currentAiKey : '');

        if ($finalKey === '') {
            set_flash('danger', 'Please enter your Google Gemini API key.');
        } else {
            [$ok, $msg] = qc_env_update([
                'QC_AI_URL'   => QC_GEMINI_API_URL,
                'QC_AI_KEY'   => $finalKey,
                'QC_AI_MODEL' => $modelInput,
            ]);
            if ($ok) {
                audit_log($conn, 'GEMINI_SETTINGS_UPDATED', $adminId, 'settings', 0, 'Updated Gemini AI configuration (model: ' . $modelInput . ')');
                set_flash('success', 'Gemini API settings saved! Click "Test Gemini API" below to confirm it works.');
            } else {
                set_flash('danger', $msg);
            }
        }
        redirect(base_url('superadmin/mail_settings.php'));
    }

    // 4. Test Live Gemini API Connection
    if ($action === 'test_gemini') {
        if (!$isGeminiReady) {
            set_flash('warning', 'Please enter your Google Gemini API key and click "Save Gemini Settings" first.');
        } else {
            $started = microtime(true);
            $resp = ai_http_post_json(
                QC_GEMINI_API_URL,
                [
                    'model' => $selectedGeminiModel,
                    'messages' => [
                        ['role' => 'user', 'content' => 'Reply with exactly: OK'],
                    ],
                    'max_tokens' => 16,
                ],
                25
            );
            $elapsedMs = (int) round((microtime(true) - $started) * 1000);

            if ($resp['body'] === false) {
                set_flash('danger', 'Gemini connection failed: ' . ($resp['error'] ?: 'Network error.'));
            } else {
                $json = json_decode($resp['body'], true);
                if ($resp['status'] >= 400 || !isset($json['choices'][0]['message']['content'])) {
                    $errMsg = $json['error']['message'] ?? ('HTTP ' . $resp['status'] . ' error from Gemini API.');
                    set_flash('danger', 'Gemini API test failed: ' . $errMsg);
                } else {
                    $reply = trim((string) $json['choices'][0]['message']['content']);
                    $replyPreview = mb_strimwidth($reply, 0, 60, '...');
                    set_flash('success', "Gemini API connected! Model: {$selectedGeminiModel} · Reply: \"{$replyPreview}\" ({$elapsedMs} ms)");
                }
            }
        }
        redirect(base_url('superadmin/mail_settings.php'));
    }
}

portal_header('Gmail & Gemini AI Settings', 'superadmin');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h3 class="mb-1 fw-bold"><i class="bi bi-sliders2 text-amber me-2"></i>Gmail &amp; Gemini AI Settings</h3>
    <p class="text-muted small mb-0">Simple controls to update and test your Gmail sender and Google Gemini API key. Saved securely inside <code>.env</code>.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <span class="badge <?= SMTP_CONFIGURED ? 'bg-success' : 'bg-warning text-dark' ?> px-3 py-2">
      <i class="bi bi-envelope-check me-1"></i><?= SMTP_CONFIGURED ? 'Gmail Ready' : 'Gmail Needed' ?>
    </span>
    <span class="badge <?= $isGeminiReady ? 'bg-success' : 'bg-warning text-dark' ?> px-3 py-2">
      <i class="bi bi-stars me-1"></i><?= $isGeminiReady ? 'Gemini Ready' : 'Gemini Key Needed' ?>
    </span>
  </div>
</div>

<?php if ($flash = get_flash()): ?>
  <div class="alert alert-<?= e($flash['type']) ?> border-0 shadow-sm mb-4 d-flex align-items-center gap-2">
    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : ($flash['type'] === 'warning' ? 'exclamation-triangle-fill' : 'x-circle-fill') ?> fs-5 flex-shrink-0"></i>
    <div><?= e($flash['message']) ?></div>
  </div>
<?php endif; ?>

<div class="row g-4">
  <!-- ===================== 1. GMAIL SETTINGS & TEST ===================== -->
  <div class="col-12 col-xl-6">
    <div class="qc-card p-3 p-md-4 h-100 d-flex flex-column gap-4">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div class="d-flex align-items-center gap-3">
          <div class="qc-qstudio-kpi-icon is-teal flex-shrink-0">
            <i class="bi bi-envelope-at-fill fs-5"></i>
          </div>
          <div>
            <h5 class="fw-bold mb-0">Gmail Settings</h5>
            <small class="text-muted">Used for OTP codes, quiz reports &amp; graduation PDFs</small>
          </div>
        </div>
        <span class="badge <?= SMTP_CONFIGURED ? 'bg-success-subtle text-success border border-success border-opacity-25' : 'bg-warning-subtle text-warning border border-warning border-opacity-25' ?>">
          <?= SMTP_CONFIGURED ? 'Connected' : 'Not Set' ?>
        </span>
      </div>

      <form method="post" action="<?= e(base_url('superadmin/mail_settings.php')) ?>" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_gmail">

        <div class="mb-3">
          <label class="form-label small fw-semibold" for="gmailName">Sender Name</label>
          <input type="text" id="gmailName" name="gmail_name" class="form-control" maxlength="80"
                 value="<?= e($currentFromName) ?>" placeholder="QuizCraft">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold" for="gmailEmail">Gmail Address *</label>
          <input type="email" id="gmailEmail" name="gmail_email" class="form-control" required
                 value="<?= e($currentGmail) ?>" placeholder="yourname@gmail.com">
          <div class="form-text">Only standard <strong>@gmail.com</strong> addresses are accepted.</div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold" for="gmailPass">Gmail App Password</label>
          <div class="input-group">
            <input type="password" id="gmailPass" name="gmail_app_password" class="form-control"
                   autocomplete="new-password"
                   placeholder="<?= $currentPass !== '' ? 'Saved (' . e(qc_secret_mask($currentPass)) . ') — leave blank to keep' : '16-character Gmail App Password' ?>">
            <button type="button" class="btn qc-btn-ghost border" onclick="toggleSecretField('gmailPass', this)" aria-label="Show or hide password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
          <div class="form-text">Create a 16-character App Password in Google Account &rarr; Security &rarr; 2-Step Verification. Spaces are removed automatically.</div>
        </div>

        <div class="p-2 px-3 rounded-3 bg-surface-2 border small text-muted mb-3">
          <i class="bi bi-lock-fill text-success me-1"></i>
          Fixed Gmail SMTP: <strong>smtp.gmail.com</strong> &middot; Port <strong>587</strong> &middot; <strong>TLS</strong>
        </div>

        <div class="d-grid d-sm-flex">
          <button type="submit" class="btn qc-btn px-4">
            <i class="bi bi-save me-1"></i> Save Gmail Settings
          </button>
        </div>
      </form>

      <!-- Test Gmail Delivery -->
      <div class="pt-3 border-top mt-auto">
        <h6 class="fw-bold mb-2"><i class="bi bi-send-check text-info me-1"></i> Test Gmail Delivery</h6>
        <form method="post" action="<?= e(base_url('superadmin/mail_settings.php')) ?>" class="row g-2 align-items-end">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="test_email">
          <div class="col-12 col-sm-7">
            <label class="form-label small text-muted mb-1" for="testRecipient">Send Test Email To</label>
            <input type="email" id="testRecipient" name="test_recipient" class="form-control" required
                   value="<?= e($me['email'] ?? $currentGmail) ?>" placeholder="recipient@gmail.com">
          </div>
          <div class="col-12 col-sm-5 d-grid">
            <button type="submit" class="btn btn-outline-info">
              <i class="bi bi-send me-1"></i> Send Test
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ===================== 2. GEMINI AI API SETTINGS & TEST ===================== -->
  <div class="col-12 col-xl-6">
    <div class="qc-card p-3 p-md-4 h-100 d-flex flex-column gap-4">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div class="d-flex align-items-center gap-3">
          <div class="qc-qstudio-kpi-icon is-indigo flex-shrink-0">
            <i class="bi bi-stars fs-5"></i>
          </div>
          <div>
            <h5 class="fw-bold mb-0">Google Gemini AI Settings</h5>
            <small class="text-muted">Used for AI Study Tutor, AI Quiz Generator &amp; Explain with AI</small>
          </div>
        </div>
        <span class="badge <?= $isGeminiReady ? 'bg-success-subtle text-success border border-success border-opacity-25' : 'bg-warning-subtle text-warning border border-warning border-opacity-25' ?>">
          <?= $isGeminiReady ? 'Gemini Active' : 'Needs Key' ?>
        </span>
      </div>

      <?php if (!$isGeminiUrl && trim($currentAiKey) !== ''): ?>
        <div class="alert alert-warning py-2 px-3 small mb-0">
          <i class="bi bi-info-circle-fill me-1"></i>
          Another AI endpoint is currently in <code>.env</code>. Enter your <strong>Google Gemini API key</strong> below and click <strong>Save Gemini Settings</strong> to switch strictly to Gemini.
        </div>
      <?php endif; ?>

      <form method="post" action="<?= e(base_url('superadmin/mail_settings.php')) ?>" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_gemini">

        <div class="mb-3">
          <label class="form-label small fw-semibold" for="geminiApiKey">Gemini API Key *</label>
          <div class="input-group">
            <input type="password" id="geminiApiKey" name="gemini_api_key" class="form-control"
                   autocomplete="new-password"
                   placeholder="<?= $isGeminiReady ? 'Saved (' . e(qc_secret_mask($currentAiKey)) . ') — leave blank to keep' : 'Paste your Google Gemini API key (AIza...)' ?>">
            <button type="button" class="btn qc-btn-ghost border" onclick="toggleSecretField('geminiApiKey', this)" aria-label="Show or hide API key">
              <i class="bi bi-eye"></i>
            </button>
          </div>
          <div class="form-text">Get your key from Google AI Studio. Keys are hidden after saving and never shown in plain text.</div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold" for="geminiModel">Gemini Model</label>
          <select id="geminiModel" name="gemini_model" class="form-select">
            <?php foreach (QC_GEMINI_MODELS as $modelId => $modelLabel): ?>
              <option value="<?= e($modelId) ?>" <?= $selectedGeminiModel === $modelId ? 'selected' : '' ?>>
                <?= e($modelLabel) ?> (<?= e($modelId) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="p-2 px-3 rounded-3 bg-surface-2 border small text-muted mb-3">
          <i class="bi bi-shield-check text-success me-1"></i>
          Fixed Gemini Endpoint: <strong>Google Gemini OpenAI-Compatible API</strong>
        </div>

        <div class="d-grid d-sm-flex">
          <button type="submit" class="btn qc-btn px-4">
            <i class="bi bi-save me-1"></i> Save Gemini Settings
          </button>
        </div>
      </form>

      <!-- Test Gemini API -->
      <div class="pt-3 border-top mt-auto">
        <h6 class="fw-bold mb-2"><i class="bi bi-lightning-charge text-amber me-1"></i> Test Gemini API Connection</h6>
        <p class="text-muted small mb-2">Sends a quick test message to verify your saved Gemini key and selected model.</p>
        <form method="post" action="<?= e(base_url('superadmin/mail_settings.php')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="test_gemini">
          <div class="d-grid d-sm-flex">
            <button type="submit" class="btn btn-outline-warning px-4" <?= $isGeminiReady ? '' : 'disabled' ?>>
              <i class="bi bi-activity me-1"></i> Test Gemini API
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function toggleSecretField(inputId, btn) {
  const el = document.getElementById(inputId);
  if (!el) return;
  const isPwd = el.type === 'password';
  el.type = isPwd ? 'text' : 'password';
  const icon = btn.querySelector('i');
  if (icon) icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
}
</script>

<?php portal_footer(); ?>
