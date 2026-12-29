<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/google_auth.php';
require_once __DIR__ . '/includes/mailer.php';

if (!google_oauth_available()) {
    set_flash('warning', 'Google login is not configured yet.');
    redirect(base_url('login.php'));
}

$state = (string) ($_GET['state'] ?? '');
$expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_nonce']);
if ($expectedState === '' || !hash_equals($expectedState, $state) || empty($_GET['code'])) {
    set_flash('danger', 'Google login could not be verified. Please try again.');
    redirect(base_url('login.php'));
}

$token = google_post('https://oauth2.googleapis.com/token', [
    'code' => (string) $_GET['code'], 'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET, 'redirect_uri' => GOOGLE_OAUTH_REDIRECT_URI,
    'grant_type' => 'authorization_code',
]);
$profile = !empty($token['access_token']) ? google_get_userinfo((string) $token['access_token']) : [];
$email = strtolower(trim((string) ($profile['email'] ?? '')));
$subject = trim((string) ($profile['sub'] ?? ''));
if ($subject === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($profile['email_verified'])) {
    set_flash('danger', 'Google did not provide a verified email address.');
    redirect(base_url('login.php'));
}

ensure_google_auth_schema($conn);
$user = db_one($conn, 'SELECT * FROM users WHERE google_subject = ? OR email = ?', 'ss', [$subject, $email]);
if (!$user) {
    $name = trim((string) ($profile['name'] ?? 'Google user'));
    $pending = db_one($conn, 'SELECT * FROM pending_registrations WHERE email = ?', 's', [$email]);
    if ($pending && $pending['status'] === 'pending' && !empty($pending['college_id']) && !empty($pending['department_id']) && !empty($pending['requested_class'])) {
        set_flash('info', 'Your student registration is waiting for its assigned class teacher’s approval.');
        redirect(base_url('login.php'));
    }
    if ($pending && $pending['status'] === 'rejected') {
        set_flash('warning', 'Your Google account registration was not approved. Please contact an administrator.');
        redirect(base_url('login.php'));
    }
    // OAuth proves identity, not college membership. Collect the same class/department
    // information as ordinary enrollment before creating an approval request.
    $_SESSION['google_registration'] = [
        'email' => $email, 'subject' => $subject, 'name' => $name,
        'verified_at' => time(), 'pending_id' => $pending ? (int)$pending['id'] : null,
    ];
    set_flash('info', 'Google verified. Complete your student details and select your class to send the request to its assigned teacher.');
    redirect(base_url('register.php'));
} elseif (empty($user['google_subject'])) {
    db_exec($conn, 'UPDATE users SET google_subject = ? WHERE id = ?', 'si', [$subject, (int) $user['id']]);
    $user['google_subject'] = $subject;
}

if (!in_array($user['account_status'] ?? '', ['approved','active'], true)) {
    set_flash('warning', 'Your account is not approved for login.'); redirect(base_url('login.php'));
}
// For students, check for an existing device lock, but only enforce it for mobile devices.
if ((int)($user['role_id'] ?? 0) === 3) {
    $existingToken = trim((string)($user['device_token'] ?? ''));
    if ($existingToken !== '') {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $isMobile = (stripos($userAgent, 'mobile') !== false || stripos($userAgent, 'android') !== false);

        if (true) {
            set_flash('danger', 'This account is already signed in on another device. Ask an administrator to reset your device lock.');
            redirect(base_url('login.php'));
        }
    }
}

[$sent, $message, $code] = issue_login_otp($conn, $user);
$_SESSION['otp_pending'] = ['user_id' => (int) $user['id'], 'email' => $user['email'], 'name' => $user['name'], 'sent_at' => time()];
set_flash($sent ? 'success' : 'warning', $sent ? 'Google verified. We emailed your 6-digit login code.' : 'Google verified, but email delivery failed. Please check the mail configuration and try again.');
redirect(base_url('verify_otp.php'));
