<?php
/**
 * QuizCraft - Teacher Permanent Account Deletion & Rights Handover
 * Allows a teacher to permanently leave QuizCraft and transfer all quizzes, questions,
 * announcements, cosmetics, and teaching rights strictly to another teacher or administrator.
 */
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('Teacher');

$user = current_user();
$teacherId = (int)$user['id'];
$errors = [];
$success = null;

// Calculate assets owned by this teacher
$quizCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM quizzes WHERE created_by = ?', 'i', [$teacherId]);
$questionCount = (int) db_scalar($conn, '
    SELECT COUNT(q.id) 
    FROM questions q 
    JOIN quizzes z ON z.id = q.quiz_id 
    WHERE z.created_by = ?', 'i', [$teacherId]);
$pendingReviewCount = (int) db_scalar($conn, '
    SELECT COUNT(r.id) 
    FROM results r 
    JOIN quizzes q ON q.id = r.quiz_id 
    WHERE q.created_by = ? AND (r.answers_approved = 0 OR r.answers_approved IS NULL)', 'i', [$teacherId]);
$announcementCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM announcements WHERE created_by = ?', 'i', [$teacherId]);
$cosmeticsCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM shop_items WHERE created_by = ?', 'i', [$teacherId]);

// Fetch eligible recipients: strictly other active Teachers or Super Admins only
$eligibleRecipients = db_all($conn, "
    SELECT u.id, u.name, u.email, u.role, u.role_id, r.name AS role_name,
           c.name AS college_name, d.name AS department_name
    FROM users u
    LEFT JOIN roles r ON r.id = u.role_id
    LEFT JOIN colleges c ON c.id = u.college_id
    LEFT JOIN departments d ON d.id = u.department_id
    WHERE u.id <> ?
      AND (u.role_id IN (1, 2) OR u.role IN ('Teacher', 'Super Admin'))
      AND (u.account_status = 'approved' OR u.account_status IS NULL)
    ORDER BY (u.role_id = 1 OR u.role = 'Super Admin') DESC, u.name ASC
", 'i', [$teacherId]);

// Handle Handover Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'execute_handover') {
    csrf_verify();

    $recipientId = (int)($_POST['recipient_id'] ?? 0);
    $password = $_POST['password'] ?? '';
    $confirmationPhrase = trim($_POST['confirmation_phrase'] ?? '');
    $reason = trim($_POST['reason'] ?? '');

    // 1. Validate recipient
    if ($recipientId <= 0 || $recipientId === $teacherId) {
        $errors[] = 'Please select a valid recipient teacher or administrator.';
    } else {
        $recipient = db_one($conn, "
            SELECT u.*, r.name AS role_name 
            FROM users u 
            LEFT JOIN roles r ON r.id = u.role_id 
            WHERE u.id = ? 
              AND (u.role_id IN (1, 2) OR u.role IN ('Teacher', 'Super Admin'))
              AND (u.account_status = 'approved' OR u.account_status IS NULL)", 'i', [$recipientId]);
        if (!$recipient) {
            $errors[] = 'The selected recipient is not authorized. Rights can only be transferred to active teachers or administrators.';
        }
    }

    // 2. Validate Password
    $dbUser = db_one($conn, 'SELECT password FROM users WHERE id = ?', 'i', [$teacherId]);
    if (!$dbUser || !password_verify($password, $dbUser['password'])) {
        $errors[] = 'Incorrect account password. Please enter your current password to authorize this action.';
    }

    // 3. Confirmation phrase check
    if (strtoupper($confirmationPhrase) !== 'CONFIRM LEAVE') {
        $errors[] = 'Please type "CONFIRM LEAVE" exactly in the confirmation field to proceed.';
    }

    // Execute atomic handover if no errors
    if (empty($errors) && !empty($recipient)) {
        $conn->begin_transaction();
        try {
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
            ensure_payment_requests_schema($conn);

            // Collect exact IDs of assets before transferring
            $quizList = db_all($conn, 'SELECT id FROM quizzes WHERE created_by = ?', 'i', [$teacherId]);
            $quizIds = !empty($quizList) ? implode(',', array_column($quizList, 'id')) : '';

            $announcementList = db_all($conn, 'SELECT id FROM announcements WHERE created_by = ?', 'i', [$teacherId]);
            $announcementIds = !empty($announcementList) ? implode(',', array_column($announcementList, 'id')) : '';

            $cosmeticList = db_all($conn, 'SELECT id FROM shop_items WHERE created_by = ?', 'i', [$teacherId]);
            $cosmeticsIds = !empty($cosmeticList) ? implode(',', array_column($cosmeticList, 'id')) : '';

            // 1. Transfer Quizzes ownership
            db_exec($conn, 'UPDATE quizzes SET created_by = ? WHERE created_by = ?', 'ii', [$recipientId, $teacherId]);

            // 2. Transfer Announcements ownership
            db_exec($conn, 'UPDATE announcements SET created_by = ? WHERE created_by = ?', 'ii', [$recipientId, $teacherId]);

            // 3. Transfer Department Shop Items / Cosmetics
            db_exec($conn, 'UPDATE shop_items SET created_by = ? WHERE created_by = ?', 'ii', [$recipientId, $teacherId]);

            // 4. Log in teacher_handovers table
            db_exec($conn, '
                INSERT INTO teacher_handovers 
                (teacher_id, recipient_id, quizzes_count, announcements_count, cosmetics_count, quiz_ids, announcement_ids, cosmetics_ids, reason, ip_address, status, transferred_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "transferred", NOW())',
                'iiiiisssss',
                [$teacherId, $recipientId, $quizCount, $announcementCount, $cosmeticsCount, $quizIds, $announcementIds, $cosmeticsIds, $reason, $ipAddress]
            );

            // 5. Deactivate leaving teacher's account & revoke teacher rights
            db_exec($conn, "
                UPDATE users LEFT JOIN user_profiles ON user_profiles.user_id = users.id SET account_status = 'inactive', 
                    bio = CONCAT(COALESCE(bio, ''), ' [Account permanently closed & handed over on ', NOW(), ']'),
                    device_token = NULL 
                WHERE users.id = ?", 'i', [$teacherId]);

            // 6. Record audit log
            audit_log(
                $conn,
                'TEACHER_ACCOUNT_HANDOVER',
                $teacherId,
                'users',
                $teacherId,
                "Teacher {$user['name']} permanently left QuizCraft. Transferred {$quizCount} quizzes, {$announcementCount} announcements, and {$cosmeticsCount} cosmetics to {$recipient['name']} (#{$recipientId}). Reason: {$reason}"
            );

            // 7. Send notification to Recipient
            require_once __DIR__ . '/../includes/notifications.php';
            notify_user(
                $conn,
                $recipientId,
                '📦 Teaching Rights & Content Transferred',
                "Teacher {$user['name']} has permanently left QuizCraft and transferred {$quizCount} quizzes, question items, announcements, and grading review privileges to your account.",
                base_url('teacher/quizzes.php'),
                'info'
            );

            // 8. Send notification to all Super Admins
            $admins = db_all($conn, "SELECT id FROM users WHERE role_id = 1 OR role = 'Super Admin'");
            foreach ($admins as $adm) {
                if ((int)$adm['id'] !== $recipientId) {
                    notify_user(
                        $conn,
                        (int)$adm['id'],
                        'ℹ️ Faculty Account Closed',
                        "Faculty member {$user['name']} has completed exit handover. All assets ({$quizCount} quizzes) have been reassigned to {$recipient['name']}.",
                        base_url('superadmin/audit_log.php'),
                        'warning'
                    );
                }
            }

            $conn->commit();

            // Destroy teacher's session
            $_SESSION = [];
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params["path"], $params["domain"],
                    $params["secure"], $params["httponly"]
                );
            }
            session_destroy();

            // Redirect to login with friendly handover farewell message
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Your QuizCraft teacher account has been permanently closed. All your data (' . $quizCount . ' quizzes, questions, and announcements) and teacher rights have been successfully transferred to ' . htmlspecialchars($recipient['name']) . '. Thank you for your service!'
            ];
            redirect(base_url('login.php'));
            exit;

        } catch (Throwable $e) {
            $conn->rollback();
            $errors[] = 'The handover could not be saved. Please retry or contact an administrator.';
        }
    }
}

$page_title = 'Handover & Leave Account';
portal_header($page_title, 'teacher');
?>

<!-- Header Banner -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="badge bg-danger px-2.5 py-1.5 rounded-pill"><i class="bi bi-door-open-fill me-1"></i> Account Departure</span>
      <h2 class="mb-0 fw-bold">Handover & Leave QuizCraft</h2>
    </div>
    <p class="text-muted mb-0">Permanently close your faculty account and transfer all quizzes, questions, and teacher rights to another teacher or administrator.</p>
  </div>
  <a href="<?= e(base_url('teacher/profile.php')) ?>" class="btn qc-btn-ghost btn-sm shadow-sm">
    <i class="bi bi-arrow-left me-1"></i> Back to Profile
  </a>
</div>

<!-- Errors Alert -->
<?php if (!empty($errors)): ?>
  <div class="alert alert-danger shadow-sm mb-4">
    <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> Cannot complete handover:</div>
    <ul class="mb-0 ps-3">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<!-- Important Warning Card -->
<div class="qc-card p-4 mb-4 border-danger border-opacity-50" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.08) 0%, var(--qc-surface) 100%);">
  <div class="d-flex gap-3 align-items-start">
    <div class="qc-icon bg-danger bg-opacity-10 border border-danger border-opacity-25 text-danger flex-shrink-0" style="width: 52px; height: 52px; font-size: 1.6rem; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
      <i class="bi bi-shield-exclamation"></i>
    </div>
    <div>
      <h5 class="fw-bold text-danger mb-1">Permanent Handover &amp; Account Termination Notice</h5>
      <p class="text-muted small mb-2" style="line-height: 1.6;">
        This action is <strong>irreversible</strong>. When you confirm and leave QuizCraft:
      </p>
      <div class="row g-2 small text-muted">
        <div class="col-md-6">
          <i class="bi bi-check2-circle text-success me-1"></i> All your created quizzes and questions will be transferred to your chosen recipient.
        </div>
        <div class="col-md-6">
          <i class="bi bi-check2-circle text-success me-1"></i> Your recipient will inherit rights to evaluate, approve, and manage submissions.
        </div>
        <div class="col-md-6">
          <i class="bi bi-check2-circle text-success me-1"></i> Published announcements &amp; department cosmetics will be preserved under their custody.
        </div>
        <div class="col-md-6">
          <i class="bi bi-x-circle text-danger me-1"></i> Your current faculty account will be closed and you will be immediately logged out.
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Grid: Asset Preview (Left) & Handover Form (Right) -->
<div class="row g-4">

  <!-- Left: Content Being Transferred -->
  <div class="col-lg-5">
    <div class="qc-card p-4 shadow-sm h-100">
      <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
        <i class="bi bi-box-seam text-amber"></i> Content Handover Summary
      </h5>
      <p class="text-muted small mb-4">
        Below is the inventory of academic content that will be transferred from your account 
        <strong class="text-white">(<?= e($user['name']) ?>)</strong> to the designated recipient:
      </p>

      <div class="d-flex flex-column gap-3 mb-4">
        <div class="d-flex align-items-center justify-content-between p-3 rounded bg-surface-2 border">
          <div class="d-flex align-items-center gap-3">
            <i class="bi bi-journal-text fs-4 text-primary"></i>
            <div>
              <div class="fw-bold text-white">Quizzes Created</div>
              <small class="text-muted">Total active &amp; scheduled assessments</small>
            </div>
          </div>
          <span class="fs-4 fw-bold text-primary"><?= $quizCount ?></span>
        </div>

        <div class="d-flex align-items-center justify-content-between p-3 rounded bg-surface-2 border">
          <div class="d-flex align-items-center gap-3">
            <i class="bi bi-question-square fs-4 text-info"></i>
            <div>
              <div class="fw-bold text-white">Question Bank Items</div>
              <small class="text-muted">MCQs and explanations in quizzes</small>
            </div>
          </div>
          <span class="fs-4 fw-bold text-info"><?= $questionCount ?></span>
        </div>

        <div class="d-flex align-items-center justify-content-between p-3 rounded bg-surface-2 border">
          <div class="d-flex align-items-center gap-3">
            <i class="bi bi-hourglass-split fs-4 text-warning"></i>
            <div>
              <div class="fw-bold text-white">Pending Submissions</div>
              <small class="text-muted">Awaiting teacher answer release</small>
            </div>
          </div>
          <span class="fs-4 fw-bold text-warning"><?= $pendingReviewCount ?></span>
        </div>

        <div class="d-flex align-items-center justify-content-between p-3 rounded bg-surface-2 border">
          <div class="d-flex align-items-center gap-3">
            <i class="bi bi-megaphone fs-4 text-success"></i>
            <div>
              <div class="fw-bold text-white">Announcements</div>
              <small class="text-muted">Class &amp; department circulars</small>
            </div>
          </div>
          <span class="fs-4 fw-bold text-success"><?= $announcementCount ?></span>
        </div>

        <div class="d-flex align-items-center justify-content-between p-3 rounded bg-surface-2 border">
          <div class="d-flex align-items-center gap-3">
            <i class="bi bi-stars fs-4 text-amber"></i>
            <div>
              <div class="fw-bold text-white">Shop Cosmetics</div>
              <small class="text-muted">Department frames &amp; badges</small>
            </div>
          </div>
          <span class="fs-4 fw-bold text-amber"><?= $cosmeticsCount ?></span>
        </div>
      </div>

      <div class="alert alert-info py-2 px-3 small border border-info border-opacity-25 mb-0">
        <i class="bi bi-info-circle-fill me-1"></i> No quiz data or student attempt history is deleted. Everything will seamlessly transition to the new faculty/admin owner.
      </div>
    </div>
  </div>

  <!-- Right: Recipient Selection & Authorization Form -->
  <div class="col-lg-7">
    <div class="qc-card p-4 shadow-sm">
      <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
        <i class="bi bi-person-check-fill text-danger"></i> Authorize Transfer &amp; Leave
      </h5>
      <p class="text-muted small mb-4">
        Select a verified colleague or system administrator who will take ownership of your teaching materials and evaluation duties.
      </p>

      <form method="post" id="handoverForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="execute_handover">

        <!-- Recipient Selection -->
        <div class="mb-4">
          <label class="form-label fw-bold">
            Select Recipient (Teacher or Admin Only) <span class="text-danger">*</span>
          </label>
          <select name="recipient_id" class="form-select form-select-lg" required>
            <option value="">-- Choose Colleague or Administrator --</option>
            
            <!-- Group 1: Super Administrators -->
            <optgroup label="👑 System Administrators">
              <?php foreach ($eligibleRecipients as $r): 
                if ((int)$r['role_id'] === 1 || $r['role'] === 'Super Admin'):
              ?>
                <option value="<?= (int)$r['id'] ?>">
                  <?= e($r['name']) ?> (<?= e($r['email']) ?>) &mdash; Super Admin
                </option>
              <?php endif; endforeach; ?>
            </optgroup>

            <!-- Group 2: Fellow Faculty / Teachers -->
            <optgroup label="👨‍🏫 Fellow Faculty / Teachers">
              <?php foreach ($eligibleRecipients as $r): 
                if ((int)$r['role_id'] !== 1 && $r['role'] !== 'Super Admin'):
                  $deptInfo = !empty($r['department_name']) ? ' [' . $r['department_name'] . ']' : '';
              ?>
                <option value="<?= (int)$r['id'] ?>">
                  <?= e($r['name']) ?> (<?= e($r['email']) ?>)<?= e($deptInfo) ?>
                </option>
              <?php endif; endforeach; ?>
            </optgroup>
          </select>
          <div class="form-text small">
            <i class="bi bi-shield-lock me-1"></i> As per institutional policy, rights can only be shared with verified Faculty Members or Administrators.
          </div>
        </div>

        <!-- Handover Reason / Notes -->
        <div class="mb-4">
          <label class="form-label fw-semibold">Reason for Departure / Handover Notes <small class="text-muted">(Optional)</small></label>
          <textarea name="reason" rows="2" class="form-control" placeholder="e.g. End of tenure, sabbatical, transferring institution, or retirement..."></textarea>
        </div>

        <hr class="my-4 border-secondary border-opacity-25">

        <!-- Security Verification -->
        <div class="mb-3">
          <label class="form-label fw-bold">
            Verify Your Current Password <span class="text-danger">*</span>
          </label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
            <input type="password" name="password" class="form-control" placeholder="Enter your current password" required autocomplete="current-password">
          </div>
          <div class="form-text small">Required to protect your account against unauthorized termination.</div>
        </div>

        <!-- Confirmation Phrase -->
        <div class="mb-4">
          <label class="form-label fw-bold text-danger">
            Type <span class="badge bg-danger text-white px-2 font-monospace">CONFIRM LEAVE</span> to confirm: <span class="text-danger">*</span>
          </label>
          <input type="text" name="confirmation_phrase" class="form-control font-monospace border-danger" placeholder="CONFIRM LEAVE" required autocomplete="off">
        </div>

        <!-- Agreement Checkbox -->
        <div class="form-check mb-4">
          <input class="form-check-input" type="checkbox" id="agreeCheck" required>
          <label class="form-check-label small text-muted" for="agreeCheck">
            I understand that my account will be permanently deactivated and all my quizzes and rights will be reassigned immediately to the selected recipient.
          </label>
        </div>

        <!-- Action Buttons -->
        <div class="d-flex align-items-center gap-3">
          <button type="submit" class="btn btn-danger px-4 py-2.5 fw-bold shadow-sm" onclick="return confirm('Are you completely sure you want to permanently leave QuizCraft and transfer all your content?')">
            <i class="bi bi-box-arrow-left me-1"></i> Handover All Data &amp; Permanently Leave
          </button>
          <a href="<?= e(base_url('teacher/profile.php')) ?>" class="btn qc-btn-ghost">
            Cancel
          </a>
        </div>

      </form>
    </div>
  </div>

</div>

<?php portal_footer(); ?>
