<?php
/**
 * QuizCraft - Shared helper functions
 */

if (!date_default_timezone_get() || date_default_timezone_get() === 'UTC') {
    date_default_timezone_set('Asia/Kolkata');
}

require_once __DIR__ . '/mailer.php';

/** Escape output (XSS protection). */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Clean user input before validation or database use. */
function clean_input($value)
{
    $value = trim((string) $value);
    return preg_replace('/[\x00-\x1F\x7F]/u', '', $value);
}

/** Redirect and stop execution. */
function redirect($path)
{
    header('Location: ' . $path);
    exit;
}

/** Base URL of the application (works from any subfolder / portal). */
function base_url($path = '')
{
    $envBase = function_exists('qc_env') ? qc_env('QC_BASE_URL') : getenv('QC_BASE_URL');
    if ($envBase) return rtrim($envBase, '/') . '/' . ltrim((string)$path, '/');
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = rtrim($script, '/');
    $subfolders = [
        'admin', 'superadmin', 'principal', 'hod', 'teacher', 'faculty', 'student',
        'certificate', 'api', 'auth', 'database', 'academic', 'colleges',
        'departments', 'quizzes', 'questions', 'results', 'reports',
        'announcements', 'timetable', 'sessions', 'settings', 'subjects',
        'modules', 'practice', 'battle', 'tournament', 'live', 'certificates',
        'bookmarks', 'wrong-questions', 'notifications', 'profile', 'attempts',
        'users', 'roles', 'college', 'students', 'includes', 'ajax', 'tools', 'learning',
    ];
    for ($i = 0; $i < 5; $i++) {
        $base = basename($dir);
        if ($base !== '' && in_array($base, $subfolders, true)) {
            $parent = dirname($dir);
            if ($parent === '/' || $parent === '\\' || $parent === '.') {
                $dir = '';
            } else {
                $dir = rtrim(str_replace('\\', '/', $parent), '/');
            }
        } else {
            break;
        }
    }
    if ($dir === '' || $dir === '/') {
        return '/' . ltrim((string)$path, '/');
    }
    return $dir . '/' . ltrim((string)$path, '/');
}

/** CSRF token for the current session. */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden CSRF input field. */
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Validate a submitted CSRF token. */
function csrf_verify()
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        die('Invalid or expired form token. Please go back and try again.');
    }
}

/** Store a one-time flash message. */
function set_flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Read and clear the flash message. */
function get_flash()
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function bind_params(mysqli_stmt $stmt, ?string $types, array $params): void
{
    if (strlen((string)$types) !== count($params)) throw new InvalidArgumentException('Query parameter count mismatch.');
    if (empty($params)) return;

    $refs = [];
    foreach ($params as $index => $value) {
        $refs[$index] = &$params[$index];
    }

    $stmt->bind_param($types, ...$refs);
}

/** Fetch a single row with a prepared statement. */
function db_one(mysqli $conn, $sql, $types = '', $params = [])
{
    $rows = db_all($conn, $sql, $types, $params);
    return $rows ? $rows[0] : null;
}

/** Fetch all rows with a prepared statement. */
function db_all(mysqli $conn, $sql, $types = '', $params = [])
{
    $stmt = $conn->prepare($sql);
    if (!empty($types)) {
        bind_params($stmt, $types, $params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

/** Run an INSERT/UPDATE/DELETE with a prepared statement, return insert id. */
function db_exec(mysqli $conn, $sql, $types = '', $params = [])
{
    $stmt = $conn->prepare($sql);
    if (!empty($types)) {
        bind_params($stmt, $types, $params);
    }
    $stmt->execute();
    $id = $conn->insert_id;
    $stmt->close();
    return $id;
}

/** Scalar aggregate helper (COUNT, AVG, ...). */
function db_scalar(mysqli $conn, $sql, $types = '', $params = [])
{
    $row = db_one($conn, $sql, $types, $params);
    return $row ? array_values($row)[0] : null;
}

/** Ensure the quizzes table has the start_date/end_date and scheduling columns used by the app. */
function ensure_quizzes_date_schema(mysqli $conn): void
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}

/** Ensure the bookmarked_questions table exists and has the expected schema. */
function ensure_bookmarked_questions_schema(mysqli $conn): void
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}

/** Ensure the audit_logs table has a Gmail ID column. */
function ensure_audit_logs_gmail_id_schema(mysqli $conn): void
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}

/** Check whether a database table exists. */
function table_exists(mysqli $conn, string $table): bool
{
    try {
        $result = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($table) . "'");
        return $result !== false && $result->num_rows > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/** Ensure the academic tables required by the college portal exist. */
function ensure_academic_schema(mysqli $conn): void
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}

/** Log an important system action. */
function audit_log(
    mysqli $conn,
    string $action,
    ?int $userId = null,
    ?string $entityType = null,
    ?int $entityId = null,
    ?string $details = null,
    ?string $gmailId = null
): void {
    try {
        $collegeId = null;
        if (function_exists('current_user')) {
            $cu = current_user();
            if ($cu && !empty($cu['college_id'])) {
                $collegeId = (int) $cu['college_id'];
            }
        }
        db_exec(
            $conn,
            'INSERT INTO audit_logs (user_id, college_id, action, entity_type, entity_id, details, gmail_id, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'iississs',
            [$userId, $collegeId, $action, $entityType, $entityId, $details, $gmailId, $_SERVER['REMOTE_ADDR'] ?? '']
        );
    } catch (Throwable $e) {
        // Logging is best-effort, do not crash the app if it fails.
    }
}
/** Bootstrap badge class for a difficulty level. */
function difficulty_class($difficulty)
{
    switch ($difficulty) {
        case 'Easy':
            return 'badge-easy';
        case 'Hard':
            return 'badge-hard';
        default:
            return 'badge-medium';
    }
}

/** Generate a unique certificate code. */
function generate_certificate_code()
{
    return 'CERT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

/** All active classes, loaded from the admin-managed `classes` table. */
function class_list()
{
    global $conn;
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    try {
        $rows = db_all($conn, 'SELECT label FROM classes WHERE status = "active" ORDER BY sort_order, id');
        foreach ($rows as $r) {
            $cache[] = $r['label'];
        }
    } catch (Throwable $e) {
        $cache = [];
    }
    if (!$cache) {
        /* Fallback if the classes table has not been imported yet. */
        $cache = ['Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10', 'Class 11', 'Class 12'];
    }
    return $cache;
}

/** Full class rows (admin listing / signup helper text). */
function class_rows()
{
    global $conn;
    try {
        return db_all($conn, 'SELECT * FROM classes WHERE status = "active" ORDER BY sort_order, id');
    } catch (Throwable $e) {
        return [];
    }
}

/** Classes selectable on a quiz ("All" = open to every class). */
function quiz_class_options()
{
    return array_merge(['All'], class_list());
}

/** Normalise a posted class value. */
function clean_class($value, $allowAll = false)
{
    $options = $allowAll ? quiz_class_options() : class_list();
    return in_array($value, $options, true) ? $value : ($allowAll ? 'All' : null);
}

/** Badge markup for a class label. */
function class_badge($class)
{
    $class = $class ?: 'All';
    return '<span class="qc-badge badge-easy"><i class="bi bi-mortarboard"></i> '
        . e($class === 'All' ? 'All classes' : $class) . '</span>';
}

/** Human friendly date. */
function nice_date($datetime)
{
    return date('d M Y, h:i A', strtotime($datetime));
}

/** Avatar URL with a safe fallback. */
function avatar_url($avatar, $seed = 'user')
{
    if (!$avatar || $avatar === 'default.png') {
        return 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . urlencode($seed);
    }
    if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://') || str_starts_with($avatar, 'data:')) {
        return $avatar;
    }
    return base_url(ltrim($avatar, '/'));
}

