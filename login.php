<?php
/**
 * QuizCraft - Secure Multi-Portal Login
 * Role-aware portals (Student, Faculty, Super Admin) with Secret Key triggers
 * Single-device verification, 2FA OTP, and Google OAuth
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/google_auth.php';

if (is_logged_in()) {
    redirect(role_home_url());
}

// Detect Selected Portal (Default: student, Secret: teacher, superadmin)
$portal = strtolower(trim($_GET['portal'] ?? 'student'));
if (!in_array($portal, ['student', 'teacher', 'faculty', 'superadmin', 'admin'])) {
    $portal = 'student';
}
$isSuperAdminPortal = in_array($portal, ['superadmin', 'admin']);
$isTeacherPortal    = in_array($portal, ['teacher', 'faculty']);
$isStudentPortal    = !$isSuperAdminPortal && !$isTeacherPortal;

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Email and password are both required.';
    } else {
        $user = db_one($conn, 'SELECT u.* FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id WHERE u.email = ? OR p.enrollment_number = ? LIMIT 1', 'ss', [$email, $email]);

        if ($user && password_verify($password, $user['password'])) {

            // Check account status
            $accStatus = strtolower(trim((string)($user['account_status'] ?? 'approved')));
            if (!in_array($accStatus, ['approved', 'active'], true)) {
                $errors[] = 'Your account is currently ' . htmlspecialchars($accStatus) . '. Please contact your administrator.';
            }

            // Role check if logging in via specific portal
            $userRoleId = (int) ($user['role_id'] ?? 0);
            $userRoleStr = strtolower((string)($user['role'] ?? ''));
            $userIsAdmin = ($userRoleId === 1 || $userRoleStr === 'admin');
            $userIsTeacher = ($userRoleId === 2 || $userRoleStr === 'teacher');

            if ($isSuperAdminPortal && !$userIsAdmin) {
                $errors[] = 'Access restricted: This account does not have Super Admin privileges.';
            } elseif ($isTeacherPortal && !$userIsTeacher && !$userIsAdmin) {
                $errors[] = 'Access restricted: This portal is reserved for registered Faculty members.';
            }

            // Single Device Check for Students
            if ((int)$user['role_id'] === 3 && empty($errors)) {
                $existingToken = trim((string)($user['device_token'] ?? ''));
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $isMobile = (stripos($userAgent, 'mobile') !== false || stripos($userAgent, 'android') !== false);

                if ($existingToken !== '') {
                    $errors[] = 'This account is already signed in on another device. Please ask an administrator to reset your device lock.';
                }
            }

            if (empty($errors)) {
                if (defined('LOGIN_OTP_ENABLED') && !LOGIN_OTP_ENABLED) {
                    // Direct password login when QC_LOGIN_OTP=0 (e.g. InfinityFree without HTTPS mail API)
                    unset($_SESSION['otp_pending'], $_SESSION['otp_demo_code']);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['id'];
                    if (function_exists('bind_user_device')) {
                        bind_user_device($conn, (int)$user['id']);
                    } else {
                        $token = bin2hex(random_bytes(32));
                        $_SESSION['device_token'] = $token;
                        db_exec(
                            $conn,
                            'UPDATE users SET device_token = ?, device_info = ?, last_login_at = NOW() WHERE id = ?',
                            'ssi',
                            [$token, substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 180) . ' @ ' . ($_SERVER['REMOTE_ADDR'] ?? ''), (int)$user['id']]
                        );
                    }
                    set_flash('success', 'Welcome back, ' . $user['name'] . '!');
                    redirect(role_home_url());
                }

                [$sent, $mailMessage, $code] = issue_login_otp($conn, $user);

                if ($sent) {
                    $_SESSION['otp_pending'] = [
                        'user_id' => (int) $user['id'],
                        'email'   => $user['email'],
                        'name'    => $user['name'],
                        'sent_at' => time(),
                    ];
                    set_flash('success', 'We emailed a 6-digit login verification code to ' . $user['email'] . '.');
                    redirect(base_url('verify_otp.php'));
                } else {
                    error_log('[QuizCraft Login OTP] Failed for ' . $user['email'] . ' (mode=' . MAIL_MODE . '): ' . $mailMessage);
                    unset($_SESSION['otp_pending']);
                    $errors[] = 'Could not deliver the email code. Please check mail settings and try again.';
                }
            }

        } else {
            $errors[] = 'Incorrect email or password.';
        }
    }
}

$page_title = $isSuperAdminPortal ? 'Super Admin Login' : ($isTeacherPortal ? 'Teacher Login' : 'Student Sign In');
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-8 col-lg-5">
      
      <!-- Main Auth Card -->
      <div class="qc-card p-4 p-sm-5 shadow-lg border-2 position-relative <?= $isSuperAdminPortal ? 'border-warning' : ($isTeacherPortal ? 'border-info' : 'border-primary border-opacity-25') ?>">
        
        <!-- Portal Header Icon & Badges -->
        <div class="text-center mb-4">
          <?php if ($isSuperAdminPortal): ?>
            <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width: 54px; height: 54px; font-size: 1.5rem;">
              <i class="bi bi-shield-lock-fill text-amber"></i>
            </div>
            <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-2">
              <i class="bi bi-shield-check me-1"></i>SUPER ADMIN GATEWAY
            </span>
            <h3 class="fw-bold mb-1">System Control Sign In</h3>
            <p class="text-muted small mb-0">Institutional administration and security access.</p>
          <?php elseif ($isTeacherPortal): ?>
            <div class="qc-icon mx-auto mb-3 bg-info bg-opacity-10 text-info" style="width: 54px; height: 54px; font-size: 1.5rem;">
              <i class="bi bi-person-video3"></i>
            </div>
            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-1 rounded-pill mb-2">
              <i class="bi bi-mortarboard-fill me-1"></i>FACULTY PORTAL
            </span>
            <h3 class="fw-bold mb-1">Faculty & Teacher Login</h3>
            <p class="text-muted small mb-0">Access quiz creator studio, question bank & analytics.</p>
          <?php else: ?>
            <div class="qc-icon mx-auto mb-3 bg-primary bg-opacity-10 text-primary" style="width: 54px; height: 54px; font-size: 1.5rem;">
              <i class="bi bi-box-arrow-in-right"></i>
            </div>
            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-1 rounded-pill mb-2">
              <i class="bi bi-mortarboard me-1"></i>STUDENT ARENA
            </span>
            <h3 class="fw-bold mb-1">Welcome Back</h3>
            <p class="text-muted small mb-0">Sign in to attempt quizzes, battles, and study with AI.</p>
          <?php endif; ?>
        </div>

        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger py-2 small d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
            <div><?= e($err) ?></div>
          </div>
        <?php endforeach; ?>

        <form method="post" id="loginForm" novalidate>
          <?= csrf_field() ?>
          
          <div class="mb-3">
            <label class="form-label small fw-semibold">
              <?= $isSuperAdminPortal ? 'Admin Email' : ($isTeacherPortal ? 'Faculty Email' : 'Email or Enrollment Number') ?>
            </label>
            <div class="input-group">
              <span class="input-group-text bg-surface-2 border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
              <input id="loginEmail" type="text" name="email" autocomplete="username" class="form-control border-start-0 ps-0" value="<?= e($email) ?>" placeholder="<?= $isSuperAdminPortal ? 'admin@college.edu' : ($isTeacherPortal ? 'faculty@college.edu' : 'student@college.edu') ?>" required>
            </div>
          </div>

          <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label small fw-semibold mb-0">Password</label>
              <a id="forgotPasswordLink" href="<?= e(base_url('includes/forgot_password.php')) ?>" class="text-amber small text-decoration-none">
                Forgot Password?
              </a>
            </div>
            <div class="input-group">
              <span class="input-group-text bg-surface-2 border-end-0 text-muted"><i class="bi bi-lock"></i></span>
              <input type="password" name="password" id="passwordInput" class="form-control border-start-0 border-end-0 ps-0" placeholder="••••••••" required>
              <button type="button" class="input-group-text bg-surface-2 text-muted border-start-0" onclick="togglePasswordVisibility()" title="Toggle password visibility">
                <i class="bi bi-eye" id="togglePasswordIcon"></i>
              </button>
            </div>
          </div>

          <button type="submit" id="loginSubmitButton" class="btn qc-btn w-100 py-2 shadow">
            <i class="bi bi-arrow-right-circle me-1" id="loginSubmitIcon"></i><span id="loginSubmitLabel">Sign In to Account</span>
          </button>
        </form>

        <?php if (google_oauth_available() && $isStudentPortal): ?>
          <div class="d-flex align-items-center gap-2 my-3 text-muted small"><hr class="flex-grow-1 m-0">or<hr class="flex-grow-1 m-0"></div>
          <a class="btn btn-outline-light w-100 py-2" href="<?= e(base_url('google_login.php')) ?>">
            <i class="bi bi-google me-2 text-danger"></i> Continue with Google
          </a>
        <?php endif; ?>

        <!-- Portal Switching Options -->
        <div class="text-center pt-3 border-top mt-4 text-muted small">
          <?php if (!$isStudentPortal): ?>
            <a href="<?= e(base_url('login.php')) ?>" class="text-amber text-decoration-none fw-semibold">
              <i class="bi bi-arrow-left me-1"></i> Switch to Student Sign In
            </a>
          <?php else: ?>
            Don't have an account? <a href="<?= e(base_url('register.php')) ?>" class="text-amber fw-semibold text-decoration-none">Register Account</a>
          <?php endif; ?>
        </div>

        <!-- Secret Portal Shortcuts Indicator (Keyboard shortcuts) -->
        <div class="mt-3 pt-2 text-center text-muted" style="font-size: 0.68rem; opacity: 0.65;">
          <span>Secret Keys: </span>
          <kbd class="px-1 bg-dark text-white border rounded">Alt+T</kbd> Faculty &middot;
          <kbd class="px-1 bg-dark text-white border rounded">Alt+A</kbd> Super Admin &middot;
          <kbd class="px-1 bg-dark text-white border rounded">Alt+S</kbd> Student
        </div>

      </div>

    </div>
  </div>
</div>

<script>
function togglePasswordVisibility() {
  const pwd = document.getElementById('passwordInput');
  const icon = document.getElementById('togglePasswordIcon');
  if (pwd.type === 'password') {
    pwd.type = 'text';
    icon.className = 'bi bi-eye-slash';
  } else {
    pwd.type = 'password';
    icon.className = 'bi bi-eye';
  }
}

document.getElementById('forgotPasswordLink').addEventListener('click', function (event) {
  const emailInput = document.getElementById('loginEmail');
  if (!emailInput.checkValidity()) {
    event.preventDefault();
    emailInput.reportValidity();
    return;
  }
  event.preventDefault();
  window.location.href = this.href + '?email=' + encodeURIComponent(emailInput.value.trim());
});

document.getElementById('loginForm').addEventListener('submit', async function (event) {
  event.preventDefault();

  const submitButton = document.getElementById('loginSubmitButton');
  const submitIcon = document.getElementById('loginSubmitIcon');
  const submitLabel = document.getElementById('loginSubmitLabel');

  if (submitButton.disabled) {
    return;
  }

  submitButton.disabled = true;
  submitIcon.className = 'spinner-border spinner-border-sm me-2';
  submitIcon.setAttribute('role', 'status');
  submitIcon.setAttribute('aria-hidden', 'true');
  submitLabel.textContent = 'Sending verification code...';

  try {
    const response = await fetch(this.action || window.location.href, {
      method: 'POST',
      body: new FormData(this),
      credentials: 'same-origin',
      redirect: 'follow'
    });

    if (response.redirected) {
      window.location.replace(response.url);
      return;
    }

    document.open();
    document.write(await response.text());
    document.close();
  } catch (error) {
    submitButton.disabled = false;
    submitIcon.className = 'bi bi-arrow-right-circle me-1';
    submitIcon.removeAttribute('role');
    submitIcon.removeAttribute('aria-hidden');
    submitLabel.textContent = 'Sign In to Account';
    alert('The login request could not be completed. Please check your connection and try again.');
  }
});

// Secret Key Listeners (Alt+T for Teacher, Alt+A for Super Admin, Alt+S for Student)
document.addEventListener('keydown', function(event) {
  if (event.altKey && (event.key === 't' || event.key === 'T')) {
    event.preventDefault();
    window.location.href = '<?= e(base_url('login.php?portal=teacher')) ?>';
  } else if (event.altKey && (event.key === 'a' || event.key === 'A')) {
    event.preventDefault();
    window.location.href = '<?= e(base_url('login.php?portal=superadmin')) ?>';
  } else if (event.altKey && (event.key === 's' || event.key === 'S')) {
    event.preventDefault();
    window.location.href = '<?= e(base_url('login.php')) ?>';
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
