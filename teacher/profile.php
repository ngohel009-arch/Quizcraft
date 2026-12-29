<?php
/**
 * QuizCraft - Teacher Profile
 */
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('Teacher');

$user   = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile' && !empty($user['force_password_change'])) {
        $errors[] = 'Change your temporary password before editing your profile.';
    } elseif ($action === 'profile') {
        $name   = trim($_POST['name'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $bio    = trim($_POST['bio'] ?? '');
        $avatar = trim($_POST['avatar'] ?? '');

        if (mb_strlen($name) < 3) {
            $errors[] = 'Name must be at least 3 characters long.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        $taken = db_one($conn, 'SELECT id FROM users WHERE email = ? AND id <> ?', 'si', [$email, (int) $user['id']]);
        if ($taken) {
            $errors[] = 'That email address belongs to another account.';
        }
        if (!$errors) {
            db_exec(
                $conn,
                'UPDATE users SET name = ?, email = ? WHERE id = ?',
                'ssi',
                [$name, $email, (int) $user['id']]
            );
            db_exec(
                $conn,
                'UPDATE user_profiles SET bio = ?, avatar = ? WHERE user_id = ?',
                'ssi',
                [$bio, $avatar ?: 'default.png', (int) $user['id']]
            );
            set_flash('success', 'Profile updated successfully.');
            redirect(base_url('teacher/profile.php'));
        }
    }

    if ($action === 'password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass     = $_POST['new_password'] ?? '';
        $confirm     = $_POST['confirm_password'] ?? '';

        $row = db_one($conn, 'SELECT password FROM users WHERE id = ?', 'i', [(int) $user['id']]);
        if (!$row || !password_verify($currentPass, $row['password'])) {
            $errors[] = 'Your current password is incorrect.';
        } elseif (strlen($newPass) < 6) {
            $errors[] = 'The new password must be at least 6 characters long.';
        } elseif ($newPass !== $confirm) {
            $errors[] = 'The new passwords do not match.';
        } else {
            db_exec(
                $conn,
                'UPDATE users SET password = ?, force_password_change = 0 WHERE id = ?',
                'si',
                [password_hash($newPass, PASSWORD_BCRYPT), (int) $user['id']]
            );
            set_flash('success', 'Password changed successfully.');
            redirect(base_url('teacher/profile.php'));
        }
    }
}

$page_title = 'My Profile';
portal_header($page_title, 'teacher');
?>
<h2 class="mb-4">My Profile</h2>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger py-2 small"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="qc-card text-center">
            <img src="<?= e(avatar_url($user['avatar'], $user['name'])) ?>" class="rounded-circle mb-3" width="110" height="110" alt="">
            <h5 class="mb-0"><?= e($user['name']) ?></h5>
            <p class="text-muted small"><?= e($user['email']) ?></p>
            <span class="qc-badge badge-medium"><?= e(ucfirst($user['role_name'] ?? $user['role'])) ?></span>
            <?php if (!empty($user['class'])): ?>
                <div class="mt-2">
                    <span class="badge bg-info-subtle text-info border border-info border-opacity-25">
                        <i class="bi bi-mortarboard me-1"></i><?= e($user['class'] === 'All' ? 'All Semesters' : $user['class']) ?>
                    </span>
                </div>
            <?php endif; ?>
            <?php if (!empty($user['college_name']) || !empty($user['department_name'])): ?>
                <p class="text-muted small mt-2 mb-0">
                    <?= e($user['college_name'] ?? '') ?><?= !empty($user['college_name']) && !empty($user['department_name']) ? ' · ' : '' ?><?= e($user['department_name'] ?? '') ?>
                </p>
            <?php endif; ?>
            <p class="text-muted small mt-3 mb-0">Member since <?= date('d M Y', strtotime($user['created_at'])) ?></p>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if (empty($user['force_password_change'])): ?>
        <div class="qc-card mb-4">
            <h5 class="mb-3">Account Details</h5>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Full Name</label><input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required></div>
                    <div class="col-md-6"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control" value="<?= e($user['email']) ?>" required></div>
                    <div class="col-12"><label class="form-label">Avatar Image URL</label><input type="text" name="avatar" class="form-control" value="<?= e($user['avatar']) ?>"></div>
                    <div class="col-12"><label class="form-label">Bio</label><textarea name="bio" rows="3" class="form-control"><?= e($user['bio']) ?></textarea></div>
                    <div class="col-12"><button class="btn qc-btn">Save Changes</button></div>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <div class="qc-card">
            <h5 class="mb-3">Change Password</h5>
            <?php if (!empty($user['force_password_change'])): ?>
                <div class="alert alert-warning py-2 small">Your temporary password must be changed before you can continue.</div>
            <?php endif; ?>
            <form method="post">
                <?= csrf_field() ?><input type="hidden" name="action" value="password">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required></div>
                    <div class="col-12"><button class="btn qc-btn-amber">Update Password</button></div>
                </div>
            </form>
        </div>

        <div class="qc-card mt-4 border-danger border-opacity-25" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.05) 0%, var(--qc-surface) 100%);">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="text-danger fw-bold mb-1"><i class="bi bi-door-open-fill me-1"></i> Leave QuizCraft &amp; Handover Rights</h5>
                    <p class="text-muted small mb-0">Permanently close your faculty account and transfer all quizzes, questions, and teaching rights to another teacher or administrator.</p>
                </div>
                <a href="<?= e(base_url('teacher/leave_account.php')) ?>" class="btn btn-outline-danger btn-sm px-3 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-left me-1"></i> Initiate Handover
                </a>
            </div>
        </div>
    </div>
</div>
<?php portal_footer(); ?>