/**
 * Generates a temporary password for a user, updates their password in the DB,
 * and emails the temporary password to them.
 *
 * @param mysqli $conn The database connection.
 * @param int $userId The ID of the user whose password is to be reset.
 * @param string $userEmail The email address of the user.
 * @param string $userName The name of the user.
 * @return bool True if the email was sent successfully, false otherwise.
 */
function generate_and_email_temp_password(mysqli $conn, int $userId, string $userEmail, string $userName, ?string &$message = null): bool
{
    require_once __DIR__ . '/mailer.php';

    if ($userId <= 0 || !filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
        $message = 'The student email address is invalid.';
        return false;
    }

    // 18 URL-safe characters are strong but still practical to type from an email.
    $tempPassword = rtrim(strtr(base64_encode(random_bytes(14)), '+/', '-_'), '=');

    // Hash the password for storage
    $hashedPassword = password_hash($tempPassword, PASSWORD_BCRYPT);

    // Send before changing the stored password so a mail outage cannot lock out a user.
    [$mailSent, $message] = send_mail(
        $userEmail,
        APP_NAME . ' - Temporary Password',
        password_reset_email_template($userName, $tempPassword, base_url('login.php'))
    );
    if (!$mailSent) {
        return false;
    }

    db_exec($conn, 'UPDATE users SET password = ?, force_password_change = 1, device_token = NULL, device_info = NULL WHERE id = ?', 'si', [$hashedPassword, $userId]);

    // Log the password reset in audit logs
    $adminUserId = current_user()['id'] ?? null;
    audit_log($conn, 'PASSWORD_RESET_ADMIN', $adminUserId, 'user', $userId, 'Admin reset password for ' . $userEmail);

    $message = 'Temporary password sent.';
    return true;
}

/** Adds the password-reset flag for installations created before this feature. */
function ensure_password_reset_schema(mysqli $conn): void
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}
/**
 * Track a page visit and return [total_visits, unique_visits, student_visits, teacher_visits, admin_visits].
 * Uses a per-request static cache so calling from header and footer never double-counts.
 */
function track_visit(mysqli $conn, ?array $user = null): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $shouldCount = ($method === 'GET' || $method === 'HEAD');

    if ($shouldCount) {
        $roleSql = '';
        if ($user === null && function_exists('current_user')) {
            $user = current_user();
        }
        if (is_array($user) && !empty($user['id'])) {
            $rid = (int)($user['role_id'] ?? 0);
            $rstr = strtolower((string)($user['role'] ?? ''));
            if ($rid === 1 || $rstr === 'admin') {
                $roleSql = ', admin_visits = admin_visits + 1';
            } elseif ($rid === 2 || $rstr === 'teacher') {
                $roleSql = ', teacher_visits = teacher_visits + 1';
            } else {
                $roleSql = ', student_visits = student_visits + 1';
            }
        }

        // Ensure row 1 exists, then increment total & role surf counts
        db_exec($conn, 'INSERT IGNORE INTO site_stats (id, total_visits, unique_visits) VALUES (1, 0, 0)');
        try {
            db_exec($conn, 'UPDATE site_stats SET total_visits = total_visits + 1' . $roleSql . ' WHERE id = 1');
        } catch (Throwable $e) {
            // Fallback for older schemas missing role-specific columns
            db_exec($conn, 'UPDATE site_stats SET total_visits = total_visits + 1 WHERE id = 1');
        }

        // Count unique visitor once per browser session
        if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION['visit_counted'])) {
            db_exec($conn, 'UPDATE site_stats SET unique_visits = unique_visits + 1 WHERE id = 1');
            $_SESSION['visit_counted'] = 1;
        }
    }

    try {
        $row = db_one($conn, 'SELECT total_visits, unique_visits, student_visits, teacher_visits, admin_visits FROM site_stats WHERE id = 1');
    } catch (Throwable $e) {
        $row = db_one($conn, 'SELECT total_visits, unique_visits FROM site_stats WHERE id = 1');
    }
    $cached = [
        (int)($row['total_visits'] ?? 0),
        (int)($row['unique_visits'] ?? 0),
        (int)($row['student_visits'] ?? 0),
        (int)($row['teacher_visits'] ?? 0),
        (int)($row['admin_visits'] ?? 0),
    ];
    return $cached;
}

/**
 * Shared helper to block or unblock a student's quiz access with mandatory reason & audit notification.
 */
function qc_toggle_student_quiz_block(mysqli $conn, int $studentId, int $actorId, string $actorRoleLabel, int $blockVal, string $reason): array
{
    $blockFlag = $blockVal === 1 ? 1 : 0;
    $cleanReason = mb_substr(trim($reason), 0, 255);
    if ($studentId <= 0 || $cleanReason === '') {
        return ['ok' => false, 'error' => 'Please provide a reason when blocking or unblocking a student.'];
    }
    $target = db_one($conn, 'SELECT id, name, role, role_id FROM users WHERE id = ?', 'i', [$studentId]);
    if (!$target || ((int)($target['role_id'] ?? 0) !== 3 && ($target['role'] ?? '') !== 'user')) {
        return ['ok' => false, 'error' => 'Only student accounts can be blocked or unblocked from taking quizzes.'];
    }
    db_exec(
        $conn,
        'UPDATE users SET quiz_blocked = ?, quiz_block_reason = ?, quiz_blocked_by = ?, quiz_blocked_at = NOW() WHERE id = ?',
        'isii',
        [$blockFlag, $cleanReason, $actorId, $studentId]
    );
    $actName = $blockFlag ? 'STUDENT_QUIZ_BLOCKED' : 'STUDENT_QUIZ_UNBLOCKED';
    audit_log($conn, $actName, $actorId, 'user', $studentId, '[' . $actorRoleLabel . '] ' . $cleanReason);
    $msgTitle = $blockFlag ? 'Quiz Access Blocked' : 'Quiz Access Restored';
    $msgBody = $blockFlag
        ? "Your quiz access was blocked by $actorRoleLabel. Reason: $cleanReason"
        : "Your quiz access was restored by $actorRoleLabel. Note: $cleanReason";
    notify_user($conn, $studentId, $msgTitle, $msgBody, base_url('results.php'), $blockFlag ? 'warning' : 'success');
    return [
        'ok' => true,
        'blocked' => $blockFlag === 1,
        'student_name' => (string)$target['name'],
        'message' => ($blockFlag ? 'Blocked ' : 'Unblocked ') . (string)$target['name'] . ' from taking quizzes.',
    ];
}
/** Build a stable-ish device fingerprint from request */
function device_fingerprint(): string
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return hash('sha256', $ua . '|' . $ip . '|' . session_id());
}

function device_label(): string
{
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown device', 0, 180);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return $ua . ' @ ' . $ip;
}

/**
 * Bind current session to this device after successful login.
 */
function bind_user_device(mysqli $conn, int $userId): void
{
    $token = bin2hex(random_bytes(32));
    $stmt = $conn->prepare('UPDATE users SET device_token = ?, device_info = ?, last_login_at = NOW() WHERE id = ? AND account_status IN ("approved", "active") AND (role_id <> 3 OR device_token IS NULL OR device_token = "")');
    $label = device_label(); $stmt->bind_param('ssi', $token, $label, $userId); $stmt->execute();
    $changed = $stmt->affected_rows; $stmt->close();
    if ($changed !== 1) {
        unset($_SESSION['user_id'], $_SESSION['device_token']);
        set_flash('warning', 'Your account is unavailable or already signed in. Request a device reset if needed.');
        redirect(base_url('login.php'));
    }
    $_SESSION['device_token'] = $token;
    qs_register_session($conn, $userId);
    $_SESSION['session_version'] = (int)db_scalar($conn, 'SELECT session_version FROM users WHERE id = ?', 'i', [$userId]);
}

/**
 * Admin: clear device so user can log in on a new device.
 */
/**
 * Admin: clear device binding so user can log in on a new device.
 * Old device will be logged out on next request.
 */
