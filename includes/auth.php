<?php
/**
 * QuizCraft - Session & authentication guard
 * Every page includes this file first.
 */

require_once __DIR__ . '/../config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    $qcIsHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $qcIsHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/certificates.php';
require_once __DIR__ . '/permissions.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/gamification.php';
require_once __DIR__ . '/security_center.php';
require_once __DIR__ . '/academic.php';
require_once __DIR__ . '/progression.php';

ensure_quizzes_date_schema($conn);
ensure_bookmarked_questions_schema($conn);
ensure_audit_logs_gmail_id_schema($conn);
ensure_academic_schema($conn);
ensure_password_reset_schema($conn);
ensure_password_resets_table($conn);
ensure_roles_and_permissions_schema($conn);
ensure_cosmetics_schema($conn);
ensure_payment_requests_schema($conn);
qc_sync_semester_statuses($conn);
qc_run_automatic_promotions($conn);

/** Currently logged in user row, or null. */

function current_user()
{
    global $conn;
    static $cached = false;
    static $user = null;

    if ($cached) {
        return $user;
    }
    $cached = true;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
    if ($lastActivity > 0 && (time() - $lastActivity) > 7200) {
        if (!empty($_SESSION['device_token'])) db_exec($conn,'UPDATE users SET device_token=NULL WHERE id=? AND device_token=?','is',[(int)$_SESSION['user_id'],$_SESSION['device_token']]);
        $_SESSION = [];
        session_destroy();
        return null;
    }

    // Fetch user data along with profile, role, college, department names, avatar frame, and active badge
    $user = db_one(
        $conn,
        'SELECT u.id, u.name, u.email, u.role, u.class, u.created_at, u.device_token, u.device_info, u.force_password_change,
                u.role_id, u.account_status, u.course_id, u.semester_id, u.session_id, u.progression_status, u.quiz_blocked, u.quiz_block_reason, u.session_version, r.name AS role_name,
                u.college_id, c.name AS college_name,
                u.department_id, d.name AS department_name,
                p.enrollment_number, p.mobile_number, p.dob, p.address, p.bio,
                COALESCE(p.avatar, "default.png") AS avatar,
                p.avatar_frame, p.active_badge_id,
                COALESCE(p.xp, 0) AS xp,
                COALESCE(p.coins, 0) AS coins,
                COALESCE(p.level, 1) AS level,
                si.name AS active_badge_name, si.icon AS active_badge_icon, si.item_value AS active_badge_value
         FROM users u
         LEFT JOIN user_profiles p ON p.user_id = u.id
         LEFT JOIN roles r ON u.role_id = r.id
         LEFT JOIN colleges c ON u.college_id = c.id
         LEFT JOIN departments d ON u.department_id = d.id
         LEFT JOIN shop_items si ON p.active_badge_id = si.id
         WHERE u.id = ?',
        'i',
        [(int) $_SESSION['user_id']]
    );

    if (!$user || !qs_valid_session($conn, $user) || !in_array($user['account_status'] ?? '', ['approved', 'active'], true) || (int)($user['session_version'] ?? 0) !== (int)($_SESSION['session_version'] ?? 0)) {
        $user = null;
        if (!empty($_SESSION['device_token'])) db_exec($conn,'UPDATE users SET device_token=NULL WHERE id=? AND device_token=?','is',[(int)$_SESSION['user_id'],$_SESSION['device_token']]);
        $_SESSION = [];
        session_destroy();
        return null;
    }

    // Load permissions into the user array (refresh if role changed or empty)
    $roleId = (int)($user['role_id'] ?? 0);
    if ($roleId > 0) {
        if (!isset($_SESSION['user_permissions']) || empty($_SESSION['user_permissions']) || ($_SESSION['user_permissions_role'] ?? 0) !== $roleId) {
            $_SESSION['user_permissions'] = load_permissions_for_role($conn, $roleId);
            $_SESSION['user_permissions_role'] = $roleId;
        }
    }
    $user['permissions'] = $_SESSION['user_permissions'] ?? [];

    $_SESSION['last_activity'] = time();

    // Single-device check (skip for admin if you want — remove this if-role block to enforce for admin too)
    // ---------- Single device enforcement ----------
    if ($user && (int)$user['role_id'] === 3) {
        $sessionToken = (string) ($_SESSION['device_token'] ?? '');
        $dbToken      = (string) ($user['device_token'] ?? '');

        // Determine if the user is on a mobile device from the stored device_info
        $deviceInfo = $user['device_info'] ?? '';
        $isMobile = (stripos($deviceInfo, 'mobile') !== false || stripos($deviceInfo, 'android') !== false);

        // Enforce strict single-device check only for mobile users.
        // For desktop users, this check is skipped, allowing them to log in and out without a device reset.
        if (true) {
            // Valid only when BOTH tokens exist and match
            $valid = ($dbToken !== '' && $sessionToken !== '' && hash_equals($dbToken, $sessionToken));

            if (!$valid) {
                // Admin reset OR login on another device OR missing bind
                unset($_SESSION['user_id'], $_SESSION['device_token']);
                $user = null;
                if (function_exists('set_flash')) {
                    set_flash('danger', 'Your session ended (device reset or logged in elsewhere). Please log in again.');
                }
                return null;
            }
        }
    }

    return $user;
}

