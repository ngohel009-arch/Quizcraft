<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/google_auth.php';

if (is_logged_in()) redirect(base_url(is_admin() ? 'superadmin/index.php' : 'dashboard.php'));
if (!google_oauth_available()) {
    set_flash('warning', 'Google login is not configured yet. Add your Google OAuth client ID and secret first.');
    redirect(base_url('login.php'));
}

$_SESSION['google_oauth_state'] = bin2hex(random_bytes(32));
$_SESSION['google_oauth_nonce'] = bin2hex(random_bytes(32));
redirect(google_oauth_url($_SESSION['google_oauth_state'], $_SESSION['google_oauth_nonce']));

