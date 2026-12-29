<?php
/**
 * QuizCraft - Teacher: Student Weak Spots Report
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/portal.php';
require_role('Teacher');
require_permission('view_student_weak_spots');

$currentUser = current_user();
$departmentId = (int) $currentUser['department_id'];

$studentId = (int) ($_GET['student_id'] ?? 0);
$student = null;
$weakSpots = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'email_report') {
    csrf_verify();
    $emailStudentId = (int) ($_POST['student_id'] ?? 0);
    $studentToEmail = db_one($conn, 'SELECT id, name, email FROM users WHERE id = ? AND role_id = 3 AND department_id = ?', 'ii', [$emailStudentId, $departmentId]);

    if ($studentToEmail) {
        $spotsToEmail = db_all($conn, "SELECT q.question_text, COUNT(a.id) AS incorrect_attempts, GROUP_CONCAT(DISTINCT cat.name SEPARATOR ', ') AS categories_involved FROM answers a JOIN results r ON r.id = a.result_id JOIN questions q ON q.id = a.question_id JOIN quizzes qz ON qz.id = q.quiz_id LEFT JOIN categories cat ON cat.id = qz.category_id WHERE r.user_id = ? AND qz.created_by = ? AND a.is_correct = 0 GROUP BY q.id, q.question_text HAVING incorrect_attempts >= 1 ORDER BY incorrect_attempts DESC", 'ii', [$emailStudentId, (int)$currentUser['id']]);
        [$ok, $message] = send_weak_spots_email($studentToEmail['name'], $studentToEmail['email'], $spotsToEmail);
        set_flash($ok ? 'success' : 'danger', $message);
    }
    redirect(base_url('teacher/student_weak_spots.php?student_id=' . $emailStudentId));
}

$topicSummary = [];
if ($studentId > 0) {
    $student = db_one($conn, 'SELECT id, name, email, class FROM users WHERE id = ? AND role_id = 3 AND department_id = ?', 'ii', [$studentId, $departmentId]);
    if ($student) {
        $weakSpots = db_all($conn, "SELECT q.id AS question_id, q.question_text, COUNT(a.id) AS incorrect_attempts, GROUP_CONCAT(DISTINCT cat.name SEPARATOR ', ') AS categories_involved FROM answers a JOIN results r ON r.id = a.result_id JOIN questions q ON q.id = a.question_id JOIN quizzes qz ON qz.id = q.quiz_id LEFT JOIN categories cat ON cat.id = qz.category_id WHERE r.user_id = ? AND qz.created_by = ? AND a.is_correct = 0 GROUP BY q.id, q.question_text HAVING incorrect_attempts >= 1 ORDER BY incorrect_attempts DESC", 'ii', [$studentId, (int)$currentUser['id']]);
        $topicSummary = db_all($conn, "SELECT COALESCE(cat.name, 'General') AS topic_name, COUNT(a.id) AS total_ans, SUM(CASE WHEN a.is_correct = 0 THEN 1 ELSE 0 END) AS wrong_ans FROM answers a JOIN results r ON r.id = a.result_id JOIN questions q ON q.id = a.question_id JOIN quizzes qz ON qz.id = q.quiz_id LEFT JOIN categories cat ON cat.id = qz.category_id WHERE r.user_id = ? AND qz.created_by = ? GROUP BY cat.id, cat.name ORDER BY (SUM(CASE WHEN a.is_correct = 0 THEN 1 ELSE 0 END) / COUNT(a.id)) DESC", 'ii', [$studentId, (int)$currentUser['id']]);
    }
}

$allStudents = db_all($conn, 'SELECT id, name, email FROM users WHERE role_id = 3 AND department_id = ? ORDER BY name', 'i', [$departmentId]);

$page_title = 'Student Weak Spots';
portal_header($page_title, 'teacher');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div><h3 class="mb-0">Student Weak Spots</h3><small class="text-muted">Identify areas where students need more practice.</small></div>
</div>

<div class="qc-card mb-4">
    <form method="get"><div class="row g-3 align-items-end"><div class="col-md-8"><label class="form-label fw-bold">Select Student</label><select name="student_id" class="form-select" onchange="this.form.submit()"><option value="0">-- Select a Student to Analyze --</option><?php foreach ($allStudents as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $studentId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['email']) ?>)</option><?php endforeach; ?></select></div><div class="col-md-4"><button type="submit" class="btn qc-btn w-100"><i class="bi bi-search me-1"></i> Analyze</button></div></div></form>
</div>

<?php if ($student): ?>
    <?php if (!empty($topicSummary)): ?>
    <div class="qc-card mb-4 p-0" style="overflow:hidden">
        <div class="p-3 border-bottom"><h5 class="mb-0"><i class="bi bi-bullseye text-danger me-2"></i>Topic Accuracy Breakdown for <?= e($student['name']) ?></h5><small class="text-muted">Topics with lower accuracy indicate where the student needs extra revision.</small></div>
        <div class="p-3">
            <div class="row g-3">
                <?php foreach ($topicSummary as $ts):
                    $tot = max(1, (int)$ts['total_ans']);
                    $wrong = (int)$ts['wrong_ans'];
                    $acc = round(100 * ($tot - $wrong) / $tot, 1);
                    $barCls = $acc < 50 ? 'bg-danger' : ($acc < 75 ? 'bg-warning' : 'bg-success');
                ?>
                <div class="col-md-6">
                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                        <span><?= e($ts['topic_name']) ?></span>
                        <span><?= $acc ?>% accuracy (<?= $wrong ?> wrong / <?= $tot ?>)</span>
                    </div>
                    <div class="progress" style="height:8px;"><div class="progress-bar <?= $barCls ?>" style="width:<?= $acc ?>%"></div></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <div class="qc-card p-0" style="overflow:hidden">
        <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h5 class="mb-0">Analysis for: <?= e($student['name']) ?></h5>
            <?php if (!empty($weakSpots)): ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="email_report"><input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>"><button type="submit" class="btn qc-btn-amber"><i class="bi bi-envelope-arrow-up"></i> Email Report to Student</button></form>
            <?php endif; ?>
        </div>
        <div class="p-3">
            <?php if (empty($weakSpots)): ?>
                <div class="text-center py-5 text-muted"><i class="bi bi-check-circle-fill display-5 d-block mb-3 text-success"></i><h5 class="mb-1">No Weak Spots Found!</h5><p class="mb-0">This student has no recurring incorrect answers.</p></div>
            <?php else: ?>
                <p class="text-muted small">The following questions were answered incorrectly more than once.</p>
                <div class="table-responsive">
                    <table class="qc-table">
                        <thead><tr><th>Question / Topic</th><th class="text-center">Incorrect Attempts</th></tr></thead>
                        <tbody>
                            <?php foreach ($weakSpots as $spot): ?>
                                <tr><td><?= e($spot['question_text']) ?><br><small class="text-muted">Category: <?= e($spot['categories_involved'] ?? 'N/A') ?></small></td><td class="text-center fw-bold text-danger"><?= (int) $spot['incorrect_attempts'] ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php elseif ($studentId > 0): ?>
    <div class="alert alert-warning">Selected student not found or not in your department.</div>
<?php endif; ?>
<?php portal_footer(); ?>