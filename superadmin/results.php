<?php
/**
 * QuizCraft - Admin: all quiz results
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('view_results');
if (!is_admin()) { http_response_code(403); exit('Access denied. Use the teacher portal for teacher-scoped reports.'); }
$collegeScope = get_college_scope_sql('u');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $resId = (int)($_POST['id'] ?? 0);
        $visible = db_one($conn, 'SELECT r.id FROM results r JOIN users u ON u.id=r.user_id WHERE r.id=? ' . $collegeScope['sql'], 'i' . $collegeScope['types'], array_merge([$resId], $collegeScope['params']));
        if ($visible) {
            db_exec($conn, 'DELETE FROM results WHERE id = ?', 'i', [$resId]);
            set_flash('success', 'Result deleted.');
        } else { set_flash('warning', 'Result not found in your college scope.'); }
    } elseif ($action === 'approve_result' || $action === 'revoke_result') {
        $resId = (int)($_POST['id'] ?? 0);
        $target = db_one($conn, 'SELECT r.*, q.title FROM results r JOIN quizzes q ON q.id = r.quiz_id JOIN users u ON u.id=r.user_id WHERE r.id = ? ' . $collegeScope['sql'], 'i' . $collegeScope['types'], array_merge([$resId], $collegeScope['params']));
        if ($target) {
            $currentUserId = (int) (current_user()['id'] ?? 0);
            if ($action === 'approve_result') {
                db_exec($conn, 'UPDATE results SET answers_approved = 1, approved_by = ?, approved_at = NOW() WHERE id = ?', 'ii', [$currentUserId, $resId]);
                require_once __DIR__ . '/../includes/notifications.php';
                notify_user($conn, (int)$target['user_id'], '📋 Quiz Answers Released!', 'Solutions for "' . ($target['title'] ?? 'Quiz') . '" have been approved and released. You can now review your answers.', base_url('result.php?id=' . $resId), 'success');
                set_flash('success', 'Result answers approved and released.');
            } else {
                db_exec($conn, 'UPDATE results SET answers_approved = 0, approved_by = NULL, approved_at = NULL WHERE id = ?', 'i', [$resId]);
                set_flash('info', 'Result answers withheld.');
            }
        }
    }
    redirect(base_url('superadmin/results.php'));
}

$quizFilter   = (int) ($_GET['quiz'] ?? 0);
$statusFilter = $_GET['status'] ?? '';

$quizScope = get_college_scope_sql('q');

$sql = '
    SELECT r.*, u.name AS student, COALESCE(p.avatar, "default.png") AS avatar, u.email, q.title,
           (SELECT COUNT(*) FROM quiz_attempt_screenshots ss JOIN quiz_attempts qa ON qa.id=ss.attempt_id WHERE qa.result_id=r.id) AS screenshot_count,
           (SELECT qa.id FROM quiz_attempts qa WHERE qa.result_id=r.id LIMIT 1) AS attempt_id
    FROM results r 
    JOIN users u ON u.id = r.user_id 
    LEFT JOIN user_profiles p ON p.user_id = u.id
    JOIN quizzes q ON q.id = r.quiz_id
    WHERE 1=1 ' . $collegeScope['sql'] . $quizScope['sql'];
$types = $collegeScope['types'] . $quizScope['types'];
$params = array_merge($collegeScope['params'], $quizScope['params']);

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

$results = db_all($conn, $sql, $types, $params);
$quizzes = db_all($conn, 'SELECT q.id, q.title, q.is_scheduled, q.target_semester, q.schedule_start, q.schedule_end FROM quizzes q WHERE 1=1 ' . $quizScope['sql'] . ' ORDER BY q.id DESC', $quizScope['types'], $quizScope['params']);

$overallStats = db_one($conn, "SELECT COUNT(r.id) AS submissions, COUNT(DISTINCT r.user_id) AS students, COALESCE(AVG(r.percentage),0) AS average_percentage, SUM(CASE WHEN r.status='PASS' THEN 1 ELSE 0 END) AS passed FROM results r JOIN users u ON u.id=r.user_id JOIN quizzes q ON q.id=r.quiz_id WHERE 1=1 " . $collegeScope['sql'] . $quizScope['sql'], $collegeScope['types'] . $quizScope['types'], array_merge($collegeScope['params'], $quizScope['params']));

// Attribute results to both quiz owners and teachers assigned to the quiz's class.
$teacherScope = get_college_scope_sql('staff');
$teacherMapSql = "SELECT q.id AS quiz_id, q.created_by AS teacher_id
    FROM quizzes q JOIN users owner ON owner.id=q.created_by AND owner.role_id=2
    WHERE 1=1 {$quizScope['sql']}
    UNION
    SELECT q.id AS quiz_id, ct.teacher_id
    FROM quizzes q
    JOIN class_teachers ct ON ct.college_id=q.college_id AND ct.department_id=q.department_id
    JOIN classes c ON c.id=ct.class_id
       AND (c.label=q.class OR c.name=q.class OR CONCAT(c.name, ' ', NULLIF(c.section,''))=q.class)
    WHERE 1=1 {$quizScope['sql']}";
$teacherStats = db_all($conn, "SELECT staff.id AS teacher_id, staff.name AS teacher_name,
        COUNT(DISTINCT r.id) AS submissions, COUNT(DISTINCT r.user_id) AS students,
        COALESCE(AVG(r.percentage),0) AS average_percentage,
        SUM(CASE WHEN r.status='PASS' THEN 1 ELSE 0 END) AS passed
    FROM users staff JOIN ({$teacherMapSql}) visible_quizzes ON visible_quizzes.teacher_id=staff.id
    LEFT JOIN results r ON r.quiz_id=visible_quizzes.quiz_id
    WHERE staff.role_id=2 {$teacherScope['sql']}
    GROUP BY staff.id,staff.name ORDER BY submissions DESC,staff.name ASC",
    $quizScope['types'] . $quizScope['types'] . $teacherScope['types'],
    array_merge($quizScope['params'], $quizScope['params'], $teacherScope['params']));
$activeScope = get_college_scope_sql('u');
$activeAttempts = db_all($conn, 'SELECT a.id AS attempt_id,a.started_at,a.deadline,u.name AS student_name,u.email,q.title AS quiz_title,(SELECT COUNT(*) FROM quiz_attempt_screenshots ss WHERE ss.attempt_id=a.id) AS screenshot_count FROM quiz_attempts a JOIN users u ON u.id=a.user_id JOIN quizzes q ON q.id=a.quiz_id WHERE a.status="in_progress" ' . $activeScope['sql'] . $quizScope['sql'] . ' ORDER BY a.started_at DESC', $activeScope['types'] . $quizScope['types'], array_merge($activeScope['params'], $quizScope['params']));

// Detailed Analytics for filtered quiz
$selectedQuiz = null;
$analytics = null;
if ($quizFilter > 0) {
    $selectedQuiz = db_one($conn, 'SELECT * FROM quizzes q WHERE q.id = ? AND 1=1 ' . $quizScope['sql'], 'i' . $quizScope['types'], array_merge([$quizFilter], $quizScope['params']));
    if ($selectedQuiz) {
        $studentScope = get_college_scope_sql('u');
        $allStudents = db_all($conn, 'SELECT u.id, u.class, u.semester_id FROM users u WHERE (u.role_id = 3 OR u.role = "user") ' . $studentScope['sql'], $studentScope['types'], $studentScope['params']);
        $eligibleCount = 0;
        foreach ($allStudents as $st) {
            if (is_student_eligible_for_quiz($st, $selectedQuiz)) {
                $eligibleCount++;
            }
        }

        $attemptedCount = (int) db_scalar($conn, 'SELECT COUNT(DISTINCT r.user_id) FROM results r JOIN quizzes q ON q.id=r.quiz_id WHERE r.quiz_id = ? AND 1=1 ' . $quizScope['sql'], 'i' . $quizScope['types'], array_merge([$quizFilter], $quizScope['params']));
        $passCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM results r JOIN quizzes q ON q.id=r.quiz_id WHERE r.quiz_id = ? AND r.status = "PASS" AND 1=1 ' . $quizScope['sql'], 'i' . $quizScope['types'], array_merge([$quizFilter], $quizScope['params']));
        $avgScore = (float) db_scalar($conn, 'SELECT COALESCE(AVG(r.percentage), 0) FROM results r JOIN quizzes q ON q.id=r.quiz_id WHERE r.quiz_id = ? AND 1=1 ' . $quizScope['sql'], 'i' . $quizScope['types'], array_merge([$quizFilter], $quizScope['params']));
        $highScore = (float) db_scalar($conn, 'SELECT COALESCE(MAX(r.percentage), 0) FROM results r JOIN quizzes q ON q.id=r.quiz_id WHERE r.quiz_id = ? AND 1=1 ' . $quizScope['sql'], 'i' . $quizScope['types'], array_merge([$quizFilter], $quizScope['params']));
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

$passRate = $results
    ? round(count(array_filter($results, fn($r) => $r['status'] === 'PASS')) / count($results) * 100, 1)
    : 0;

$page_title = 'Results';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <div class="qc-admin-main">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
          <h3 class="mb-0">Assessment Results</h3>
          <small class="text-muted"><?= count($results) ?> attempts &middot; <?= $passRate ?>% pass rate</small>
        </div>
        <form method="get" class="d-flex gap-2 flex-wrap">
          <select name="quiz" class="form-select" onchange="this.form.submit()">
            <option value="0">All Quizzes</option>
            <?php foreach ($quizzes as $q): ?>
              <option value="<?= (int) $q['id'] ?>" <?= $quizFilter === (int) $q['id'] ? 'selected' : '' ?>>
                <?= e($q['title']) ?> <?= (int)($q['is_scheduled'] ?? 0) === 1 ? '🗓️ [' . e($q['target_semester'] ?: 'Scheduled') . ']' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">Any status</option>
            <option value="PASS" <?= $statusFilter === 'PASS' ? 'selected' : '' ?>>Pass</option>
            <option value="FAIL" <?= $statusFilter === 'FAIL' ? 'selected' : '' ?>>Fail</option>
          </select>
          <?php if ($quizFilter > 0 || !empty($statusFilter)): ?>
            <a href="<?= e(base_url('superadmin/results.php')) ?>" class="btn btn-outline-secondary text-nowrap"><i class="bi bi-x-circle me-1"></i> Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="qc-card p-3"><div class="text-muted small">Total Submissions</div><div class="fs-3 fw-bold"><?= (int)($overallStats['submissions'] ?? 0) ?></div></div></div>
        <div class="col-6 col-xl-3"><div class="qc-card p-3"><div class="text-muted small">Students Participated</div><div class="fs-3 fw-bold"><?= (int)($overallStats['students'] ?? 0) ?></div></div></div>
        <div class="col-6 col-xl-3"><div class="qc-card p-3"><div class="text-muted small">Average Percentage</div><div class="fs-3 fw-bold"><?= number_format((float)($overallStats['average_percentage'] ?? 0),1) ?>%</div></div></div>
        <div class="col-6 col-xl-3"><div class="qc-card p-3"><div class="text-muted small">Passed Submissions</div><div class="fs-3 fw-bold"><?= (int)($overallStats['passed'] ?? 0) ?></div></div></div>
      </div>
      <div class="qc-card p-3 mb-4">
        <h5 class="mb-3">Teacher-wise Performance</h5>
        <div class="table-responsive"><table class="qc-table"><thead><tr><th>Teacher</th><th>Submissions</th><th>Students</th><th>Passed</th><th>Average</th></tr></thead><tbody>
        <?php if (!$teacherStats): ?><tr><td colspan="5" class="text-center text-muted">No teacher-owned quiz submissions are available.</td></tr><?php endif; ?>
        <?php foreach ($teacherStats as $teacherRow): ?><tr><td><?= e($teacherRow['teacher_name']) ?></td><td><?= (int)$teacherRow['submissions'] ?></td><td><?= (int)$teacherRow['students'] ?></td><td><?= (int)$teacherRow['passed'] ?></td><td><?= number_format((float)$teacherRow['average_percentage'],1) ?>%</td></tr><?php endforeach; ?>
        </tbody></table></div>
      </div>

      <?php if ($activeAttempts): ?><div class="qc-card p-3 mb-4"><h5 class="mb-3">Currently In Progress <span class="badge bg-warning text-dark"><?= count($activeAttempts) ?></span></h5><div class="table-responsive"><table class="qc-table"><thead><tr><th>Student</th><th>Quiz</th><th>Started</th><th>Deadline</th><th>Evidence</th></tr></thead><tbody><?php foreach($activeAttempts as $active): ?><tr><td><?= e($active['student_name']) ?><br><small class="text-muted"><?= e($active['email']) ?></small></td><td><?= e($active['quiz_title']) ?></td><td><?= e($active['started_at']) ?></td><td><?= e($active['deadline']) ?></td><td><a class="btn btn-outline-info btn-sm" href="<?= e(base_url('attempt_screenshots.php?attempt_id='.(int)$active['attempt_id'])) ?>">Screenshots (<?= (int)$active['screenshot_count'] ?>)</a></td></tr><?php endforeach; ?></tbody></table></div><small class="text-muted">In-progress attempts are not graded submissions. Final marks are created when the student submits.</small></div><?php endif; ?>

      <!-- Scheduled Quiz Analytics Overview Banner -->
      <?php if ($selectedQuiz && $analytics): ?>
        <div class="qc-card mb-4 p-4 border-warning border-opacity-25" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.05) 0%, var(--qc-surface) 100%);">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
              <span class="badge bg-warning text-dark fw-bold me-2"><i class="bi bi-calendar-check me-1"></i><?= (int)$selectedQuiz['is_scheduled'] === 1 ? 'Scheduled Quiz' : 'General Quiz' ?></span>
              <h5 class="d-inline text-white fw-bold mb-0"><?= e($selectedQuiz['title']) ?></h5>
              <span class="text-muted small ms-2">Target: <strong><?= e($selectedQuiz['target_semester'] ?: $selectedQuiz['class'] ?: 'All') ?></strong></span>
            </div>
            <div class="text-muted small">
              Status: <?= get_quiz_schedule_badge(get_quiz_schedule_status($selectedQuiz)) ?>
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

      <div class="qc-card p-0" style="overflow:hidden">
        <div class="table-responsive">
          <table class="qc-table">
            <thead><tr><th>#</th><th>Student</th><th>Quiz</th><th>Correct</th><th>Score</th><th>%</th><th>Status</th><th>Answers</th><th>Date</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
              <?php if (!$results): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">No results match these filters.</td></tr>
              <?php endif; ?>
              <?php foreach ($results as $r): 
                $isApproved = ((int)($r['answers_approved'] ?? 0) === 1);
              ?>
                <tr>
                  <td><?= (int) $r['id'] ?></td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <img src="<?= e(avatar_url($r['avatar'], $r['student'])) ?>" class="qc-avatar-sm" alt="">
                      <div><div><?= e($r['student']) ?></div><small class="text-muted"><?= e($r['email']) ?></small></div>
                    </div>
                  </td>
                  <td class="small" style="max-width:240px"><?= e($r['title']) ?></td>
                  <td><?= (int) $r['correct_answers'] ?>/<?= (int) $r['total_questions'] ?></td>
                  <td><?= (int) $r['score'] ?>/<?= (int) $r['total_marks'] ?></td>
                  <td><?= round($r['percentage'], 1) ?>%</td>
                  <td><span class="qc-badge <?= $r['status'] === 'PASS' ? 'badge-pass' : 'badge-fail' ?>"><?= e($r['status']) ?></span></td>
                  <td>
                    <?php if ($isApproved): ?>
                      <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1"><i class="bi bi-unlock-fill me-1"></i>Released</span>
                    <?php else: ?>
                      <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1"><i class="bi bi-lock-fill me-1"></i>Pending</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-muted small"><?= e(nice_date($r['attempted_at'])) ?></td>
                  <td class="text-end text-nowrap">
                    <a href="<?= e(base_url('result.php?id=' . (int) $r['id'])) ?>" class="btn qc-btn-ghost btn-sm" title="View Result"><i class="bi bi-eye"></i></a>
                    <?php if ((int)($r['screenshot_count'] ?? 0) > 0 && !empty($r['attempt_id'])): ?><a href="<?= e(base_url('attempt_screenshots.php?attempt_id='.(int)$r['attempt_id'])) ?>" class="btn btn-outline-info btn-sm" title="View screenshots"><i class="bi bi-camera-video"></i> <?= (int)$r['screenshot_count'] ?></a><?php endif; ?>
                    <a href="<?= e(base_url('quiz_report.php?id='.(int)$r['id'])) ?>" target="_blank" class="btn btn-outline-primary btn-sm" title="Open HTML report"><i class="bi bi-filetype-html"></i></a>
                    <form method="post" action="<?= e(base_url('send_quiz_report.php')) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="result_id" value="<?= (int)$r['id'] ?>"><label class="small text-muted"><input type="checkbox" name="send_teacher" value="1"> Teacher copy</label><button type="submit" class="btn btn-outline-secondary btn-sm" title="Resend report"><i class="bi bi-envelope"></i></button></form>
                    <?php if ($isApproved): ?>
                      <form method="post" class="d-inline" onsubmit="return confirm('Withhold answers from student?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="revoke_result">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="btn btn-sm btn-outline-warning" title="Withhold answers"><i class="bi bi-lock-fill"></i></button>
                      </form>
                    <?php else: ?>
                      <form method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="approve_result">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="btn btn-sm btn-success" title="Approve & release answers"><i class="bi bi-check-circle-fill"></i></button>
                      </form>
                    <?php endif; ?>
                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this result?')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger" title="Delete result"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


