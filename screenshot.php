<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/quiz_access.php';
require_login();
$screenshotId = (int)($_GET['id'] ?? 0);
$row = db_one($conn, 'SELECT s.*, q.created_by, q.college_id, q.department_id, q.class, a.result_id AS linked_result_id FROM quiz_attempt_screenshots s JOIN quizzes q ON q.id=s.quiz_id JOIN quiz_attempts a ON a.id=s.attempt_id WHERE s.id=? LIMIT 1', 'i', [$screenshotId]);
$user = current_user();
$allowed = $row && (int)$row['user_id'] === (int)$user['id'];
if ($row && !$allowed && is_admin()) $allowed = true;
if ($row && !$allowed && has_role('Teacher')) $allowed = qc_teacher_can_view_quiz($conn, (int)$user['id'], (int)$row['quiz_id']);
if (!$row || !$allowed) { http_response_code(404); exit('Screenshot not found.'); }
$baseRoot = qc_private_storage_root();
$base = realpath($baseRoot . '/quiz-screenshots');
$full = $base ? realpath($base . '/' . basename((string)$row['file_path'])) : false;
if (!$base || !$full || !str_starts_with($full, $base . DIRECTORY_SEPARATOR) || !is_file($full)) { http_response_code(404); exit('Screenshot file not found.'); }
header('Content-Type: image/png');
header('Content-Length: ' . filesize($full));
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($full);
