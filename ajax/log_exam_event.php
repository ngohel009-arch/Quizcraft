<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam_security.php';
require_role('Student');
header('Content-Type: application/json; charset=utf-8');

function qc_exam_event_reply(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    qc_exam_event_reply(405, ['success'=>false, 'message'=>'POST required.']);
}
$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) qc_exam_event_reply(400, ['success'=>false, 'message'=>'Invalid JSON payload.']);
$token = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
    qc_exam_event_reply(419, ['success'=>false, 'message'=>'Invalid CSRF token.']);
}
$eventType = (string)($data['event_type'] ?? '');
$allowedEvents = ['tab_hidden','window_blur','print_screen_key','webcam_denied','webcam_stopped','webcam_motion','screen_share_denied','screen_share_stopped'];
if (!in_array($eventType, $allowedEvents, true)) qc_exam_event_reply(422, ['success'=>false, 'message'=>'Unsupported event type.']);
$attemptId = (string)($data['attempt_id'] ?? '');
if (!preg_match('/^[1-9][0-9]{0,19}$/', $attemptId)) qc_exam_event_reply(422, ['success'=>false, 'message'=>'Invalid attempt reference.']);
$user = current_user();
$attempt = db_one($conn,
    'SELECT id,quiz_id,user_id,status,deadline,security_settings,snapshot_json FROM quiz_attempts WHERE id=? AND user_id=? AND status="in_progress" AND deadline>NOW() LIMIT 1',
    'si', [$attemptId, (int)$user['id']]
);
if (!$attempt) qc_exam_event_reply(404, ['success'=>false, 'message'=>'Active examination attempt not found.']);
$settings = json_decode((string)$attempt['security_settings'], true);
if (!is_array($settings) || !$settings) {
    $snapshot = json_decode((string)$attempt['snapshot_json'], true) ?: [];
    $settings = $snapshot['security'] ?? ($snapshot['quiz'] ?? []);
}
$settings = qc_exam_security_settings(is_array($settings) ? $settings : []);
if (in_array($eventType, ['tab_hidden','window_blur'], true) && empty($settings['tab_monitor_enabled'])) {
    qc_exam_event_reply(403, ['success'=>false, 'message'=>'Tab monitoring is disabled for this attempt.']);
}
if ($eventType === 'print_screen_key' && empty($settings['enable_watermark'])) {
    qc_exam_event_reply(403, ['success'=>false, 'message'=>'Screenshot deterrence is disabled for this attempt.']);
}
if (in_array($eventType, ['webcam_denied','webcam_stopped','webcam_motion'], true) && empty($settings['enable_webcam'])) {
    qc_exam_event_reply(403, ['success'=>false, 'message'=>'Webcam proctoring is disabled for this attempt.']);
}
if (in_array($eventType, ['screen_share_denied','screen_share_stopped'], true) && empty($settings['require_screen_share'])) {
    qc_exam_event_reply(403, ['success'=>false, 'message'=>'Required screen sharing is disabled for this attempt.']);
}
$metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
$signal = (string)($metadata['signal'] ?? '');
$allowedSignals = ['page_visibility','window_blur','browser_keydown','webcam_monitor','screen_share_monitor'];
if (!in_array($signal, $allowedSignals, true)) $signal = 'unspecified';
$detailsByType = [
    'tab_hidden' => 'The browser reported that the examination page became hidden.',
    'window_blur' => 'The browser reported that the examination window lost focus while still visible.',
    'print_screen_key' => 'The browser reported a Print Screen key event. This does not prove that a screenshot was captured.',
    'webcam_denied' => 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.',
    'webcam_stopped' => 'The webcam stream ended or was disconnected during a webcam-proctored attempt.',
    'webcam_motion' => 'Significant camera motion detected during a webcam-proctored attempt; an automatic photo snapshot was captured.',
    'screen_share_denied' => 'Student denied or cancelled required screen-sharing permission before starting the quiz.',
    'screen_share_stopped' => 'Student stopped screen sharing during a screen-proctored quiz attempt.',
];
$threshold = max(1, min(50, (int)($settings['tab_monitor_threshold'] ?? 3)));
$tabCountBefore = (int)db_scalar($conn, 'SELECT COUNT(*) FROM quiz_exam_security_events WHERE attempt_id=? AND event_type IN ("tab_hidden","window_blur")', 's', [$attemptId]);
$severity = (in_array($eventType, ['webcam_denied','webcam_stopped','webcam_motion','screen_share_denied','screen_share_stopped'], true) || (($tabCountBefore + 1) >= $threshold && in_array($eventType, ['tab_hidden','window_blur'], true))) ? 'warning' : 'info';
$metadataJson = json_encode(['signal'=>$signal], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
// Server-side deduplication for repeated browser notifications within a short interval.
$bucket = (int)floor(time() / 3);
$dedupe = hash('sha256', $attemptId . '|' . $eventType . '|' . $bucket);
db_exec($conn,
    'INSERT IGNORE INTO quiz_exam_security_events (attempt_id,quiz_id,user_id,event_type,severity,details,metadata_json,dedupe_key) VALUES (?,?,?,?,?,?,?,?)',
    'siisssss', [$attemptId, (int)$attempt['quiz_id'], (int)$user['id'], $eventType, $severity, $detailsByType[$eventType], $metadataJson, $dedupe]
);
$count = (int)db_scalar($conn, 'SELECT COUNT(*) FROM quiz_exam_security_events WHERE attempt_id=? AND event_type IN ("tab_hidden","window_blur")', 's', [$attemptId]);
qc_exam_event_reply(200, [
    'success'=>true,
    'event_count'=>$count,
    'threshold'=>$threshold,
    'review_required'=>$count >= $threshold,
]);
