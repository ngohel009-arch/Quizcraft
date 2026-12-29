<?php
/**
 * QuizCraft - Teacher: Quiz Results & Scheduled Quiz Analytics
 * Shows results and participation metrics for students.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/quiz_access.php';
require_role('Teacher');
require_permission('view_results');

$currentUser = current_user();
$departmentId = (int) ($currentUser['department_id'] ?? 0);

$quizFilter   = (int) ($_GET['quiz'] ?? 0);
$statusFilter = $_GET['status'] ?? '';

// Handle Teacher Approval Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    csrf_verify();
    $action = $_POST['action'];
    require_once __DIR__ . '/../includes/notifications.php';
    
    if ($action === 'approve_result' || $action === 'revoke_result') {
        $resId = (int)($_POST['result_id'] ?? 0);
        $target = db_one($conn, 'SELECT r.*, q.title, r.quiz_id, u.name AS student_name FROM results r JOIN quizzes q ON q.id = r.quiz_id JOIN users u ON u.id = r.user_id WHERE r.id = ?', 'i', [$resId]);
        if ($target && qc_teacher_can_view_quiz($conn, (int)$currentUser['id'], (int)$target['quiz_id'])) {
            if ($action === 'approve_result') {
                db_exec($conn, 'UPDATE results SET answers_approved = 1, approved_by = ?, approved_at = NOW() WHERE id = ?', 'ii', [(int)$currentUser['id'], $resId]);
                notify_user(
                    $conn,
                    (int)$target['user_id'],
                    '📋 Quiz Answers Released!',
                    'Your teacher has released the solutions for "' . ($target['title'] ?? 'Quiz') . '". You can now review your answers and explanations.',
                    base_url('result.php?id=' . $resId),
                    'success'
                );
                set_flash('success', 'Question-wise answers approved and released for ' . e($target['student_name']) . '.');
            } else {
                db_exec($conn, 'UPDATE results SET answers_approved = 0, approved_by = NULL, approved_at = NULL WHERE id = ?', 'i', [$resId]);
                set_flash('info', 'Question-wise answers withheld for ' . e($target['student_name']) . '.');
            }
        }
    } elseif ($action === 'approve_all_for_quiz') {
        $targetQuizId = (int)($_POST['quiz_id'] ?? 0);
        $pendingResults = qc_teacher_can_view_quiz($conn, (int)$currentUser['id'], $targetQuizId)
            ? db_all($conn, 'SELECT r.id, r.user_id, q.title FROM results r JOIN quizzes q ON q.id = r.quiz_id WHERE r.quiz_id = ? AND (r.answers_approved = 0 OR r.answers_approved IS NULL)', 'i', [$targetQuizId])
            : [];
        if ($pendingResults) {
            db_exec($conn, 'UPDATE results SET answers_approved = 1, approved_by = ?, approved_at = NOW() WHERE quiz_id = ? AND (answers_approved = 0 OR answers_approved IS NULL)', 'ii', [(int)$currentUser['id'], $targetQuizId]);
            foreach ($pendingResults as $pr) {
                notify_user(
                    $conn,
                    (int)$pr['user_id'],
                    '📋 Quiz Answers Released!',
                    'Your teacher has released the solutions for "' . ($pr['title'] ?? 'Quiz') . '". You can now review your answers and explanations.',
                    base_url('result.php?id=' . (int)$pr['id']),
                    'success'
                );
            }
            set_flash('success', 'Approved and released solutions for ' . count($pendingResults) . ' student submissions.');
        } else {
            set_flash('info', 'All submissions for this quiz are already approved.');
        }
    }
    redirect(base_url('teacher/results.php' . ($quizFilter > 0 ? '?quiz=' . $quizFilter : '')));
}

$sql = '
    SELECT r.*, u.name AS student, COALESCE(p.avatar, "default.png") AS avatar, u.email, u.class AS student_class, q.title, q.is_scheduled, q.target_semester, q.schedule_start, q.schedule_end,
           (SELECT COUNT(*) FROM quiz_attempt_screenshots ss JOIN quiz_attempts qa ON qa.id=ss.attempt_id WHERE qa.result_id=r.id) AS screenshot_count,
           (SELECT qa.id FROM quiz_attempts qa WHERE qa.result_id=r.id LIMIT 1) AS attempt_id
    FROM results r
    JOIN users u ON u.id = r.user_id
    LEFT JOIN user_profiles p ON p.user_id = u.id
    JOIN quizzes q ON q.id = r.quiz_id
    WHERE 1=1';
$types = 'ii';
$params = [(int)$currentUser['id'], (int)$currentUser['id']];

$sql .= ' AND ' . qc_teacher_quiz_scope_sql('q');

if ($quizFilter > 0) {
    $sql .= ' AND r.quiz_id = ?';
    $types .= 'i';
    $params[] = $quizFilter;
}
if (in_array($statusFilter, ['PASS', 'FAIL'], true)) {
    $sql .= ' AND r.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY r.attempted_at DESC';

$results = $types ? db_all($conn, $sql, $types, $params) : db_all($conn, $sql);
$activeAttempts = db_all($conn, 'SELECT a.id AS attempt_id,a.started_at,a.deadline,u.name AS student_name,u.email,q.title AS quiz_title,
    (SELECT COUNT(*) FROM quiz_attempt_screenshots ss WHERE ss.attempt_id=a.id) AS screenshot_count
    FROM quiz_attempts a JOIN users u ON u.id=a.user_id JOIN quizzes q ON q.id=a.quiz_id
    WHERE a.status="in_progress" AND ' . qc_teacher_quiz_scope_sql('q') . ' ORDER BY a.started_at DESC', 'ii', [(int)$currentUser['id'],(int)$currentUser['id']]);
$quizzes = db_all($conn, 'SELECT q.id, q.title, q.is_scheduled, q.target_semester, q.schedule_start, q.schedule_end FROM quizzes q WHERE ' . qc_teacher_quiz_scope_sql('q') . ' ORDER BY q.id DESC', 'ii', [(int)$currentUser['id'], (int)$currentUser['id']]);

// Detailed Analytics for filtered quiz
$selectedQuiz = null;
$analytics = null;
if ($quizFilter > 0) {
    $selectedQuiz = db_one($conn, 'SELECT * FROM quizzes q WHERE q.id = ? AND ' . qc_teacher_quiz_scope_sql('q'), 'iii', [$quizFilter, (int)$currentUser['id'], (int)$currentUser['id']]);
    if ($selectedQuiz) {
        $isSched = (int)($selectedQuiz['is_scheduled'] ?? 0) === 1;
        $targetSem = $selectedQuiz['target_semester'] ?: $selectedQuiz['class'];
        
        // Count eligible students
        $allStudents = db_all($conn, 'SELECT * FROM users WHERE role_id = 3 AND account_status = "approved"');
        $eligibleCount = 0;
        foreach ($allStudents as $st) {
            if (is_student_eligible_for_quiz($st, $selectedQuiz)) {
                $eligibleCount++;
            }
        }

        $attemptedCount = (int) db_scalar($conn, 'SELECT COUNT(DISTINCT user_id) FROM results WHERE quiz_id = ?', 'i', [$quizFilter]);
        $passCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE quiz_id = ? AND status = "PASS"', 'i', [$quizFilter]);
        $avgScore = (float) db_scalar($conn, 'SELECT COALESCE(AVG(percentage), 0) FROM results WHERE quiz_id = ?', 'i', [$quizFilter]);
        $highScore = (float) db_scalar($conn, 'SELECT COALESCE(MAX(percentage), 0) FROM results WHERE quiz_id = ?', 'i', [$quizFilter]);
        $notAttempted = max(0, $eligibleCount - $attemptedCount);
        $participationRate = $eligibleCount > 0 ? round(($attemptedCount / $eligibleCount) * 100, 1) : 0;

        $analytics = [
            'eligible' => $eligibleCount,
            'attempted' => $attemptedCount,
            'not_attempted' => $notAttempted,
            'pass_count' => $passCount,
            'avg_score' => round($avgScore, 1),
            'high_score' => round($highScore, 1),
            'participation_rate' => $participationRate
        ];
    }
}

$page_title = 'Student Results';
portal_header($page_title, 'teacher');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="mb-0">Assessment Results & Analytics</h3>
        <small class="text-muted"><?= count($results) ?> submissions recorded</small>
    </div>
    <form method="get" class="d-flex gap-2 flex-wrap">
        <select name="quiz" class="form-select" onchange="this.form.submit()">
            <option value="0">All My Quizzes</option>
            <?php foreach ($quizzes as $q): ?>
                <option value="<?= (int) $q['id'] ?>" <?= $quizFilter === (int) $q['id'] ? 'selected' : '' ?>>
                    <?= e($q['title']) ?> <?= (int)($q['is_scheduled'] ?? 0) === 1 ? '🗓️ [' . e($q['target_semester'] ?: 'Scheduled') . ']' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">Any Status</option>
            <option value="PASS" <?= $statusFilter === 'PASS' ? 'selected' : '' ?>>Pass Only</option>
            <option value="FAIL" <?= $statusFilter === 'FAIL' ? 'selected' : '' ?>>Fail Only</option>
        </select>
        <?php if ($quizFilter > 0 || !empty($statusFilter)): ?>
            <a href="<?= e(base_url('teacher/results.php')) ?>" class="btn btn-outline-secondary text-nowrap"><i class="bi bi-x-circle me-1"></i> Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- Scheduled Quiz Analytics Overview Banner -->
<?php if ($selectedQuiz && $analytics): ?>
    <div class="qc-card mb-4 p-4 border-warning border-opacity-25" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.05) 0%, var(--qc-surface) 100%);">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <span class="badge bg-warning text-dark fw-bold me-2"><i class="bi bi-calendar-check me-1"></i><?= (int)$selectedQuiz['is_scheduled'] === 1 ? 'Scheduled Quiz' : 'General Quiz' ?></span>
                <h5 class="d-inline text-white fw-bold mb-0"><?= e($selectedQuiz['title']) ?></h5>
                <span class="text-muted small ms-2">Target: <strong><?= e($selectedQuiz['target_semester'] ?: $selectedQuiz['class'] ?: 'All') ?></strong></span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted small">Status: <?= get_quiz_schedule_badge(get_quiz_schedule_status($selectedQuiz)) ?></span>
                <?php 
                $pendingForThisQuiz = (int) db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE quiz_id = ? AND (answers_approved = 0 OR answers_approved IS NULL)', 'i', [$quizFilter]);
                if ($pendingForThisQuiz > 0): ?>
                    <form method="post" class="d-inline" onsubmit="return confirm('Approve and release solutions for all <?= $pendingForThisQuiz ?> pending submissions?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="approve_all_for_quiz">
                        <input type="hidden" name="quiz_id" value="<?= (int)$selectedQuiz['id'] ?>">
                        <button type="submit" class="btn btn-success btn-sm shadow-sm">
                            <i class="bi bi-check-all me-1"></i> Approve All Answers (<?= $pendingForThisQuiz ?>)
                        </button>
                    </form>
                <?php else: ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                        <i class="bi bi-check2-all me-1"></i> All Solutions Released
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-surface-2 border text-center">
                    <div class="text-muted small fw-semibold">Eligible Students</div>
                    <div class="fs-4 fw-bold text-white"><?= $analytics['eligible'] ?></div>
                    <div class="small text-muted">In Target Semester</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-surface-2 border text-center">
                    <div class="text-muted small fw-semibold">Attempted</div>
                    <div class="fs-4 fw-bold text-success"><?= $analytics['attempted'] ?> <small class="fs-6 text-muted">(<?= $analytics['participation_rate'] ?>%)</small></div>
                    <div class="small text-muted"><?= $analytics['not_attempted'] ?> unattempted</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-surface-2 border text-center">
                    <div class="text-muted small fw-semibold">Average Score</div>
                    <div class="fs-4 fw-bold text-warning"><?= $analytics['avg_score'] ?>%</div>
                    <div class="small text-muted">Highest: <?= $analytics['high_score'] ?>%</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-surface-2 border text-center">
                    <div class="text-muted small fw-semibold">Passed</div>
                    <div class="fs-4 fw-bold text-info"><?= $analytics['pass_count'] ?> / <?= $analytics['attempted'] ?></div>
                    <div class="small text-muted"><?= $analytics['attempted'] > 0 ? round(($analytics['pass_count'] / $analytics['attempted']) * 100, 1) : 0 ?>% pass rate</div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($activeAttempts): ?>
<div class="qc-card p-3 mb-4"><h5 class="mb-3">Currently In Progress <span class="badge bg-warning text-dark"><?= count($activeAttempts) ?></span></h5><div class="table-responsive"><table class="qc-table"><thead><tr><th>Student</th><th>Quiz</th><th>Started</th><th>Deadline</th><th>Evidence</th></tr></thead><tbody><?php foreach($activeAttempts as $active): ?><tr><td><?= e($active['student_name']) ?><br><small class="text-muted"><?= e($active['email']) ?></small></td><td><?= e($active['quiz_title']) ?></td><td><?= e($active['started_at']) ?></td><td><?= e($active['deadline']) ?></td><td><a class="btn btn-outline-info btn-sm" href="<?= e(base_url('attempt_screenshots.php?attempt_id='.(int)$active['attempt_id'])) ?>">Screenshots (<?= (int)$active['screenshot_count'] ?>)</a></td></tr><?php endforeach; ?></tbody></table></div><small class="text-muted">In-progress attempts are not graded submissions. Marks and percentages appear after final submission.</small></div>
<?php endif; ?>
<div class="qc-card p-0" style="overflow:hidden">
    <div class="table-responsive">
        <table class="qc-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Quiz</th>
                    <th>Score</th>
                    <th>%</th>
                    <th>Status</th>
                    <th>Answers Status</th>
                    <th>Date & Time</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$results): ?>
                    <tr><td colspan="8" class="text-center text-muted py-5">No submissions match the selected filters.</td></tr>
                <?php endif; ?>
                <?php foreach ($results as $r): 
                    $isApproved = ((int)($r['answers_approved'] ?? 0) === 1);
                ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= e(avatar_url($r['avatar'], $r['student'])) ?>" class="qc-avatar-sm" alt="">
                                <div>
                                    <div class="fw-semibold"><?= e($r['student']) ?></div>
                                    <small class="text-muted"><?= e($r['email']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td class="small" style="max-width:240px">
                            <div class="fw-semibold text-white"><?= e($r['title']) ?></div>
                            <?php if (!empty($r['is_scheduled'])): ?>
                                <small class="text-warning"><i class="bi bi-mortarboard me-1"></i><?= e($r['target_semester']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $r['score'] ?> / <?= (int) $r['total_marks'] ?></td>
                        <td class="fw-bold <?= $r['percentage'] >= 40 ? 'text-success' : 'text-danger' ?>"><?= round($r['percentage'], 1) ?>%</td>
                        <td>
                            <span class="qc-badge <?= $r['status'] === 'PASS' ? 'badge-pass' : 'badge-fail' ?>">
                                <?= e($r['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($isApproved): ?>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                    <i class="bi bi-unlock-fill me-1"></i> Released
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
                                    <i class="bi bi-lock-fill me-1"></i> Pending
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted small"><?= e(nice_date($r['attempted_at'])) ?></td>
                        <td class="text-end text-nowrap">
                            <div class="d-flex justify-content-end align-items-center gap-1">
                                <a href="<?= e(base_url('result.php?id=' . (int) $r['id'])) ?>" class="btn qc-btn-ghost btn-sm" title="View Result & Answers">
                                    <i class="bi bi-eye me-1"></i> View Result
                                </a>
                                <?php if ((int)($r['screenshot_count'] ?? 0) > 0 && !empty($r['attempt_id'])): ?>
                                    <a href="<?= e(base_url('attempt_screenshots.php?attempt_id=' . (int)$r['attempt_id'])) ?>" class="btn btn-outline-info btn-sm" title="View screen captures"><i class="bi bi-camera-video"></i> <?= (int)$r['screenshot_count'] ?></a>
                                <?php endif; ?>
                                <form method="post" action="<?= e(base_url('send_quiz_report.php')) ?>" class="d-inline">
                                    <?= csrf_field() ?><input type="hidden" name="result_id" value="<?= (int)$r['id'] ?>">
                                    <label class="small text-muted me-1"><input type="checkbox" name="send_teacher" value="1"> Teacher copy</label>
                                    <button type="submit" class="btn btn-outline-primary btn-sm" title="Resend HTML report to student and selected teachers"><i class="bi bi-envelope"></i></button>
                                </form>
                                <?php if ($isApproved): ?>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Lock answers again for <?= e(addslashes($r['student'])) ?>?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="revoke_result">
                                        <input type="hidden" name="result_id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" class="btn btn-outline-warning btn-sm py-1 px-2" title="Withhold / Lock Answers">
                                            <i class="bi bi-lock-fill"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="approve_result">
                                        <input type="hidden" name="result_id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" class="btn btn-success btn-sm py-1 px-2 shadow-sm" title="Approve & Release Answers">
                                            <i class="bi bi-check-circle-fill me-1"></i> Approve
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php portal_footer(); ?>
