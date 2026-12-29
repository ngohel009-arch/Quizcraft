<?php
/** QuizCraft - Teacher individual student performance and submissions. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/quiz_access.php';
require_role('Teacher');
require_permission('view_student_performance');
$currentUser = current_user();
$teacherId = (int)$currentUser['id'];
$studentScope = qc_teacher_student_scope_sql('u');
$studentScopeParams = [(int)($currentUser['college_id'] ?? 0), (int)($currentUser['department_id'] ?? 0), $teacherId, $teacherId];
$allStudents = db_all($conn, 'SELECT DISTINCT u.id,u.name,u.email FROM users u WHERE u.role_id=3 AND ' . $studentScope . ' ORDER BY u.name', 'iiii', $studentScopeParams);
$selectedStudentId = (int)($_GET['student_id'] ?? 0);
$student = null; $studentStats = null; $studentWeakSpots = []; $studentPerformanceTrend = []; $studentResults = [];
if ($selectedStudentId > 0) {
    $student = db_one($conn, 'SELECT u.id,u.name,u.email,u.class FROM users u WHERE u.id=? AND u.role_id=3 AND ' . $studentScope, 'iiiii', array_merge([$selectedStudentId], $studentScopeParams));
    if ($student) {
        $quizScope = qc_teacher_quiz_scope_sql('qz');
        $studentStats = db_one($conn, "SELECT COUNT(r.id) AS total_attempts,
                    SUM(CASE WHEN r.status='PASS' THEN 1 ELSE 0 END) AS quizzes_passed,
                    COALESCE(AVG(r.percentage),0) AS avg_score
                FROM results r
                JOIN quizzes qz ON qz.id=r.quiz_id AND {$quizScope}
                WHERE r.user_id=?", 'iii', [$teacherId,$teacherId,$selectedStudentId]);
        $studentWeakSpots = db_all($conn, "SELECT q.question_text,COUNT(a.id) AS incorrect_attempts,
                    GROUP_CONCAT(DISTINCT cat.name SEPARATOR ', ') AS categories_involved
                FROM answers a JOIN results r ON r.id=a.result_id
                JOIN questions q ON q.id=a.question_id
                JOIN quizzes qz ON qz.id=r.quiz_id AND {$quizScope}
                LEFT JOIN categories cat ON cat.id=qz.category_id
                WHERE r.user_id=? AND a.is_correct=0
                GROUP BY q.id,q.question_text HAVING incorrect_attempts>1
                ORDER BY incorrect_attempts DESC", 'iii', [$teacherId,$teacherId,$selectedStudentId]);
        $studentPerformanceTrend = db_all($conn, "SELECT DATE_FORMAT(r.attempted_at,'%Y-%m') AS period,COALESCE(AVG(r.percentage),0) AS avg_score
                FROM results r JOIN quizzes qz ON qz.id=r.quiz_id AND {$quizScope}
                WHERE r.user_id=? GROUP BY period ORDER BY period ASC", 'iii', [$teacherId,$teacherId,$selectedStudentId]);
        $studentResults = db_all($conn, "SELECT r.*,q.title AS quiz_title,
                    (SELECT COUNT(*) FROM quiz_attempt_screenshots ss JOIN quiz_attempts qa ON qa.id=ss.attempt_id WHERE qa.result_id=r.id) AS screenshot_count,
                    (SELECT qa.id FROM quiz_attempts qa WHERE qa.result_id=r.id LIMIT 1) AS attempt_id
                FROM results r JOIN quizzes q ON q.id=r.quiz_id AND " . qc_teacher_quiz_scope_sql('q') . "
                WHERE r.user_id=? ORDER BY r.attempted_at DESC", 'iii', [$teacherId,$teacherId,$selectedStudentId]);
    }
}
$page_title='Student Performance';
portal_header($page_title,'teacher');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4"><div><h3 class="mb-0">Student Performance</h3><small class="text-muted">Performance and submissions for students in your department and assigned classes.</small></div></div>
<div class="qc-card mb-4"><div class="p-3">
<form method="get" class="row g-3 align-items-end"><div class="col-md-8"><label class="form-label fw-bold">Select Student</label><select name="student_id" class="form-select"><option value="0">-- Select a Student --</option><?php foreach($allStudents as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $selectedStudentId===(int)$s['id']?'selected':'' ?>><?= e($s['name']) ?> (<?= e($s['email']) ?>)</option><?php endforeach; ?></select></div><div class="col-md-4"><button type="submit" class="btn qc-btn w-100"><i class="bi bi-search me-1"></i> View Report</button></div></form>
<?php if ($selectedStudentId>0 && $student): ?>
<h6 class="mt-4 mb-3">Stats for <?= e($student['name']) ?></h6><div class="row g-3 mb-4">
<div class="col-6 col-lg-4"><div class="qc-card p-3"><div class="qc-icon"><i class="bi bi-clipboard-check"></i></div><div class="fs-3 fw-bold"><?= (int)($studentStats['total_attempts']??0) ?></div><div class="text-muted small">Total Attempts</div></div></div>
<div class="col-6 col-lg-4"><div class="qc-card p-3"><div class="qc-icon qc-icon-amber"><i class="bi bi-check-circle"></i></div><div class="fs-3 fw-bold"><?= (int)($studentStats['quizzes_passed']??0) ?></div><div class="text-muted small">Quizzes Passed</div></div></div>
<div class="col-12 col-lg-4"><div class="qc-card p-3"><div class="qc-icon"><i class="bi bi-percent"></i></div><div class="fs-3 fw-bold"><?= round((float)($studentStats['avg_score']??0),1) ?>%</div><div class="text-muted small">Average Score</div></div></div></div>
<h6 class="mb-3">Performance Trend</h6><?php if (!$studentPerformanceTrend): ?><div class="text-center text-muted py-3">No performance data for this student yet.</div><?php else: ?><canvas id="studentPerformanceTrendChart"></canvas><?php endif; ?>
<h6 class="mt-4 mb-3">Quiz Submissions</h6><div class="table-responsive"><table class="qc-table"><thead><tr><th>Quiz</th><th>Score</th><th>Percentage</th><th>Status</th><th>Submitted</th><th>Evidence</th><th>Report</th></tr></thead><tbody>
<?php if (!$studentResults): ?><tr><td colspan="7" class="text-center text-muted py-3">No submitted quizzes found for this student.</td></tr><?php endif; ?>
<?php foreach($studentResults as $r): ?><tr><td><?= e($r['quiz_title']) ?></td><td><?= (int)$r['score'] ?> / <?= (int)$r['total_marks'] ?></td><td><?= number_format((float)$r['percentage'],1) ?>%</td><td><span class="qc-badge <?= $r['status']==='PASS'?'badge-pass':'badge-fail' ?>"><?= e($r['status']) ?></span></td><td class="small text-muted"><?= e($r['attempted_at']) ?></td><td><?php if ((int)$r['screenshot_count']>0 && $r['attempt_id']): ?><a href="<?= e(base_url('attempt_screenshots.php?attempt_id='.(int)$r['attempt_id'])) ?>" class="btn btn-outline-info btn-sm">View <?= (int)$r['screenshot_count'] ?></a><?php else: ?><span class="text-muted small">No capture</span><?php endif; ?></td><td><a class="btn btn-outline-primary btn-sm" target="_blank" href="<?= e(base_url('quiz_report.php?id='.(int)$r['id'])) ?>">HTML</a><form method="post" action="<?= e(base_url('send_quiz_report.php')) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="result_id" value="<?= (int)$r['id'] ?>"><button class="btn btn-outline-secondary btn-sm" title="Resend email"><i class="bi bi-envelope"></i></button></form></td></tr><?php endforeach; ?>
</tbody></table></div>
<h6 class="mt-4 mb-3">Recurring Weak Spots</h6><div class="table-responsive"><table class="qc-table"><thead><tr><th>Question / Topic</th><th class="text-center">Incorrect Attempts</th></tr></thead><tbody><?php if (!$studentWeakSpots): ?><tr><td colspan="2" class="text-center text-muted py-3">No recurring weak spots found.</td></tr><?php else: foreach($studentWeakSpots as $spot): ?><tr><td><?= e($spot['question_text']) ?><br><small class="text-muted">Category: <?= e($spot['categories_involved']??'N/A') ?></small></td><td class="text-center fw-bold text-danger"><?= (int)$spot['incorrect_attempts'] ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
<?php elseif ($selectedStudentId>0): ?><div class="alert alert-warning mt-3">Student not found or not assigned to your department/classes.</div>
<?php else: ?><div class="text-center text-muted py-4"><?= count($allStudents) ? 'Select a student to view their performance and submissions.' : 'No students match your department or class assignments. Ask an administrator to assign classes under Academic Structure → Classes & Sections.' ?></div><?php endif; ?>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script><script>document.addEventListener('DOMContentLoaded',function(){const canvas=document.getElementById('studentPerformanceTrendChart');if(!canvas)return;const data=<?= json_encode($studentPerformanceTrend, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;new Chart(canvas,{type:'line',data:{labels:data.map(x=>x.period),datasets:[{label:'Average score (%)',data:data.map(x=>Number(x.avg_score)),fill:true,tension:.25}]},options:{responsive:true,scales:{y:{beginAtZero:true,max:100}}}});});</script>
<?php portal_footer(); ?>
