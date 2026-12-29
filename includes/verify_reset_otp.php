<?php
/**
 * QuizCraft - Verify Password Reset OTP (Step 2)
 */
require_once __DIR__ . '/auth.php';

if (empty($_SESSION['password_reset_email'])) {
    set_flash('warning', 'Please start the password reset process first.');
    redirect(base_url('includes/forgot_password.php'));
}

$errors = [];
$email = $_SESSION['password_reset_email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $otp_entered = preg_replace('/\D/', '', $_POST['otp'] ?? '');

    if (strlen($otp_entered) !== 6) {
        $errors[] = 'Please enter the 6-digit code.';
    } else {
        $reset_request = db_one(
            $conn,
            'SELECT * FROM password_resets WHERE email = ? ORDER BY id DESC LIMIT 1',
            's',
            [$email]
        );

        if (!$reset_request) {
            $errors[] = 'No reset request found. Please try again.';
        } elseif (strtotime($reset_request['expires_at']) < time()) {
            $errors[] = 'The reset code has expired. Please request a new one.';
        } elseif ((int)$reset_request['attempts'] >= 5) {
            $errors[] = 'Too many attempts. Request a new code.';
        } elseif (!password_verify($otp_entered, $reset_request['token'])) {
            db_exec($conn, 'UPDATE password_resets SET attempts=attempts+1 WHERE id=?', 'i', [(int)$reset_request['id']]);
            $errors[] = 'The code you entered is incorrect.';
        } else {
            // OTP is correct. Mark it as verified in the session and proceed.
            $_SESSION['password_reset_verified'] = (int)$reset_request['id'];
            $_SESSION['password_reset_expires'] = min(time()+600, strtotime($reset_request['expires_at']));
            redirect(base_url('includes/reset_password.php'));
        }
    }
}

$page_title = 'Verify Reset Code';
include __DIR__ . '/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <div class="qc-card">
                <div class="text-center mb-4">
                    <h3 class="mb-1">Enter Reset Code</h3>
                    <p class="text-muted small mb-0">A 6-digit code was sent to <strong><?= e($email) ?></strong>. Enter it below.</p>
                </div>

                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-danger py-2 small"><?= e($err) ?></div>
                <?php endforeach; ?>

                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">One-time code</label>
                        <input type="text" name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code"
                               class="form-control text-center"
                               style="font-size:1.8rem; letter-spacing:0.6rem; font-weight:700;"
                               placeholder="000000" required autofocus>
                    </div>
                    <button type="submit" class="btn qc-btn w-100">Verify Code</button>
                </form>

                <p class="text-center text-muted small mt-4 mb-0">
                    Didn't get a code?
                    <a href="<?= e(base_url('includes/forgot_password.php')) ?>" class="text-amber">Try again</a>
                </p>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
