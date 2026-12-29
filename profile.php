<?php
/**
 * QuizCraft - User Profile & Showcase Center
 * View personal account settings OR view any other student's public profile showcase
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/gamification.php';
require_login();

$currentUser = current_user();
$currentUserId = (int)$currentUser['id'];

// Target Profile ID (if viewing someone else)
$targetUserId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['user_id']) ? (int)$_GET['user_id'] : $currentUserId);
if ($targetUserId <= 0) {
    $targetUserId = $currentUserId;
}

$isViewingSelf = ($targetUserId === $currentUserId);
$errors = [];

// Handle Self Profile Updates (Only when viewing own profile)
if ($isViewingSelf && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile' && !empty($currentUser['force_password_change'])) {
        $errors[] = 'Please change your temporary password before updating profile details.';
    } elseif ($action === 'profile') {
        $name   = trim($_POST['name'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $bio    = mb_substr(trim($_POST['bio'] ?? ''), 0, 1000);
        $avatar = trim($_POST['avatar'] ?? '');
        $mobile = mb_substr(preg_replace('/[^0-9+\-\s]/', '', trim($_POST['mobile_number'] ?? '')), 0, 20);
        $dob    = trim($_POST['dob'] ?? '');
        $address = mb_substr(trim($_POST['address'] ?? ''), 0, 500);

        if ($email !== $currentUser['email'] && time()-(int)($_SESSION['stepup_at']??0)>300) $errors[] = 'Confirm your password in Learning workspace > Security before changing your email.';

        if (mb_strlen($name) < 3) {
            $errors[] = 'Name must be at least 3 characters long.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        $dobVal = null;
        if ($dob !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
                $errors[] = 'Please enter a valid Date of Birth.';
            } else {
                $dobVal = $dob;
            }
        }
        $taken = db_one($conn, 'SELECT id FROM users WHERE email = ? AND id <> ?', 'si', [$email, $currentUserId]);
        if ($taken) {
            $errors[] = 'That email address belongs to another registered account.';
        }
        if (empty($errors)) {
            db_exec(
                $conn,
                'UPDATE users SET name = ?, email = ? WHERE id = ?',
                'ssi',
                [$name, $email, $currentUserId]
            );
            $validAvatar = ($avatar === 'default.png' || str_starts_with($avatar, 'https://api.dicebear.com/7.x/avataaars/svg?seed=') || $avatar === (string)($currentUser['avatar'] ?? ''));
            $avVal = ($avatar !== '' && $validAvatar) ? $avatar : ($currentUser['avatar'] ?: 'default.png');
            db_exec(
                $conn,
                'INSERT INTO user_profiles (user_id, bio, avatar, mobile_number, dob, address)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE bio = VALUES(bio), avatar = VALUES(avatar), mobile_number = VALUES(mobile_number), dob = VALUES(dob), address = VALUES(address)',
                'isssss',
                [$currentUserId, $bio, $avVal, $mobile !== '' ? $mobile : null, $dobVal, $address !== '' ? $address : null]
            );
            set_flash('success', 'Your profile details have been saved.');
            redirect(base_url('profile.php'));
        }
    }

    if ($action === 'password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass     = $_POST['new_password'] ?? '';
        $confirm     = $_POST['confirm_password'] ?? '';

        $row = db_one($conn, 'SELECT password FROM users WHERE id = ?', 'i', [$currentUserId]);
        if (!$row || !password_verify($currentPass, $row['password'])) {
            $errors[] = 'Your current password was entered incorrectly.';
        } elseif (strlen($newPass) < 8 || strlen($newPass) > 72) {
            $errors[] = 'The new password must be between 8 and 72 characters in length.';
        } elseif ($newPass !== $confirm) {
            $errors[] = 'The new password confirmation does not match.';
        } else {
            db_exec(
                $conn,
                'UPDATE users SET password = ?, force_password_change = 0, session_version=session_version+1 WHERE id = ?',
                'si',
                [password_hash($newPass, PASSWORD_BCRYPT), $currentUserId]
            );
            $_SESSION['session_version']=(int)db_scalar($conn,'SELECT session_version FROM users WHERE id=?','i',[$currentUserId]);
            session_regenerate_id(true);
            set_flash('success', 'Password successfully updated.');
            redirect(base_url('profile.php'));
        }
    }
}

// Fetch Profile Data
$profileUser = $isViewingSelf ? $currentUser : db_one($conn, '
    SELECT u.*, 
           p.avatar, p.avatar_frame, p.active_badge_id, p.xp, p.coins, p.level, p.bio, p.enrollment_number, p.mobile_number, p.dob, p.address,
           c.name AS college_name, 
           d.name AS department_name,
           si.name AS active_badge_name, 
           si.icon AS active_badge_icon, 
           si.item_value AS active_badge_value
    FROM users u
    LEFT JOIN user_profiles p ON p.user_id = u.id
    LEFT JOIN colleges c ON u.college_id = c.id
    LEFT JOIN departments d ON u.department_id = d.id
    LEFT JOIN shop_items si ON p.active_badge_id = si.id
    WHERE u.id = ?
', 'i', [$targetUserId]);

if (!$profileUser) {
    set_flash('danger', 'User profile could not be found.');
    redirect(base_url('leaderboard.php'));
}

// Current viewer role for portal layout
$viewerRoleId = (int)($currentUser['role_id'] ?? 0);
$portalType = ($viewerRoleId === 1 || ($currentUser['role'] ?? '') === 'admin') ? 'superadmin' : (($viewerRoleId === 2 || (function_exists('has_role') && has_role('Teacher'))) ? 'teacher' : 'student');

$targetRoleId = (int)($profileUser['role_id'] ?? 3);
$isTargetStudent = ($targetRoleId === 3 || ($profileUser['role'] ?? '') === 'student' || ($profileUser['role'] ?? '') === 'user');

// Academic statistics for the profile user
$totalAttempts = (int)db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE user_id = ?', 'i', [$targetUserId]);
$passedCount = (int)db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE user_id = ? AND percentage >= 40', 'i', [$targetUserId]);
$avgAccuracy = (float)db_scalar($conn, 'SELECT COALESCE(AVG(percentage), 0) FROM results WHERE user_id = ?', 'i', [$targetUserId]);
$totalScore = (int)db_scalar($conn, 'SELECT COALESCE(SUM(score), 0) FROM results WHERE user_id = ?', 'i', [$targetUserId]);
$passRate = $totalAttempts > 0 ? round(($passedCount / $totalAttempts) * 100, 1) : 0;

// 1v1 Battle stats
$totalBattles = (int)db_scalar($conn, 'SELECT COUNT(*) FROM battles WHERE (challenger_id = ? OR opponent_id = ?) AND status = "completed"', 'ii', [$targetUserId, $targetUserId]);
$battlesWon = (int)db_scalar($conn, 'SELECT COUNT(*) FROM battles WHERE winner_user_id = ? AND status = "completed"', 'i', [$targetUserId]);
$battleWinRate = $totalBattles > 0 ? round(($battlesWon / $totalBattles) * 100, 1) : 0;

// Leaderboard rank
$leaderboardRank = (int)db_scalar($conn, '
    SELECT COUNT(*) + 1 FROM users u
    JOIN user_profiles p ON p.user_id = u.id
    WHERE (u.role_id = 3 OR u.role = "user" OR u.role = "student") 
      AND (p.xp > ? OR (p.xp = ? AND u.id < ?))
', 'iii', [(int)($profileUser['xp'] ?? 0), (int)($profileUser['xp'] ?? 0), $targetUserId]);

// Trophy Case / Badges collected
$badgesCollected = db_all($conn, '
    SELECT si.*, ui.purchased_at 
    FROM user_inventory ui
    JOIN shop_items si ON ui.item_id = si.id
    WHERE ui.user_id = ? AND si.item_type = "badge"
    ORDER BY ui.purchased_at DESC
', 'i', [$targetUserId]);

// Recent Quiz History (last 5)
$recentQuizzes = db_all($conn, '
    SELECT r.*, q.title AS quiz_title, c.name AS category_name
    FROM results r
    JOIN quizzes q ON r.quiz_id = q.id
    LEFT JOIN categories c ON q.category_id = c.id
    WHERE r.user_id = ?
    ORDER BY r.id DESC
    LIMIT 5
', 'i', [$targetUserId]);

if (!$isViewingSelf) $recentQuizzes = [];

$page_title = $isViewingSelf ? 'My Profile & Security' : e($profileUser['name']) . '\'s Academic Profile';
portal_header($page_title, $portalType);
?>

<?php if (!$isViewingSelf): ?>
  <!-- =========================================================================
       PUBLIC STUDENT SHOWCASE VIEW (When viewing another student from Leaderboard)
       ========================================================================= -->

  <section class="qc-qstudio-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <div class="flex-shrink-0">
          <?= render_avatar($profileUser, 82, ['frame' => $profileUser['avatar_frame'] ?? '', 'show_badge' => true]) ?>
        </div>
        <div class="min-w-0">
          <div class="qc-qstudio-breadcrumb mb-1">
            <a href="<?= e(base_url('leaderboard.php')) ?>"><i class="bi bi-trophy me-1"></i>Leaderboard</a>
            <i class="bi bi-chevron-right opacity-50"></i>
            <span>Student Showcase</span>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <h1 class="qc-qstudio-title mb-0"><?= e($profileUser['name']) ?></h1>
            <?php if (!empty($profileUser['active_badge_name'])): ?>
              <?= render_user_badge($profileUser, ['size' => 'sm']) ?>
            <?php endif; ?>
            <?php if (($profileUser['progression_status'] ?? '') === 'graduation_completed'): ?>
              <span class="qc-qstudio-chip is-success"><i class="bi bi-mortarboard-fill"></i> Alumni / Graduated</span>
            <?php endif; ?>
          </div>
          <div class="qc-qstudio-meta">
            <span class="qc-qstudio-meta-item"><i class="bi bi-mortarboard"></i> <?= e($profileUser['class'] ?: 'Student') ?></span>
            <?php if (!empty($profileUser['department_name'])): ?>
              <span class="qc-qstudio-meta-item"><i class="bi bi-diagram-2"></i> <?= e($profileUser['department_name']) ?></span>
            <?php endif; ?>
            <span class="qc-qstudio-meta-item"><i class="bi bi-trophy"></i> Rank #<?= $leaderboardRank ?> Overall</span>
          </div>
        </div>
      </div>

      <div class="qc-qstudio-actions">
        <?php if ($portalType === 'student'): ?>
          <a href="<?= e(base_url('battle_create.php?opponent_id=' . $targetUserId)) ?>" class="btn qc-btn">
            <i class="bi bi-lightning-charge-fill me-1"></i> Challenge 1v1
          </a>
        <?php endif; ?>
        <a href="<?= e(base_url('leaderboard.php')) ?>" class="btn qc-btn-ghost">
          <i class="bi bi-arrow-left me-1"></i> Leaderboard
        </a>
      </div>
    </div>

    <div class="qc-qstudio-kpi-grid">
      <div class="qc-qstudio-kpi">
        <div class="qc-qstudio-kpi-icon is-teal"><i class="bi bi-journal-check"></i></div>
        <div>
          <div class="qc-qstudio-kpi-val"><?= $totalAttempts ?></div>
          <div class="qc-qstudio-kpi-label">Quizzes Solved</div>
        </div>
      </div>
      <div class="qc-qstudio-kpi">
        <div class="qc-qstudio-kpi-icon is-emerald"><i class="bi bi-bullseye"></i></div>
        <div>
          <div class="qc-qstudio-kpi-val"><?= round($avgAccuracy, 1) ?>%</div>
          <div class="qc-qstudio-kpi-label">Avg Accuracy</div>
        </div>
      </div>
      <div class="qc-qstudio-kpi">
        <div class="qc-qstudio-kpi-icon is-amber"><i class="bi bi-lightning-charge-fill"></i></div>
        <div>
          <div class="qc-qstudio-kpi-val"><?= $battlesWon ?> / <?= $totalBattles ?></div>
          <div class="qc-qstudio-kpi-label">1v1 Wins</div>
        </div>
      </div>
      <div class="qc-qstudio-kpi">
        <div class="qc-qstudio-kpi-icon is-indigo"><i class="bi bi-patch-check"></i></div>
        <div>
          <div class="qc-qstudio-kpi-val"><?= $passRate ?>%</div>
          <div class="qc-qstudio-kpi-label">Pass Rate</div>
        </div>
      </div>
    </div>
  </section>

  <div class="row g-4">
    <!-- Left Identity Card -->
    <div class="col-lg-4">
      <div class="qc-qstudio-card position-sticky qc-result-sticky" style="top: 86px;">
        <div class="qc-qstudio-card-head">
          <h5 class="qc-qstudio-card-title">
            <span class="qc-qstudio-card-icon"><i class="bi bi-person-badge"></i></span>
            Scholar Profile
          </h5>
        </div>

        <p class="text-muted small mb-3" style="line-height: 1.6;">
          <?= e($profileUser['bio'] ?: 'Academic scholar climbing the QuizCraft arena rankings.') ?>
        </p>

        <div class="d-flex flex-column gap-2 small bg-surface-2 border p-3 rounded-3 mb-3">
          <div class="d-flex justify-content-between gap-2">
            <span class="text-muted">Class / Semester</span>
            <strong class="text-body"><?= e($profileUser['class'] ?: 'Student') ?></strong>
          </div>
          <?php if (!empty($profileUser['department_name'])): ?>
            <div class="d-flex justify-content-between gap-2">
              <span class="text-muted">Department</span>
              <strong class="text-info text-end"><?= e($profileUser['department_name']) ?></strong>
            </div>
          <?php endif; ?>
          <?php if (!empty($profileUser['college_name'])): ?>
            <div class="d-flex justify-content-between gap-2">
              <span class="text-muted">Campus</span>
              <strong class="text-body text-end text-truncate" style="max-width:170px;"><?= e($profileUser['college_name']) ?></strong>
            </div>
          <?php endif; ?>
          <div class="d-flex justify-content-between gap-2">
            <span class="text-muted">Campus Rank</span>
            <strong class="text-amber fw-bold">#<?= $leaderboardRank ?></strong>
          </div>
        </div>

        <div class="p-3 rounded-3 bg-surface-2 border">
          <?php
            $currentLvl = (int)($profileUser['level'] ?? 1);
            $progressPercent = min(100, max(5, round((((int)($profileUser['xp'] ?? 0) % 500) / 500) * 100)));
          ?>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold small"><i class="bi bi-shield-shaded text-warning me-1"></i>Level <?= $currentLvl ?> Scholar</span>
            <span class="qc-qstudio-chip is-warning"><?= (int)($profileUser['xp'] ?? 0) ?> XP</span>
          </div>
          <div class="progress" style="height: 7px; border-radius: 999px;">
            <div class="progress-bar bg-warning" role="progressbar" style="width: <?= $progressPercent ?>%"></div>
          </div>
          <div class="d-flex justify-content-between text-muted pt-2" style="font-size: 0.72rem;">
            <span>Lvl <?= $currentLvl ?></span>
            <span><?= $progressPercent ?>% to Lvl <?= $currentLvl + 1 ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Trophy Case -->
    <div class="col-lg-8 d-flex flex-column gap-4">
      <div class="qc-qstudio-card">
        <div class="qc-qstudio-card-head">
          <h5 class="qc-qstudio-card-title">
            <span class="qc-qstudio-card-icon is-amber"><i class="bi bi-award"></i></span>
            Badges &amp; Honors Trophy Case
          </h5>
          <span class="qc-qstudio-chip is-teal"><?= count($badgesCollected) ?> Unlocked</span>
        </div>

        <?php if (empty($badgesCollected)): ?>
          <div class="text-center py-4 text-muted small">
            <i class="bi bi-box-seam fs-3 d-block mb-2 opacity-50"></i>
            No cosmetic badges unlocked yet.
          </div>
        <?php else: ?>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($badgesCollected as $b):
              $isActive = ((int)($profileUser['active_badge_id'] ?? 0) === (int)$b['id']);
            ?>
              <div class="p-2 px-3 bg-surface-2 rounded-3 border <?= $isActive ? 'border-warning' : '' ?> d-flex align-items-center gap-2">
                <?= render_user_badge(['name' => $b['name'], 'icon' => $b['icon'] ?: 'bi-award', 'item_value' => $b['item_value']], ['size' => 'sm']) ?>
                <?php if ($isActive): ?>
                  <span class="qc-qstudio-chip is-warning">Active</span>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

<?php else: ?>
  <!-- =========================================================================
       PERSONAL PROFILE VIEW (Own Account Settings & Customization)
       ========================================================================= -->

  <?php
    $memberSince = !empty($currentUser['created_at']) ? date('M Y', strtotime($currentUser['created_at'])) : 'Member';
    $currLvl = (int)($currentUser['level'] ?? 1);
    $currXp = (int)($currentUser['xp'] ?? 0);
    $lvlProgress = min(100, max(5, round((($currXp % 500) / 500) * 100)));

    // Simple profile completeness calculator
    $checkFields = [
        'Name' => trim((string)($currentUser['name'] ?? '')),
        'Email' => trim((string)($currentUser['email'] ?? '')),
        'Mobile' => trim((string)($currentUser['mobile_number'] ?? '')),
        'DOB' => trim((string)($currentUser['dob'] ?? '')),
        'Address' => trim((string)($currentUser['address'] ?? '')),
        'Bio' => trim((string)($currentUser['bio'] ?? '')),
    ];
    $filledCount = count(array_filter($checkFields, static fn($v) => $v !== ''));
    $profilePct = (int)round(($filledCount / count($checkFields)) * 100);
    $missingFields = array_keys(array_filter($checkFields, static fn($v) => $v === ''));

    // Preset DiceBear avatar options (safe, instant, zero file upload needed)
    $avatarSeeds = [
        $currentUser['name'] ?: 'QuizCraft',
        'Alex', 'Nisha', 'Rohan', 'Maya', 'Kabir', 'Diya', 'Aarav', 'Zara', 'Leo', 'Priya', 'Karan'
    ];
    $avatarSeeds = array_values(array_unique($avatarSeeds));
    $currentAvatarRaw = (string)($currentUser['avatar'] ?? 'default.png');
  ?>

  <!-- Hero Header -->
  <section class="qc-qstudio-hero mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <div class="flex-shrink-0">
          <?= render_avatar($currentUser, 78, ['frame' => $currentUser['avatar_frame'] ?? '', 'show_badge' => true]) ?>
        </div>
        <div class="min-w-0">
          <div class="qc-qstudio-breadcrumb mb-1">
            <a href="<?= e(role_home_url()) ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
            <i class="bi bi-chevron-right opacity-50"></i>
            <span>Account &amp; Security</span>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <h1 class="qc-qstudio-title mb-0"><?= e($currentUser['name']) ?></h1>
            <?php if ($portalType === 'superadmin'): ?>
              <span class="qc-qstudio-chip is-warning"><i class="bi bi-shield-check"></i> Super Admin</span>
            <?php elseif ($portalType === 'teacher'): ?>
              <span class="qc-qstudio-chip is-indigo"><i class="bi bi-person-video3"></i> Faculty</span>
            <?php else: ?>
              <span class="qc-qstudio-chip is-teal"><i class="bi bi-mortarboard"></i> <?= e($currentUser['class'] ?: 'Student') ?></span>
            <?php endif; ?>
            <?php if (!empty($currentUser['active_badge_name'])): ?>
              <?= render_user_badge($currentUser, ['size' => 'sm']) ?>
            <?php endif; ?>
          </div>
          <div class="qc-qstudio-meta">
            <span class="qc-qstudio-meta-item"><i class="bi bi-envelope"></i> <?= e($currentUser['email']) ?></span>
            <span class="qc-qstudio-meta-item"><i class="bi bi-calendar3"></i> Joined <?= e($memberSince) ?></span>
            <?php if (!empty($currentUser['department_name'])): ?>
              <span class="qc-qstudio-meta-item"><i class="bi bi-diagram-2"></i> <?= e($currentUser['department_name']) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="qc-qstudio-actions">
        <?php if ($portalType === 'superadmin'): ?>
          <a href="<?= e(base_url('superadmin/mail_settings.php')) ?>" class="btn qc-btn">
            <i class="bi bi-sliders2 me-1"></i> Gmail &amp; Gemini AI
          </a>
          <a href="<?= e(base_url('superadmin/users.php')) ?>" class="btn qc-btn-ghost">
            <i class="bi bi-people me-1"></i> Manage Users
          </a>
        <?php elseif ($portalType === 'teacher'): ?>
          <a href="<?= e(base_url('teacher/quizzes.php')) ?>" class="btn qc-btn">
            <i class="bi bi-journal-text me-1"></i> My Quizzes
          </a>
          <a href="<?= e(base_url('teacher/results.php')) ?>" class="btn qc-btn-ghost">
            <i class="bi bi-bar-chart me-1"></i> Results
          </a>
        <?php else: ?>
          <a href="<?= e(base_url('inventory.php')) ?>" class="btn qc-btn">
            <i class="bi bi-stars me-1"></i> Cosmetics Vault
          </a>
          <a href="<?= e(base_url('leaderboard.php')) ?>" class="btn qc-btn-ghost">
            <i class="bi bi-trophy me-1"></i> Leaderboard
          </a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($portalType === 'student'): ?>
      <div class="qc-qstudio-kpi-grid">
        <div class="qc-qstudio-kpi">
          <div class="qc-qstudio-kpi-icon is-teal"><i class="bi bi-shield-shaded"></i></div>
          <div>
            <div class="qc-qstudio-kpi-val">Lvl <?= $currLvl ?></div>
            <div class="qc-qstudio-kpi-label"><?= number_format($currXp) ?> XP</div>
          </div>
        </div>
        <div class="qc-qstudio-kpi">
          <div class="qc-qstudio-kpi-icon is-amber"><i class="bi bi-coin"></i></div>
          <div>
            <div class="qc-qstudio-kpi-val"><?= number_format((int)($currentUser['coins'] ?? 0)) ?></div>
            <div class="qc-qstudio-kpi-label">Coins</div>
          </div>
        </div>
        <div class="qc-qstudio-kpi">
          <div class="qc-qstudio-kpi-icon is-indigo"><i class="bi bi-trophy"></i></div>
          <div>
            <div class="qc-qstudio-kpi-val">#<?= $leaderboardRank ?></div>
            <div class="qc-qstudio-kpi-label">Campus Rank</div>
          </div>
        </div>
        <div class="qc-qstudio-kpi">
          <div class="qc-qstudio-kpi-icon is-emerald"><i class="bi bi-bullseye"></i></div>
          <div>
            <div class="qc-qstudio-kpi-val"><?= round($avgAccuracy, 1) ?>%</div>
            <div class="qc-qstudio-kpi-label"><?= $totalAttempts ?> Quizzes</div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </section>

  <?php if ($flash = get_flash()): ?>
    <div class="alert alert-<?= e($flash['type']) ?> border-0 shadow-sm mb-4 rounded-3">
      <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'info-circle-fill' ?> me-2"></i><?= e($flash['message']) ?>
    </div>
  <?php endif; ?>

  <?php foreach ($errors as $err): ?>
    <div class="alert alert-danger border-0 shadow-sm py-2 mb-3 rounded-3 d-flex align-items-center gap-2">
      <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
      <div><?= e($err) ?></div>
    </div>
  <?php endforeach; ?>

  <div class="row g-4 pb-4">
    <!-- Left Account Hub & Quick Preferences Card -->
    <div class="col-lg-4">
      <div class="qc-qstudio-card text-center position-sticky qc-result-sticky" style="top: 86px;">
        <div class="position-relative d-inline-block mx-auto mb-2 mt-1">
          <span id="leftAvatarPreviewWrap">
            <?= render_avatar($currentUser, 100, ['frame' => $currentUser['avatar_frame'] ?? '', 'show_badge' => true]) ?>
          </span>
        </div>
        <div class="mb-3">
          <button type="button" class="btn btn-sm qc-btn-ghost rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#avatarPickerModal">
            <i class="bi bi-camera me-1"></i> Change Avatar
          </button>
        </div>

        <!-- Profile Completion Meter -->
        <div class="p-3 rounded-3 bg-surface-2 border text-start mb-3">
          <div class="d-flex justify-content-between align-items-center mb-1 small">
            <span class="fw-semibold"><i class="bi bi-patch-check text-success me-1"></i>Profile Complete</span>
            <strong class="<?= $profilePct === 100 ? 'text-success' : 'text-amber' ?>"><?= $profilePct ?>%</strong>
          </div>
          <div class="progress mb-2" style="height: 7px; border-radius: 999px;">
            <div class="progress-bar <?= $profilePct === 100 ? 'bg-success' : 'bg-warning' ?>" style="width: <?= $profilePct ?>%"></div>
          </div>
          <?php if ($missingFields): ?>
            <div class="text-muted" style="font-size:0.74rem;">Add: <?= e(implode(', ', $missingFields)) ?></div>
          <?php else: ?>
            <div class="text-success" style="font-size:0.74rem;">All profile details are complete!</div>
          <?php endif; ?>
        </div>

        <!-- Quick Theme Switcher -->
        <div class="p-3 rounded-3 bg-surface-2 border text-start mb-3">
          <div class="small fw-semibold mb-2"><i class="bi bi-palette text-amber me-1"></i>Appearance</div>
          <div class="btn-group w-100" role="group" aria-label="Theme mode">
            <button type="button" class="btn btn-sm qc-btn-ghost" id="profThemeLightBtn" onclick="applyProfileTheme('light')">
              <i class="bi bi-sun-fill me-1"></i> Light
            </button>
            <button type="button" class="btn btn-sm qc-btn-ghost" id="profThemeDarkBtn" onclick="applyProfileTheme('dark')">
              <i class="bi bi-moon-fill me-1"></i> Dark
            </button>
          </div>
        </div>

        <!-- Account Snapshot -->
        <div class="d-flex flex-column gap-2 small bg-surface-2 border rounded-3 p-3 text-start mb-3">
          <div class="d-flex justify-content-between gap-2">
            <span class="text-muted">Role</span>
            <strong class="text-body"><?= $portalType === 'superadmin' ? 'Super Admin' : ($portalType === 'teacher' ? 'Faculty Member' : 'Student') ?></strong>
          </div>
          <?php if (!empty($currentUser['enrollment_number'])): ?>
            <div class="d-flex justify-content-between gap-2">
              <span class="text-muted">Enrollment</span>
              <strong class="text-body font-monospace"><?= e($currentUser['enrollment_number']) ?></strong>
            </div>
          <?php endif; ?>
          <?php if (!empty($currentUser['college_name'])): ?>
            <div class="d-flex justify-content-between gap-2">
              <span class="text-muted">College</span>
              <strong class="text-body text-end text-truncate" style="max-width:170px;"><?= e($currentUser['college_name']) ?></strong>
            </div>
          <?php endif; ?>
          <?php if (!empty($currentUser['mobile_number'])): ?>
            <div class="d-flex justify-content-between gap-2">
              <span class="text-muted">Mobile</span>
              <strong class="text-body"><?= e($currentUser['mobile_number']) ?></strong>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($portalType === 'student'): ?>
          <div class="p-3 rounded-3 bg-surface-2 border mb-3 text-start">
            <div class="d-flex justify-content-between align-items-center mb-1 small">
              <span class="fw-semibold">Level <?= $currLvl ?> Progress</span>
              <span class="text-amber fw-bold"><?= $lvlProgress ?>%</span>
            </div>
            <div class="progress" style="height: 7px; border-radius: 999px;">
              <div class="progress-bar bg-warning" style="width: <?= $lvlProgress ?>%"></div>
            </div>
          </div>
        <?php endif; ?>

        <!-- Role-Smart Quick Actions -->
        <div class="d-grid gap-2">
          <?php if ($portalType === 'superadmin'): ?>
            <a href="<?= e(base_url('superadmin/mail_settings.php')) ?>" class="btn qc-btn btn-sm">
              <i class="bi bi-envelope-at me-1"></i> Gmail &amp; Gemini AI
            </a>
            <a href="<?= e(base_url('superadmin/audit_log.php')) ?>" class="btn qc-btn-ghost btn-sm">
              <i class="bi bi-shield-check me-1"></i> Audit &amp; Security Logs
            </a>
          <?php endif; ?>
          <a href="<?= e(base_url('student/customize_appearance.php')) ?>" class="btn qc-btn-ghost btn-sm">
            <i class="bi bi-sliders me-1"></i> Customize Theme &amp; Layout
          </a>
          <a href="<?= e(base_url('inventory.php')) ?>" class="btn qc-btn-ghost btn-sm">
            <i class="bi bi-stars me-1"></i> Manage Frames &amp; Badges
          </a>
        </div>
      </div>
    </div>

    <!-- Right Tabbed Settings Panel -->
    <div class="col-lg-8">
      <ul class="nav qc-qstudio-tabs mb-4" id="profileSettingsTabs" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active" id="prof-details-tab" data-bs-toggle="pill" data-bs-target="#prof-details" type="button" role="tab">
            <i class="bi bi-person-vcard"></i> Personal Details
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="prof-security-tab" data-bs-toggle="pill" data-bs-target="#prof-security" type="button" role="tab">
            <i class="bi bi-shield-lock"></i> Password &amp; Security
          </button>
        </li>
        <?php if (!empty($recentQuizzes)): ?>
          <li class="nav-item" role="presentation">
            <button class="nav-link" id="prof-activity-tab" data-bs-toggle="pill" data-bs-target="#prof-activity" type="button" role="tab">
              <i class="bi bi-clock-history"></i> Recent Activity
              <span class="qc-tab-count"><?= count($recentQuizzes) ?></span>
            </button>
          </li>
        <?php endif; ?>
      </ul>

      <div class="tab-content">
        <!-- Tab 1: Personal Details -->
        <div class="tab-pane fade show active" id="prof-details" role="tabpanel">
          <div class="qc-qstudio-card">
            <div class="qc-qstudio-card-head">
              <h5 class="qc-qstudio-card-title">
                <span class="qc-qstudio-card-icon"><i class="bi bi-person-vcard"></i></span>
                Personal &amp; Contact Details
              </h5>
              <span class="qc-qstudio-chip is-teal"><i class="bi bi-check-circle"></i> Synced to Profile</span>
            </div>

            <form method="post" action="<?= e(base_url('profile.php')) ?>" id="profileDetailsForm">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="profile">
              <input type="hidden" name="avatar" id="selectedAvatarInput" value="<?= e($currentAvatarRaw) ?>">

              <div class="row g-3">
                <div class="col-12 d-none" id="avatarUnsavedNote">
                  <div class="alert alert-info py-2 px-3 small mb-0 d-flex align-items-center justify-content-between gap-2">
                    <span><i class="bi bi-info-circle-fill me-1"></i> New avatar selected! Click <strong>Save Changes</strong> below to apply.</span>
                  </div>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="profName">Full Name <span class="text-danger">*</span></label>
                  <input id="profName" type="text" name="name" class="form-control" value="<?= e($currentUser['name']) ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="profEmail">Email Address <span class="text-danger">*</span></label>
                  <input id="profEmail" type="email" name="email" class="form-control" value="<?= e($currentUser['email']) ?>" required>
                  <div class="form-text small">Changing email requires recent password confirmation in Workspace &rarr; Security.</div>
                </div>

                <div class="col-md-6">
                  <label class="form-label" for="profMobile">Mobile Number</label>
                  <input id="profMobile" type="text" name="mobile_number" class="form-control" maxlength="20" value="<?= e($currentUser['mobile_number'] ?? '') ?>" placeholder="+91 98765 43210">
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="profDob">Date of Birth</label>
                  <input id="profDob" type="date" name="dob" class="form-control" value="<?= e($currentUser['dob'] ?? '') ?>">
                </div>

                <?php if ($portalType === 'student'): ?>
                  <div class="col-md-6">
                    <label class="form-label" for="profEnroll">Enrollment Number</label>
                    <input id="profEnroll" type="text" class="form-control" value="<?= e($currentUser['enrollment_number'] ?: 'Not assigned') ?>" readonly disabled>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="profClass">Semester / Department</label>
                    <input id="profClass" type="text" class="form-control" value="<?= e(($currentUser['class'] ?: 'Unassigned') . (!empty($currentUser['department_name']) ? ' · ' . $currentUser['department_name'] : '')) ?>" readonly disabled>
                    <div class="form-text small">Academic assignment is managed by faculty/admin.</div>
                  </div>
                <?php endif; ?>

                <div class="col-12">
                  <label class="form-label" for="profAddress">Address</label>
                  <input id="profAddress" type="text" name="address" class="form-control" maxlength="500" value="<?= e($currentUser['address'] ?? '') ?>" placeholder="City, State / Hostel or Residential Address">
                </div>

                <div class="col-12">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label mb-0" for="profBio">Bio / About Me</label>
                    <small class="text-muted" id="bioCharCount"><?= mb_strlen((string)($currentUser['bio'] ?? '')) ?> / 1000</small>
                  </div>
                  <textarea id="profBio" name="bio" class="form-control" rows="3" maxlength="1000" placeholder="Share a few words about your learning interests..."><?= e($currentUser['bio'] ?? '') ?></textarea>
                </div>

                <div class="col-12 d-grid d-sm-flex justify-content-sm-end pt-2 border-top">
                  <button type="submit" class="btn qc-btn px-4">
                    <i class="bi bi-check2-circle me-1"></i> Save Changes
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- Tab 2: Password & Security -->
        <div class="tab-pane fade" id="prof-security" role="tabpanel">
          <div class="qc-qstudio-card">
            <div class="qc-qstudio-card-head">
              <h5 class="qc-qstudio-card-title">
                <span class="qc-qstudio-card-icon is-amber"><i class="bi bi-shield-lock"></i></span>
                Password &amp; Security
              </h5>
              <span class="qc-qstudio-chip is-warning"><i class="bi bi-key"></i> Protected</span>
            </div>

            <div class="p-3 rounded-3 bg-surface-2 border small text-muted mb-4">
              <i class="bi bi-info-circle text-amber me-1"></i>
              Choose a strong password between <strong>8 and 72 characters</strong>. Changing your password refreshes your active session security token.
            </div>

            <form method="post" action="<?= e(base_url('profile.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="password">

              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label" for="currPass">Current Password <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input id="currPass" type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                    <button class="btn qc-btn-ghost" type="button" onclick="togglePassVisibility('currPass', this)" aria-label="Show password"><i class="bi bi-eye"></i></button>
                  </div>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="newPass">New Password <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input id="newPass" type="password" name="new_password" class="form-control" placeholder="8 to 72 characters" required>
                    <button class="btn qc-btn-ghost" type="button" onclick="togglePassVisibility('newPass', this)" aria-label="Show password"><i class="bi bi-eye"></i></button>
                  </div>
                  <div class="progress mt-2" style="height: 6px; border-radius: 999px;">
                    <div class="progress-bar" id="passStrengthBar" style="width: 0%;"></div>
                  </div>
                  <small class="text-muted d-block mt-1" id="passStrengthText">Use 8+ chars with letters, numbers &amp; symbols.</small>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="confPass">Confirm New Password <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input id="confPass" type="password" name="confirm_password" class="form-control" placeholder="Re-enter new password" required>
                    <button class="btn qc-btn-ghost" type="button" onclick="togglePassVisibility('confPass', this)" aria-label="Show password"><i class="bi bi-eye"></i></button>
                  </div>
                  <small class="d-block mt-1 text-muted" id="passMatchText">&nbsp;</small>
                </div>
                <div class="col-12 d-grid d-sm-flex justify-content-sm-end pt-2 border-top">
                  <button type="submit" class="btn btn-outline-warning px-4 fw-semibold">
                    <i class="bi bi-key me-1"></i> Update Password
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- Tab 3: Recent Quiz Activity -->
        <?php if (!empty($recentQuizzes)): ?>
          <div class="tab-pane fade" id="prof-activity" role="tabpanel">
            <div class="qc-qstudio-card">
              <div class="qc-qstudio-card-head">
                <h5 class="qc-qstudio-card-title">
                  <span class="qc-qstudio-card-icon is-indigo"><i class="bi bi-clock-history"></i></span>
                  Recent Quiz Activity
                </h5>
              </div>
              <div class="table-responsive">
                <table class="qc-table align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Quiz</th>
                      <th>Category</th>
                      <th class="text-center">Score</th>
                      <th class="text-center">Accuracy</th>
                      <th class="text-end">Date</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($recentQuizzes as $q):
                      $isPassed = ((float)$q['percentage'] >= 40);
                    ?>
                      <tr>
                        <td class="fw-semibold"><?= e($q['quiz_title']) ?></td>
                        <td><span class="qc-qstudio-chip"><?= e($q['category_name'] ?? 'General') ?></span></td>
                        <td class="text-center fw-bold"><?= (int)$q['score'] ?> / <?= (int)$q['total_marks'] ?></td>
                        <td class="text-center">
                          <span class="qc-qstudio-chip <?= $isPassed ? 'is-success' : 'is-danger' ?>"><?= round($q['percentage'], 1) ?>%</span>
                        </td>
                        <td class="text-end text-muted small"><?= date('M d, Y', strtotime($q['attempted_at'] ?? $q['created_at'] ?? 'now')) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Visual Avatar Picker Modal -->
  <div class="modal fade" id="avatarPickerModal" tabindex="-1" aria-labelledby="avatarPickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="avatarPickerModalLabel"><i class="bi bi-person-circle text-amber me-2"></i>Choose Your Avatar</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p class="small text-muted mb-3">Pick a style below, then click <strong>Save Changes</strong> on Personal Details to apply it everywhere.</p>
          <div class="row g-2">
            <?php foreach ($avatarSeeds as $idx => $seed):
              $presetUrl = 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . urlencode($seed);
              $isSelected = ($currentAvatarRaw === $presetUrl || ($idx === 0 && ($currentAvatarRaw === '' || $currentAvatarRaw === 'default.png')));
            ?>
              <div class="col-4 col-sm-3">
                <button type="button"
                        class="btn w-100 p-2 rounded-3 border bg-surface-2 qc-avatar-pick-btn <?= $isSelected ? 'border-warning' : '' ?>"
                        data-avatar-url="<?= e($presetUrl) ?>"
                        onclick="selectAvatarPreset(this)">
                  <img src="<?= e($presetUrl) ?>" alt="<?= e($seed) ?>" class="img-fluid rounded-circle" style="width:58px;height:58px;object-fit:cover;">
                  <div class="small text-muted text-truncate mt-1" style="font-size:0.7rem;"><?= e($seed) ?></div>
                </button>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn qc-btn-ghost btn-sm" onclick="resetDefaultAvatar()">Use Default</button>
          <button type="button" class="btn qc-btn btn-sm" data-bs-dismiss="modal">Done</button>
        </div>
      </div>
    </div>
  </div>

  <script>
  function togglePassVisibility(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    const isPass = inp.type === 'password';
    inp.type = isPass ? 'text' : 'password';
    const icon = btn.querySelector('i');
    if (icon) icon.className = isPass ? 'bi bi-eye-slash' : 'bi bi-eye';
  }

  function applyProfileTheme(mode) {
    if (typeof window.qcSetTheme === 'function') {
      window.qcSetTheme(mode, true);
    }
    syncProfileThemeBtns();
  }
  function syncProfileThemeBtns() {
    const isDark = (document.documentElement.getAttribute('data-bs-theme') || 'dark') === 'dark';
    const lBtn = document.getElementById('profThemeLightBtn');
    const dBtn = document.getElementById('profThemeDarkBtn');
    if (lBtn) {
      lBtn.classList.toggle('qc-btn', !isDark);
      lBtn.classList.toggle('qc-btn-ghost', isDark);
    }
    if (dBtn) {
      dBtn.classList.toggle('qc-btn', isDark);
      dBtn.classList.toggle('qc-btn-ghost', !isDark);
    }
  }
  document.addEventListener('DOMContentLoaded', syncProfileThemeBtns);

  function selectAvatarPreset(btn) {
    const url = btn.getAttribute('data-avatar-url') || '';
    const inp = document.getElementById('selectedAvatarInput');
    if (inp) inp.value = url;
    document.querySelectorAll('.qc-avatar-pick-btn').forEach(b => b.classList.remove('border-warning'));
    btn.classList.add('border-warning');
    const leftImg = document.querySelector('#leftAvatarPreviewWrap img');
    if (leftImg && url) leftImg.src = url;
    const note = document.getElementById('avatarUnsavedNote');
    if (note) note.classList.remove('d-none');
  }
  function resetDefaultAvatar() {
    const inp = document.getElementById('selectedAvatarInput');
    if (inp) inp.value = 'default.png';
    const note = document.getElementById('avatarUnsavedNote');
    if (note) note.classList.remove('d-none');
    const modalEl = document.getElementById('avatarPickerModal');
    if (modalEl && typeof bootstrap !== 'undefined') bootstrap.Modal.getInstance(modalEl)?.hide();
  }

  // Live bio character counter
  const bioEl = document.getElementById('profBio');
  const bioCnt = document.getElementById('bioCharCount');
  if (bioEl && bioCnt) {
    bioEl.addEventListener('input', () => {
      bioCnt.textContent = bioEl.value.length + ' / 1000';
    });
  }

  // Live password strength & match indicator
  const newPassEl = document.getElementById('newPass');
  const confPassEl = document.getElementById('confPass');
  const strBar = document.getElementById('passStrengthBar');
  const strTxt = document.getElementById('passStrengthText');
  const matchTxt = document.getElementById('passMatchText');
  function updatePassFeedback() {
    const v = newPassEl ? newPassEl.value : '';
    if (strBar && strTxt) {
      let score = 0;
      if (v.length >= 8) score++;
      if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      const levels = [
        { pct: 0, cls: '', text: 'Use 8+ chars with letters, numbers & symbols.' },
        { pct: 25, cls: 'bg-danger', text: 'Weak password — add uppercase, numbers or symbols.' },
        { pct: 50, cls: 'bg-warning', text: 'Fair password — try adding a number or symbol.' },
        { pct: 75, cls: 'bg-info', text: 'Good password.' },
        { pct: 100, cls: 'bg-success', text: 'Strong password!' },
      ];
      const lv = v.length === 0 ? levels[0] : levels[Math.max(1, score)];
      strBar.style.width = lv.pct + '%';
      strBar.className = 'progress-bar ' + lv.cls;
      strTxt.textContent = lv.text;
    }
    if (matchTxt && confPassEl) {
      if (!confPassEl.value) {
        matchTxt.innerHTML = '&nbsp;';
        matchTxt.className = 'd-block mt-1 text-muted';
      } else if (v === confPassEl.value) {
        matchTxt.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Passwords match';
        matchTxt.className = 'd-block mt-1 text-success fw-semibold';
      } else {
        matchTxt.innerHTML = '<i class="bi bi-x-circle-fill me-1"></i>Passwords do not match';
        matchTxt.className = 'd-block mt-1 text-danger';
      }
    }
  }
  newPassEl?.addEventListener('input', updatePassFeedback);
  confPassEl?.addEventListener('input', updatePassFeedback);
  </script>

<?php endif; ?>

<?php portal_footer(); ?>