function reset_user_device(mysqli $conn, int $userId): bool
{
    if ($userId <= 0) {
        return false;
    }

    db_exec(
        $conn,
        'UPDATE users SET device_token = NULL, device_info = NULL WHERE id = ?',
        'i',
        [$userId]
    );

    // Confirm it was cleared
    $row = db_one($conn, 'SELECT device_token FROM users WHERE id = ?', 'i', [$userId]);
    return $row && ($row['device_token'] === null || $row['device_token'] === '');
}

function format_datetime($datetime)
{
    if (!$datetime) return '';
    return date('d M Y, h:i A', strtotime($datetime));
}

/** Ensure the password_resets table exists. */
function ensure_password_resets_table(mysqli $conn): void
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}

/**
 * Normalizes semester names for reliable comparison (e.g. "Sem 4", "Semester 4", "Semester 4 (CSE)" -> "sem_4")
 */
function normalize_semester_name(?string $name): string
{
    if ($name === null || $name === '') {
        return '';
    }
    $raw = strtolower(trim($name));
    if (preg_match('/(?:sem|semester)\s*(\d+)/i', $raw, $m)) {
        return 'sem_' . $m[1];
    }
    $clean = preg_replace('/[^a-z0-9]/i', '', $raw);
    if (preg_match('/^(?:sem|semester)?(\d+)$/i', $clean, $m)) {
        return 'sem_' . $m[1];
    }
    return $clean;
}

/**
 * Returns student's readable semester or class label
 */
function get_student_semester_label(?array $user): string
{
    global $conn;
    if (!$user) {
        return '';
    }
    if (!empty($user['semester_id']) && (int)$user['semester_id'] > 0) {
        static $semCache = [];
        $sid = (int)$user['semester_id'];
        if (!isset($semCache[$sid]) && isset($conn)) {
            $semRow = db_one($conn, 'SELECT name FROM semesters WHERE id = ?', 'i', [$sid]);
            $semCache[$sid] = $semRow ? $semRow['name'] : '';
        }
        if (!empty($semCache[$sid])) {
            return $semCache[$sid];
        }
    }
    return (string)($user['class'] ?? '');
}

/**
 * Checks if a student is eligible to see/attempt a quiz based on scheduling and semester/class
 */
function is_student_eligible_for_quiz(?array $user, array $quiz): bool
{
    if (!$user) return false;
    $roleId = (int)($user['role_id'] ?? 0);
    $role = strtolower((string)($user['role'] ?? ''));
    if ($roleId === 1 || $role === 'admin') return true;
    if ($roleId === 2 || $role === 'teacher') {
        return (int)($quiz['created_by'] ?? 0) === (int)($user['id'] ?? -1);
    }
    if ($roleId !== 3 && !in_array($role, ['user', 'student'], true)) return false;
    // An incomplete audience must never publish an assessment globally.
    foreach (['college_id', 'department_id'] as $scope) {
        if (empty($quiz[$scope]) || (int)$quiz[$scope] !== (int)($user[$scope] ?? 0)) return false;
    }
    $quizClass = trim((string)($quiz['class'] ?? ''));
    $studentClass = trim((string)($user['class'] ?? ''));
    $semMatchedById = !empty($quiz['semester_id']) && !empty($user['semester_id']) && (int)$quiz['semester_id'] === (int)$user['semester_id'];
    if (!$semMatchedById) {
        if ($quizClass === '' || strcasecmp($quizClass, 'All') === 0 || $studentClass === '') return false;
        if (strcasecmp($quizClass, $studentClass) !== 0) {
            $nq = normalize_semester_name($quizClass);
            $ns = normalize_semester_name($studentClass);
            if ($nq === '' || $nq !== $ns) return false;
        }
    }
    if (!empty($quiz['semester_id'])) {
        if ((int)$quiz['semester_id'] !== (int)($user['semester_id'] ?? 0)) return false;
        global $conn;
        if (isset($conn) && function_exists('qc_get_semester')) {
            $sem = qc_get_semester($conn, (int)$quiz['semester_id']);
            if ($sem && $sem['effective_status'] !== 'active') return false;
        }
    }
    if ((int)($quiz['is_scheduled'] ?? 0) === 1) {
        $target = trim((string)($quiz['target_semester'] ?? ''));
        if ($target !== '' && strcasecmp($target, 'All') !== 0) {
            $label = get_student_semester_label($user);
            if (strcasecmp($target, $studentClass) !== 0 && strcasecmp($target, $label) !== 0) {
                $normalized = normalize_semester_name($target);
                if ($normalized === '' || ($normalized !== normalize_semester_name($label) && $normalized !== normalize_semester_name($studentClass))) return false;
            }
        }
    }
    return true;
}

/** A quiz must be explicitly released for classroom/practice before use in battles. */
function qc_can_compete(array $user, array $quiz): bool
{
    return (int)($user['role_id'] ?? 0) === 3 && ($quiz['status'] ?? '') === 'active'
        && empty($quiz['is_scheduled']) && !empty($quiz['learning_enabled'])
        && is_student_eligible_for_quiz($user, $quiz);
}

/** Students may read solutions only after an approved result or practice release. */
function qc_can_review_question(mysqli $conn, array $user, array $quiz): bool
{
    if (!is_student_eligible_for_quiz($user, $quiz)) return false;
    if (in_array((int)($user['role_id'] ?? 0), [1,2], true)) return true;
    if (!empty($quiz['learning_enabled']) && empty($quiz['is_scheduled']) && $quiz['status'] === 'active') return true;
    return (bool)db_one($conn, 'SELECT id FROM results WHERE user_id=? AND quiz_id=? AND (answers_approved=1 OR ?=1) LIMIT 1', 'iii', [(int)$user['id'], (int)$quiz['id'], (int)($quiz['allow_student_review']??0)]);
}

/**
 * Determines real-time quiz status
 * Returns: 'draft', 'upcoming', 'live', 'ended', 'completed', 'regular_active'
 */
function get_quiz_schedule_status(array $quiz, ?int $userId = null): string
{
    global $conn;

    // Draft / inactive
    if (($quiz['status'] ?? 'inactive') !== 'active') {
        return 'draft';
    }

    // Check if student completed this quiz
    if ($userId !== null && $userId > 0 && isset($conn)) {
        $quizId = (int)($quiz['id'] ?? 0);
        if ($quizId > 0) {
            $hasAttempted = db_scalar(
                $conn,
                'SELECT id FROM results WHERE quiz_id = ? AND user_id = ? LIMIT 1',
                'ii',
                [$quizId, $userId]
            );
            if ($hasAttempted) {
                return 'completed';
            }
        }
    }

    $isScheduled = (int)($quiz['is_scheduled'] ?? 0) === 1;
    if (!$isScheduled) {
        if (!empty($quiz['semester_id']) && isset($conn) && function_exists('qc_get_semester')) {
            $sem = qc_get_semester($conn, (int)$quiz['semester_id']);
            if ($sem) {
                if ($sem['effective_status'] === 'upcoming') return 'upcoming';
                if (in_array($sem['effective_status'], ['completed', 'inactive', 'archived'], true)) return 'ended';
            }
        }
        return 'regular_active';
    }

    $startStr = $quiz['schedule_start'] ?? $quiz['start_date'] ?? null;
    $endStr   = $quiz['schedule_end']   ?? $quiz['end_date']   ?? null;

    if (empty($startStr) || empty($endStr)) {
        return 'regular_active';
    }

    $start = strtotime($startStr);
    $end   = strtotime($endStr);
    $now   = time();

    if ($now < $start) {
        return 'upcoming';
    }
    if ($now >= $start && $now < $end) {
        return 'live';
    }
    return 'ended';
}

/**
 * Render standard HTML badge for a quiz status
 */
