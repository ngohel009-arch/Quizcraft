<?php
/**
 * QuizCraft - Student Avatar & Frame Customization
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_login();

$me = current_user();
$uid = (int) $me['id'];

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    // Handle avatar upload
    if (!empty($_FILES['avatar']['name'])) {
        try {
            $relPath = qc_store_upload($_FILES['avatar'], 'avatars');
            db_exec($conn, 'UPDATE user_profiles SET avatar = ? WHERE user_id = ?', 'si', [$relPath, $uid]);
        } catch (InvalidArgumentException $ex) { $errors[] = $ex->getMessage(); }
    }
    // Handle frame selection (simple text identifier)
    $frame = $_POST['frame'] ?? '';
    if ($frame !== '') {
        // whitelist known frames
        $validFrames = [
            'frame-department-tech', 'frame-department-gold', 'frame-neon-blue',
            'frame-cyber-purple', 'frame-gold-legend', 'frame-emerald-fire',
            'frame-crimson-flame', 'frame-cosmic-galaxy', 'frame-rainbow-chroma',
            'frame-diamond-frost'
        ];
        if (in_array($frame, $validFrames, true)) {
            db_exec($conn, 'UPDATE user_profiles SET avatar_frame = ? WHERE user_id = ?', 'si', [$frame, $uid]);
        } else {
            $errors[] = 'Invalid frame selection.';
        }
    } else {
        db_exec($conn, 'UPDATE user_profiles SET avatar_frame = NULL WHERE user_id = ?', 'i', [$uid]);
    }
    if (empty($errors)) {
        $success = 'Your appearance has been updated.';
        // Refresh user data
        $me = current_user();
    }
}

$page_title = 'Customize Appearance';
portal_header($page_title, 'student');
?>
<div class="qc-card p-4 shadow-sm">
    <h3 class="mb-4 text-white">Customize Avatar &amp; Frame</h3>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $e) echo e($e) . '<br>'; ?>
        </div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo e($success); ?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="row g-3"><?= csrf_field() ?>
        <div class="col-md-6">
            <label class="form-label">Current Avatar</label><br>
            <?= render_avatar($me, 120, ['frame' => $me['avatar_frame'] ?? '', 'show_badge' => false]) ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="avatar">Upload New Avatar</label>
            <input type="file" name="avatar" id="avatar" class="form-control" accept="image/*">
        </div>
        <div class="col-12">
            <label class="form-label">Select Frame</label>
            <select name="frame" class="form-select">
                <option value="">-- No Frame --</option>
                <?php
                $frames = [
                    'frame-department-tech' => 'Tech/Cyber',
                    'frame-department-gold' => 'Gold Laurels',
                    'frame-neon-blue' => 'Neon Blue',
                    'frame-cyber-purple' => 'Cyber Purple',
                    'frame-gold-legend' => 'Gold Legend',
                    'frame-emerald-fire' => 'Emerald Fire',
                    'frame-crimson-flame' => 'Crimson Flame',
                    'frame-cosmic-galaxy' => 'Cosmic Galaxy',
                    'frame-rainbow-chroma' => 'Rainbow Chroma',
                    'frame-diamond-frost' => 'Diamond Frost'
                ];
                foreach ($frames as $key => $label) {
                    $selected = ($me['avatar_frame'] ?? '') === $key ? 'selected' : '';
                    echo "<option value=\"{$key}\" {$selected}>{$label}</option>";
                }
                ?>
            </select>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="<?= e(base_url('student/index.php')) ?>" class="btn btn-outline-light ms-2">Back to Dashboard</a>
        </div>
    </form>
</div>
<?php portal_footer(); ?>
