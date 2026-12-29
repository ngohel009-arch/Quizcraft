<?php
/**
 * Teacher Portal - Manage Quizzes
 * Allows teachers to view, create, and manage their own quizzes and schedules.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_role('Teacher');
require_permission('manage_quizzes');

$currentUser = current_user();
$teacherId = (int) $currentUser['id'];
require_once __DIR__ . '/../includes/quiz_targeting.php';
require_once __DIR__ . '/../includes/exam_security.php';
$targetClasses = class_list();
$allSemesters = get_all_semester_options($conn);
$categories = db_all($conn, 'SELECT id, name FROM categories ORDER BY name');
$approvedAssignments = qc_teacher_approved_assignments($conn, $teacherId);

// Actions (Toggle Status, Delete, Quick Create/Schedule)
$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action) {
    csrf_verify();
    $quizId = (int) ($_POST['id'] ?? 0);

    // Verify teacher owns the quiz before acting on existing quiz
    if ($quizId > 0) {
        $quiz = db_one($conn, 'SELECT * FROM quizzes WHERE id = ? AND created_by = ?', 'ii', [$quizId, $teacherId]);
    } else {
        $quiz = null;
    }

    if ($quiz && $action === 'toggle_status') {
        $newStatus = $quiz['status'] === 'active' ? 'inactive' : 'active';
        if ($newStatus === 'active' && (!qc_validate_quiz_target($conn,$currentUser,(string)$quiz['class']) || empty($quiz['college_id']) || empty($quiz['department_id']))) { set_flash('warning','Edit this quiz and select its target class before publishing.'); redirect(base_url('teacher/quizzes.php')); }
        if ($newStatus === 'active' && !(int)db_scalar($conn,'SELECT COUNT(*) FROM questions WHERE quiz_id=?','i',[$quizId])) { set_flash('warning','Add questions before publishing.'); redirect(base_url('teacher/quizzes.php')); }
        db_exec($conn, 'UPDATE quizzes SET status = ? WHERE id = ?', 'si', [$newStatus, $quizId]);
        $message = 'Quiz status changed to ' . ucfirst($newStatus) . '.';
        if ($newStatus === 'active') {
            if ((int)($quiz['is_scheduled'] ?? 0) === 1) {
                $mailRes = notify_students_scheduled_quiz($conn, $quizId);
                if ($mailRes['sent_count'] > 0) {
                    $message .= ' Notification emails sent to ' . $mailRes['sent_count'] . ' student(s).';
                }
            } else {
                $count = notify_quiz_available($conn, $quizId, $quiz['title'], $quiz['class'] ?? 'All');
                $message .= ' Notification sent to ' . $count . ' eligible student(s).';
            }
        }
        set_flash('success', $message);
    }

    if ($quiz && $action === 'toggle_review') {
        $newReview = ((int)($quiz['allow_student_review'] ?? 0) === 1) ? 0 : 1;
        db_exec($conn, 'UPDATE quizzes SET allow_student_review = ? WHERE id = ?', 'ii', [$newReview, $quizId]);
        if ($newReview === 1) {
            db_exec($conn, 'UPDATE results SET answers_approved = 1, approved_by = ?, approved_at = NOW() WHERE quiz_id = ? AND (answers_approved = 0 OR answers_approved IS NULL)', 'ii', [$teacherId, $quizId]);
            require_once __DIR__ . '/../includes/notifications.php';
            $resultsToNotify = db_all($conn, 'SELECT DISTINCT user_id FROM results WHERE quiz_id = ?', 'i', [$quizId]);
            foreach ($resultsToNotify as $rn) {
                notify_user(
                    $conn,
                    (int)$rn['user_id'],
                    '📋 Quiz Solutions Released!',
                    'Your teacher has released the solutions and allowed review of right and wrong MCQs for "' . ($quiz['title'] ?? 'Quiz') . '".',
                    base_url('results.php'),
                    'success'
                );
            }
            set_flash('success', 'Right & wrong MCQ solutions are now visible to students for "' . e($quiz['title']) . '".');
        } else {
            db_exec($conn, 'UPDATE results SET answers_approved = 0, approved_by = NULL, approved_at = NULL WHERE quiz_id = ?', 'i', [$quizId]);
            set_flash('info', 'MCQ solutions have been locked and withheld from students for "' . e($quiz['title']) . '".');
        }
        redirect(base_url('teacher/quizzes.php'));
        exit;
    }

    if ($quiz && $action === 'delete') {
        qc_assert_quiz_editable($conn,$quizId);
        db_exec($conn, 'DELETE FROM questions WHERE quiz_id = ?', 'i', [$quizId]);
        db_exec($conn, 'DELETE FROM quizzes WHERE id = ?', 'i', [$quizId]);
        audit_log($conn, 'QUIZ_DELETED_TEACHER', $teacherId, 'quiz', $quizId);
        set_flash('success', 'Quiz deleted successfully.');
    }

    // Quick Create Scheduled/Standard Quiz from Teacher Portal
    if ($action === 'create_quiz') {
        $title = clean_input($_POST['title'] ?? '');
        $description = clean_input($_POST['description'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $difficulty = clean_input($_POST['difficulty'] ?? 'Medium');
        $timerMinutes = max(1, (int)($_POST['timer_minutes'] ?? 30));
        $passPercentage = max(0, min(100, (int)($_POST['pass_percentage'] ?? 40)));
        $status = 'inactive'; // Publish only after questions have been added.
        $allowStudentReview = !empty($_POST['allow_student_review']) ? 1 : 0;
        $examSecuritySettings = qc_exam_security_settings($_POST, qc_exam_security_defaults());

        $isScheduled = !empty($_POST['is_scheduled']) ? 1 : 0;
        $targetSemester = clean_input($_POST['target_semester'] ?? '');
        $scheduleStart = clean_input($_POST['schedule_start'] ?? '');
        $scheduleEnd = clean_input($_POST['schedule_end'] ?? '');

        $errors = [];
        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        $sessionIdVal = null;
        $semesterIdVal = null;
        $subjectIdVal = null;
        $classVal = clean_input($_POST['class'] ?? '');
        if ($assignmentId > 0) {
            $chosenAssign = null;
            foreach ($approvedAssignments as $aa) {
                if ((int)$aa['id'] === $assignmentId) {
                    $chosenAssign = $aa;
                    break;
                }
            }
            if (!$chosenAssign) {
                $errors[] = 'You are not approved for the selected semester and subject.';
            } else {
                $sessionIdVal = (int)$chosenAssign['session_id'];
                $semesterIdVal = (int)$chosenAssign['semester_id'];
                $subjectIdVal = (int)$chosenAssign['subject_id'];
                $semRow = qc_get_semester($conn, $semesterIdVal);
                $classVal = $semRow ? qc_semester_class_label($conn, $semRow) : $chosenAssign['semester_name'];
            }
        }
        if (!qc_validate_quiz_target($conn, $currentUser, $classVal)) $errors[] = 'Select an active target class and ensure your account has a college and department.';
        if (!in_array($difficulty, ['Easy','Medium','Hard'], true)) $errors[] = 'Invalid difficulty.';
        if ($categoryId > 0 && !db_one($conn, 'SELECT id FROM categories WHERE id=?', 'i', [$categoryId])) $errors[] = 'Invalid category.';
        if ($title === '') $errors[] = 'Quiz title is required.';
        if ($categoryId <= 0) $errors[] = 'Please select a category.';

        if ($isScheduled) {
            $targetSemester = $classVal;
            if (empty($scheduleStart)) $errors[] = 'Start date & time is required.';
            if (empty($scheduleEnd)) $errors[] = 'End date & time is required.';
            if (!empty($scheduleStart) && !empty($scheduleEnd) && strtotime($scheduleStart) >= strtotime($scheduleEnd)) {
                $errors[] = 'Start time cannot be after or equal to end time.';
            }
        }

        if (empty($errors)) {
            $startSql = $isScheduled && !empty($scheduleStart) ? date('Y-m-d H:i:s', strtotime($scheduleStart)) : null;
            $endSql = $isScheduled && !empty($scheduleEnd) ? date('Y-m-d H:i:s', strtotime($scheduleEnd)) : null;
            // Preserve the selected class independently of scheduling.
            $targetSemVal = $isScheduled ? $targetSemester : null;

            $newQuizId = db_exec(
                $conn,
                'INSERT INTO quizzes 
                 (created_by, category_id, title, description, difficulty, class, timer_minutes, pass_percentage, total_marks, status, allow_student_review, is_scheduled, target_semester, schedule_start, schedule_end, start_date, end_date, timezone, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, "Asia/Kolkata", NOW())',
                'iissssiisiisssss',
                [$teacherId, $categoryId, $title, $description, $difficulty, $classVal, $timerMinutes, $passPercentage, $status, $allowStudentReview, $isScheduled, $targetSemVal, $startSql, $endSql, $startSql, $endSql]
            );

            db_exec($conn,'UPDATE quizzes SET college_id=?, department_id=?, session_id=?, semester_id=?, subject_id=? WHERE id=?','iiiiii',[$currentUser['college_id'],$currentUser['department_id'],$sessionIdVal,$semesterIdVal,$subjectIdVal,$newQuizId]);
            db_exec($conn, 'UPDATE quizzes SET one_question_per_page=?, randomize_questions=?, shuffle_options=?, tab_monitor_enabled=?, tab_monitor_threshold=?, enable_watermark=?, enable_policy_notice=?, enable_webcam=?, require_screen_share=? WHERE id=?', 'iiiiiiiiii', [
                $examSecuritySettings['one_question_per_page'], $examSecuritySettings['randomize_questions'], $examSecuritySettings['shuffle_options'],
                $examSecuritySettings['tab_monitor_enabled'], $examSecuritySettings['tab_monitor_threshold'], $examSecuritySettings['enable_watermark'],
                $examSecuritySettings['enable_policy_notice'], $examSecuritySettings['enable_webcam'], $examSecuritySettings['require_screen_share'], $newQuizId
            ]);
            if ($newQuizId) {
                audit_log($conn, 'QUIZ_CREATED_TEACHER', $teacherId, 'quiz', $newQuizId, 'Created quiz ' . $title);
                $msg = 'Quiz "' . $title . '" created successfully.';

                if ($status === 'active') {
                    if ($isScheduled) {
                        $mailRes = notify_students_scheduled_quiz($conn, $newQuizId);
                        if ($mailRes['sent_count'] > 0) {
                            $msg .= ' Notification emails sent to ' . $mailRes['sent_count'] . ' student(s).';
                        } elseif ($mailRes['failed_count'] > 0) {
                            $msg .= ' (Email delivery notice: ' . e($mailRes['message']) . ')';
                        }
                    } else {
                        $cnt = notify_quiz_available($conn, $newQuizId, $title, $classVal);
                        $msg .= ' Notification sent to ' . $cnt . ' eligible student(s).';
                    }
                }
                set_flash('success', $msg);
                redirect(base_url('teacher/quiz_edit.php?id=' . $newQuizId));
            } else {
                set_flash('danger', 'Failed to create quiz due to database error.');
            }
        } else {
            set_flash('danger', implode(' ', $errors));
        }
    }

    redirect(base_url('teacher/quizzes.php'));
}

// Data Fetching
$search = trim($_GET['q'] ?? '');
$where = ['q.created_by = ?'];
$params = [$teacherId];
$types = 'i';

if ($search !== '') {
    $where[] = '(q.title LIKE ? OR q.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ss';
}

$whereSql = implode(' AND ', $where);

$sql = "
    SELECT
        q.*,
        c.name AS category_name,
        (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS question_count,
        (SELECT COUNT(*) FROM results WHERE quiz_id = q.id) AS attempt_count
    FROM quizzes q
    LEFT JOIN categories c ON c.id = q.category_id
    WHERE $whereSql
    ORDER BY q.created_at DESC
";

$quizzes = db_all($conn, $sql, $types, $params);

$page_title = 'My Quizzes';
portal_header($page_title, 'teacher');
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h3 class="mb-0">My Quizzes</h3>
        <p class="text-muted mb-0 small">Create, schedule, and manage assessments for your students.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 qc-header-actions">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createQuizModal">
            <i class="bi bi-calendar-plus me-1"></i> Create / Schedule Quiz
        </button>
        <a href="<?= e(base_url('teacher/ai_quiz.php')) ?>" class="btn btn-outline-primary">
            <i class="bi bi-magic me-1"></i> AI Generate
        </a>
    </div>
</div>

<div class="qc-card p-0" style="overflow:hidden">
    <!-- Desktop / Tablet Table -->
    <div class="table-responsive d-none d-md-block">
        <table class="qc-table">
            <thead>
                <tr>
                    <th>Quiz</th>
                    <th>Category</th>
                    <th>Target / Sem</th>
                    <th class="text-center">Questions</th>
                    <th class="text-center">Attempts</th>
                    <th>Schedule Window (IST)</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($quizzes)): ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">You have not created any quizzes yet. Click "Create / Schedule Quiz" above to begin.</td></tr>
                <?php else: ?>
                    <?php foreach ($quizzes as $quiz): 
                        $isSched = (int)($quiz['is_scheduled'] ?? 0) === 1;
                        $schedStatus = get_quiz_schedule_status($quiz);
                    ?>
                        <tr>
                            <td style="min-width: 185px;">
                                <div class="fw-bold"><?= e($quiz['title']) ?></div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                    <small class="text-muted">
                                        <?= e(nice_date($quiz['created_at'])) ?>
                                        &middot; <?= (int) $quiz['timer_minutes'] ?>m timer
                                        <?php if ($isSched): ?>
                                            &middot; <span class="text-warning"><i class="bi bi-calendar-check me-1"></i>Scheduled</span>
                                        <?php endif; ?>
                                    </small>
                                    <?php if ((int)($quiz['allow_student_review'] ?? 0) === 1): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size:0.68rem;"><i class="bi bi-unlock-fill me-1"></i>Solutions Visible</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25" style="font-size:0.68rem;"><i class="bi bi-lock-fill me-1"></i>Solutions Withheld</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><span class="badge rounded-pill bg-primary-subtle text-primary"><?= e($quiz['category_name'] ?? '—') ?></span></td>
                            <td>
                                <?php if ($isSched && !empty($quiz['target_semester'])): ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fw-semibold">
                                        <i class="bi bi-mortarboard me-1"></i><?= e($quiz['target_semester']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small"><?= e($quiz['class'] ?: 'All') ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center fw-semibold"><?= (int) $quiz['question_count'] ?></td>
                            <td class="text-center">
                                <a href="<?= e(base_url('teacher/results.php?quiz=' . $quiz['id'])) ?>" class="text-decoration-none fw-semibold">
                                    <?= (int) $quiz['attempt_count'] ?>
                                </a>
                            </td>
                            <td class="small">
                                <?php 
                                $startVal = $quiz['schedule_start'] ?? $quiz['start_date'] ?? null;
                                $endVal = $quiz['schedule_end'] ?? $quiz['end_date'] ?? null;
                                if ($isSched && $startVal && $endVal): ?>
                                    <div class="text-success"><i class="bi bi-play-circle me-1"></i><?= e(nice_date($startVal)) ?></div>
                                    <div class="text-danger"><i class="bi bi-stop-circle me-1"></i><?= e(nice_date($endVal)) ?></div>
                                <?php else: ?>
                                    <span class="text-muted">Always Available</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?= get_quiz_schedule_badge($schedStatus) ?>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <?php $reviewAllowed = ((int)($quiz['allow_student_review'] ?? 0) === 1); ?>
                                    <form method="post" class="d-inline" onsubmit="return confirm('<?= $reviewAllowed ? 'Withhold right/wrong MCQ solutions from students for this quiz?' : 'Allow students to view right and wrong MCQ solutions for this quiz?' ?>')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_review">
                                        <input type="hidden" name="id" value="<?= $quiz['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-<?= $reviewAllowed ? 'success' : 'secondary' ?>" title="<?= $reviewAllowed ? 'Solutions Released: Click to Lock/Withhold' : 'Solutions Withheld: Click to Release Right/Wrong Answers' ?>">
                                            <i class="bi bi-<?= $reviewAllowed ? 'unlock-fill' : 'lock-fill' ?>"></i>
                                        </button>
                                    </form>
                                    <a href="<?= e(base_url('teacher/quiz_edit.php?id=' . $quiz['id'])) ?>" class="btn btn-sm btn-outline-primary" title="Edit Quiz & Schedule"><i class="bi bi-pencil"></i></a>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Change status?')"><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?= $quiz['id'] ?>"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-<?= $quiz['status'] === 'active' ? 'warning' : 'success' ?>" title="<?= $quiz['status'] === 'active' ? 'Deactivate' : 'Activate' ?>"><i class="bi bi-<?= $quiz['status'] === 'active' ? 'pause' : 'play' ?>-fill"></i></button></form>
                                    <a href="<?= e(base_url('teacher/results.php?quiz=' . $quiz['id'])) ?>" class="btn btn-sm btn-outline-info" title="View Results & Analytics"><i class="bi bi-bar-chart"></i></a>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this quiz?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $quiz['id'] ?>"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile Quiz Card List (shown below md breakpoint) -->
    <div class="d-md-none p-3">
        <?php if (empty($quizzes)): ?>
            <div class="text-center py-4 text-muted">
                You have not created any quizzes yet. Click "Create / Schedule Quiz" above to begin.
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($quizzes as $quiz):
                    $isSched = (int)($quiz['is_scheduled'] ?? 0) === 1;
                    $schedStatus = get_quiz_schedule_status($quiz);
                    $reviewAllowed = ((int)($quiz['allow_student_review'] ?? 0) === 1);
                    $startVal = $quiz['schedule_start'] ?? $quiz['start_date'] ?? null;
                    $endVal = $quiz['schedule_end'] ?? $quiz['end_date'] ?? null;
                ?>
                    <article class="qc-mobile-quiz-card border rounded-4 p-3 bg-surface-2">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-bold" style="color:var(--qc-text-heading);line-height:1.35;"><?= e($quiz['title']) ?></div>
                                <small class="text-muted">
                                    <?= e(nice_date($quiz['created_at'])) ?> &middot; <?= (int) $quiz['timer_minutes'] ?>m timer
                                </small>
                            </div>
                            <div class="flex-shrink-0"><?= get_quiz_schedule_badge($schedStatus) ?></div>
                        </div>

                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <span class="badge rounded-pill bg-primary-subtle text-primary"><?= e($quiz['category_name'] ?? '—') ?></span>
                            <?php if ($isSched && !empty($quiz['target_semester'])): ?>
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fw-semibold">
                                    <i class="bi bi-mortarboard me-1"></i><?= e($quiz['target_semester']) ?>
                                </span>
                            <?php else: ?>
                                <span class="badge bg-surface border text-muted"><?= e($quiz['class'] ?: 'All') ?></span>
                            <?php endif; ?>
                            <?php if ($reviewAllowed): ?>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25"><i class="bi bi-unlock-fill me-1"></i>Solutions Visible</span>
                            <?php else: ?>
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25"><i class="bi bi-lock-fill me-1"></i>Solutions Withheld</span>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small text-muted py-2 px-2 rounded-3 bg-surface border mb-2">
                            <span><i class="bi bi-question-circle text-primary me-1"></i><strong><?= (int) $quiz['question_count'] ?></strong> Qs</span>
                            <a href="<?= e(base_url('teacher/results.php?quiz=' . $quiz['id'])) ?>" class="text-decoration-none fw-semibold">
                                <i class="bi bi-people me-1"></i><?= (int) $quiz['attempt_count'] ?> attempts
                            </a>
                        </div>

                        <div class="small text-muted mb-3">
                            <?php if ($isSched && $startVal && $endVal): ?>
                                <span class="text-success"><i class="bi bi-play-circle me-1"></i><?= e(nice_date($startVal)) ?></span>
                                <span class="mx-1">&rarr;</span>
                                <span class="text-danger"><i class="bi bi-stop-circle me-1"></i><?= e(nice_date($endVal)) ?></span>
                            <?php else: ?>
                                <i class="bi bi-infinity me-1"></i>Always Available
                            <?php endif; ?>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= e(base_url('teacher/quiz_edit.php?id=' . $quiz['id'])) ?>" class="btn btn-sm btn-outline-primary flex-grow-1">
                                <i class="bi bi-pencil me-1"></i> Edit
                            </a>
                            <form method="post" class="m-0" onsubmit="return confirm('<?= $reviewAllowed ? 'Withhold right/wrong MCQ solutions from students for this quiz?' : 'Allow students to view right and wrong MCQ solutions for this quiz?' ?>')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_review">
                                <input type="hidden" name="id" value="<?= $quiz['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-<?= $reviewAllowed ? 'success' : 'secondary' ?>" title="<?= $reviewAllowed ? 'Solutions Released: Click to Lock/Withhold' : 'Solutions Withheld: Click to Release Right/Wrong Answers' ?>">
                                    <i class="bi bi-<?= $reviewAllowed ? 'unlock-fill' : 'lock-fill' ?>"></i>
                                </button>
                            </form>
                            <form method="post" class="m-0" onsubmit="return confirm('Change status?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="id" value="<?= $quiz['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-<?= $quiz['status'] === 'active' ? 'warning' : 'success' ?>" title="<?= $quiz['status'] === 'active' ? 'Deactivate' : 'Activate' ?>">
                                    <i class="bi bi-<?= $quiz['status'] === 'active' ? 'pause' : 'play' ?>-fill"></i>
                                </button>
                            </form>
                            <a href="<?= e(base_url('teacher/results.php?quiz=' . $quiz['id'])) ?>" class="btn btn-sm btn-outline-info" title="View Results &amp; Analytics">
                                <i class="bi bi-bar-chart"></i>
                            </a>
                            <form method="post" class="m-0" onsubmit="return confirm('Delete this quiz?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $quiz['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Create / Schedule Quiz -->
<div class="modal fade" id="createQuizModal" tabindex="-1" aria-labelledby="createQuizModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content qc-card">
            <div class="modal-header border-bottom border-surface">
                <h5 class="modal-title fw-bold" id="createQuizModalLabel"><i class="bi bi-calendar-plus text-warning me-2"></i>Create & Schedule Quiz</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?= e(base_url('teacher/quizzes.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_quiz">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-bold small">Quiz Title *</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Physics Unit 1" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Category *</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold small">Difficulty</label>
                            <select name="difficulty" class="form-select">
                                <option value="Easy">Easy</option>
                                <option value="Medium" selected>Medium</option>
                                <option value="Hard">Hard</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-bold small">Timer (Minutes)</label>
                            <input type="number" name="timer_minutes" class="form-control" value="30" min="1" required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-bold small">Pass Percentage (%)</label>
                            <input type="number" name="pass_percentage" class="form-control" value="40" min="0" max="100" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small">Description</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Instructions or topic summary for students..."></textarea>
                        </div>

                        <?php if ($approvedAssignments): ?>
                        <div class="col-12">
                            <label for="quizAssignmentId" class="form-label fw-bold">Approved Semester &amp; Subject</label>
                            <select id="quizAssignmentId" name="assignment_id" class="form-select">
                                <option value="0">-- Optional: Link to Approved Semester &amp; Subject --</option>
                                <?php foreach ($approvedAssignments as $aa): ?>
                                    <option value="<?= (int)$aa['id'] ?>"><?= e($aa['semester_name'] . ' · ' . $aa['subject_name'] . ' (' . $aa['session_name'] . ')') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Linking sets the quiz session, semester, and subject automatically.</small>
                        </div>
                        <?php endif; ?>
                        <div class="col-12"><label for="quizTargetClass" class="form-label fw-bold">Target class / section *</label>
                        <select id="quizTargetClass" name="class" class="form-select" required><option value="">Select a class</option>
                        <?php foreach ($targetClasses as $targetClass): ?><option value="<?= e($targetClass) ?>" <?= (($currentUser['class'] ?? '') === $targetClass) ? 'selected' : '' ?>><?= e($targetClass) ?></option><?php endforeach; ?></select>
                        <small class="text-muted">Visible only to this class in your department and college, and to you as its creator.</small></div>
                        <!-- Scheduling Toggle & Fields -->
                        <div class="col-12">
                            <div class="p-3 rounded-3 border bg-surface-2">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div>
                                        <h6 class="fw-bold mb-0 text-white"><i class="bi bi-clock-history text-warning me-1"></i> Quiz Availability & Scheduling</h6>
                                        <small class="text-muted">Restrict access by semester and date/time window (Asia/Kolkata IST)</small>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_scheduled" value="1" id="tEnableSchedule" checked onchange="document.getElementById('tScheduleBox').style.display = this.checked ? 'flex' : 'none'">
                                        <label class="form-check-label fw-semibold small" for="tEnableSchedule">Enable Scheduling</label>
                                    </div>
                                </div>
                                <div class="row g-3" id="tScheduleBox">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label fw-bold small">Start Date & Time (IST) *</label>
                                        <input type="datetime-local" name="schedule_start" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label fw-bold small">End Date & Time (IST) *</label>
                                        <input type="datetime-local" name="schedule_end" class="form-control form-control-sm">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Solution & MCQ Review Visibility Setting -->
                        <div class="col-12">
                            <div class="p-3 rounded-3 border bg-surface-2">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <h6 class="fw-bold mb-0 text-white"><i class="bi bi-eye-slash text-info me-1"></i> Solution &amp; MCQ Review Visibility</h6>
                                        <small class="text-muted">Allow students to see right and wrong MCQs immediately after submitting.</small>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="allow_student_review" value="1" id="tAllowReview">
                                        <label class="form-check-label fw-semibold small" for="tAllowReview">Allow Instant Review</label>
                                    </div>
                                </div>
                                <div class="form-text small mt-2">
                                    <i class="bi bi-info-circle me-1"></i> When unchecked (default), right/wrong MCQs are withheld from students. You can release solutions at any time from your dashboard.
                                </div>
                            </div>
                        </div>

                        <?php $qcSecurityFormValues = $examSecuritySettings ?? qc_exam_security_defaults(); $qcSecurityPrefix = 'teacherCreateSecurity'; include __DIR__ . '/../includes/exam_security_settings_fields.php'; ?>
                        <div class="col-12"><div class="alert alert-info mb-0">New quizzes are saved as drafts. Add questions, then publish from My quizzes.</div></div>
                    </div>
                </div>
                <div class="modal-footer border-top border-surface">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-arrow-right-circle me-1"></i> Create & Add Questions</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php portal_footer(); ?>
