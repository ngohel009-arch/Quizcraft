<?php
/**
 * QuizCraft - Student Dashboard (Unified with student/index.php)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/portal.php';
require_login();

// Redirect staff to appropriate role portal
if (is_admin() || has_role('Teacher') || has_role('Super Admin')) {
    redirect(role_home_url());
}

include __DIR__ . '/student/index.php';
