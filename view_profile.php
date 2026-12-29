<?php
/**
 * QuizCraft - Public Profile Route Handler
 * Routes /view_profile.php?id=123 directly to /profile.php?id=123
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0);
if ($id > 0) {
    redirect(base_url('profile.php?id=' . $id));
} else {
    redirect(base_url('leaderboard.php'));
}
