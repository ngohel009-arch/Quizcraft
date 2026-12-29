<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/quiz_access.php';
require_once __DIR__ . '/includes/quiz_reports.php';
require_login();
require_permission('view_results');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
csrf_verify();
$resultId = (int)($_POST['result_id'] ?? 0);
$data = qc_get_result_report_data($conn, $resultId);
$user = current_user();
$allowed = $data && is_admin();
if ($data && !$allowed && has_role('Teacher')) $allowed = qc_teacher_can_view_quiz($conn, (int)$user['id'], (int)$data['quiz_id']);
if (!$data || !$allowed) { http_response_code(403); exit('You cannot resend this report.'); }
$sendTeacher = (int)($_POST['send_teacher'] ?? 0) === 1;
$reply = qc_send_quiz_result_report($conn, $resultId, $sendTeacher);
set_flash($reply['success'] ? 'success' : 'warning', $reply['message'] ?? 'Report could not be sent.');
$back = has_role('Teacher') ? 'teacher/results.php' : 'superadmin/results.php';
redirect(base_url($back));