function is_logged_in()
{
    return current_user() !== null;
}

function is_admin()
{
    $user = current_user();
    // Legacy 'admin' role check OR new Super Admin role check
    if ($user && $user['role'] === 'admin') {
        return true;
    }
    // Check for Super Admin role (ID 1)
    return $user && (int)($user['role_id'] ?? 0) === 1;
}

/**
 * Super Admin, Principal, or any role with view_dashboard can open admin panel.
 */
function can_access_admin_panel(): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    if (is_admin()) {
        return true;
    }
    // Teacher with dashboard permission
    if (function_exists('has_permission') && has_permission('view_dashboard')) {
        return true;
    }
    if (function_exists('has_role') && has_role('Teacher')) {
        return true;
    }
    return false;
}

function admin_home_url(): string
{
    if (function_exists('role_home_url')) {
        return role_home_url();
    }
    return can_access_admin_panel() ? base_url('admin/index.php') : base_url('dashboard.php');
}

/** Block guests. */
function require_login()
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        redirect(base_url('login.php'));
    }

    $user = current_user();
    $page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!empty($user['force_password_change']) && $page !== 'profile.php') {
        set_flash('warning', 'Your administrator reset your password. Please choose a new password to continue.');
        redirect(base_url('profile.php'));
    }
}

/** Block everyone who is not an administrator. */
function require_admin()
{
    require_login();
    if (!is_admin()) {
        set_flash('danger', 'Administrator access required.');
        redirect(base_url('dashboard.php'));
    }
}

require_once __DIR__ . '/security.php';
if (PHP_SAPI !== 'cli') {
    $entry = str_replace('\\', '/', (string)realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $relative = ltrim(substr($entry, strlen(str_replace('\\','/',QC_ROOT))), '/');
    $publicAuth = ['superadmin/forgot_password.php','superadmin/verify_reset_otp.php','superadmin/reset_password.php','teacher/register.php'];
    if (!in_array($relative, $publicAuth, true)) {
        if (preg_match('#^(superadmin|admin)/#', $relative)) require_admin();
        elseif (str_starts_with($relative, 'teacher/')) require_role('Teacher');
        elseif (str_starts_with($relative, 'student/')) require_role('Student');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_verify();
        if (in_array(basename($relative), ['login.php','register.php','verify_otp.php','forgot_password.php','verify_reset_otp.php'], true)) qc_rate_limit($conn, basename($relative), 12, 900);
    }
}
