<?php
/**
 * QuizCraft - AJAX endpoint: log a security event during a quiz attempt.
 * This is designed to be called with navigator.sendBeacon(), so it should be fast
 * and not return any content.
 *
 * POST: csrf_token, quiz_id, event_type, [event_data]
 */
require_once __DIR__ . '/includes/auth.php';

// No output, just a 204 No Content response.
http_response_code(204);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_logged_in()) {
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
    exit;
}

$user = current_user();
$quizId = (int) ($_POST['quiz_id'] ?? 0);
$eventType = clean_input($_POST['event_type'] ?? 'unknown');
$eventData = clean_input($_POST['event_data'] ?? null);

// We need the result_id if the attempt is already in progress.
// This is a bit tricky because the result is created on submission.
// For now, we log with what we have. A result_id can be backfilled later if needed.

// Log security event directly into the unified audit_logs table
$details = 'Security alert: ' . $eventType . ($eventData ? ' - ' . $eventData : '');
db_exec(
    $conn,
    'INSERT INTO audit_logs (user_id, college_id, action, entity_type, entity_id, details, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
    'iisssss',
    [
        $user['id'],
        $user['college_id'] ?? null,
        'SECURITY_' . strtoupper($eventType),
        'quiz',
        $quizId,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? '::1'
    ]
);

// The request terminates here.

?>