function get_quiz_schedule_badge(string $status): string
{
    return match ($status) {
        'live'           => '<span class="badge bg-danger text-white px-2 py-1"><i class="bi bi-broadcast me-1"></i> LIVE NOW</span>',
        'upcoming'       => '<span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-clock me-1"></i> Upcoming</span>',
        'ended'          => '<span class="badge bg-secondary text-white px-2 py-1"><i class="bi bi-calendar-x me-1"></i> Quiz Ended</span>',
        'completed'      => '<span class="badge bg-success text-white px-2 py-1"><i class="bi bi-check-circle me-1"></i> Completed</span>',
        'regular_active' => '<span class="badge bg-success text-white px-2 py-1"><i class="bi bi-check2 me-1"></i> Active</span>',
        'draft'          => '<span class="badge bg-secondary text-white px-2 py-1"><i class="bi bi-pencil me-1"></i> Draft</span>',
        default          => '<span class="badge bg-secondary text-white px-2 py-1">' . htmlspecialchars(ucfirst($status)) . '</span>',
    };
}

/**
 * Returns available semester options for quiz scheduling dropdowns
 */
function get_all_semester_options(mysqli $conn): array
{
    $options = [
        'Semester 1', 'Semester 2', 'Semester 3', 'Semester 4',
        'Semester 5', 'Semester 6', 'Semester 7', 'Semester 8'
    ];

    try {
        if (table_exists($conn, 'semesters')) {
            $dbSems = db_all($conn, 'SELECT DISTINCT name FROM semesters WHERE status = "active" ORDER BY number, id');
            foreach ($dbSems as $s) {
                if (!empty($s['name']) && !in_array($s['name'], $options, true)) {
                    $options[] = $s['name'];
                }
            }
        }
        if (table_exists($conn, 'classes')) {
            $dbClasses = db_all($conn, 'SELECT DISTINCT label FROM classes WHERE status = "active" ORDER BY sort_order, id');
            foreach ($dbClasses as $c) {
                if (!empty($c['label']) && !in_array($c['label'], $options, true)) {
                    $options[] = $c['label'];
                }
            }
        }
    } catch (Throwable $e) {
        // Fallback to default list
    }

    return $options;
}

/**
 * Returns curated list of visual frame presets for avatars
 */
function get_frame_presets(): array
{
    return [
        'frame-neon-blue' => [
            'name' => 'Neon Cyan Pulse',
            'class' => 'frame-neon-blue',
            'desc' => 'Electric cyan futuristic aura with a subtle glow',
            'rarity' => 'rare',
            'preview_color' => '#00f2fe'
        ],
        'frame-cyber-purple' => [
            'name' => 'Cyberpunk Violet',
            'class' => 'frame-cyber-purple',
            'desc' => 'Neon synthwave violet ring with pulsating aura',
            'rarity' => 'rare',
            'preview_color' => '#a855f7'
        ],
        'frame-gold-legend' => [
            'name' => '24K Gold Legend',
            'class' => 'frame-gold-legend',
            'desc' => 'Shimmering metallic gold crest worthy of a champion',
            'rarity' => 'legendary',
            'preview_color' => '#f59e0b'
        ],
        'frame-emerald-fire' => [
            'name' => 'Emerald Matrix Fire',
            'class' => 'frame-emerald-fire',
            'desc' => 'Radioactive vibrant green energy border',
            'rarity' => 'rare',
            'preview_color' => '#10b981'
        ],
        'frame-crimson-flame' => [
            'name' => 'Crimson Blaze',
            'class' => 'frame-crimson-flame',
            'desc' => 'Blazing ruby fire ring for battle-hardened scholars',
            'rarity' => 'epic',
            'preview_color' => '#ef4444'
        ],
        'frame-cosmic-galaxy' => [
            'name' => 'Cosmic Nebula',
            'class' => 'frame-cosmic-galaxy',
            'desc' => 'Rotating celestial multi-spectrum galactic ring',
            'rarity' => 'legendary',
            'preview_color' => '#ec4899'
        ],
        'frame-rainbow-chroma' => [
            'name' => 'Rainbow Chroma RGB',
            'class' => 'frame-rainbow-chroma',
            'desc' => 'Ultra-dynamic spectrum shifting RGB aura',
            'rarity' => 'epic',
            'preview_color' => '#3b82f6'
        ],
        'frame-diamond-frost' => [
            'name' => 'Diamond Frost Shimmer',
            'class' => 'frame-diamond-frost',
            'desc' => 'Crystal icy diamond sparkle with arctic glow',
            'rarity' => 'epic',
            'preview_color' => '#38bdf8'
        ],
        'frame-department-tech' => [
            'name' => 'Computer Dept Cyber Matrix',
            'class' => 'frame-department-tech',
            'desc' => 'Official Computer Engineering cyber digital circuit aura',
            'rarity' => 'epic',
            'preview_color' => '#06b6d4'
        ],
        'frame-department-gold' => [
            'name' => 'Department Scholar Crest',
            'class' => 'frame-department-gold',
            'desc' => 'Prestigious academic laurel crest for top departmental minds',
            'rarity' => 'legendary',
            'preview_color' => '#d4af37'
        ]
    ];
}

/**
 * Returns preset badges for icons and colors
 */
function get_badge_presets(): array
{
    return [
        ['icon' => 'bi-code-slash', 'color' => 'cyber', 'name' => 'Code Wizard', 'rarity' => 'rare', 'desc' => 'Master of algorithms & clean syntax'],
        ['icon' => 'bi-cpu', 'color' => 'cyan', 'name' => 'System Architect', 'rarity' => 'epic', 'desc' => 'Expert in computer hardware & systems'],
        ['icon' => 'bi-shield-check', 'color' => 'emerald', 'name' => 'Cyber Defender', 'rarity' => 'rare', 'desc' => 'Vigilant guardian of networks & security'],
        ['icon' => 'bi-terminal', 'color' => 'amber', 'name' => 'Terminal Master', 'rarity' => 'rare', 'desc' => 'Commands the terminal with precision'],
        ['icon' => 'bi-bug', 'color' => 'ruby', 'name' => 'Bug Hunter', 'rarity' => 'epic', 'desc' => 'Detects and squashes any code defect'],
        ['icon' => 'bi-trophy-fill', 'color' => 'gold', 'name' => 'Academic Champion', 'rarity' => 'legendary', 'desc' => 'Consistently excels in competitive quizzes'],
        ['icon' => 'bi-fire', 'color' => 'crimson', 'name' => 'Streak Legend', 'rarity' => 'rare', 'desc' => 'Unstoppable daily quiz devotion'],
        ['icon' => 'bi-star-fill', 'color' => 'gold', 'name' => 'Star Scholar', 'rarity' => 'common', 'desc' => 'Bright learner pursuing excellence'],
        ['icon' => 'bi-mortarboard-fill', 'color' => 'indigo', 'name' => 'Department Valedictorian', 'rarity' => 'legendary', 'desc' => 'Department rank #1 academic distinction'],
        ['icon' => 'bi-lightning-charge-fill', 'color' => 'amber', 'name' => 'Quiz Dynamo', 'rarity' => 'common', 'desc' => 'Lightning fast response and high accuracy'],
        ['icon' => 'bi-robot', 'color' => 'purple', 'name' => 'AI Engineer', 'rarity' => 'epic', 'desc' => 'Pioneering artificial intelligence mastery'],
        ['icon' => 'bi-gem', 'color' => 'diamond', 'name' => 'Diamond Mind', 'rarity' => 'legendary', 'desc' => 'Flawless logic and deep subject mastery'],
    ];
}

