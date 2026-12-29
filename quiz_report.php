<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/quiz_access.php';
require_once __DIR__ . '/includes/quiz_reports.php';
require_login();
$resultId = (int)($_GET['id'] ?? 0);
$data = qc_get_result_report_data($conn, $resultId);
$user = current_user();
$allowed = $data && (int)$data['user_id'] === (int)$user['id'];
if ($data && !$allowed && is_admin()) $allowed = true;
if ($data && !$allowed && has_role('Teacher')) $allowed = qc_teacher_can_view_quiz($conn, (int)$user['id'], (int)$data['quiz_id']);
if (!$data || !$allowed) { http_response_code(404); exit('Report not found.'); }
$viewerIsStaff = is_admin() || (has_role('Teacher') && $allowed);
$revealAnswers = $viewerIsStaff || (int)($data['allow_student_review'] ?? 0) === 1 || (int)($data['answers_approved'] ?? 0) === 1;
header('Content-Type: text/html; charset=UTF-8');
header('Content-Disposition: inline; filename="quiz-result-' . $resultId . '.html"');
header('Cache-Control: private, no-store');
echo qc_render_result_report_html($data, $revealAnswers);
