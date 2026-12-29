<?php
/**
 * QuizCraft - OTP Verification
 * Handles both Login OTP and Registration OTP
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';

if (is_logged_in()) {
    redirect(role_home_url());
}

$errors  = [];
$mode    = null;          // 'login' or 'register'
$pending = null;
$masked  = '';

/* ---------- Detect which flow ---------- */
if (!empty($_SESSION['otp_pending'])) {
    // Login flow
    $mode    = 'login';
    $pending = $_SESSION['otp_pending'];
    $masked  = preg_replace('/^(.).*(@.*)$/', '$1•••••$2', $pending['email'] ?? '');
} elseif (!empty($_SESSION['pending_register'])) {
    // Registration flow
    $mode    = 'register';
    $pending = $_SESSION['pending_register'];
    $masked  = preg_replace('/^(.).*(@.*)$/', '$1•••••$2', $pending['email'] ?? '');

    // Check registration OTP expiry
    if (strtotime($pending['expires']) < time()) {
        unset($_SESSION['pending_register']);
        set_flash('error', 'Verification code expired. Please register again.');
        redirect(base_url('register.php'));
    }
} else {
    set_flash('warning', 'Please log in or register first.');
    redirect(base_url('login.php'));
}

/* ---------- Handle POST ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? 'verify';

    /* ===== RESEND CODE ===== */
    if ($action === 'resend') {

        if ($mode === 'login') {
            $user = db_one($conn, 'SELECT * FROM users WHERE id = ?', 'i', [(int)$pending['user_id']]);
            if ($user) {
                [$sent, $mailMessage, $code] = issue_login_otp($conn, $user);
                $_SESSION['otp_pending']['sent_at'] = time();

                set_flash($sent ? 'success' : 'warning', $sent
                    ? 'A fresh code has been sent to your email.'
                    : 'Mail delivery failed. Please try again.');
            }
            redirect(base_url('verify_otp.php'));
        }

        if ($mode === 'register') {
            $resends = (int) ($pending['otp_resends'] ?? 0);
            $lastSentAt = (int) ($pending['last_sent_at'] ?? 0);
            if ($resends >= 3) {
                $errors[] = 'You have reached the resend limit. Please register again.';
            } elseif ($lastSentAt > 0 && (time() - $lastSentAt) < 60) {
                $errors[] = 'Please wait one minute before requesting another code.';
            } else {
            // Generate new OTP for registration
            $otp      = (string) random_int(100000, 999999);
            $otp_hash = password_hash($otp, PASSWORD_BCRYPT);
            $expires  = date('Y-m-d H:i:s', time() + 10 * 60);

            $_SESSION['pending_register']['otp_hash'] = $otp_hash;
            $_SESSION['pending_register']['expires']  = $expires;
            $_SESSION['pending_register']['otp_attempts'] = 0;
            $_SESSION['pending_register']['otp_resends'] = $resends + 1;
            $_SESSION['pending_register']['last_sent_at'] = time();

            $subject = 'QuizCraft - Your Verification Code';
            $body = register_otp_email_template($pending['name'], $otp);

            if (function_exists('send_email') && send_email($pending['email'], $subject, $body)) {
                set_flash('success', 'A new verification code has been sent to your email.');
            } else {
                // fallback if send_email not available
                if (function_exists('issue_login_otp')) {
                    // try using existing mailer if possible
                }
                set_flash('warning', 'Could not resend email. Please try again.');
            }
            redirect(base_url('verify_otp.php'));
            }
        }
    }

    /* ===== VERIFY CODE ===== */
    $entered = preg_replace('/\D/', '', $_POST['otp'] ?? '');

    if (strlen($entered) !== 6) {
        $errors[] = 'Enter the 6-digit code exactly as it appears in the email.';
    } else {

        // ---------- LOGIN VERIFY ----------
                // ---------- LOGIN VERIFY (success) ----------
        if ($mode === 'login') {
            $otp = db_one(
                $conn,
                'SELECT * FROM login_otps WHERE user_id = ? AND used = 0 ORDER BY id DESC LIMIT 1',
                'i',
                [(int)$pending['user_id']]
            );

            if (!$otp) {
                audit_log($conn, 'LOGIN_FAIL_OTP_NO_ACTIVE_CODE', (int)$pending['user_id'], null, null, 'No active OTP code found.');
                $errors[] = 'No active code found. Please request a new one.';
            } elseif (strtotime($otp['expires_at']) < time()) {
                db_exec($conn, 'UPDATE login_otps SET used = 1 WHERE id = ?', 'i', [(int)$otp['id']]);
                audit_log($conn, 'LOGIN_FAIL_OTP_EXPIRED', (int)$pending['user_id'], null, null, 'Expired OTP code used.');
                $errors[] = 'That code has expired. Request a new one below.';
            } elseif ((int)$otp['attempts'] >= OTP_MAX_ATTEMPTS) {
                db_exec($conn, 'UPDATE login_otps SET used = 1 WHERE id = ?', 'i', [(int)$otp['id']]);
                audit_log($conn, 'LOGIN_FAIL_OTP_MAX_ATTEMPTS', (int)$pending['user_id'], null, null, 'Maximum OTP attempts reached.');
                $errors[] = 'Too many incorrect attempts. Request a new code.';
            } elseif (password_verify($entered, $otp['otp_hash'])) {

                // Claim the one-time code atomically before creating any session.
                $claim=$conn->prepare('UPDATE login_otps SET used=1 WHERE id=? AND used=0 AND expires_at>NOW()');
                $otpId=(int)$otp['id'];$claim->bind_param('i',$otpId);$claim->execute();$claimed=$claim->affected_rows;$claim->close();
                if($claimed!==1){set_flash('warning','That code was already used or expired. Request a new code.');redirect(base_url('verify_otp.php'));}

                $user = db_one($conn, 'SELECT * FROM users WHERE id = ?', 'i', [(int)$pending['user_id']]);

                if (!$user) {
                    $errors[] = 'User account not found.';
                } else {
                    $accStatus = strtolower(trim((string)($user['account_status'] ?? 'approved')));
                    if (!in_array($accStatus, ['approved', 'active'], true)) {
                        $errors[] = 'Your account is currently ' . htmlspecialchars($accStatus) . '. Please contact your administrator.';
                    } else {

                    // ========== SINGLE DEVICE CHECK (START) ==========
                    // Admin can always log in. Students: only 1 mobile device.
                    if ((int)$user['role_id'] === 3) {
                        $existingToken = trim((string)($user['device_token'] ?? ''));

                        // Detect if the current login attempt is from a mobile device.
                        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                        $isMobile = (stripos($userAgent, 'mobile') !== false || stripos($userAgent, 'android') !== false);

                        // If a token exists and the new login is from a mobile device, block it.
                        // This enforces the "one mobile device" rule. Desktop logins can proceed.
                        if ($existingToken !== '') {
                            unset($_SESSION['otp_pending']);
                            set_flash('danger', 'This account is already signed in on another device. Please ask an administrator to reset your device lock.');
                            redirect(base_url('login.php'));
                        } elseif ($existingToken !== '' && !$isMobile) {
                            // If a token exists but the new login is from a desktop,
                            // we will allow it to proceed and overwrite the old token.
                            // This allows users to switch between laptops without being locked out.
                        }
                    }
                    // ========== SINGLE DEVICE CHECK (END) ==========

                    // Clear OTP session
                    unset($_SESSION['otp_pending'], $_SESSION['otp_demo_code']);

                    // Create new session
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['id'];

                    // Bind this device (saves token in DB + session)
                    if (function_exists('bind_user_device')) {
                        bind_user_device($conn, (int)$user['id']);
                    } else {
                        // Fallback if helper not added yet
                        $token = bin2hex(random_bytes(32));
                        $_SESSION['device_token'] = $token;
                        db_exec(
                            $conn,
                            'UPDATE users SET device_token = ?, device_info = ?, last_login_at = NOW() WHERE id = ?',
                            'ssi',
                            [
                                $token,
                                substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 180) . ' @ ' . ($_SERVER['REMOTE_ADDR'] ?? ''),
                                (int)$user['id']
                            ]
                        );
                    }

                    set_flash('success', 'Welcome back, ' . $user['name'] . '!');
                    redirect(role_home_url());
                    }
                }

            } else {
                db_exec($conn, 'UPDATE login_otps SET attempts = attempts + 1 WHERE id = ?', 'i', [(int)$otp['id']]);
                $left = max(0, OTP_MAX_ATTEMPTS - ((int)$otp['attempts'] + 1));
                audit_log($conn, 'LOGIN_FAIL_OTP', (int)$pending['user_id'], null, null, 'Incorrect OTP entered. ' . $left . ' attempt' . ($left === 1 ? '' : 's') . ' remaining.');
                $errors[] = 'Incorrect code. ' . $left . ' attempt' . ($left === 1 ? '' : 's') . ' left.';
            }
        }

        // ---------- REGISTER VERIFY ----------
              // ---------- REGISTER VERIFY ----------
        if ($mode === 'register') {
            $attempts = (int) ($pending['otp_attempts'] ?? 0);
            if ($attempts >= OTP_MAX_ATTEMPTS) {
                unset($_SESSION['pending_register']);
                set_flash('danger', 'Too many incorrect verification attempts. Please register again.');
                redirect(base_url('register.php'));
            }
            if (!password_verify($entered, $pending['otp_hash'])) {
                $_SESSION['pending_register']['otp_attempts'] = $attempts + 1;
                $remaining = max(0, OTP_MAX_ATTEMPTS - $attempts - 1);
                $errors[] = 'Incorrect verification code. ' . $remaining . ' attempt' . ($remaining === 1 ? '' : 's') . ' left.';
            } else {
                // Already a real user?
                if (db_one($conn, 'SELECT id FROM users WHERE email = ?', 's', [$pending['email']])) {
                    unset($_SESSION['pending_register']);
                    set_flash('warning', 'That email is already registered. Please log in instead.');
                    redirect(base_url('login.php'));
                }

                // Already pending?
                if (db_one($conn, 'SELECT id FROM pending_registrations WHERE email = ? AND status = "pending"', 's', [$pending['email']])) {
                    unset($_SESSION['pending_register']);
                    set_flash('info', 'Your registration is already waiting for admin approval.');
                    redirect(base_url('login.php'));
                }

                // Save as PENDING — do NOT create user yet
                db_exec(
                    $conn,
                    'INSERT INTO pending_registrations (name, email, mobile_number, dob, password, requested_class, bio, profile_photo, college_id, semester_id, address, role_id, status, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending", NOW())
                     ON DUPLICATE KEY UPDATE
                       name = VALUES(name),
                       email = VALUES(email),
                       mobile_number = VALUES(mobile_number),
                       dob = VALUES(dob),
                       password = VALUES(password),
                       requested_class = VALUES(requested_class),
                       bio = VALUES(bio),
                       profile_photo = VALUES(profile_photo),
                       college_id = VALUES(college_id),
                       semester_id = VALUES(semester_id),
                       address = VALUES(address),
                       role_id = VALUES(role_id),
                       status = "pending",
                       created_at = NOW(),
                       reviewed_at = NULL,
                       reviewed_by = NULL,
                       admin_note = NULL',
                    'sssssssiisi',
                    [
                        $pending['name'],
                        $pending['email'],
                        $pending['mobile_number'],
                        $pending['dob'],
                        $pending['password'],
                        $pending['class'],   // requested_class
                        $pending['bio'],
                        $pending['profile_photo'],
                        $pending['college_id'],
                        $pending['semester_id'],
                        $pending['address'],
                        $pending['role_id'],
                    ]
                );

                unset($_SESSION['pending_register']);

                set_flash('success', 'Email verified! Your account is now waiting for admin approval. You will be able to log in after approval.');
                redirect(base_url('login.php'));
            }
        }
    }
}