if (!function_exists('col_exists')) {
    function col_exists(mysqli $conn, string $table, string $col): bool {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            return false;
        }
        try {
            $r = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '".$conn->real_escape_string($col)."'");
            return $r && $r->num_rows > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}
if (!function_exists('table_exists')) {
    function table_exists(mysqli $conn, string $table): bool {
        try {
            $r = $conn->query("SHOW TABLES LIKE '".$conn->real_escape_string($table)."'");
            return $r && $r->num_rows > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

/**
 * Ensures schema for Cosmetics & Rewards System (Avatars, Frames, Badges)
 */
function ensure_cosmetics_schema(mysqli $conn): void
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}

/**
 * Render user avatar with equipped frame wrapper and styling
 *
 * @param array|string $userOrAvatar User associative array or avatar image URL
 * @param int $size Width and height in pixels (e.g. 34, 48, 75, 88, 100)
 * @param array $options Options array: 'frame', 'name', 'class', 'show_badge', 'badge_data'
 * @return string Safe HTML
 */
function render_avatar(array|string $userOrAvatar, int $size = 40, array $options = []): string
{
    $avatar = 'default.png';
    $name = 'User';
    $frameClass = '';
    $badgeData = null;

    if (is_array($userOrAvatar)) {
        $avatar = $userOrAvatar['avatar'] ?? 'default.png';
        $name = $userOrAvatar['name'] ?? 'User';
        $frameClass = $userOrAvatar['avatar_frame'] ?? ($options['frame'] ?? '');
        if (!empty($options['show_badge']) && !empty($userOrAvatar['active_badge_id'])) {
            $badgeData = [
                'name' => $userOrAvatar['active_badge_name'] ?? 'Badge',
                'icon' => $userOrAvatar['active_badge_icon'] ?? 'bi-award',
                'color' => $userOrAvatar['active_badge_value'] ?? 'gold'
            ];
        }
    } else {
        $avatar = (string)$userOrAvatar;
        $name = $options['name'] ?? 'User';
        $frameClass = $options['frame'] ?? '';
    }

    $avatarUrl = avatar_url($avatar, $name);
    $extraClass = trim(($options['class'] ?? '') . ' ' . $frameClass);
    $imgClass = $options['img_class'] ?? 'rounded-circle';

    $paddingScale = max(2, (int)round($size * 0.06));
    $style = "width: {$size}px; height: {$size}px;";

    $html = '<div class="qc-avatar-frame-wrap ' . htmlspecialchars($extraClass) . '" style="' . $style . '">';
    $html .= '<img src="' . htmlspecialchars($avatarUrl) . '" class="qc-avatar-img ' . htmlspecialchars($imgClass) . '" alt="' . htmlspecialchars($name) . '" onerror="this.src=\'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random\'">';
    
    if ($badgeData) {
        $html .= '<span class="qc-avatar-badge-pip pip-' . htmlspecialchars($badgeData['color']) . '" title="' . htmlspecialchars($badgeData['name']) . '"><i class="bi ' . htmlspecialchars($badgeData['icon']) . '"></i></span>';
    }
    
    $html .= '</div>';

    return $html;
}

/**
 * Render user cosmetic badge chip/emblem
 *
 * @param array|string $badgeData Array with 'name', 'icon', 'color' or User array with active_badge
 * @param array $options Options array: 'size' => 'sm'|'md'|'lg', 'show_icon_only' => bool
 * @return string Safe HTML
 */
function render_user_badge(array|string $badgeData, array $options = []): string
{
    if (empty($badgeData)) return '';

    $name = '';
    $icon = 'bi-award';
    $color = 'gold';

    if (is_array($badgeData)) {
        if (isset($badgeData['active_badge_name'])) {
            $name = $badgeData['active_badge_name'];
            $icon = $badgeData['active_badge_icon'] ?: 'bi-award';
            $color = $badgeData['active_badge_value'] ?: 'gold';
        } else {
            $name = $badgeData['name'] ?? '';
            $icon = $badgeData['icon'] ?? 'bi-award';
            $color = $badgeData['item_value'] ?? ($badgeData['color'] ?? 'gold');
        }
    } else {
        $name = (string)$badgeData;
    }

    if (empty($name)) return '';

    $size = $options['size'] ?? 'sm';
    $iconOnly = !empty($options['show_icon_only']);

    $badgeClass = 'qc-cosmetic-badge badge-' . htmlspecialchars($color) . ' badge-size-' . htmlspecialchars($size);

    if ($iconOnly) {
        return '<span class="' . $badgeClass . ' qc-badge-icon-only" title="' . htmlspecialchars($name) . '"><i class="bi ' . htmlspecialchars($icon) . '"></i></span>';
    }

    return '<span class="' . $badgeClass . '"><i class="bi ' . htmlspecialchars($icon) . ' me-1"></i>' . htmlspecialchars($name) . '</span>';
}

/**
 * Ensure payment_requests, teacher_handovers tables, and allow_student_review on quizzes
 */
function ensure_payment_requests_schema(mysqli $conn): void
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}

/**
 * Get count of pending payment requests
 */
function get_pending_payment_count(mysqli $conn): int
{
    ensure_payment_requests_schema($conn);
    return (int) db_scalar($conn, "SELECT COUNT(*) FROM payment_requests WHERE status = 'pending'");
}

/**
 * Create a new payment request (Status: Pending Admin Confirmation)
 */
function create_payment_request(
    mysqli $conn,
    int $userId,
    string $itemType,
    ?int $itemId,
    string $itemTitle,
    float $amount,
    string $paymentMethod,
    string $txRef,
    ?string $receiptImage = null,
    ?array $metadata = null
): int|false {
    ensure_payment_requests_schema($conn);

    $metaJson = $metadata ? json_encode($metadata) : null;
    $reqId = db_exec(
        $conn,
        'INSERT INTO payment_requests (user_id, item_type, item_id, item_title, amount, payment_method, transaction_ref, receipt_image, metadata, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "pending", NOW())',
        'isisdssss',
        [$userId, $itemType, $itemId, $itemTitle, $amount, $paymentMethod, $txRef, $receiptImage, $metaJson]
    );

    if ($reqId) {
        require_once __DIR__ . '/notifications.php';
        $user = db_one($conn, 'SELECT name, email FROM users WHERE id = ?', 'i', [$userId]);
        $userName = $user['name'] ?? 'Student #' . $userId;

        // Notify Student
        notify_user(
            $conn,
            $userId,
            '⏳ Payment Request Submitted',
            "Your payment of ₹{$amount} for '{$itemTitle}' (Ref: {$txRef}) was submitted for Admin verification. You will receive your items once approved.",
            base_url('shop.php'),
            'info'
        );

        // Notify Super Admins
        $admins = db_all($conn, "SELECT id FROM users WHERE role_id = 1 OR role = 'Super Admin'");
        foreach ($admins as $adm) {
            notify_user(
                $conn,
                (int)$adm['id'],
                '🪙 New Payment Confirmation Request',
                "Student {$userName} paid ₹{$amount} for '{$itemTitle}' (Ref: {$txRef}). Please review and approve.",
                base_url('superadmin/payments.php'),
                'warning'
            );
        }

        audit_log(
            $conn,
            'PAYMENT_SUBMITTED',
            $userId,
            'payment_requests',
            $reqId,
            "Submitted payment of ₹{$amount} for {$itemTitle} (Ref: {$txRef})"
        );
    }

    return $reqId;
}

/**
 * Approve a payment request and fulfill the purchase
 */
function approve_payment_request(mysqli $conn, int $requestId, int $adminId, ?string $notes = null): array
{
    ensure_payment_requests_schema($conn);
    $req = db_one($conn, 'SELECT * FROM payment_requests WHERE id = ?', 'i', [$requestId]);
    if (!$req) {
        return ['ok' => false, 'error' => 'Payment request not found.'];
    }
    if ($req['status'] !== 'pending') {
        return ['ok' => false, 'error' => 'This payment request is already ' . $req['status'] . '.'];
    }

    $userId = (int)$req['user_id'];
    $itemType = $req['item_type'];
    $itemId = !empty($req['item_id']) ? (int)$req['item_id'] : null;
    $amount = (float)$req['amount'];
    $itemTitle = $req['item_title'];
    $meta = !empty($req['metadata']) ? json_decode($req['metadata'], true) : [];

    $conn->begin_transaction();
    try {
        // Fulfill based on item type
        if ($itemType === 'coins') {
            $coinsToAdd = (int)($meta['coins'] ?? 0);
            if ($coinsToAdd <= 0) {
                // Infer from pack or amount
                if ($amount >= 99) $coinsToAdd = 1200;
                elseif ($amount >= 49) $coinsToAdd = 500;
                elseif ($amount >= 19) $coinsToAdd = 100;
                else $coinsToAdd = (int)round($amount * 5);
            }
            award_coins($conn, $userId, $coinsToAdd);
        } elseif ($itemType === 'ai_subscription') {
            require_once __DIR__ . '/ai.php';
            $days = (int)($meta['days'] ?? 1);
            if ($days <= 1) {
                ai_grant_unlimited_today($conn, $userId);
            } else {
                // Grant unlimited for today + record bonus or future pass
                ai_grant_unlimited_today($conn, $userId);
                // Also give bonus questions or record pass duration
                try {
                    db_exec(
                        $conn,
                        'INSERT INTO ai_daily_usage (user_id, usage_date, questions_used, bonus_questions, is_unlimited)
                         VALUES (?, CURDATE(), 0, ?, 1)
                         ON DUPLICATE KEY UPDATE is_unlimited = 1, bonus_questions = bonus_questions + ?',
                        'iii',
                        [$userId, $days * 20, $days * 20]
                    );
                } catch (Throwable $e) {}
            }
        } elseif (in_array($itemType, ['avatar', 'frame', 'badge'])) {
            if ($itemId) {
                // Deposit item into user_inventory if not already owned
                $already = db_scalar($conn, 'SELECT COUNT(*) FROM user_inventory WHERE user_id = ? AND item_id = ?', 'ii', [$userId, $itemId]);
                if (!$already) {
                    db_exec($conn, 'INSERT INTO user_inventory (user_id, item_id, purchased_at) VALUES (?, ?, NOW())', 'ii', [$userId, $itemId]);
                }
            }
        }

        // Update payment request to approved
        db_exec(
            $conn,
            'UPDATE payment_requests SET status = "approved", popup_seen = 0, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
            'sii',
            [$notes, $adminId, $requestId]
        );

        $conn->commit();

        require_once __DIR__ . '/notifications.php';
        notify_user(
            $conn,
            $userId,
            '🎉 Payment Approved & Unlocked!',
            "Your payment of ₹{$amount} for '{$itemTitle}' was verified and approved by the Administrator. Your purchase is now available!",
            base_url('shop.php'),
            'success'
        );

        audit_log(
            $conn,
            'PAYMENT_APPROVED',
            $adminId,
            'payment_requests',
            $requestId,
            "Approved payment #{$requestId} (₹{$amount} for {$itemTitle}) for user #{$userId}"
        );

        return ['ok' => true, 'message' => "Payment #{$requestId} approved successfully! Purchased items credited to the student."];
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => 'Transaction could not be completed. Please contact your administrator.'];
    }
}

/**
 * Reject a payment request
 */
function reject_payment_request(mysqli $conn, int $requestId, int $adminId, string $reason): array
{
    ensure_payment_requests_schema($conn);
    $req = db_one($conn, 'SELECT * FROM payment_requests WHERE id = ?', 'i', [$requestId]);
    if (!$req) {
        return ['ok' => false, 'error' => 'Payment request not found.'];
    }
    if ($req['status'] !== 'pending') {
        return ['ok' => false, 'error' => 'This payment request is already ' . $req['status'] . '.'];
    }

    $userId = (int)$req['user_id'];
    $itemTitle = $req['item_title'];
    $amount = (float)$req['amount'];

    db_exec(
        $conn,
        'UPDATE payment_requests SET status = "rejected", admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
        'sii',
        [$reason, $adminId, $requestId]
    );

    require_once __DIR__ . '/notifications.php';
    notify_user(
        $conn,
        $userId,
        '❌ Payment Request Declined',
        "Your payment request for '{$itemTitle}' (₹{$amount}) could not be verified. Reason: {$reason}",
        base_url('shop.php'),
        'danger'
    );

    audit_log(
        $conn,
        'PAYMENT_REJECTED',
        $adminId,
        'payment_requests',
        $requestId,
        "Rejected payment #{$requestId} for user #{$userId}. Reason: {$reason}"
    );

    return ['ok' => true, 'message' => "Payment #{$requestId} has been marked as rejected."];
}

/**
 * Rollback a teacher handover:
 * Reassigns quizzes, announcements, cosmetics back to the original teacher,
 * reactivates their account, restores their role to teacher, and notifies both parties.
 */
function teacher_rollback_handover(mysqli $conn, int $handoverId, int $adminId, string $rollbackReason = ''): array
{
    ensure_payment_requests_schema($conn);
    $handover = db_one($conn, 'SELECT * FROM teacher_handovers WHERE id = ?', 'i', [$handoverId]);
    if (!$handover) {
        return ['ok' => false, 'error' => 'Handover record #' . $handoverId . ' not found.'];
    }
    if ($handover['status'] === 'rolled_back') {
        return ['ok' => false, 'error' => 'This handover has already been rolled back on ' . $handover['rolled_back_at'] . '.'];
    }

    $teacherId = (int)$handover['teacher_id'];
    $recipientId = (int)$handover['recipient_id'];

    $teacher = db_one($conn, 'SELECT * FROM users WHERE id = ?', 'i', [$teacherId]);
    $recipient = db_one($conn, 'SELECT * FROM users WHERE id = ?', 'i', [$recipientId]);
    if (!$teacher) {
        return ['ok' => false, 'error' => 'Original teacher account #' . $teacherId . ' was not found.'];
    }

    $conn->begin_transaction();
    try {
        $quizzesRestored = 0;
        $announcementsRestored = 0;
        $cosmeticsRestored = 0;

        // 1. Reassign Quizzes back
        if (!empty($handover['quiz_ids'])) {
            $qids = array_filter(array_map('intval', explode(',', $handover['quiz_ids'])));
            if (!empty($qids)) {
                $placeholders = implode(',', array_fill(0, count($qids), '?'));
                $types = 'i' . str_repeat('i', count($qids));
                $params = array_merge([$teacherId], $qids);
                db_exec($conn, "UPDATE quizzes SET created_by = ? WHERE id IN ($placeholders)", $types, $params);
                $quizzesRestored = count($qids);
            }
        } elseif ((int)$handover['quizzes_count'] > 0) {
            db_exec($conn, 'UPDATE quizzes SET created_by = ? WHERE created_by = ? LIMIT ' . (int)$handover['quizzes_count'], 'ii', [$teacherId, $recipientId]);
            $quizzesRestored = (int)$handover['quizzes_count'];
        }

        // 2. Reassign Announcements back
        if (!empty($handover['announcement_ids'])) {
            $aids = array_filter(array_map('intval', explode(',', $handover['announcement_ids'])));
            if (!empty($aids)) {
                $placeholders = implode(',', array_fill(0, count($aids), '?'));
                $types = 'i' . str_repeat('i', count($aids));
                $params = array_merge([$teacherId], $aids);
                db_exec($conn, "UPDATE announcements SET created_by = ? WHERE id IN ($placeholders)", $types, $params);
                $announcementsRestored = count($aids);
            }
        } elseif ((int)$handover['announcements_count'] > 0) {
            db_exec($conn, 'UPDATE announcements SET created_by = ? WHERE created_by = ? LIMIT ' . (int)$handover['announcements_count'], 'ii', [$teacherId, $recipientId]);
            $announcementsRestored = (int)$handover['announcements_count'];
        }

        // 3. Reassign Department Shop Items / Cosmetics back
        if (!empty($handover['cosmetics_ids'])) {
            $cids = array_filter(array_map('intval', explode(',', $handover['cosmetics_ids'])));
            if (!empty($cids)) {
                $placeholders = implode(',', array_fill(0, count($cids), '?'));
                $types = 'i' . str_repeat('i', count($cids));
                $params = array_merge([$teacherId], $cids);
                db_exec($conn, "UPDATE shop_items SET created_by = ? WHERE id IN ($placeholders)", $types, $params);
                $cosmeticsRestored = count($cids);
            }
        } elseif ((int)$handover['cosmetics_count'] > 0) {
            db_exec($conn, 'UPDATE shop_items SET created_by = ? WHERE created_by = ? LIMIT ' . (int)$handover['cosmetics_count'], 'ii', [$teacherId, $recipientId]);
            $cosmeticsRestored = (int)$handover['cosmetics_count'];
        }

        // 4. Reactivate Teacher Account & Reinstate Teaching Rights
        db_exec($conn, "
            UPDATE users LEFT JOIN user_profiles ON user_profiles.user_id = users.id SET account_status = 'approved',
                role = 'teacher',
                role_id = 2,
                device_token = NULL,
                bio = CONCAT(COALESCE(bio, ''), ' [Rights rolled back & account reactivated by Administrator on ', NOW(), ']')
            WHERE users.id = ?
        ", 'i', [$teacherId]);

        // 5. Update teacher_handovers record status
        db_exec($conn, "
            UPDATE teacher_handovers 
            SET status = 'rolled_back',
                rolled_back_at = NOW(),
                rolled_back_by = ?,
                rollback_reason = ?
            WHERE id = ?
        ", 'isi', [$adminId, $rollbackReason, $handoverId]);

        // 6. Record in Audit Log
        $admin = db_one($conn, 'SELECT name FROM users WHERE id = ?', 'i', [$adminId]);
        $adminName = $admin['name'] ?? 'Administrator';
        audit_log(
            $conn,
            'TEACHER_RIGHTS_ROLLBACK',
            $adminId,
            'users',
            $teacherId,
            "Admin {$adminName} rolled back handover #{$handoverId}. Teacher {$teacher['name']} account reactivated; returned {$quizzesRestored} quizzes, {$announcementsRestored} announcements, and {$cosmeticsRestored} cosmetics from " . ($recipient['name'] ?? 'recipient') . ". Reason: {$rollbackReason}"
        );

        // 7. Send Notifications
        require_once __DIR__ . '/notifications.php';
        notify_user(
            $conn,
            $teacherId,
            '🎉 Faculty Rights Restored & Account Reactivated',
            "Administrator has restored your faculty account and teaching rights. All quizzes ({$quizzesRestored}), announcements, and assets have been returned to your dashboard.",
            base_url('teacher/quizzes.php'),
            'success'
        );

        if ($recipient) {
            notify_user(
                $conn,
                $recipientId,
                'ℹ️ Faculty Handover Rolled Back',
                "The teaching rights and course assets previously handed over from {$teacher['name']} have been returned to their reactivated account by Administrator.",
                base_url('teacher/quizzes.php'),
                'info'
            );
        }

        $conn->commit();
        return [
            'ok' => true,
            'teacher' => $teacher,
            'quizzes_restored' => $quizzesRestored,
            'announcements_restored' => $announcementsRestored,
            'cosmetics_restored' => $cosmeticsRestored,
            'message' => "Successfully rolled back rights for {$teacher['name']}! Account reactivated and {$quizzesRestored} quizzes returned."
        ];
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => 'Handover could not be restored. Please contact your administrator.'];
    }
}

/**
 * Direct Reactivation of a teacher account (reinstate account_status = 'approved' and role = 'teacher')
 */
function teacher_reactivate_account(mysqli $conn, int $teacherId, int $adminId, string $notes = ''): array
{
    $teacher = db_one($conn, 'SELECT * FROM users WHERE id = ?', 'i', [$teacherId]);
    if (!$teacher) {
        return ['ok' => false, 'error' => 'Teacher account not found.'];
    }

    db_exec($conn, "
        UPDATE users LEFT JOIN user_profiles ON user_profiles.user_id = users.id SET account_status = 'approved',
            role = 'teacher',
            role_id = 2,
            device_token = NULL,
            bio = CONCAT(COALESCE(bio, ''), ' [Reactivated by Admin on ', NOW(), ']')
        WHERE users.id = ?
    ", 'i', [$teacherId]);

    $admin = db_one($conn, 'SELECT name FROM users WHERE id = ?', 'i', [$adminId]);
    $adminName = $admin['name'] ?? 'Administrator';

    audit_log(
        $conn,
        'TEACHER_ACCOUNT_REACTIVATED',
        $adminId,
        'users',
        $teacherId,
        "Admin {$adminName} directly reactivated teacher {$teacher['name']} (#{$teacherId}). Notes: {$notes}"
    );

    require_once __DIR__ . '/notifications.php';
    notify_user(
        $conn,
        $teacherId,
        '🎉 Faculty Account Reactivated',
        'Your faculty account has been reactivated by the Administrator. You can now sign in and access the faculty portal.',
        base_url('login.php'),
        'success'
    );

    return [
        'ok' => true,
        'teacher' => $teacher,
        'message' => "Teacher {$teacher['name']} has been successfully reactivated and approved."
    ];
}




/** All configured match quizzes must be available to this student (supports general & subject tournaments). */
function qc_tournament_eligible(mysqli $conn, array $user, int $tournamentId): bool
{
    if ((int)($user['role_id'] ?? 0) !== 3) return false;
    $t = db_one($conn, 'SELECT * FROM tournaments WHERE id = ?', 'i', [$tournamentId]);
    if (!$t) return false;
    // If subject/semester-scoped tournament (teacher subject tournament), check student semester/dept if assigned
    if (!empty($t['semester_id']) && !empty($user['semester_id']) && (int)$t['semester_id'] !== (int)$user['semester_id']) {
        return false;
    }
    if (!empty($t['subject_id'])) {
        $subj = db_one($conn, 'SELECT department_id FROM subjects WHERE id = ?', 'i', [(int)$t['subject_id']]);
        if ($subj && !empty($subj['department_id']) && !empty($user['department_id']) && (int)$subj['department_id'] !== (int)$user['department_id']) {
            return false;
        }
    }
    return true;
}

/** Student can play a tournament match when they are a match player and the quiz is active (with scope check only for subject tournaments). */
function qc_can_play_tournament_match(mysqli $conn, array $user, array $match, array $quiz, ?array $tournament = null): bool
{
    if ((int)($user['role_id'] ?? 0) !== 3) return false;
    $uid = (int)($user['id'] ?? 0);
    if ($uid !== (int)($match['player1_id'] ?? 0) && $uid !== (int)($match['player2_id'] ?? 0)) {
        return false;
    }
    if (($quiz['status'] ?? '') !== 'active') return false;
    if ($tournament === null && !empty($match['tournament_id'])) {
        $tournament = db_one($conn, 'SELECT * FROM tournaments WHERE id = ?', 'i', [(int)$match['tournament_id']]);
    }
    if ($tournament && (!empty($tournament['subject_id']) || !empty($tournament['semester_id']))) {
        return qc_tournament_eligible($conn, $user, (int)$tournament['id']);
    }
    return true;
}

/** Returns active quizzes with rich category/subject/semester/question-count metadata for tournament selectors. */
function qc_get_tournament_quiz_options(mysqli $conn, ?int $teacherId = null): array
{
    $sql = "
        SELECT q.id, q.title, q.status, q.category_id, q.subject_id, q.semester_id,
               q.difficulty, q.timer_minutes, q.total_marks, q.created_by,
               c.name AS category_name,
               sb.name AS subject_name,
               sem.name AS semester_name,
               (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.id) AS q_count
        FROM quizzes q
        LEFT JOIN categories c ON c.id = q.category_id
        LEFT JOIN subjects sb ON sb.id = q.subject_id
        LEFT JOIN semesters sem ON sem.id = q.semester_id
        WHERE q.status = 'active'
    ";
    $types = '';
    $params = [];
    if ($teacherId !== null && $teacherId > 0) {
        $sql .= ' AND q.created_by = ?';
        $types = 'i';
        $params[] = $teacherId;
    }
    $sql .= ' ORDER BY (q_count > 0) DESC, q.title ASC';
    return db_all($conn, $sql, $types, $params);
}

/** Validates that a specific quiz exists, is active, and has at least 1 question. */
function qc_validate_tournament_quiz(mysqli $conn, int $quizId, ?int $teacherId = null): array
{
    if ($quizId <= 0) return ['ok' => false, 'error' => 'Please select a valid quiz.'];
    $q = db_one(
        $conn,
        'SELECT q.id, q.title, q.status, q.category_id, q.subject_id, q.semester_id, q.created_by,
                (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.id) AS q_count
         FROM quizzes q WHERE q.id = ? LIMIT 1',
        'i',
        [$quizId]
    );
    if (!$q) return ['ok' => false, 'error' => 'Selected quiz was not found.'];
    if ($q['status'] !== 'active') return ['ok' => false, 'error' => 'Selected quiz "' . $q['title'] . '" is not active.'];
    if ((int)$q['q_count'] < 1) return ['ok' => false, 'error' => 'Selected quiz "' . $q['title'] . '" has 0 questions. Add questions first or pick another quiz.'];
    if ($teacherId !== null && $teacherId > 0 && (int)$q['created_by'] !== $teacherId) {
        return ['ok' => false, 'error' => 'You can only select your own active quizzes.'];
    }
    return ['ok' => true, 'quiz' => $q];
}

/**
 * Picks the configured quiz or strictly matching active quiz (with >=1 question) for a tournament.
 * Never silently replaces a scoped category/subject tournament with an unrelated random quiz.
 */
function qc_pick_tournament_quiz_id(mysqli $conn, array $tournament): int
{
    $defId = (int)($tournament['default_quiz_id'] ?? 0);
    if ($defId > 0) {
        $ok = db_one($conn, 'SELECT q.id FROM quizzes q WHERE q.id = ? AND q.status = "active" AND EXISTS (SELECT 1 FROM questions qs WHERE qs.quiz_id = q.id) LIMIT 1', 'i', [$defId]);
        if ($ok) return (int)$ok['id'];
    }
    $subjId = (int)($tournament['subject_id'] ?? 0);
    $catId  = (int)($tournament['category_id'] ?? 0);

    // 1. Both subject + category match
    if ($subjId > 0 && $catId > 0) {
        $q = db_one($conn, 'SELECT q.id FROM quizzes q WHERE q.subject_id = ? AND q.category_id = ? AND q.status = "active" AND EXISTS (SELECT 1 FROM questions qs WHERE qs.quiz_id = q.id) ORDER BY q.id DESC LIMIT 1', 'ii', [$subjId, $catId]);
        if ($q) return (int)$q['id'];
    }
    // 2. Strict subject match
    if ($subjId > 0) {
        $q = db_one($conn, 'SELECT q.id FROM quizzes q WHERE q.subject_id = ? AND q.status = "active" AND EXISTS (SELECT 1 FROM questions qs WHERE qs.quiz_id = q.id) ORDER BY q.id DESC LIMIT 1', 'i', [$subjId]);
        if ($q) return (int)$q['id'];
    }
    // 3. Strict category match
    if ($catId > 0) {
        $q = db_one($conn, 'SELECT q.id FROM quizzes q WHERE q.category_id = ? AND q.status = "active" AND EXISTS (SELECT 1 FROM questions qs WHERE qs.quiz_id = q.id) ORDER BY q.id DESC LIMIT 1', 'i', [$catId]);
        if ($q) return (int)$q['id'];
    }
    // 4. Only allow "any active quiz" when tournament is explicitly un-scoped (General / Any)
    if ($subjId === 0 && $catId === 0) {
        $any = db_one($conn, 'SELECT q.id FROM quizzes q WHERE q.status = "active" AND EXISTS (SELECT 1 FROM questions qs WHERE qs.quiz_id = q.id) ORDER BY q.id DESC LIMIT 1');
        return $any ? (int)$any['id'] : 0;
    }
    return 0;
}

/** Generates Round 1 knockout matches for a tournament (handles odd count with automatic Bye). */
function qc_launch_tournament_round1(mysqli $conn, int $tid, int $quizId = 0): array
{
    $t = db_one($conn, 'SELECT * FROM tournaments WHERE id = ?', 'i', [$tid]);
    if (!$t) return ['ok' => false, 'error' => 'Tournament not found.'];
    if ($t['status'] !== 'registration_open') return ['ok' => false, 'error' => 'Tournament must be in registration_open status.'];

    $existing = (int)db_scalar($conn, 'SELECT COUNT(*) FROM tournament_matches WHERE tournament_id = ?', 'i', [$tid]);
    if ($existing > 0) return ['ok' => false, 'error' => 'Matches already exist for this tournament.'];

    $parts = db_all($conn, 'SELECT user_id FROM tournament_participants WHERE tournament_id = ? ORDER BY id ASC', 'i', [$tid]);
    $ids = array_map('intval', array_column($parts, 'user_id'));
    if (count($ids) < 2) return ['ok' => false, 'error' => 'Need at least 2 participants to start a tournament.'];

    // Strictly honor an explicitly chosen quiz; never silently swap it
    if ($quizId > 0) {
        $v = qc_validate_tournament_quiz($conn, $quizId);
        if (!$v['ok']) return $v;
    } else {
        $quizId = qc_pick_tournament_quiz_id($conn, $t);
        if ($quizId <= 0) {
            return ['ok' => false, 'error' => 'No active quiz with questions matches this tournament\'s selected category/subject. Please pick a specific quiz before starting Round 1.'];
        }
    }

    shuffle($ids);
    $createdMatches = 0;
    $conn->begin_transaction();
    try {
        for ($i = 0; $i < count($ids); $i += 2) {
            $p1 = $ids[$i];
            $p2 = $ids[$i + 1] ?? null;
            if ($p2 === null) {
                // Automatic Bye advance for odd player count
                db_exec(
                    $conn,
                    'INSERT INTO tournament_matches (tournament_id, round_number, player1_id, player2_id, match_quiz_id, winner_id, p1_score, created_at) VALUES (?, 1, ?, NULL, ?, ?, 0, NOW())',
                    'iiii',
                    [$tid, $p1, $quizId, $p1]
                );
                notify_user($conn, $p1, 'Tournament Bye Advance!', 'You received an automatic Round 1 Bye in "' . $t['title'] . '" and advance to Round 2!', base_url('tournaments.php?id=' . $tid), 'tournament');
            } else {
                db_exec(
                    $conn,
                    'INSERT INTO tournament_matches (tournament_id, round_number, player1_id, player2_id, match_quiz_id, created_at) VALUES (?, 1, ?, ?, ?, NOW())',
                    'iiii',
                    [$tid, $p1, $p2, $quizId]
                );
                foreach ([$p1, $p2] as $uid) {
                    notify_user($conn, $uid, 'Tournament match ready!', 'Your Round 1 match is ready in "' . $t['title'] . '". Play now!', base_url('tournaments.php?id=' . $tid), 'tournament');
                }
            }
            $createdMatches++;
        }
        db_exec($conn, 'UPDATE tournaments SET status = "in_progress", current_round = 1, default_quiz_id = ? WHERE id = ?', 'ii', [$quizId, $tid]);
        $conn->commit();
        return ['ok' => true, 'matches' => $createdMatches, 'quiz_id' => $quizId];
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => 'Could not start tournament matches: ' . $e->getMessage()];
    }
}
