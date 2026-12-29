<?php
/**
 * QuizCraft - Admin: Student Weak Spots Report
 * Identifies questions or topics a student frequently answers incorrectly.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_permission('view_student_weak_spots');

$studentId = (int) ($_GET['student_id'] ?? 0);
$student = null;
$weakSpots = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'email_report') {
    csrf_verify();
    $emailStudentId = (int) ($_POST['student_id'] ?? 0);
    $studentToEmail = db_one($conn, 'SELECT id, name, email FROM users WHERE id = ? AND role_id = 3', 'i', [$emailStudentId]);

    if ($studentToEmail) {
        $spotsToEmail = db_all($conn, '
            SELECT q.question_text, COUNT(a.id) AS incorrect_attempts, 
                   GROUP_CONCAT(DISTINCT qz.title SEPARATOR ", ") AS quizzes_involved,
                   GROUP_CONCAT(DISTINCT cat.name SEPARATOR ", ") AS categories_involved
            FROM answers a
            JOIN results r ON r.id = a.result_id
            JOIN questions q ON q.id = a.question_id
            JOIN quizzes qz ON qz.id = q.quiz_id
            LEFT JOIN categories cat ON cat.id = qz.category_id
            WHERE r.user_id = ? AND a.is_correct = 0
            GROUP BY q.id, q.question_text
            HAVING incorrect_attempts > 1
            ORDER BY incorrect_attempts DESC, q.question_text
        ', 'i', [$emailStudentId]);

        [$ok, $message] = send_weak_spots_email($studentToEmail['name'], $studentToEmail['email'], $spotsToEmail);
        set_flash($ok ? 'success' : 'danger', $message);
    }
    redirect(base_url('superadmin/student_weak_spots.php?student_id=' . $emailStudentId));
}

if ($studentId > 0) {
    $student = db_one($conn, 'SELECT id, name, email, class FROM users WHERE id = ? AND role_id = 3', 'i', [$studentId]);

    if ($student) {
        // Find questions the student answered incorrectly more than once
        $weakSpots = db_all($conn, '
            SELECT
                q.id AS question_id,
                q.question_text,
                COUNT(a.id) AS incorrect_attempts,
                GROUP_CONCAT(DISTINCT qz.title SEPARATOR ", ") AS quizzes_involved,
                GROUP_CONCAT(DISTINCT cat.name SEPARATOR ", ") AS categories_involved
            FROM answers a
            JOIN results r ON r.id = a.result_id
            JOIN questions q ON q.id = a.question_id
            JOIN quizzes qz ON qz.id = q.quiz_id
            LEFT JOIN categories cat ON cat.id = qz.category_id
            WHERE r.user_id = ? AND a.is_correct = 0
            GROUP BY q.id, q.question_text
            HAVING incorrect_attempts > 1
            ORDER BY incorrect_attempts DESC
        ', 'i', [$studentId]);
    }
}

// Fetch all students for dropdown
$allStudents = db_all($conn, 'SELECT id, name, email FROM users WHERE role_id = 3 ORDER BY name');

$page_title = 'Student Weak Spots';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h3 class="mb-0">Student Weak Spots</h3>
                    <small class="text-muted">Identify areas where students need more practice.</small>
                </div>
            </div>

            <div class="qc-card mb-4">
                <form method="get">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Select Student</label>
                            <select name="student_id" class="form-select" onchange="this.form.submit()">
                                <option value="0">-- Select a Student to Analyze --</option>
                                <?php foreach ($allStudents as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>" <?= $studentId === (int) $s['id'] ? 'selected' : '' ?>>
                                        <?= e($s['name']) ?> (<?= e($s['email']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn qc-btn w-100"><i class="bi bi-search me-1"></i> Analyze</button>
                        </div>
                    </div>
                </form>
            </div>

            <?php if ($student): ?>
                <div class="qc-card p-0" style="overflow:hidden">
                    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <h5 class="mb-0">Analysis for: <?= e($student['name']) ?></h5>
                        <?php if (!empty($weakSpots)): ?>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="email_report">
                                <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                                <button type="submit" class="btn qc-btn-amber">
                                    <i class="bi bi-envelope-arrow-up"></i> Email Report to Student
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="p-3">
                        <?php if (empty($weakSpots)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-check-circle-fill display-5 d-block mb-3 text-success"></i>
                                <h5 class="mb-1">No Weak Spots Found!</h5>
                                <p class="mb-0">This student has no recurring incorrect answers.</p>
                            </div>
                        <?php else: ?>
                            <p class="text-muted small">The following questions were answered incorrectly more than once, indicating potential weak spots.</p>
                            <div class="table-responsive">
                                <table class="qc-table">
                                    <thead>
                                        <tr>
                                            <th>Question / Topic</th>
                                            <th class="text-center">Incorrect Attempts</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($weakSpots as $spot): ?>
                                            <tr>
                                                <td>
                                                    <?= e($spot['question_text']) ?><br>
                                                    <small class="text-muted">Category: <?= e($spot['categories_involved'] ?? 'N/A') ?></small>
                                                </td>
                                                <td class="text-center fw-bold text-danger"><?= (int) $spot['incorrect_attempts'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif ($studentId > 0): ?>
                <div class="alert alert-warning">Selected student not found.</div>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

