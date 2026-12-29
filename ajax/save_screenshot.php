<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/quiz_access.php';
require_role('Student');
header('Content-Type: application/json; charset=utf-8');

function qc_screenshot_reply(int $code, array $payload): void {
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') qc_screenshot_reply(405, ['success'=>false,'message'=>'POST required.']);
$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || !hash_equals(csrf_token(), $token)) qc_screenshot_reply(419, ['success'=>false,'message'=>'Invalid CSRF token.']);
$attemptId = (int)($_POST['attempt_id'] ?? 0);
$stage = (string)($_POST['stage'] ?? '');
if ($attemptId < 1 || !in_array($stage, ['start','attempt','submit'], true)) qc_screenshot_reply(422, ['success'=>false,'message'=>'Invalid capture details.']);
if (empty($_FILES['screenshot']) || !is_uploaded_file($_FILES['screenshot']['tmp_name'])) qc_screenshot_reply(422, ['success'=>false,'message'=>'Screenshot file is missing.']);
$file = $_FILES['screenshot'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int)$file['size'] < 100 || (int)$file['size'] > 2 * 1024 * 1024) qc_screenshot_reply(413, ['success'=>false,'message'=>'Screenshot must be between 100 bytes and 2 MB.']);
$bytes = file_get_contents($file['tmp_name']);
if ($bytes === false) qc_screenshot_reply(400, ['success'=>false,'message'=>'Unable to read screenshot.']);
$image = @getimagesizefromstring($bytes);
if (!$image || ($image['mime'] ?? '') !== 'image/png') qc_screenshot_reply(415, ['success'=>false,'message'=>'Only PNG screenshots are accepted.']);
$userId = (int)current_user()['id'];
$attempt = db_one($conn, 'SELECT id, user_id, quiz_id, result_id, status, deadline FROM quiz_attempts WHERE id=? AND user_id=? LIMIT 1', 'ii', [$attemptId, $userId]);
if (!$attempt || $attempt['status'] !== 'in_progress') qc_screenshot_reply(404, ['success'=>false,'message'=>'Active quiz attempt not found.']);
$existingCount = (int)db_scalar($conn, 'SELECT COUNT(*) FROM quiz_attempt_screenshots WHERE attempt_id=?', 'i', [$attemptId]);
if ($existingCount >= 100) qc_screenshot_reply(429, ['success'=>false,'message'=>'Screenshot limit reached for this attempt.']);
if ($stage === 'start' && $existingCount > 0) {
    $alreadyStarted = (int)db_scalar($conn, 'SELECT COUNT(*) FROM quiz_attempt_screenshots WHERE attempt_id=? AND capture_stage="start"', 'i', [$attemptId]);
    if ($alreadyStarted > 0) qc_screenshot_reply(409, ['success'=>false,'message'=>'Start screenshot already recorded.']);
}
try {
    $privateDir = qc_private_storage_root() . '/quiz-screenshots';
    if (!is_dir($privateDir) && !mkdir($privateDir, 0700, true) && !is_dir($privateDir)) throw new RuntimeException('Screenshot directory unavailable.');
} catch (Throwable $storageError) {
    qc_screenshot_reply(500, ['success'=>false,'message'=>'Private screenshot storage is unavailable.']);
}
$name = bin2hex(random_bytes(20)) . '.png';
$path = $privateDir . '/' . $name;
if (file_put_contents($path, $bytes, LOCK_EX) === false) qc_screenshot_reply(500, ['success'=>false,'message'=>'Could not save screenshot.']);
try {
    db_exec($conn, 'INSERT INTO quiz_attempt_screenshots (attempt_id,result_id,quiz_id,user_id,capture_stage,file_path,mime_type,file_size,sha256,consented_at,captured_at) VALUES (?,?,?,?,?,?,?,?,?,NOW(),NOW())',
        'iiiisssis', [$attemptId, $attempt['result_id'] ? (int)$attempt['result_id'] : null, (int)$attempt['quiz_id'], $userId, $stage, 'quiz-screenshots/' . $name, 'image/png', strlen($bytes), hash('sha256', $bytes)]);
} catch (Throwable $e) {
    @unlink($path);
    error_log('Screenshot metadata insert failed: ' . $e->getMessage());
    qc_screenshot_reply(500, ['success'=>false,'message'=>'Could not register screenshot. Run the quiz reporting SQL upgrade.']);
}
qc_screenshot_reply(200, ['success'=>true,'message'=>'Screenshot saved.']);
