<?php
/**
 * QuizCraft - Forgot Password (Step 1)
 * User enters their email to receive a password reset OTP.
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mailer.php';

if (is_logged_in()) {
    redirect(role_home_url());
}

$errors = [];
$email = trim($_GET['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        $user = db_one($conn, 'SELECT id, name, email FROM users WHERE email = ?', 's', [$email]);

        if ($user) {
            // Generate and store OTP
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $otp_hash = password_hash($otp, PASSWORD_BCRYPT);
            $expires = date('Y-m-d H:i:s', time() + (10 * 60)); // 10-minute expiry

            db_exec($conn, 'DELETE FROM password_resets WHERE email = ?', 's', [$email]);
            db_exec(
                $conn,
                'INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)',
                'sss',
                [$email, $otp_hash, $expires]
            );

            // Email the OTP
            $body = otp_email_template($user['name'], $otp);
            [$sent, $mailMessage] = send_mail($email, 'Your Password Reset Code', $body);

            if ($sent) {
                $_SESSION['password_reset_email'] = $email;
                set_flash('success', 'A 6-digit reset code has been sent to your email.');
                redirect(base_url('includes/verify_reset_otp.php'));
            } else {
                $errors[] = 'Could not send reset email. Please try again later or contact an admin.';
            }
        } else {
            // To prevent user enumeration, show a generic success message even if email doesn't exist.
            set_flash('success', 'If an account with that email exists, a reset code has been sent.');
            redirect(base_url('login.php'));
        }
    }
}

$page_title = 'Forgot Password';
include __DIR__ . '/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <div class="qc-card">
                <div class="text-center mb-4">
                    <h3 class="mb-1">Forgot Password</h3>
                    <p class="text-muted small mb-0">Enter your email to receive a password reset code.</p>
                </div>
                <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2 small"><?= e($err) ?></div><?php endforeach; ?>
                <form method="post" novalidate>
                    <?= csrf_field() ?><div class="mb-3"><label class="form-label">Email address</label><input type="email" name="email" class="form-control" value="<?= e($email) ?>" required autofocus></div>
                    <button class="btn qc-btn w-100">Send Reset Code</button>
                </form>
                <p class="text-center text-muted small mt-4 mb-0">Remembered it? <a href="<?= e(base_url('login.php')) ?>" class="text-amber">Back to Login</a></p>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
