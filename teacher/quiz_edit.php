<?php
/**
 * admin_quiz_edit.php
 * Edit quiz + Add questions from Question Bank (with filters)
 * Class is selectable from classes table
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Teacher');
require_permission('manage_quizzes');

require_once __DIR__ . '/../includes/quiz_targeting.php';
require_once __DIR__ . '/../includes/exam_security.php';
$errors   = [];
$success  = '';
$quiz_id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($quiz_id <= 0) {
    redirect(base_url('teacher/quizzes.php'));
}

// Load quiz
$quiz = db_one($conn, 'SELECT * FROM quizzes WHERE id = ?', 'i', [$quiz_id]);
if (!$quiz || (int)$quiz['created_by'] !== (int)current_user()['id']) {
    redirect(base_url('teacher/quizzes.php'));
}

// Load current questions of this quiz
$questions = db_all($conn, 'SELECT * FROM questions WHERE quiz_id = ? ORDER BY id ASC', 'i', [$quiz_id]);
$attemptsTableCount = (int)db_scalar($conn, 'SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id=?', 'i', [$quiz_id]);
$resultsTableCount  = (int)db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE quiz_id=?', 'i', [$quiz_id]);
$hasHistory   = $attemptsTableCount > 0 || $resultsTableCount > 0;
$attemptCount = max($attemptsTableCount, $resultsTableCount);

// Helper function for question form fields, used in modals
require_once __DIR__ . '/question_form_helper.php';


// Load categories & subjects
$categories = db_all($conn, 'SELECT id, name FROM categories ORDER BY name');
$subjects   = db_all($conn, 'SELECT id, name, department_id FROM subjects ORDER BY name');
$categoryName = '';
foreach ($categories as $catItem) {
    if ((int)$catItem['id'] === (int)($quiz['category_id'] ?? 0)) {
        $categoryName = $catItem['name'];
        break;
    }
}
$subjectName = '';
foreach ($subjects as $subItem) {
    if ((int)$subItem['id'] === (int)($quiz['subject_id'] ?? 0)) {
        $subjectName = $subItem['name'];
        break;
    }
}

// Active workspace tab persistence
$activeTab = $_POST['active_tab'] ?? ($_GET['tab'] ?? '');
if (!in_array($activeTab, ['settings', 'questions', 'bank'], true)) {
    $hasBankFilter = (int)($_GET['bank_category'] ?? 0) > 0
        || trim((string)($_GET['bank_difficulty'] ?? '')) !== ''
        || trim((string)($_GET['bank_q'] ?? '')) !== '';
    $activeTab = $hasBankFilter ? 'bank' : 'settings';
}

// Load classes (for dropdown)
$classes = db_all($conn, 'SELECT label AS name FROM classes WHERE status = "active" ORDER BY sort_order, name');
$allSemesters = get_all_semester_options($conn);

// ---------- QUESTION BANK FILTERS ----------
$bank_category   = (int)($_GET['bank_category'] ?? 0);
$bank_difficulty = $_GET['bank_difficulty'] ?? '';
$bank_search     = trim($_GET['bank_q'] ?? '');

$bankWhere  = ['q.quiz_id != ?', 'qz.created_by = ' . (int)current_user()['id']];
$bankParams = [$quiz_id];
$bankTypes  = 'i';

if ($bank_category > 0) {
    $bankWhere[]  = 'qz.category_id = ?';
    $bankParams[] = $bank_category;
    $bankTypes   .= 'i';
}
if (in_array($bank_difficulty, ['Easy', 'Medium', 'Hard'])) {
    $bankWhere[]  = 'qz.difficulty = ?';
    $bankParams[] = $bank_difficulty;
    $bankTypes   .= 's';
}
if ($bank_search !== '') {
    $bankWhere[]  = '(q.question_text LIKE ? OR q.option_a LIKE ? OR q.option_b LIKE ? OR qz.title LIKE ?)';
    $like = '%' . $bank_search . '%';
    $bankParams[] = $like;
    $bankParams[] = $like;
    $bankParams[] = $like;
    $bankParams[] = $like;
    $bankTypes   .= 'ssss';
}

$bankWhereSql = implode(' AND ', $bankWhere);

$bankQuestions = db_all($conn, "
    SELECT q.*, qz.title AS quiz_title, qz.difficulty AS quiz_difficulty, c.name AS category_name
    FROM questions q
    JOIN quizzes qz ON qz.id = q.quiz_id
    LEFT JOIN categories c ON c.id = qz.category_id
    WHERE $bankWhereSql
    ORDER BY qz.title ASC, q.id DESC
", $bankTypes, $bankParams);

// ---------- ACTIONS ----------
$action = $_POST['action'] ?? '';
if ($action !== '') {
    csrf_verify();
    if ($action === 'duplicate_quiz') {
        $conn->begin_transaction();
        try {
            $newQuizId = db_exec(
                $conn,
                'INSERT INTO quizzes (created_by, category_id, title, description, difficulty, class, timer_minutes, pass_percentage, total_marks, status, allow_student_review, is_scheduled, target_semester, attempt_limit, college_id, department_id, session_id, semester_id, subject_id, one_question_per_page, randomize_questions, shuffle_options, tab_monitor_enabled, tab_monitor_threshold, enable_watermark, enable_policy_notice, enable_webcam, require_screen_share, created_at)
                 SELECT ?, category_id, CONCAT(title, " (Copy)"), description, difficulty, class, timer_minutes, pass_percentage, total_marks, "inactive", allow_student_review, is_scheduled, target_semester, attempt_limit, college_id, department_id, session_id, semester_id, subject_id, one_question_per_page, randomize_questions, shuffle_options, tab_monitor_enabled, tab_monitor_threshold, enable_watermark, enable_policy_notice, enable_webcam, require_screen_share, NOW()
                 FROM quizzes WHERE id = ?',
                'ii',
                [(int)current_user()['id'], $quiz_id]
            );
            db_exec(
                $conn,
                'INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks)
                 SELECT ?, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks
                 FROM questions WHERE quiz_id = ? ORDER BY id ASC',
                'ii',
                [$newQuizId, $quiz_id]
            );
            $conn->commit();
            audit_log($conn, 'QUIZ_DUPLICATED_TEACHER', (int)current_user()['id'], 'quiz', $newQuizId, "Duplicated from Quiz #$quiz_id");
            set_flash('success', 'Created an editable draft copy of "' . e($quiz['title']) . '". You can now modify questions freely.');
            redirect(base_url('teacher/quiz_edit.php?id=' . $newQuizId));
        } catch (Throwable $dupErr) {
            $conn->rollback();
            $errors[] = 'Could not duplicate quiz: ' . $dupErr->getMessage();
        }
    }
    // Quiz configuration can change safely because active attempts use immutable settings snapshots.
    if (!in_array($action, ['save_quiz', 'duplicate_quiz'], true)) qc_assert_quiz_editable($conn,$quiz_id);
}

// When any attempt/result exists, permit only security-setting changes. Other quiz
// metadata, scoring and question edits stay locked to preserve completed assessments.
if ($action === 'save_quiz') {
    $hasHistory = (int)db_scalar($conn, 'SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id=?', 'i', [$quiz_id]) > 0
        || (int)db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE quiz_id=?', 'i', [$quiz_id]) > 0;
    if ($hasHistory) {
        $examSecuritySettings = qc_exam_security_settings($_POST, qc_exam_security_from_quiz($quiz));
        db_exec($conn, 'UPDATE quizzes SET one_question_per_page=?, randomize_questions=?, shuffle_options=?, tab_monitor_enabled=?, tab_monitor_threshold=?, enable_watermark=?, enable_policy_notice=?, enable_webcam=?, require_screen_share=? WHERE id=?', 'iiiiiiiiii', [
            $examSecuritySettings['one_question_per_page'], $examSecuritySettings['randomize_questions'], $examSecuritySettings['shuffle_options'],
            $examSecuritySettings['tab_monitor_enabled'], $examSecuritySettings['tab_monitor_threshold'], $examSecuritySettings['enable_watermark'],
            $examSecuritySettings['enable_policy_notice'], $examSecuritySettings['enable_webcam'], $examSecuritySettings['require_screen_share'], $quiz_id
        ]);
        audit_log($conn, 'QUIZ_SECURITY_SETTINGS_UPDATED', (int)current_user()['id'], 'quiz', $quiz_id, 'Updated settings for future attempts; existing attempts remain unchanged.');
        set_flash('success', 'Examination security settings saved for future attempts. Existing attempts keep their original settings; quiz details, scoring and questions remain locked.');
        redirect(base_url('teacher/quiz_edit.php?id=' . $quiz_id));
    }
}

// 1. Update Quiz Settings
if ($action === 'save_quiz') {
    $title           = clean_input($_POST['title'] ?? '');
    $description     = clean_input($_POST['description'] ?? '');
    $category_id     = (int)($_POST['category_id'] ?? 0);
    $difficulty      = clean_input($_POST['difficulty'] ?? 'Medium');
    $class           = clean_input($_POST['class'] ?? '');
    $timer_minutes   = max(1, (int)($_POST['timer_minutes'] ?? 30));
    $pass_percentage = max(0, min(100, (int)($_POST['pass_percentage'] ?? 40)));
    $status          = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'inactive';
    
    // Scheduling fields
    $is_scheduled    = !empty($_POST['is_scheduled']) ? 1 : 0;
    $target_semester = $class;
    $schedule_start  = clean_input($_POST['schedule_start'] ?? '');
    $schedule_end    = clean_input($_POST['schedule_end'] ?? '');
    $allow_student_review = !empty($_POST['allow_student_review']) ? 1 : 0;
    $learning_enabled     = (!empty($_POST['learning_enabled']) && empty($_POST['is_scheduled'])) ? 1 : 0;
    $examSecuritySettings = qc_exam_security_settings($_POST, qc_exam_security_from_quiz($quiz));
    $attemptLimit=max(0,min(100,(int)($_POST['attempt_limit']??0)));
    $subjectId=(int)($_POST['subject_id']??0);
    $subject=$subjectId?db_one($conn,'SELECT * FROM subjects WHERE id=?','i',[$subjectId]):null;
    if ($subjectId && (!$subject || (has_role('Teacher') && (
        (!empty($subject['department_id']) && (int)$subject['department_id'] !== (int)current_user()['department_id'])
        || (qc_teacher_approved_assignments($conn, (int)current_user()['id']) && !qc_teacher_can_access_semester_subject($conn, (int)current_user()['id'], (int)($subject['semester_id'] ?? 0), $subjectId))
    )))) $errors[]='Invalid or unapproved subject assignment.';

    if (!qc_validate_quiz_target($conn, current_user(), $class)) $errors[] = 'Select an active target class.';
    if ($status === 'active' && !$questions) $errors[] = 'Add questions before publishing.';
    if (!in_array($difficulty, ['Easy','Medium','Hard'], true)) $errors[] = 'Invalid difficulty.';
    if ($title === '')     $errors[] = 'Quiz title is required.';
    if ($category_id <= 0) $errors[] = 'Please select a category.';

    if ($is_scheduled) {
        if (empty($target_semester)) {
            $errors[] = 'Target semester must be selected when scheduling is enabled.';
        }
        if (empty($schedule_start)) {
            $errors[] = 'Schedule start date & time is required.';
        }
        if (empty($schedule_end)) {
            $errors[] = 'Schedule end date & time is required.';
        }
        if (!empty($schedule_start) && !empty($schedule_end)) {
            $startTs = strtotime($schedule_start);
            $endTs = strtotime($schedule_end);
            if ($startTs === false || $endTs === false) {
                $errors[] = 'Invalid schedule date format.';
            } elseif ($startTs >= $endTs) {
                $errors[] = 'Schedule start date/time cannot be after or equal to end date/time.';
            }
        }
    }

    if (empty($errors)) {
        $wasActive = ($quiz['status'] === 'active');
        $wasScheduled = (int)($quiz['is_scheduled'] ?? 0) === 1;
        $startSql = (!empty($schedule_start)) ? date('Y-m-d H:i:s', strtotime($schedule_start)) : null;
        $endSql = (!empty($schedule_end)) ? date('Y-m-d H:i:s', strtotime($schedule_end)) : null;
        $targetSemVal = $is_scheduled ? $target_semester : null;
        $classVal = $class;
        $targetSemVal = $is_scheduled ? $class : null;

        db_exec($conn,
            'UPDATE quizzes SET category_id=?, title=?, description=?, difficulty=?, class=?, timer_minutes=?, pass_percentage=?, status=?, allow_student_review=?, is_scheduled=?, target_semester=?, schedule_start=?, schedule_end=?, start_date=?, end_date=?, timezone="Asia/Kolkata" WHERE id=?',
            'issssiisiisssssi',
            [$category_id, $title, $description, $difficulty, $classVal, $timer_minutes, $pass_percentage, $status, $allow_student_review, $is_scheduled, $targetSemVal, $startSql, $endSql, $startSql, $endSql, $quiz_id]
        );

        db_exec($conn, 'UPDATE quizzes SET attempt_limit=?, subject_id=?, semester_id=?, learning_enabled=? WHERE id=?', 'iiiii', [$attemptLimit, $subjectId?:null, $subject['semester_id']??null, $learning_enabled, $quiz_id]);
        db_exec($conn, 'UPDATE quizzes SET one_question_per_page=?, randomize_questions=?, shuffle_options=?, tab_monitor_enabled=?, tab_monitor_threshold=?, enable_watermark=?, enable_policy_notice=?, enable_webcam=?, require_screen_share=? WHERE id=?', 'iiiiiiiiii', [
            $examSecuritySettings['one_question_per_page'], $examSecuritySettings['randomize_questions'], $examSecuritySettings['shuffle_options'],
            $examSecuritySettings['tab_monitor_enabled'], $examSecuritySettings['tab_monitor_threshold'], $examSecuritySettings['enable_watermark'],
            $examSecuritySettings['enable_policy_notice'], $examSecuritySettings['enable_webcam'], $examSecuritySettings['require_screen_share'], $quiz_id
        ]);
        db_exec($conn, 'UPDATE quizzes SET college_id=?,department_id=? WHERE id=?', 'iii', [current_user()['college_id'],current_user()['department_id'],$quiz_id]);
        $notificationMsg = '';
        if ($status === 'active') {
            if ($is_scheduled) {
                // If it became active or schedule dates changed, notify eligible students
                $mailRes = notify_students_scheduled_quiz($conn, $quiz_id);
                if ($mailRes['sent_count'] > 0) {
                    $notificationMsg = ' Notification email sent to ' . $mailRes['sent_count'] . ' student(s).';
                } elseif ($mailRes['failed_count'] > 0) {
                    $notificationMsg = ' (Note: Email error: ' . e($mailRes['message']) . ')';
                }
            } elseif (!$wasActive) {
                $count = notify_quiz_available($conn, $quiz_id, $title, $class);
                $notificationMsg = ' Notification sent to ' . $count . ' eligible student(s).';
            }
        }

        $success = 'Quiz settings updated successfully.' . $notificationMsg;
        $quiz = db_one($conn, 'SELECT * FROM quizzes WHERE id = ?', 'i', [$quiz_id]);
    }
}

// 2. Delete Question from this quiz
if ($action === 'delete_question') {
    $q_id = (int)($_POST['question_id'] ?? 0);
    if ($q_id > 0) {
        db_exec($conn, 'DELETE FROM questions WHERE id = ? AND quiz_id = ?', 'ii', [$q_id, $quiz_id]);
        $total = (int) db_scalar($conn, 'SELECT COALESCE(SUM(marks),0) FROM questions WHERE quiz_id = ?', 'i', [$quiz_id]);
        db_exec($conn, 'UPDATE quizzes SET total_marks = ? WHERE id = ?', 'ii', [$total, $quiz_id]);
        $success = 'Question removed from this quiz.';
        $activeTab = 'questions';
        $questions = db_all($conn, 'SELECT * FROM questions WHERE quiz_id = ? ORDER BY id ASC', 'i', [$quiz_id]);
        $quiz = db_one($conn, 'SELECT * FROM quizzes WHERE id = ?', 'i', [$quiz_id]);
    }
}

// 3. Import from Question Bank
if ($action === 'import_bank') {
    $selected = $_POST['bank_ids'] ?? [];

    if (empty($selected)) {
        $errors[] = 'Please select at least one question.';
    } else {
        $imported = 0;
        foreach ($selected as $bankId) {
            $bankId = (int)$bankId;
            $src = db_one($conn, 'SELECT * FROM questions WHERE id = ?', 'i', [$bankId]);
            if (!$src || !db_one($conn, 'SELECT id FROM quizzes WHERE id = ? AND created_by = ?', 'ii', [(int)$src['quiz_id'], (int)current_user()['id']])) continue;

            db_exec($conn,
                'INSERT INTO questions 
                 (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'isssssssii',
                [
                    $quiz_id,
                    $src['question_text'],
                    $src['option_a'],
                    $src['option_b'],
                    $src['option_c'],
                    $src['option_d'],
                    $src['correct_option'],
                    $src['explanation'],
                    $src['marks'],
                    $src['negative_marks'] ?? 0
                ]
            );
            $imported++;
        }

        if ($imported > 0) {
            $total = (int) db_scalar($conn, 'SELECT COALESCE(SUM(marks),0) FROM questions WHERE quiz_id = ?', 'i', [$quiz_id]);
            db_exec($conn, 'UPDATE quizzes SET total_marks = ? WHERE id = ?', 'ii', [$total, $quiz_id]);
            $success = "$imported question(s) added from Question Bank.";
            $activeTab = 'questions';
            $questions = db_all($conn, 'SELECT * FROM questions WHERE quiz_id = ? ORDER BY id ASC', 'i', [$quiz_id]);
            $quiz = db_one($conn, 'SELECT * FROM quizzes WHERE id = ?', 'i', [$quiz_id]);
        }
    }
}

// 4. Update a single question via modal
if ($action === 'update_question') {
    $q_id    = (int) ($_POST['question_id'] ?? 0);
    $text    = trim($_POST['question_text'] ?? '');
    $a       = trim($_POST['option_a'] ?? '');
    $b       = trim($_POST['option_b'] ?? '');
    $c       = trim($_POST['option_c'] ?? '');
    $d       = trim($_POST['option_d'] ?? '');
    $correct = in_array($_POST['correct_option'] ?? '', ['A', 'B', 'C', 'D'], true) ? $_POST['correct_option'] : 'A';
    $expl    = trim($_POST['explanation'] ?? '');
    $marks   = max(1, (int) ($_POST['marks'] ?? 1));
    $negMarks = max(0, (int) ($_POST['negative_marks'] ?? 0));

    if ($q_id > 0 && $text !== '') {
        db_exec(
            $conn,
            'UPDATE questions SET question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, explanation=?, marks=?, negative_marks=? WHERE id=? AND quiz_id=?',
            'sssssssiiii',
            [$text, $a, $b, $c, $d, $correct, $expl, $marks, $negMarks, $q_id, $quiz_id]
        );
        $total = (int) db_scalar($conn, 'SELECT COALESCE(SUM(marks),0) FROM questions WHERE quiz_id = ?', 'i', [$quiz_id]);
        db_exec($conn, 'UPDATE quizzes SET total_marks = ? WHERE id = ?', 'ii', [$total, $quiz_id]);
        $success = 'Question updated successfully.';
        $activeTab = 'questions';
        $questions = db_all($conn, 'SELECT * FROM questions WHERE quiz_id = ? ORDER BY id ASC', 'i', [$quiz_id]);
        $quiz = db_one($conn, 'SELECT * FROM quizzes WHERE id = ?', 'i', [$quiz_id]);
    }
}

$page_title = 'Edit Quiz · ' . ($quiz['title'] ?? 'Quiz Studio');
$pageTitle = 'Edit Quiz';
require_once __DIR__ . '/../includes/header.php';

$isSched = (int)($quiz['is_scheduled'] ?? 0) === 1;
$startVal = !empty($quiz['schedule_start']) ? date('Y-m-d\TH:i', strtotime($quiz['schedule_start'])) : (!empty($quiz['start_date']) ? date('Y-m-d\TH:i', strtotime($quiz['start_date'])) : '');
$endVal = !empty($quiz['schedule_end']) ? date('Y-m-d\TH:i', strtotime($quiz['schedule_end'])) : (!empty($quiz['end_date']) ? date('Y-m-d\TH:i', strtotime($quiz['end_date'])) : '');
$quizDiffClass = match($quiz['difficulty'] ?? 'Medium') {
    'Easy' => 'is-success',
    'Hard' => 'is-danger',
    default => 'is-warning',
};
$hasBankFilterActive = ($bank_search !== '' || $bank_category > 0 || $bank_difficulty !== '');
?>

<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">
            <!-- Hero Header -->
            <section class="qc-qstudio-hero mb-4">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                    <div class="min-w-0 flex-grow-1">
                        <div class="qc-qstudio-breadcrumb">
                            <a href="<?= e(base_url('teacher/quizzes.php')) ?>"><i class="bi bi-journal-text me-1"></i>My Quizzes</a>
                            <i class="bi bi-chevron-right opacity-50"></i>
                            <span>Quiz #<?= (int)$quiz['id'] ?></span>
                            <?php if ($hasHistory): ?>
                                <span class="qc-qstudio-chip is-warning ms-1"><i class="bi bi-lock-fill"></i> Locked</span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <h1 class="qc-qstudio-title mb-0"><?= e($quiz['title']) ?></h1>
                            <?php if (($quiz['status'] ?? '') === 'active'): ?>
                                <span class="qc-qstudio-chip is-success"><i class="bi bi-broadcast"></i> Active</span>
                            <?php else: ?>
                                <span class="qc-qstudio-chip"><i class="bi bi-file-earmark"></i> Draft</span>
                            <?php endif; ?>
                            <?= get_quiz_schedule_badge(get_quiz_schedule_status($quiz)) ?>
                            <span class="qc-qstudio-chip <?= $quizDiffClass ?>"><?= e($quiz['difficulty'] ?? 'Medium') ?></span>
                        </div>
                        <div class="qc-qstudio-meta">
                            <span class="qc-qstudio-meta-item"><i class="bi bi-calendar3"></i> Created <?= date('d M Y', strtotime($quiz['created_at'])) ?></span>
                            <?php if ($categoryName !== ''): ?>
                                <span class="qc-qstudio-meta-item"><i class="bi bi-folder2-open"></i> <?= e($categoryName) ?></span>
                            <?php endif; ?>
                            <?php if ($subjectName !== ''): ?>
                                <span class="qc-qstudio-meta-item"><i class="bi bi-book"></i> <?= e($subjectName) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($quiz['class'])): ?>
                                <span class="qc-qstudio-meta-item"><i class="bi bi-mortarboard"></i> <?= e($quiz['class']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="qc-qstudio-actions">
                        <?php if (!$hasHistory): ?>
                            <a class="btn qc-btn" href="<?= e(base_url('teacher/questions.php?quiz=' . $quiz_id)) ?>">
                                <i class="bi bi-plus-lg me-1"></i> Add Questions
                            </a>
                        <?php endif; ?>
                        <a href="<?= e(base_url('quiz_preview.php?id=' . $quiz['id'])) ?>" class="btn qc-btn-ghost" target="_blank">
                            <i class="bi bi-eye me-1"></i> Preview
                        </a>
                        <a href="<?= e(base_url('teacher/results.php?quiz=' . $quiz['id'])) ?>" class="btn btn-outline-warning">
                            <i class="bi bi-bar-chart-line me-1"></i> Results
                        </a>
                        <form method="post" class="d-inline m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="duplicate_quiz">
                            <button type="submit" class="btn <?= $hasHistory ? 'qc-btn' : 'qc-btn-ghost' ?>">
                                <i class="bi bi-copy me-1"></i> Duplicate
                            </button>
                        </form>
                        <a href="<?= e(base_url('teacher/quizzes.php')) ?>" class="btn qc-btn-ghost" title="Back to My Quizzes">
                            <i class="bi bi-arrow-left me-1"></i> Back
                        </a>
                    </div>
                </div>

                <!-- KPI Strip -->
                <div class="qc-qstudio-kpi-grid">
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-teal"><i class="bi bi-list-check"></i></div>
                        <div class="min-w-0">
                            <div class="qc-qstudio-kpi-val"><?= count($questions) ?></div>
                            <div class="qc-qstudio-kpi-label">Questions</div>
                        </div>
                    </div>
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-indigo"><i class="bi bi-award"></i></div>
                        <div class="min-w-0">
                            <div class="qc-qstudio-kpi-val"><?= (int)$quiz['total_marks'] ?></div>
                            <div class="qc-qstudio-kpi-label">Total Marks</div>
                        </div>
                    </div>
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-amber"><i class="bi bi-stopwatch"></i></div>
                        <div class="min-w-0">
                            <div class="qc-qstudio-kpi-val"><?= (int)$quiz['timer_minutes'] ?>m &middot; <?= (int)$quiz['pass_percentage'] ?>%</div>
                            <div class="qc-qstudio-kpi-label">Timer &middot; Pass</div>
                        </div>
                    </div>
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-emerald"><i class="bi bi-people"></i></div>
                        <div class="min-w-0">
                            <div class="qc-qstudio-kpi-val"><?= $attemptCount ?></div>
                            <div class="qc-qstudio-kpi-label">Attempts</div>
                        </div>
                    </div>
                </div>
            </section>

            <?php if ($flash = get_flash()): ?>
                <div class="alert alert-<?= e($flash['type']) ?> border-0 shadow-sm mb-4 rounded-3">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($hasHistory): ?>
                <div class="qc-qstudio-lock mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="qc-qstudio-lock-icon"><i class="bi bi-shield-lock-fill"></i></div>
                        <div>
                            <h6 class="fw-bold mb-1">Questions &amp; Scoring Locked (<?= $attemptCount ?> Attempt<?= $attemptCount === 1 ? '' : 's' ?> Recorded)</h6>
                            <div class="small text-muted">To keep existing student results intact, metadata, scoring, and questions are read-only. You can still update <strong>Exam Security Settings</strong> for future attempts, or duplicate this quiz to edit freely.</div>
                        </div>
                    </div>
                    <form method="post" class="m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="duplicate_quiz">
                        <button type="submit" class="btn qc-btn">
                            <i class="bi bi-copy me-1"></i> Duplicate &amp; Edit Copy
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success border-0 shadow-sm mb-4 rounded-3">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $success ?>
                </div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="alert alert-danger border-0 shadow-sm mb-4 rounded-3">
                    <?php foreach ($errors as $err): ?>
                        <div><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Workspace Navigation Tabs -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <ul class="nav qc-qstudio-tabs" id="quizStudioTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?= $activeTab === 'settings' ? 'active' : '' ?>" id="tab-settings-btn" data-bs-toggle="pill" data-bs-target="#tab-settings" type="button" role="tab" data-tab-name="settings">
                            <i class="bi bi-sliders"></i> Settings &amp; Security
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?= $activeTab === 'questions' ? 'active' : '' ?>" id="tab-questions-btn" data-bs-toggle="pill" data-bs-target="#tab-questions" type="button" role="tab" data-tab-name="questions">
                            <i class="bi bi-list-check"></i> Questions
                            <span class="qc-tab-count"><?= count($questions) ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?= $activeTab === 'bank' ? 'active' : '' ?>" id="tab-bank-btn" data-bs-toggle="pill" data-bs-target="#tab-bank" type="button" role="tab" data-tab-name="bank">
                            <i class="bi bi-collection"></i> Question Bank
                            <span class="qc-tab-count"><?= count($bankQuestions) ?></span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="quizStudioTabContent">
                <!-- ===================== TAB 1: SETTINGS & SECURITY ===================== -->
                <div class="tab-pane fade <?= $activeTab === 'settings' ? 'show active' : '' ?>" id="tab-settings" role="tabpanel">
                    <form method="post" class="d-flex flex-column gap-4">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save_quiz">
                        <input type="hidden" name="active_tab" value="settings">

                        <div class="row g-4">
                            <!-- Left Column: Core Details + Rules -->
                            <div class="col-lg-7 d-flex flex-column gap-4">
                                <fieldset class="qc-qstudio-locked-fieldset border-0 p-0 m-0 d-flex flex-column gap-4" <?= $hasHistory ? 'disabled' : '' ?>>
                                    <!-- Basic Details -->
                                    <div class="qc-qstudio-card">
                                        <div class="qc-qstudio-card-head">
                                            <h5 class="qc-qstudio-card-title">
                                                <span class="qc-qstudio-card-icon"><i class="bi bi-pencil-square"></i></span>
                                                Basic Information
                                            </h5>
                                            <?php if ($hasHistory): ?>
                                                <span class="qc-qstudio-chip is-warning"><i class="bi bi-lock-fill"></i> Locked</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label class="form-label" for="quizTitle">Quiz Title <span class="text-danger">*</span></label>
                                                <input id="quizTitle" type="text" name="title" class="form-control" required
                                                       value="<?= htmlspecialchars($quiz['title']) ?>">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label" for="quizDescription">Description</label>
                                                <textarea id="quizDescription" name="description" class="form-control" rows="3" placeholder="Brief instructions or overview shown to students..."><?= htmlspecialchars($quiz['description'] ?? '') ?></textarea>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="quizCategory">Category <span class="text-danger">*</span></label>
                                                <select id="quizCategory" name="category_id" class="form-select" required>
                                                    <option value="">-- Select Category --</option>
                                                    <?php foreach ($categories as $cat): ?>
                                                        <option value="<?= $cat['id'] ?>" <?= $quiz['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($cat['name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="subjectId">Subject Filter</label>
                                                <select id="subjectId" name="subject_id" class="form-select">
                                                    <option value="0">No subject filter</option>
                                                    <?php foreach ($subjects as $subjectOption): if (has_role('Teacher') && (int)$subjectOption['department_id'] !== (int)current_user()['department_id']) continue; ?>
                                                        <option value="<?= (int)$subjectOption['id'] ?>" <?= (int)($quiz['subject_id'] ?? 0) === (int)$subjectOption['id'] ? 'selected' : '' ?>><?= e($subjectOption['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label" for="quizClass">Target Class / Semester</label>
                                                <select id="quizClass" name="class" class="form-select">
                                                    <option value="">-- Select Class --</option>
                                                    <?php foreach ($classes as $cls): ?>
                                                        <option value="<?= htmlspecialchars($cls['name']) ?>"
                                                            <?= ($quiz['class'] ?? '') === $cls['name'] ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($cls['name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Rules & Scoring -->
                                    <div class="qc-qstudio-card">
                                        <div class="qc-qstudio-card-head">
                                            <h5 class="qc-qstudio-card-title">
                                                <span class="qc-qstudio-card-icon is-indigo"><i class="bi bi-speedometer2"></i></span>
                                                Rules &amp; Scoring
                                            </h5>
                                            <?php if ($hasHistory): ?>
                                                <span class="qc-qstudio-chip is-warning"><i class="bi bi-lock-fill"></i> Locked</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-sm-6">
                                                <label class="form-label" for="quizDifficulty">Difficulty</label>
                                                <select id="quizDifficulty" name="difficulty" class="form-select">
                                                    <?php foreach (['Easy', 'Medium', 'Hard'] as $d): ?>
                                                        <option value="<?= $d ?>" <?= $quiz['difficulty'] === $d ? 'selected' : '' ?>><?= $d ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-sm-6">
                                                <label class="form-label" for="quizStatus">Publication Status</label>
                                                <select id="quizStatus" name="status" class="form-select">
                                                    <option value="inactive" <?= $quiz['status'] === 'inactive' ? 'selected' : '' ?>>Inactive (Draft)</option>
                                                    <option value="active" <?= $quiz['status'] === 'active' ? 'selected' : '' ?>>Active (Published)</option>
                                                </select>
                                            </div>
                                            <div class="col-sm-4">
                                                <label class="form-label" for="quizTimer">Timer (minutes)</label>
                                                <input id="quizTimer" type="number" name="timer_minutes" class="form-control" min="1"
                                                       value="<?= (int)$quiz['timer_minutes'] ?>">
                                            </div>
                                            <div class="col-sm-4">
                                                <label class="form-label" for="quizPass">Pass Percentage (%)</label>
                                                <input id="quizPass" type="number" name="pass_percentage" class="form-control" min="0" max="100"
                                                       value="<?= (int)$quiz['pass_percentage'] ?>">
                                            </div>
                                            <div class="col-sm-4">
                                                <label class="form-label" for="attemptLimit">Attempt Limit</label>
                                                <input id="attemptLimit" class="form-control" type="number" min="0" max="100" name="attempt_limit"
                                                       value="<?= (int)($quiz['attempt_limit'] ?? 0) ?>">
                                            </div>
                                            <div class="col-12">
                                                <div class="form-text mt-0">
                                                    <i class="bi bi-info-circle me-1"></i>
                                                    Attempt limit <strong>0</strong> means unlimited practice attempts. Scheduled quizzes allow <strong>1</strong> attempt per student.
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                            </div>

                            <!-- Right Column: Schedule + Student Review -->
                            <div class="col-lg-5 d-flex flex-column gap-4">
                                <fieldset class="qc-qstudio-locked-fieldset border-0 p-0 m-0 d-flex flex-column gap-4" <?= $hasHistory ? 'disabled' : '' ?>>
                                    <!-- Scheduling Card -->
                                    <div class="qc-qstudio-card">
                                        <div class="qc-qstudio-card-head">
                                            <h5 class="qc-qstudio-card-title">
                                                <span class="qc-qstudio-card-icon is-amber"><i class="bi bi-calendar-event"></i></span>
                                                Schedule Window
                                            </h5>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" role="switch" name="is_scheduled" value="1" id="editEnableScheduleSwitch"
                                                       <?= $isSched ? 'checked' : '' ?>
                                                       onchange="document.getElementById('editScheduleFields').style.display = this.checked ? 'block' : 'none'">
                                                <label class="form-check-label fw-semibold small" for="editEnableScheduleSwitch">Enable</label>
                                            </div>
                                        </div>
                                        <p class="small text-muted mb-3">Restrict student access to a specific date and time window for the selected target class.</p>
                                        <div id="editScheduleFields" style="display: <?= $isSched ? 'block' : 'none' ?>;">
                                            <div class="qc-qstudio-toggle-box d-flex flex-column gap-3">
                                                <div>
                                                    <label class="form-label small fw-semibold" for="scheduleStart">Start Time (IST) <span class="text-danger">*</span></label>
                                                    <input id="scheduleStart" type="datetime-local" name="schedule_start" class="form-control" value="<?= htmlspecialchars($startVal) ?>">
                                                </div>
                                                <div>
                                                    <label class="form-label small fw-semibold" for="scheduleEnd">End Time (IST) <span class="text-danger">*</span></label>
                                                    <input id="scheduleEnd" type="datetime-local" name="schedule_end" class="form-control" value="<?= htmlspecialchars($endVal) ?>">
                                                </div>
                                                <span class="qc-qstudio-chip is-teal align-self-start"><i class="bi bi-globe2"></i> Timezone: Asia/Kolkata (IST)</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Solution & MCQ Review -->
                                    <div class="qc-qstudio-card">
                                        <div class="qc-qstudio-card-head">
                                            <h5 class="qc-qstudio-card-title">
                                                <span class="qc-qstudio-card-icon"><i class="bi bi-eye"></i></span>
                                                Solution &amp; MCQ Review
                                            </h5>
                                        </div>
                                        <div class="qc-qstudio-toggle-box">
                                            <div class="d-flex justify-content-between align-items-start gap-3">
                                                <div>
                                                    <div class="fw-semibold mb-1">Allow Student Review</div>
                                                    <div class="small text-muted">Let students inspect correct and incorrect answers after submitting.</div>
                                                </div>
                                                <div class="form-check form-switch m-0 flex-shrink-0">
                                                    <input class="form-check-input" type="checkbox" role="switch" name="allow_student_review" value="1" id="aAllowReview"
                                                        <?= ((int)($quiz['allow_student_review'] ?? 0) === 1) ? 'checked' : '' ?>>
                                                </div>
                                            </div>
                                            <div class="form-text small mt-3 mb-0">
                                                <i class="bi bi-info-circle me-1"></i> When off, students only see their submission confirmation and score summary.
                                            </div>
                                        </div>
                                        <div class="qc-qstudio-toggle-box mt-3">
                                            <div class="d-flex justify-content-between align-items-start gap-3">
                                                <div>
                                                    <div class="fw-semibold mb-1"><i class="bi bi-lightning-charge-fill text-amber me-1"></i>Allow in 1v1 Battles &amp; Practice</div>
                                                    <div class="small text-muted">Show this active, unscheduled quiz in Student 1v1 Battles, Live Classroom &amp; Daily Practice.</div>
                                                </div>
                                                <div class="form-check form-switch m-0 flex-shrink-0">
                                                    <input class="form-check-input" type="checkbox" role="switch" name="learning_enabled" value="1" id="aLearningEnabled"
                                                        <?= ((int)($quiz['learning_enabled'] ?? 0) === 1 && empty($quiz['is_scheduled'])) ? 'checked' : '' ?>
                                                        <?= !empty($quiz['is_scheduled']) ? 'disabled' : '' ?>>
                                                </div>
                                            </div>
                                            <?php if (!empty($quiz['is_scheduled'])): ?>
                                                <div class="form-text small text-warning mt-2 mb-0"><i class="bi bi-lock me-1"></i>Scheduled exams cannot be used in 1v1 Battles or Practice.</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </fieldset>

                                <!-- Quick Summary Helper -->
                                <div class="qc-qstudio-card">
                                    <h6 class="fw-bold mb-2"><i class="bi bi-lightning-charge text-amber me-1"></i> Quick Navigation</h6>
                                    <p class="small text-muted mb-3">Jump straight into managing questions or adding MCQs from your Question Bank.</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn btn-sm qc-btn-ghost" onclick="switchStudioTab('questions')">
                                            <i class="bi bi-list-check me-1"></i> Manage Questions (<?= count($questions) ?>)
                                        </button>
                                        <button type="button" class="btn btn-sm qc-btn-ghost" onclick="switchStudioTab('bank')">
                                            <i class="bi bi-collection me-1"></i> Browse Bank (<?= count($bankQuestions) ?>)
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Full Width: Examination Security Settings (Always Editable!) -->
                            <div class="col-12">
                                <div class="qc-qstudio-card">
                                    <div class="qc-qstudio-card-head">
                                        <h5 class="qc-qstudio-card-title">
                                            <span class="qc-qstudio-card-icon is-amber"><i class="bi bi-shield-check"></i></span>
                                            Proctoring &amp; Exam Security
                                        </h5>
                                        <span class="qc-qstudio-chip is-success"><i class="bi bi-check-circle"></i> Always Editable</span>
                                    </div>
                                    <div class="row g-3">
                                        <?php $qcSecurityFormValues = $quiz; $qcSecurityPrefix = 'teacherEditSecurity'; include __DIR__ . '/../includes/exam_security_settings_fields.php'; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Sticky Save Bar -->
                        <div class="qc-qstudio-savebar">
                            <div class="small text-muted">
                                <?php if ($hasHistory): ?>
                                    <i class="bi bi-shield-check text-success me-1"></i> Saving updates <strong>Exam Security Settings</strong> for future attempts only.
                                <?php else: ?>
                                    <i class="bi bi-pencil text-amber me-1"></i> Ready to save your quiz configuration and security settings.
                                <?php endif; ?>
                            </div>
                            <button type="submit" class="btn qc-btn px-4">
                                <i class="bi bi-check2-circle me-1"></i> <?= $hasHistory ? 'Save Security Settings' : 'Save Quiz Settings' ?>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- ===================== TAB 2: CURRENT QUESTIONS ===================== -->
                <div class="tab-pane fade <?= $activeTab === 'questions' ? 'show active' : '' ?>" id="tab-questions" role="tabpanel">
                    <div class="qc-qstudio-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-4 border-bottom">
                            <div>
                                <h5 class="fw-bold mb-1">
                                    Questions in this Quiz
                                    <span class="qc-qstudio-chip is-teal ms-2"><?= count($questions) ?> total</span>
                                </h5>
                                <div class="small text-muted">Total Marks: <strong><?= (int)$quiz['total_marks'] ?></strong></div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <?php if (!empty($questions)): ?>
                                    <div class="position-relative">
                                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted small"></i>
                                        <input type="search" id="currentQuizSearch" class="form-control form-control-sm ps-5 qc-quiz-search-input" placeholder="Search quiz questions...">
                                    </div>
                                <?php endif; ?>
                                <?php if (!$hasHistory): ?>
                                    <a class="btn btn-sm qc-btn-ghost" href="<?= e(base_url('teacher/questions.php?quiz=' . $quiz_id)) ?>">
                                        <i class="bi bi-pencil-square me-1"></i> Create New
                                    </a>
                                    <button type="button" class="btn btn-sm qc-btn" onclick="switchStudioTab('bank')">
                                        <i class="bi bi-plus-lg me-1"></i> Add from Bank
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (empty($questions)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-journal-plus display-4 d-block mb-3 opacity-50"></i>
                                <h5 class="fw-bold mb-1">No questions added yet</h5>
                                <p class="small mb-4">Create new questions or import ready-made MCQs from your Question Bank.</p>
                                <div class="d-flex flex-wrap justify-content-center gap-2">
                                    <a class="btn qc-btn" href="<?= e(base_url('teacher/questions.php?quiz=' . $quiz_id)) ?>">
                                        <i class="bi bi-plus-lg me-1"></i> Add Questions
                                    </a>
                                    <button type="button" class="btn qc-btn-ghost" onclick="switchStudioTab('bank')">
                                        <i class="bi bi-collection me-1"></i> Browse Question Bank
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3" id="currentQuizList">
                                <?php foreach ($questions as $i => $q): ?>
                                    <div class="qc-qstudio-qcard" data-qtext="<?= e(strtolower($q['question_text'] . ' ' . $q['option_a'] . ' ' . $q['option_b'] . ' ' . $q['option_c'] . ' ' . $q['option_d'])) ?>">
                                        <div class="d-flex justify-content-between align-items-start gap-3">
                                            <div class="flex-grow-1 min-w-0">
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                                    <span class="qc-qstudio-qnum">Q<?= $i + 1 ?></span>
                                                    <span class="qc-qstudio-chip is-indigo"><?= (int)$q['marks'] ?> mark<?= (int)$q['marks'] === 1 ? '' : 's' ?></span>
                                                    <?php if (($q['negative_marks'] ?? 0) > 0): ?>
                                                        <span class="qc-qstudio-chip is-danger">-<?= (int)$q['negative_marks'] ?> negative</span>
                                                    <?php endif; ?>
                                                    <span class="qc-qstudio-chip is-success"><i class="bi bi-check2"></i> Answer: <?= e($q['correct_option']) ?></span>
                                                </div>
                                                <div class="fw-semibold mb-3"><?= htmlspecialchars($q['question_text']) ?></div>
                                                <div class="row g-2">
                                                    <?php
                                                    $opts = ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']];
                                                    foreach ($opts as $letter => $text):
                                                        if (trim((string)$text) === '') continue;
                                                        $isCorrect = ($q['correct_option'] === $letter);
                                                    ?>
                                                        <div class="col-md-6">
                                                            <div class="qc-qstudio-opt <?= $isCorrect ? 'is-correct' : '' ?>">
                                                                <span class="qc-qstudio-opt-key"><?= $letter ?></span>
                                                                <span class="flex-grow-1"><?= htmlspecialchars($text) ?></span>
                                                                <?php if ($isCorrect): ?>
                                                                    <i class="bi bi-check-circle-fill text-success"></i>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                                <?php if (trim((string)($q['explanation'] ?? '')) !== ''): ?>
                                                    <div class="small text-muted mt-3 pt-2 border-top">
                                                        <i class="bi bi-lightbulb text-amber me-1"></i> <strong>Explanation:</strong> <?= htmlspecialchars($q['explanation']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!$hasHistory): ?>
                                                <div class="d-flex flex-column flex-sm-row gap-2 flex-shrink-0">
                                                    <button type="button" class="btn btn-sm qc-btn-ghost" title="Edit question"
                                                            data-bs-toggle="modal" data-bs-target="#editQModal<?= $q['id'] ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <form method="post" class="m-0" onsubmit="return confirm('Remove this question from the quiz?')">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete_question">
                                                        <input type="hidden" name="active_tab" value="questions">
                                                        <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove question">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <span class="qc-qstudio-chip is-warning flex-shrink-0" title="Duplicate quiz to edit"><i class="bi bi-lock-fill"></i></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ===================== TAB 3: QUESTION BANK ===================== -->
                <div class="tab-pane fade <?= $activeTab === 'bank' ? 'show active' : '' ?>" id="tab-bank" role="tabpanel">
                    <div class="qc-qstudio-card">
                        <div class="qc-qstudio-card-head">
                            <h5 class="qc-qstudio-card-title">
                                <span class="qc-qstudio-card-icon is-indigo"><i class="bi bi-collection"></i></span>
                                Question Bank
                                <span class="qc-qstudio-chip is-teal"><?= count($bankQuestions) ?></span>
                            </h5>
                            <?php if ($hasHistory): ?>
                                <span class="qc-qstudio-chip is-warning"><i class="bi bi-lock-fill"></i> Duplicate quiz to import</span>
                            <?php endif; ?>
                        </div>

                        <!-- Filters -->
                        <form method="get" class="p-3 rounded-3 bg-surface-2 border mb-4">
                            <input type="hidden" name="id" value="<?= $quiz_id ?>">
                            <input type="hidden" name="tab" value="bank">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold" for="bankSearchInput">Search Questions</label>
                                    <input id="bankSearchInput" type="text" name="bank_q" class="form-control" placeholder="Keyword, option, or quiz title..."
                                           value="<?= htmlspecialchars($bank_search) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold" for="bankCatSelect">Category</label>
                                    <select id="bankCatSelect" name="bank_category" class="form-select">
                                        <option value="0">All Categories</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= $cat['id'] ?>" <?= $bank_category == $cat['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cat['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold" for="bankDiffSelect">Difficulty</label>
                                    <select id="bankDiffSelect" name="bank_difficulty" class="form-select">
                                        <option value="">All Levels</option>
                                        <option value="Easy" <?= $bank_difficulty === 'Easy' ? 'selected' : '' ?>>Easy</option>
                                        <option value="Medium" <?= $bank_difficulty === 'Medium' ? 'selected' : '' ?>>Medium</option>
                                        <option value="Hard" <?= $bank_difficulty === 'Hard' ? 'selected' : '' ?>>Hard</option>
                                    </select>
                                </div>
                                <div class="col-md-2 d-flex gap-2">
                                    <button type="submit" class="btn qc-btn flex-grow-1">
                                        <i class="bi bi-funnel me-1"></i> Filter
                                    </button>
                                    <?php if ($hasBankFilterActive): ?>
                                        <a href="<?= e(base_url('teacher/quiz_edit.php?id=' . $quiz_id . '&tab=bank')) ?>" class="btn qc-btn-ghost" title="Clear filters">
                                            <i class="bi bi-x-lg"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>

                        <?php if (empty($bankQuestions)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-inbox display-4 d-block mb-3 opacity-50"></i>
                                <h6 class="fw-bold mb-1">No matching questions found</h6>
                                <p class="small mb-0">Try clearing or adjusting your search filters.</p>
                            </div>
                        <?php else: ?>
                            <form method="post" id="bankForm">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="import_bank">
                                <input type="hidden" name="active_tab" value="bank">

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <button type="button" class="btn btn-sm qc-btn-ghost" onclick="toggleAllBank(true)" <?= $hasHistory ? 'disabled' : '' ?>>Select All</button>
                                        <button type="button" class="btn btn-sm qc-btn-ghost" onclick="toggleAllBank(false)" <?= $hasHistory ? 'disabled' : '' ?>>Deselect</button>
                                        <span class="qc-qstudio-chip is-teal" id="bankSelectedCount">0 selected</span>
                                    </div>
                                    <button type="submit" class="btn qc-btn" <?= $hasHistory ? 'disabled title="Duplicate quiz first to add questions"' : '' ?>>
                                        <i class="bi bi-plus-lg me-1"></i> Add Selected
                                    </button>
                                </div>

                                <div class="qc-qstudio-bank-list d-flex flex-column gap-3">
                                    <?php foreach ($bankQuestions as $bq): ?>
                                        <?php
                                        $diffChipClass = match($bq['quiz_difficulty'] ?? '') {
                                            'Easy' => 'is-success',
                                            'Hard' => 'is-danger',
                                            default => 'is-warning',
                                        };
                                        ?>
                                        <label class="qc-qstudio-bcard <?= $hasHistory ? 'is-disabled' : '' ?>">
                                            <div class="form-check d-flex align-items-start gap-3 m-0 ps-0">
                                                <input class="form-check-input bank-check mt-1 ms-0 flex-shrink-0" type="checkbox"
                                                       name="bank_ids[]" value="<?= $bq['id'] ?>" id="b<?= $bq['id'] ?>" <?= $hasHistory ? 'disabled' : '' ?>>
                                                <div class="flex-grow-1 min-w-0">
                                                    <div class="fw-semibold mb-2"><?= htmlspecialchars($bq['question_text']) ?></div>
                                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                                        <span class="qc-qstudio-chip"><?= htmlspecialchars($bq['quiz_title']) ?></span>
                                                        <?php if ($bq['category_name']): ?>
                                                            <span class="qc-qstudio-chip is-indigo"><?= htmlspecialchars($bq['category_name']) ?></span>
                                                        <?php endif; ?>
                                                        <span class="qc-qstudio-chip <?= $diffChipClass ?>"><?= htmlspecialchars($bq['quiz_difficulty'] ?? '-') ?></span>
                                                        <span class="qc-qstudio-chip is-success">Correct: <?= e($bq['correct_option']) ?></span>
                                                        <span class="qc-qstudio-chip is-teal"><?= (int)$bq['marks'] ?> mark<?= (int)$bq['marks'] === 1 ? '' : 's' ?></span>
                                                        <?php if (($bq['negative_marks'] ?? 0) > 0): ?>
                                                            <span class="qc-qstudio-chip is-danger">-<?= (int)$bq['negative_marks'] ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="small text-muted">
                                                        <strong>A:</strong> <?= htmlspecialchars($bq['option_a']) ?> &nbsp;&middot;&nbsp;
                                                        <strong>B:</strong> <?= htmlspecialchars($bq['option_b']) ?>
                                                        <?php if ($bq['option_c']): ?> &nbsp;&middot;&nbsp; <strong>C:</strong> <?= htmlspecialchars($bq['option_c']) ?><?php endif; ?>
                                                        <?php if ($bq['option_d']): ?> &nbsp;&middot;&nbsp; <strong>D:</strong> <?= htmlspecialchars($bq['option_d']) ?><?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>

                                <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                                    <button type="submit" class="btn qc-btn btn-lg px-4" <?= $hasHistory ? 'disabled title="Duplicate quiz first to add questions"' : '' ?>>
                                        <i class="bi bi-plus-lg me-2"></i> Add Selected Questions to Quiz
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Edit Question Modals -->
            <?php if (!$hasHistory): ?>
                <?php foreach ($questions as $q): ?>
                    <div class="modal fade" id="editQModal<?= $q['id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <form method="post" class="modal-content">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_question">
                                <input type="hidden" name="active_tab" value="questions">
                                <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-amber me-2"></i>Edit Question</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <?= question_form_fields($q) ?>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn qc-btn"><i class="bi bi-check2-circle me-1"></i>Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
function switchStudioTab(name) {
    const trigger = document.querySelector('#quizStudioTabs button[data-tab-name="' + name + '"]');
    if (trigger && window.bootstrap && bootstrap.Tab) {
        bootstrap.Tab.getOrCreateInstance(trigger).show();
    }
}

function updateBankSelectionUI() {
    const checks = document.querySelectorAll('.bank-check');
    let count = 0;
    checks.forEach(cb => {
        if (cb.checked) count++;
        const card = cb.closest('.qc-qstudio-bcard');
        if (card) card.classList.toggle('is-selected', cb.checked);
    });
    const badge = document.getElementById('bankSelectedCount');
    if (badge) badge.textContent = count + ' selected';
}

function toggleAllBank(state) {
    document.querySelectorAll('.bank-check:not(:disabled)').forEach(cb => cb.checked = state);
    updateBankSelectionUI();
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.bank-check').forEach(cb => {
        cb.addEventListener('change', updateBankSelectionUI);
    });
    updateBankSelectionUI();

    const searchInput = document.getElementById('currentQuizSearch');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const term = searchInput.value.trim().toLowerCase();
            document.querySelectorAll('#currentQuizList .qc-qstudio-qcard').forEach(card => {
                const hay = card.getAttribute('data-qtext') || '';
                card.style.display = hay.includes(term) ? '' : 'none';
            });
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


