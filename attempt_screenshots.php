<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/quiz_access.php';
require_login();
$attemptId = (int)($_GET['attempt_id'] ?? 0);
$attempt = db_one($conn, 'SELECT a.*, q.title, q.created_by, q.college_id, q.department_id, q.class, u.name AS student_name FROM quiz_attempts a JOIN quizzes q ON q.id=a.quiz_id JOIN users u ON u.id=a.user_id WHERE a.id=?', 'i', [$attemptId]);
$user = current_user();
$allowed = $attempt && (int)$attempt['user_id'] === (int)$user['id'];
if ($attempt && !$allowed && is_admin()) $allowed = true;
if ($attempt && !$allowed && has_role('Teacher')) $allowed = qc_teacher_can_view_quiz($conn, (int)$user['id'], (int)$attempt['quiz_id']);
if (!$attempt || !$allowed) { http_response_code(404); exit('Attempt not found.'); }
$images = db_all($conn, 'SELECT id,capture_stage,captured_at,file_size FROM quiz_attempt_screenshots WHERE attempt_id=? ORDER BY captured_at ASC', 'i', [$attemptId]);
$page_title = 'Quiz Screenshots';
include __DIR__ . '/includes/header.php';
?>
<div class="container py-4"><div class="d-flex justify-content-between align-items-center mb-3"><div><h3 class="mb-1">Screen Capture Evidence</h3><div class="text-muted small"><?= e($attempt['student_name']) ?> · <?= e($attempt['title']) ?> · Attempt #<?= $attemptId ?></div></div><?php if (!empty($attempt['result_id'])): ?><a class="btn btn-outline-secondary" href="<?= e(base_url('result.php?id=' . (int)$attempt['result_id'])) ?>">Back to result</a><?php else: ?><a class="btn btn-outline-secondary" href="<?= e(base_url('quizzes.php')) ?>">Back to quizzes</a><?php endif; ?></div>
<div class="row g-3"><?php if (!$images): ?><div class="col-12"><div class="alert alert-info">No screenshots were captured. Screen capture is optional and requires the student's explicit browser permission.</div></div><?php endif; ?><?php foreach ($images as $image): ?><div class="col-md-6 col-lg-4"><div class="qc-card p-3"><a href="<?= e(base_url('screenshot.php?id=' . (int)$image['id'])) ?>" target="_blank" rel="noopener"><img class="img-fluid rounded border" src="<?= e(base_url('screenshot.php?id=' . (int)$image['id'])) ?>" alt="Quiz screenshot"></a><div class="d-flex justify-content-between mt-2"><strong><?= e(ucfirst($image['capture_stage'])) ?></strong><small class="text-muted"><?= e($image['captured_at']) ?></small></div></div></div><?php endforeach; ?></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