$page_title = 'Verify Code';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-8 col-lg-5">
      <div class="qc-card">

        <div class="text-center mb-4">
          <div class="qc-icon mx-auto mb-3">
            <i class="bi bi-shield-lock fs-2"></i>
          </div>
          <h3 class="mb-1">
            <?= $mode === 'register' ? 'Verify your email' : 'Check your inbox' ?>
          </h3>
          <p class="text-muted small mb-0">
            <?php if ($mode === 'register'): ?>
              We sent a 6-digit code to <strong><?= e($masked) ?></strong>.<br>
              Enter it below to complete registration.
            <?php else: ?>
              Step 2 of 2 — we sent a 6-digit code to <strong><?= e($masked) ?></strong>.<br>
              It expires in <?= defined('OTP_TTL_MINUTES') ? (int)OTP_TTL_MINUTES : 10 ?> minutes.
            <?php endif; ?>
          </p>
        </div>

        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger py-2 small"><?= e($err) ?></div>
        <?php endforeach; ?>

        <!-- Verify Form -->
        <form method="post" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="verify">

          <div class="mb-4">
            <label class="form-label">One-time password</label>
            <input type="text"
                   name="otp"
                   inputmode="numeric"
                   maxlength="6"
                   autocomplete="one-time-code"
                   class="form-control text-center"
                   style="font-size:1.8rem; letter-spacing:0.6rem; font-weight:700;"
                   placeholder="000000"
                   autofocus
                   required>
          </div>

          <button type="submit" class="btn qc-btn w-100">
            <i class="bi bi-check2-circle me-1"></i>
            <?= $mode === 'register' ? 'Verify & Create Account' : 'Verify & Log in' ?>
          </button>
        </form>

        <!-- Resend Form -->
        <form method="post" class="mt-3">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="resend">
          <button type="submit" class="btn qc-btn-ghost w-100">
            <i class="bi bi-arrow-repeat me-1"></i> Resend code
          </button>
        </form>

        <p class="text-center text-muted small mt-4 mb-0">
          <?php if ($mode === 'register'): ?>
            Wrong email?
            <a href="<?= e(base_url('register.php')) ?>" class="text-amber">Register again</a>
          <?php else: ?>
            Wrong account?
            <a href="<?= e(base_url('logout.php')) ?>" class="text-amber">Start over</a>
          <?php endif; ?>
        </p>

      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
