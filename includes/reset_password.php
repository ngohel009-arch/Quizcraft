<?php
/**
 * QuizCraft - Reset Password (Step 3)
 * User sets a new password after verifying OTP.
 */
require_once __DIR__ . '/auth.php';

if (empty($_SESSION['password_reset_email']) || empty($_SESSION['password_reset_verified']) || (int)($_SESSION['password_reset_expires'] ?? 0) < time()) {
    set_flash('warning', 'Invalid reset request. Please start over.');
    redirect(base_url('includes/forgot_password.php'));
}

$errors = [];
$email = $_SESSION['password_reset_email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Password must be between 8 and 72 characters long.';
    } elseif ($password !== $confirm_password) {
        $errors[] = 'The passwords do not match.';
    } else {
        $conn->begin_transaction();
        try {
            $request = db_one($conn, 'SELECT id FROM password_resets WHERE id=? AND email=? AND expires_at>NOW() AND attempts<5 FOR UPDATE', 'is', [(int)$_SESSION['password_reset_verified'], $email]);
            if (!$request) throw new RuntimeException('Password reset authorization expired.');
            db_exec($conn,'UPDATE users SET password=?, force_password_change=0, device_token=NULL, session_version=session_version+1 WHERE email=?','ss',[password_hash($password,PASSWORD_DEFAULT),$email]);
            db_exec($conn,'DELETE FROM password_resets WHERE email=?','s',[$email]);
            $conn->commit();
        } catch (Throwable $ex) { $conn->rollback(); throw $ex; }
        // Clean up session
        unset($_SESSION['password_reset_email'], $_SESSION['password_reset_verified']);

        set_flash('success', 'Your password has been updated. You can now log in.');
        redirect(base_url('login.php'));
    }
}

$page_title = 'Reset Your Password';
include __DIR__ . '/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <div class="qc-card">
                <div class="text-center mb-4">
                    <h3 class="mb-1">Set a New Password</h3>
                    <p class="text-muted small mb-0">Enter and confirm your new password below.</p>
                </div>
                <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2 small"><?= e($err) ?></div><?php endforeach; ?>
                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="password" class="form-control" required autofocus></div>
                    <div class="mb-3"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required></div>
                    <button type="submit" class="btn qc-btn w-100">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
