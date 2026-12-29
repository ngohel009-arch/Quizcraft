<?php
/**
 * admin_quizzes.php
 * QuizCraft Pro - Admin Quiz Studio & Management Hub
 * Features: Rich Analytics Ribbon, Live Search & Multi-filter Bar,
 * Table & Grid View Switcher, Scheduled Quiz Window Badges, and Modal Wizard.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exam_security.php';
require_permission('manage_quizzes');

$errors = [];
$success = '';
$showCreateModal = false;

// ---------- ACTIONS ----------
$action = $_POST['action'] ?? '';

// 1. Toggle status
if ($action === 'toggle_status' && isset($_POST['id'])) {
    csrf_verify();
    $id = (int) $_POST['id'];
    $quiz = db_one($conn, 'SELECT * FROM quizzes WHERE id = ?', 'i', [$id]);
    if ($quiz) {
        $newStatus = $quiz['status'] === 'active' ? 'inactive' : 'active';
        if ($newStatus === 'active' && (!(int)db_scalar($conn,'SELECT COUNT(*) FROM questions WHERE quiz_id=?','i',[$id]) || empty($quiz['created_by']) || empty($quiz['college_id']) || empty($quiz['department_id']) || empty($quiz['class']) || $quiz['class']==='All')) { set_flash('warning','Add questions and assign a specific audience in Quiz Audiences before publishing.'); redirect(base_url('superadmin/admin_quizzes.php')); }
        db_exec($conn, 'UPDATE quizzes SET status = ? WHERE id = ?', 'si', [$newStatus, $id]);
        $message = 'Quiz status changed to ' . ucfirst($newStatus) . '.';
        
        if ($newStatus === 'active') {
            if ((int)($quiz['is_scheduled'] ?? 0) === 1) {
                $mailRes = notify_students_scheduled_quiz($conn, $id);
                if ($mailRes['sent_count'] > 0) {
                    $message .= ' Notification emails sent to ' . $mailRes['sent_count'] . ' student(s).';
                }
            } else {
                $count = notify_quiz_available($conn, $id, $quiz['title'], $quiz['class'] ?? 'All');
                $message .= ' Notification sent to ' . $count . ' eligible student(s).';
            }
        }
        set_flash('success', $message);
    }
    redirect(base_url('superadmin/admin_quizzes.php'));
}

// 2. Delete quiz
if ($action === 'delete' && isset($_POST['id'])) {
    csrf_verify();
    $id = (int) $_POST['id'];
    qc_assert_quiz_editable($conn,$id);
    db_exec($conn, 'DELETE FROM questions WHERE quiz_id = ?', 'i', [$id]);
    db_exec($conn, 'DELETE FROM quizzes WHERE id = ?', 'i', [$id]);
    audit_log($conn, 'QUIZ_DELETED', $_SESSION['user_id'], 'quiz', $id);
    set_flash('success', 'Quiz and all its questions deleted successfully.');
    redirect(base_url('superadmin/admin_quizzes.php'));
}

// 3. Duplicate quiz
if ($action === 'duplicate' && isset($_POST['id'])) {
    csrf_verify();
    $source_id = (int) $_POST['id'];
    $source_quiz = db_one($conn, 'SELECT * FROM quizzes WHERE id = ?', 'i', [$source_id]);

    if ($source_quiz) {
        $new_title = $source_quiz['title'] . ' (Copy)';
        $new_quiz_id = db_exec(
            $conn,
            'INSERT INTO quizzes (category_id, title, description, difficulty, class, is_scheduled, target_semester, timer_minutes, pass_percentage, total_marks, status, duplicated_from_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "inactive", ?, NOW())',
            'issssssiisi',
            [
                $source_quiz['category_id'], $new_title, $source_quiz['description'],
                $source_quiz['difficulty'], $source_quiz['class'], (int)($source_quiz['is_scheduled'] ?? 0),
                $source_quiz['target_semester'], $source_quiz['timer_minutes'],
                $source_quiz['pass_percentage'], $source_quiz['total_marks'], $source_id
            ],
        );

        $copiedSecurity = qc_exam_security_from_quiz($source_quiz);
        db_exec($conn, 'UPDATE quizzes SET one_question_per_page=?, randomize_questions=?, shuffle_options=?, tab_monitor_enabled=?, tab_monitor_threshold=?, enable_watermark=?, enable_policy_notice=?, enable_webcam=?, require_screen_share=? WHERE id=?', 'iiiiiiiiii', [
            $copiedSecurity['one_question_per_page'], $copiedSecurity['randomize_questions'], $copiedSecurity['shuffle_options'],
            $copiedSecurity['tab_monitor_enabled'], $copiedSecurity['tab_monitor_threshold'], $copiedSecurity['enable_watermark'],
            $copiedSecurity['enable_policy_notice'], $copiedSecurity['enable_webcam'], $copiedSecurity['require_screen_share'], $new_quiz_id
        ]);
        $source_questions = db_all($conn, 'SELECT * FROM questions WHERE quiz_id = ?', 'i', [$source_id]);
        foreach ($source_questions as $q) {
            db_exec($conn,
                'INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'isssssssii',
                [$new_quiz_id, $q['question_text'], $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'], $q['correct_option'], $q['explanation'], $q['marks'], $q['negative_marks']]
            );
        }
        audit_log($conn, 'QUIZ_DUPLICATED', $_SESSION['user_id'], 'quiz', $new_quiz_id, 'Duplicated from quiz #' . $source_id);
        set_flash('success', 'Quiz duplicated as "' . $new_title . '". It is saved as Inactive/Draft.');
    }
    redirect(base_url('superadmin/admin_quizzes.php'));
}

// 4. Create Quiz Manually
if ($action === 'create_quiz') {
    csrf_verify();
    $showCreateModal = true;

    $title = clean_input($_POST['title'] ?? '');
    $description = clean_input($_POST['description'] ?? '');
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $difficulty = clean_input($_POST['difficulty'] ?? 'Medium');
    $class = clean_input($_POST['class'] ?? '');
    $timer_minutes = max(1, (int) ($_POST['timer_minutes'] ?? 30));
    $pass_percentage = max(0, min(100, (int) ($_POST['pass_percentage'] ?? 40)));
    $status = 'inactive'; // Assign audience before publication.
    $examSecuritySettings = qc_exam_security_settings($_POST, qc_exam_security_defaults());

    // Scheduling fields
    $is_scheduled = !empty($_POST['is_scheduled']) ? 1 : 0;
    $target_semester = clean_input($_POST['target_semester'] ?? '');
    $schedule_start = clean_input($_POST['schedule_start'] ?? '');
    $schedule_end = clean_input($_POST['schedule_end'] ?? '');

    $question_text = clean_input($_POST['question_text'] ?? '');
    $option_a = clean_input($_POST['option_a'] ?? '');
    $option_b = clean_input($_POST['option_b'] ?? '');
    $option_c = clean_input($_POST['option_c'] ?? '');
    $option_d = clean_input($_POST['option_d'] ?? '');
    $correct_option = strtoupper(clean_input($_POST['correct_option'] ?? ''));
    $explanation = clean_input($_POST['explanation'] ?? '');
    $marks = max(1, (int) ($_POST['marks'] ?? 1));
    $negative_marks = max(0, (int) ($_POST['negative_marks'] ?? 0));

    if ($title === '')
        $errors[] = 'Quiz title is required.';
    if ($category_id <= 0)
        $errors[] = 'Please select a category.';
    if (!in_array($difficulty, ['Easy', 'Medium', 'Hard']))
        $errors[] = 'Invalid difficulty.';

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

    $hasQuestion = ($question_text !== '');
    if ($hasQuestion) {
        if ($option_a === '' || $option_b === '')
            $errors[] = 'Option A and Option B are required for the question.';
        if (!in_array($correct_option, ['A', 'B', 'C', 'D']))
            $errors[] = 'Please select the correct option.';
    }

    if (empty($errors)) {
        $startSql = (!empty($schedule_start)) ? date('Y-m-d H:i:s', strtotime($schedule_start)) : null;
        $endSql = (!empty($schedule_end)) ? date('Y-m-d H:i:s', strtotime($schedule_end)) : null;
        $targetSemVal = $is_scheduled ? $target_semester : null;
        $classVal = $is_scheduled ? ($target_semester ?: $class) : $class;

        $quizId = db_exec(
            $conn,
            'INSERT INTO quizzes 
             (category_id, title, description, difficulty, class, timer_minutes, pass_percentage, total_marks, status, is_scheduled, target_semester, schedule_start, schedule_end, start_date, end_date, timezone, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?, "Asia/Kolkata", NOW())',
            'issssiisisssss',
            [$category_id, $title, $description, $difficulty, $classVal, $timer_minutes, $pass_percentage, $status, $is_scheduled, $targetSemVal, $startSql, $endSql, $startSql, $endSql]
        );

        if ($quizId) {
            db_exec($conn, 'UPDATE quizzes SET one_question_per_page=?, randomize_questions=?, shuffle_options=?, tab_monitor_enabled=?, tab_monitor_threshold=?, enable_watermark=?, enable_policy_notice=?, enable_webcam=?, require_screen_share=? WHERE id=?', 'iiiiiiiiii', [
                $examSecuritySettings['one_question_per_page'], $examSecuritySettings['randomize_questions'], $examSecuritySettings['shuffle_options'],
                $examSecuritySettings['tab_monitor_enabled'], $examSecuritySettings['tab_monitor_threshold'], $examSecuritySettings['enable_watermark'],
                $examSecuritySettings['enable_policy_notice'], $examSecuritySettings['enable_webcam'], $examSecuritySettings['require_screen_share'], $quizId
            ]);
        }

        if ($hasQuestion && $quizId) {
            db_exec(
                $conn,
                'INSERT INTO questions
                 (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'isssssssii',
                [$quizId, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_option, $explanation, $marks, $negative_marks]
            );
            db_exec($conn, 'UPDATE quizzes SET total_marks = ? WHERE id = ?', 'ii', [$marks, $quizId]);
        }

        $notificationMsg = '';
        if ($quizId && $status === 'active') {
            if ($is_scheduled) {
                $mailRes = notify_students_scheduled_quiz($conn, $quizId);
                $notificationMsg = $mailRes['sent_count'] > 0
                    ? ' Notification email sent to ' . $mailRes['sent_count'] . ' student(s).'
                    : ($mailRes['failed_count'] > 0 ? ' (Note: Email delivery failed: ' . e($mailRes['message']) . ')' : '');
            } else {
                $notificationCount = notify_quiz_available($conn, $quizId, $title, $class);
                $notificationMsg = ' Notification sent to ' . $notificationCount . ' eligible student(s).';
            }
        }

        set_flash('success', 'Quiz "' . $title . '" created successfully' .
            ($hasQuestion ? ' with 1 initial question.' : '. You can add questions in the editor.') .
            $notificationMsg . ' Assign creator and class from Quiz Audiences before publishing.');

        redirect(base_url('superadmin/admin_quiz_edit.php?id=' . $quizId));
    }
}

// ---------- FILTERS ----------
$filter_category = (int) ($_GET['category'] ?? 0);
$filter_status   = $_GET['status'] ?? '';
$filter_diff     = $_GET['difficulty'] ?? '';
$filter_class    = trim($_GET['class'] ?? '');
$filter_sched    = $_GET['scheduled'] ?? '';
$search          = trim($_GET['q'] ?? '');

$where = ['1=1'];
$params = [];
$types = '';

if ($filter_category > 0) {
    $where[] = 'q.category_id = ?';
    $params[] = $filter_category;
    $types .= 'i';
}
if (in_array($filter_status, ['active', 'inactive'])) {
    $where[] = 'q.status = ?';
    $params[] = $filter_status;
    $types .= 's';
}
if (in_array($filter_diff, ['Easy', 'Medium', 'Hard'])) {
    $where[] = 'q.difficulty = ?';
    $params[] = $filter_diff;
    $types .= 's';
}
if ($filter_class !== '') {
    $where[] = '(q.class = ? OR q.target_semester = ?)';
    $params[] = $filter_class;
    $params[] = $filter_class;
    $types .= 'ss';
}
if ($filter_sched === '1') {
    $where[] = 'q.is_scheduled = 1';
} elseif ($filter_sched === '0') {
    $where[] = 'q.is_scheduled = 0';
}

if ($search !== '') {
    $where[] = '(q.title LIKE ? OR q.description LIKE ? OR q.target_semester LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'sss';
}

// College Scoping for Principals
if (function_exists('get_college_scope_sql')) {
    $collegeScope = get_college_scope_sql('q');
    if (!empty($collegeScope['sql'])) {
        $where[] = trim(str_replace('AND', '', $collegeScope['sql']));
        $params = array_merge($params, $collegeScope['params']);
        $types .= $collegeScope['types'];
    }
}

$whereSql = implode(' AND ', $where);

// ---------- DATA ----------
$categories = db_all($conn, 'SELECT id, name, icon FROM categories ORDER BY name');
$allSemesters = get_all_semester_options($conn);
$classes = array_column(
    db_all($conn, 'SELECT DISTINCT class FROM quizzes WHERE class IS NOT NULL AND class != "" ORDER BY class'),
    'class'
);

$sql = "
    SELECT 
        q.*,
        c.name AS category_name,
        c.icon AS category_icon,
        (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS question_count,
        (SELECT COUNT(*) FROM results WHERE quiz_id = q.id) AS attempt_count,
        (SELECT AVG(percentage) FROM results WHERE quiz_id = q.id) AS avg_percentage
    FROM quizzes q
    LEFT JOIN categories c ON c.id = q.category_id
    WHERE $whereSql
    ORDER BY q.is_scheduled DESC, q.created_at DESC
";

$quizzes = $types
    ? db_all($conn, $sql, $types, $params)
    : db_all($conn, $sql);

// Compute Ribbon Metrics
$allQuizzesTotal = (int) db_scalar($conn, 'SELECT COUNT(*) FROM quizzes');
$activeCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM quizzes WHERE status = "active"');
$scheduledCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM quizzes WHERE is_scheduled = 1 AND status = "active"');
$totalAttempts = (int) db_scalar($conn, 'SELECT COUNT(*) FROM results');
$totalQuestions = (int) db_scalar($conn, 'SELECT COUNT(*) FROM questions');

$page_title = 'Quiz Studio & Assessments';
$pageTitle = 'Quiz Studio & Assessments';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4" id="adminQuizStudio">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        
        <main class="qc-admin-main">
            <!-- ===================== HERO HEADER ===================== -->
            <section class="qc-qstudio-hero mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <div class="qc-qstudio-breadcrumb">
                            <a href="<?= e(base_url('superadmin/index.php')) ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
                            <i class="bi bi-chevron-right opacity-50"></i>
                            <span>Quiz Studio</span>
                            <i class="bi bi-chevron-right opacity-50"></i>
                            <span>All Quizzes</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h1 class="qc-qstudio-title mb-0">Manage Assessments &amp; Exams</h1>
                            <span class="qc-qstudio-chip is-teal"><i class="bi bi-stars"></i> Quiz Studio</span>
                        </div>
                        <p class="text-muted small mb-0" style="max-width: 640px;">
                            Configure self-paced practice tests, schedule strict semester exams with automated alerts, and monitor student submissions.
                        </p>
                    </div>

                    <div class="qc-qstudio-actions">
                        <button type="button" class="btn qc-btn px-4" data-bs-toggle="modal" data-bs-target="#createQuizModal">
                            <i class="bi bi-plus-circle-fill me-1"></i> Create New Quiz
                        </button>
                        <a href="ai_quiz.php" class="btn qc-btn-ghost">
                            <i class="bi bi-magic text-amber me-1"></i> AI Generator
                        </a>
                        <a href="import_quiz.php" class="btn qc-btn-ghost">
                            <i class="bi bi-file-earmark-arrow-up me-1"></i> Import
                        </a>
                    </div>
                </div>

                <!-- KPI Strip -->
                <div class="qc-qstudio-kpi-grid">
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-teal"><i class="bi bi-journal-text"></i></div>
                        <div>
                            <div class="qc-qstudio-kpi-val"><?= $allQuizzesTotal ?></div>
                            <div class="qc-qstudio-kpi-label"><?= $totalQuestions ?> Questions</div>
                        </div>
                    </div>
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-emerald"><i class="bi bi-check-circle"></i></div>
                        <div>
                            <div class="qc-qstudio-kpi-val"><?= $activeCount ?></div>
                            <div class="qc-qstudio-kpi-label"><?= $allQuizzesTotal - $activeCount ?> Drafts</div>
                        </div>
                    </div>
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-amber"><i class="bi bi-calendar-event"></i></div>
                        <div>
                            <div class="qc-qstudio-kpi-val"><?= $scheduledCount ?></div>
                            <div class="qc-qstudio-kpi-label">Scheduled</div>
                        </div>
                    </div>
                    <div class="qc-qstudio-kpi">
                        <div class="qc-qstudio-kpi-icon is-indigo"><i class="bi bi-people"></i></div>
                        <div>
                            <div class="qc-qstudio-kpi-val"><?= $totalAttempts ?></div>
                            <div class="qc-qstudio-kpi-label">Submissions</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Alerts -->
            <?php if ($flash = get_flash()): ?>
                <div class="alert alert-<?= e($flash['type']) ?> border-0 shadow-sm mb-4 rounded-3">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success border-0 shadow-sm mb-4 rounded-3 d-flex align-items-center justify-content-between">
                    <div><i class="bi bi-check-circle-fill me-2 fs-5"></i><?= e($success) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="alert alert-danger border-0 shadow-sm mb-4 rounded-3">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please resolve the following:</div>
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- ===================== CONTROLS & FILTER TOOLBAR ===================== -->
            <div class="qc-qstudio-card mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                    <!-- Quick Status Pills -->
                    <div class="d-flex gap-2 flex-wrap align-items-center">
                        <a href="admin_quizzes.php" class="btn btn-sm rounded-pill <?= empty($filter_status) && empty($filter_sched) ? 'qc-btn' : 'qc-btn-ghost' ?>">
                            All (<?= $allQuizzesTotal ?>)
                        </a>
                        <a href="admin_quizzes.php?status=active" class="btn btn-sm rounded-pill <?= $filter_status === 'active' ? 'btn-success fw-bold' : 'qc-btn-ghost' ?>">
                            <i class="bi bi-circle-fill me-1" style="font-size:0.55rem;"></i> Active (<?= $activeCount ?>)
                        </a>
                        <a href="admin_quizzes.php?scheduled=1" class="btn btn-sm rounded-pill <?= $filter_sched === '1' ? 'btn-warning text-dark fw-bold' : 'qc-btn-ghost' ?>">
                            <i class="bi bi-calendar-check me-1"></i> Scheduled (<?= $scheduledCount ?>)
                        </a>
                        <a href="admin_quizzes.php?status=inactive" class="btn btn-sm rounded-pill <?= $filter_status === 'inactive' ? 'btn-secondary fw-bold' : 'qc-btn-ghost' ?>">
                            Drafts (<?= $allQuizzesTotal - $activeCount ?>)
                        </a>
                    </div>

                    <!-- View Switcher & Counter -->
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted small d-none d-md-inline" id="visibleQuizCountText">
                            Showing <?= count($quizzes) ?> of <?= $allQuizzesTotal ?>
                        </span>
                        <div class="btn-group btn-group-sm p-1 rounded-3 bg-surface-2 border d-none d-md-inline-flex" role="group">
                            <button type="button" class="btn btn-sm qc-btn active py-1 px-2" id="viewModeGridBtn" onclick="switchViewMode('grid')" title="Card Grid View">
                                <i class="bi bi-grid-fill"></i>
                            </button>
                            <button type="button" class="btn btn-sm qc-btn-ghost border-0 py-1 px-2" id="viewModeTableBtn" onclick="switchViewMode('table')" title="Table View">
                                <i class="bi bi-table"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Live Search & Select Filters -->
                <form method="get" class="row g-2 align-items-center" id="quizFilterForm">
                    <div class="col-12 col-md-4">
                        <div class="position-relative">
                            <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted small"></i>
                            <input type="text" name="q" id="clientSearchInput" class="form-control ps-5"
                                   placeholder="Quick filter title, category, semester..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>

                    <div class="col-6 col-md-2">
                        <select name="category" class="form-select" onchange="this.form.submit()">
                            <option value="0">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $filter_category == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <select name="class" class="form-select" onchange="this.form.submit()">
                            <option value="">All Semesters</option>
                            <?php foreach ($allSemesters as $sem): ?>
                                <option value="<?= htmlspecialchars($sem) ?>" <?= $filter_class === $sem ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($sem) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <select name="difficulty" class="form-select" onchange="this.form.submit()">
                            <option value="">All Levels</option>
                            <option value="Easy" <?= $filter_diff === 'Easy' ? 'selected' : '' ?>>Easy</option>
                            <option value="Medium" <?= $filter_diff === 'Medium' ? 'selected' : '' ?>>Medium</option>
                            <option value="Hard" <?= $filter_diff === 'Hard' ? 'selected' : '' ?>>Hard</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-2 d-flex gap-2">
                        <button type="submit" class="btn qc-btn flex-grow-1">
                            <i class="bi bi-funnel me-1"></i> Apply
                        </button>
                        <?php if ($filter_category > 0 || !empty($filter_status) || !empty($filter_diff) || !empty($filter_class) || $filter_sched !== '' || $search !== ''): ?>
                            <a href="admin_quizzes.php" class="btn qc-btn-ghost" title="Reset Filters">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- ===================== VIEW 1: COMPACT NON-CLIPPING DATA TABLE + MOBILE CARDS ===================== -->
            <div id="quizTableView" class="qc-qstudio-card p-0 mb-4 d-none">
                <!-- Desktop / Tablet Table -->
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-hover align-middle mb-0 qc-custom-table" id="adminQuizzesTable">
                        <thead>
                            <tr class="bg-surface-2 border-bottom text-muted small text-uppercase">
                                <th class="ps-4 py-3">Quiz Details</th>
                                <th>Target &amp; Level</th>
                                <th class="text-center">Content</th>
                                <th class="text-center">Attempts</th>
                                <th>Status &amp; Schedule</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($quizzes)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <div class="qc-icon mx-auto text-muted mb-3" style="width:64px;height:64px;font-size:1.8rem;">
                                            <i class="bi bi-inbox"></i>
                                        </div>
                                        <h5 class="fw-bold">No Quizzes Found</h5>
                                        <p class="small text-muted mb-3">No assessments match your active filter criteria.</p>
                                        <a href="admin_quizzes.php" class="btn qc-btn-ghost btn-sm">Reset All Filters</a>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($quizzes as $quiz): 
                                    $isSched = (int)($quiz['is_scheduled'] ?? 0) === 1;
                                    $schedStatus = get_quiz_schedule_status($quiz);
                                    $diffChip = match ($quiz['difficulty']) {
                                        'Easy' => 'is-success',
                                        'Hard' => 'is-danger',
                                        default => 'is-warning',
                                    };
                                    $startVal = $quiz['schedule_start'] ?? $quiz['start_date'] ?? null;
                                    $endVal = $quiz['schedule_end'] ?? $quiz['end_date'] ?? null;
                                ?>
                                    <tr class="quiz-row-item"
                                        data-title="<?= strtolower(e($quiz['title'])) ?>"
                                        data-category="<?= strtolower(e($quiz['category_name'] ?? '')) ?>"
                                        data-target="<?= strtolower(e($quiz['target_semester'] ?: ($quiz['class'] ?: ''))) ?>"
                                        data-difficulty="<?= strtolower(e($quiz['difficulty'])) ?>">
                                        
                                        <!-- Quiz Details -->
                                        <td class="ps-4 py-3">
                                            <div class="fw-bold mb-1">
                                                <a href="admin_quiz_edit.php?id=<?= (int)$quiz['id'] ?>" class="text-decoration-none hover-primary" style="color:var(--qc-text-heading);">
                                                    <?= htmlspecialchars($quiz['title']) ?>
                                                </a>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                                                <span class="qc-qstudio-chip" style="padding:0.12rem 0.5rem;">
                                                    <i class="bi <?= e($quiz['category_icon'] ?: 'bi-folder') ?> text-amber"></i>
                                                    <?= htmlspecialchars($quiz['category_name'] ?? 'Unassigned') ?>
                                                </span>
                                                <span><i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($quiz['created_at'])) ?></span>
                                                <span><i class="bi bi-award me-1"></i><?= (int)$quiz['total_marks'] ?> marks</span>
                                            </div>
                                        </td>

                                        <!-- Target & Difficulty -->
                                        <td class="py-3">
                                            <div class="d-flex flex-column align-items-start gap-1">
                                                <span class="qc-qstudio-chip <?= $isSched ? 'is-warning' : '' ?>">
                                                    <i class="bi bi-mortarboard"></i>
                                                    <?= htmlspecialchars($quiz['target_semester'] ?: ($quiz['class'] ?: 'All Students')) ?>
                                                </span>
                                                <span class="qc-qstudio-chip <?= $diffChip ?> text-uppercase" style="font-size:0.68rem;">
                                                    <?= htmlspecialchars($quiz['difficulty']) ?>
                                                </span>
                                            </div>
                                        </td>

                                        <!-- Content -->
                                        <td class="text-center py-3 text-nowrap">
                                            <div class="fw-bold"><?= (int)$quiz['question_count'] ?> Qs</div>
                                            <small class="text-muted"><?= (int)$quiz['timer_minutes'] ?>m timer</small>
                                        </td>

                                        <!-- Attempts -->
                                        <td class="text-center py-3 text-nowrap">
                                            <a href="results.php?quiz=<?= (int)$quiz['id'] ?>" class="qc-qstudio-chip is-teal text-decoration-none fw-bold" title="View Student Results">
                                                <i class="bi bi-people"></i> <?= (int)$quiz['attempt_count'] ?>
                                            </a>
                                        </td>

                                        <!-- Status & Schedule -->
                                        <td class="py-3">
                                            <div class="mb-1"><?= get_quiz_schedule_badge($schedStatus) ?></div>
                                            <?php if ($isSched && $startVal && $endVal): ?>
                                                <div class="small text-muted" style="font-size:0.72rem;">
                                                    <span class="text-success"><?= e(nice_date($startVal)) ?></span> &rarr; <span class="text-danger"><?= e(nice_date($endVal)) ?></span>
                                                </div>
                                            <?php else: ?>
                                                <div class="small text-muted" style="font-size:0.72rem;"><i class="bi bi-infinity me-1"></i>Always Open</div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Actions (compact, never clipped!) -->
                                        <td class="py-3 pe-4 text-end text-nowrap">
                                            <div class="d-inline-flex gap-1 align-items-center">
                                                <a href="admin_quiz_edit.php?id=<?= $quiz['id'] ?>"
                                                   class="btn btn-sm qc-btn-ghost py-1 px-2" title="Edit Quiz &amp; Settings">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="results.php?quiz=<?= $quiz['id'] ?>"
                                                   class="btn btn-sm qc-btn-ghost py-1 px-2 text-info" title="View Results">
                                                    <i class="bi bi-bar-chart"></i>
                                                </a>
                                                <form method="post" class="d-inline m-0" onsubmit="return confirm('Toggle quiz publish status?')">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="id" value="<?= (int)$quiz['id'] ?>">
                                                    <button type="submit" class="btn btn-sm py-1 px-2 btn-outline-<?= $quiz['status'] === 'active' ? 'warning' : 'success' ?>"
                                                            title="<?= $quiz['status'] === 'active' ? 'Deactivate (Draft)' : 'Publish (Activate)' ?>">
                                                        <i class="bi bi-<?= $quiz['status'] === 'active' ? 'pause-fill' : 'play-fill' ?>"></i>
                                                    </button>
                                                </form>
                                                <div class="dropdown d-inline">
                                                    <button class="btn btn-sm qc-btn-ghost py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More actions">
                                                        <i class="bi bi-three-dots-vertical"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border">
                                                        <li>
                                                            <a class="dropdown-item" href="<?= e(base_url('quiz_preview.php?id=' . $quiz['id'])) ?>" target="_blank">
                                                                <i class="bi bi-eye text-primary me-2"></i> Preview Quiz
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <form method="post" onsubmit="return confirm('Duplicate this quiz?')">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="action" value="duplicate">
                                                                <input type="hidden" name="id" value="<?= (int)$quiz['id'] ?>">
                                                                <button type="submit" class="dropdown-item">
                                                                    <i class="bi bi-copy text-info me-2"></i> Duplicate Quiz
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form method="post" onsubmit="return confirm('Delete this quiz and all questions permanently?')">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="action" value="delete">
                                                                <input type="hidden" name="id" value="<?= (int)$quiz['id'] ?>">
                                                                <button type="submit" class="dropdown-item text-danger">
                                                                    <i class="bi bi-trash text-danger me-2"></i> Delete Quiz
                                                                </button>
                                                            </form>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Quiz Card List (shown below md breakpoint) -->
                <div class="d-md-none p-3" id="adminQuizzesMobileList">
                    <?php if (empty($quizzes)): ?>
                        <div class="text-center py-4 text-muted">
                            <div class="qc-icon mx-auto text-muted mb-3" style="width:56px;height:56px;font-size:1.5rem;">
                                <i class="bi bi-inbox"></i>
                            </div>
                            <h6 class="fw-bold mb-1">No Quizzes Found</h6>
                            <p class="small text-muted mb-3">No assessments match your active filter criteria.</p>
                            <a href="admin_quizzes.php" class="btn qc-btn-ghost btn-sm">Reset All Filters</a>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($quizzes as $quiz):
                                $isSched = (int)($quiz['is_scheduled'] ?? 0) === 1;
                                $schedStatus = get_quiz_schedule_status($quiz);
                                $diffChip = match ($quiz['difficulty']) {
                                    'Easy' => 'is-success',
                                    'Hard' => 'is-danger',
                                    default => 'is-warning',
                                };
                                $startVal = $quiz['schedule_start'] ?? $quiz['start_date'] ?? null;
                                $endVal = $quiz['schedule_end'] ?? $quiz['end_date'] ?? null;
                            ?>
                                <article class="qc-mobile-quiz-card border rounded-4 p-3 bg-surface-2 quiz-mobile-item"
                                         data-title="<?= strtolower(e($quiz['title'])) ?>"
                                         data-category="<?= strtolower(e($quiz['category_name'] ?? '')) ?>"
                                         data-target="<?= strtolower(e($quiz['target_semester'] ?: ($quiz['class'] ?: ''))) ?>"
                                         data-difficulty="<?= strtolower(e($quiz['difficulty'])) ?>">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div class="min-w-0 flex-grow-1">
                                            <a href="admin_quiz_edit.php?id=<?= (int)$quiz['id'] ?>" class="fw-bold text-decoration-none d-block" style="color:var(--qc-text-heading);line-height:1.35;">
                                                <?= htmlspecialchars($quiz['title']) ?>
                                            </a>
                                            <div class="small text-muted mt-1">
                                                <i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($quiz['created_at'])) ?>
                                                &middot; <?= (int)$quiz['total_marks'] ?> marks
                                            </div>
                                        </div>
                                        <div class="flex-shrink-0"><?= get_quiz_schedule_badge($schedStatus) ?></div>
                                    </div>

                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        <span class="qc-qstudio-chip" style="padding:0.14rem 0.5rem;">
                                            <i class="bi <?= e($quiz['category_icon'] ?: 'bi-folder') ?> text-amber"></i>
                                            <?= htmlspecialchars($quiz['category_name'] ?? 'Unassigned') ?>
                                        </span>
                                        <span class="qc-qstudio-chip <?= $isSched ? 'is-warning' : '' ?>" style="padding:0.14rem 0.5rem;">
                                            <i class="bi bi-mortarboard"></i>
                                            <?= htmlspecialchars($quiz['target_semester'] ?: ($quiz['class'] ?: 'All Students')) ?>
                                        </span>
                                        <span class="qc-qstudio-chip <?= $diffChip ?> text-uppercase" style="font-size:0.66rem;padding:0.14rem 0.5rem;">
                                            <?= htmlspecialchars($quiz['difficulty']) ?>
                                        </span>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small text-muted py-2 px-2 rounded-3 bg-surface border mb-2">
                                        <span><i class="bi bi-question-circle text-primary me-1"></i><strong><?= (int)$quiz['question_count'] ?></strong> Qs</span>
                                        <span><i class="bi bi-clock text-info me-1"></i><strong><?= (int)$quiz['timer_minutes'] ?>m</strong></span>
                                        <a href="results.php?quiz=<?= (int)$quiz['id'] ?>" class="text-decoration-none fw-semibold" style="color:var(--qc-primary);">
                                            <i class="bi bi-people me-1"></i><?= (int)$quiz['attempt_count'] ?> attempts
                                        </a>
                                    </div>

                                    <div class="small text-muted mb-3">
                                        <?php if ($isSched && $startVal && $endVal): ?>
                                            <i class="bi bi-calendar-range me-1 text-warning"></i>
                                            <span class="text-success"><?= e(nice_date($startVal)) ?></span> &rarr; <span class="text-danger"><?= e(nice_date($endVal)) ?></span>
                                        <?php else: ?>
                                            <i class="bi bi-infinity me-1"></i>Always Open
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="admin_quiz_edit.php?id=<?= (int)$quiz['id'] ?>" class="btn qc-btn btn-sm flex-grow-1">
                                            <i class="bi bi-pencil me-1"></i> Edit
                                        </a>
                                        <a href="results.php?quiz=<?= (int)$quiz['id'] ?>" class="btn qc-btn-ghost btn-sm text-info" title="View Results">
                                            <i class="bi bi-bar-chart"></i>
                                        </a>
                                        <form method="post" class="m-0" onsubmit="return confirm('Toggle quiz publish status?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?= (int)$quiz['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-<?= $quiz['status'] === 'active' ? 'warning' : 'success' ?>"
                                                    title="<?= $quiz['status'] === 'active' ? 'Deactivate (Draft)' : 'Publish (Activate)' ?>">
                                                <i class="bi bi-<?= $quiz['status'] === 'active' ? 'pause-fill' : 'play-fill' ?>"></i>
                                            </button>
                                        </form>
                                        <div class="dropdown">
                                            <button class="btn btn-sm qc-btn-ghost" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More actions">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border">
                                                <li>
                                                    <a class="dropdown-item" href="<?= e(base_url('quiz_preview.php?id=' . $quiz['id'])) ?>" target="_blank">
                                                        <i class="bi bi-eye text-primary me-2"></i> Preview Quiz
                                                    </a>
                                                </li>
                                                <li>
                                                    <form method="post" onsubmit="return confirm('Duplicate this quiz?')">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="duplicate">
                                                        <input type="hidden" name="id" value="<?= (int)$quiz['id'] ?>">
                                                        <button type="submit" class="dropdown-item">
                                                            <i class="bi bi-copy text-info me-2"></i> Duplicate Quiz
                                                        </button>
                                                    </form>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form method="post" onsubmit="return confirm('Delete this quiz and all questions permanently?')">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= (int)$quiz['id'] ?>">
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="bi bi-trash text-danger me-2"></i> Delete Quiz
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ===================== VIEW 2: VISUAL CARD GRID (DEFAULT) ===================== -->
            <div id="quizGridView" class="row g-3 g-lg-4 mb-4">
                <?php if (empty($quizzes)): ?>
                    <div class="col-12">
                        <div class="qc-qstudio-card text-center py-5 text-muted">
                            <i class="bi bi-inbox display-6 d-block mb-2 opacity-50"></i>
                            <h5 class="fw-bold mb-1">No Quizzes Found</h5>
                            <p class="small mb-3">No assessments match your active filters.</p>
                            <a href="admin_quizzes.php" class="btn qc-btn-ghost btn-sm">Reset All Filters</a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($quizzes as $quiz): 
                        $isSched = (int)($quiz['is_scheduled'] ?? 0) === 1;
                        $schedStatus = get_quiz_schedule_status($quiz);
                        $diffChip = match ($quiz['difficulty']) {
                            'Easy' => 'is-success',
                            'Hard' => 'is-danger',
                            default => 'is-warning',
                        };
                        $avgPct = $quiz['avg_percentage'] !== null ? round((float)$quiz['avg_percentage']) . '%' : '—';
                        $startVal = $quiz['schedule_start'] ?? $quiz['start_date'] ?? null;
                        $endVal = $quiz['schedule_end'] ?? $quiz['end_date'] ?? null;
                    ?>
                        <div class="col-12 col-md-6 col-xl-4 quiz-grid-item"
                             data-title="<?= strtolower(e($quiz['title'])) ?>"
                             data-category="<?= strtolower(e($quiz['category_name'] ?? '')) ?>"
                             data-target="<?= strtolower(e($quiz['target_semester'] ?: ($quiz['class'] ?: ''))) ?>"
                             data-difficulty="<?= strtolower(e($quiz['difficulty'])) ?>">
                            
                            <article class="qc-qstudio-card qc-quiz-studio-tile h-100 d-flex flex-column gap-3">
                                <!-- Top Row: Category Icon + Status -->
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="qc-qstudio-kpi-icon <?= $isSched ? 'is-amber' : 'is-teal' ?> flex-shrink-0" style="width:36px;height:36px;font-size:1rem;">
                                            <i class="bi <?= e($quiz['category_icon'] ?: 'bi-journal-text') ?>"></i>
                                        </span>
                                        <span class="small fw-semibold text-muted text-truncate"><?= e($quiz['category_name'] ?? 'General') ?></span>
                                    </div>
                                    <div class="flex-shrink-0"><?= get_quiz_schedule_badge($schedStatus) ?></div>
                                </div>

                                <!-- Title & Description -->
                                <div>
                                    <h5 class="fw-bold mb-1" style="line-height:1.3;">
                                        <a href="admin_quiz_edit.php?id=<?= (int)$quiz['id'] ?>" class="text-decoration-none hover-primary" style="color:var(--qc-text-heading);">
                                            <?= e($quiz['title']) ?>
                                        </a>
                                    </h5>
                                    <p class="text-muted small mb-0" style="line-height:1.45;">
                                        <?= e(mb_strimwidth($quiz['description'] ?: 'Assessment managed through QuizCraft Studio.', 0, 92, '...')) ?>
                                    </p>
                                </div>

                                <!-- Target & Difficulty Chips -->
                                <div class="d-flex flex-wrap align-items-center gap-1 mt-auto">
                                    <span class="qc-qstudio-chip <?= $isSched ? 'is-warning' : '' ?>">
                                        <i class="bi bi-mortarboard"></i> <?= e($quiz['target_semester'] ?: ($quiz['class'] ?: 'All Students')) ?>
                                    </span>
                                    <span class="qc-qstudio-chip <?= $diffChip ?> text-uppercase" style="font-size:0.68rem;"><?= e($quiz['difficulty']) ?></span>
                                    <span class="qc-qstudio-chip" style="font-size:0.68rem;">
                                        <i class="bi bi-award"></i> <?= (int)$quiz['total_marks'] ?> marks
                                    </span>
                                </div>

                                <!-- 4-Column Mini Metrics Strip -->
                                <div class="qc-alumni-metrics">
                                    <div class="qc-alumni-metric">
                                        <div class="qc-alumni-metric-val"><?= (int)$quiz['question_count'] ?></div>
                                        <div class="qc-alumni-metric-lbl">Qs</div>
                                    </div>
                                    <div class="qc-alumni-metric">
                                        <div class="qc-alumni-metric-val"><?= (int)$quiz['timer_minutes'] ?>m</div>
                                        <div class="qc-alumni-metric-lbl">Timer</div>
                                    </div>
                                    <div class="qc-alumni-metric">
                                        <div class="qc-alumni-metric-val"><?= (int)$quiz['attempt_count'] ?></div>
                                        <div class="qc-alumni-metric-lbl">Tries</div>
                                    </div>
                                    <div class="qc-alumni-metric">
                                        <div class="qc-alumni-metric-val"><?= e($avgPct) ?></div>
                                        <div class="qc-alumni-metric-lbl">Avg</div>
                                    </div>
                                </div>

                                <!-- Schedule Line -->
                                <div class="small text-muted d-flex align-items-center justify-content-between gap-2" style="font-size:0.74rem;">
                                    <?php if ($isSched && $startVal && $endVal): ?>
                                        <span><i class="bi bi-calendar-range text-amber me-1"></i><?= e(nice_date($startVal)) ?> &rarr; <?= e(nice_date($endVal)) ?></span>
                                    <?php else: ?>
                                        <span><i class="bi bi-infinity me-1"></i>Always Open</span>
                                    <?php endif; ?>
                                    <span><?= date('d M Y', strtotime($quiz['created_at'])) ?></span>
                                </div>

                                <!-- Actions Bar -->
                                <div class="d-flex gap-2 pt-2 border-top">
                                    <a href="admin_quiz_edit.php?id=<?= (int)$quiz['id'] ?>" class="btn qc-btn btn-sm flex-grow-1">
                                        <i class="bi bi-pencil me-1"></i> Edit Studio
                                    </a>
                                    <a href="results.php?quiz=<?= (int)$quiz['id'] ?>" class="btn qc-btn-ghost btn-sm text-info" title="View Results">
                                        <i class="bi bi-bar-chart"></i>
                                    </a>
                                    <form method="post" class="m-0" onsubmit="return confirm('Toggle quiz publish status?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?= (int)$quiz['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-<?= $quiz['status'] === 'active' ? 'warning' : 'success' ?>"
                                                title="<?= $quiz['status'] === 'active' ? 'Deactivate (Draft)' : 'Publish (Activate)' ?>">
                                            <i class="bi bi-<?= $quiz['status'] === 'active' ? 'pause-fill' : 'play-fill' ?>"></i>
                                        </button>
                                    </form>
                                    <div class="dropdown">
                                        <button class="btn btn-sm qc-btn-ghost" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More actions">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border">
                                            <li>
                                                <a class="dropdown-item" href="<?= e(base_url('quiz_preview.php?id=' . $quiz['id'])) ?>" target="_blank">
                                                    <i class="bi bi-eye text-primary me-2"></i> Preview Quiz
                                                </a>
                                            </li>
                                            <li>
                                                <form method="post" onsubmit="return confirm('Duplicate this quiz?')">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="duplicate">
                                                    <input type="hidden" name="id" value="<?= (int)$quiz['id'] ?>">
                                                    <button type="submit" class="dropdown-item">
                                                        <i class="bi bi-copy text-info me-2"></i> Duplicate Quiz
                                                    </button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form method="post" onsubmit="return confirm('Delete this quiz and all questions permanently?')">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int)$quiz['id'] ?>">
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="bi bi-trash text-danger me-2"></i> Delete Quiz
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>

<!-- ===================== MODAL: CREATE QUIZ WIZARD ===================== -->
<div class="modal fade" id="createQuizModal" tabindex="-1" aria-labelledby="createQuizModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content qc-card border-warning border-opacity-25 shadow-lg">
            
            <div class="modal-header border-bottom border-surface px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="qc-stat-icon-badge bg-warning bg-opacity-10 text-warning" style="width:40px;height:40px;">
                        <i class="bi bi-plus-circle-fill fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" style="color:var(--qc-text-heading);" id="createQuizModalLabel">Create Assessment</h5>
                        <small class="text-muted">Define quiz parameters, scheduling window, and optional initial question</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="post" action="admin_quizzes.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_quiz">

                <div class="modal-body p-4">
                    
                    <!-- Wizard Navigation Tabs -->
                    <ul class="nav nav-pills nav-fill bg-surface-2 p-1 rounded-3 mb-4" id="quizWizardTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold small" id="tab-general-btn" data-bs-toggle="pill" data-bs-target="#tab-general" type="button" role="tab">
                                <i class="bi bi-sliders me-1"></i> 1. General Settings
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold small" id="tab-schedule-btn" data-bs-toggle="pill" data-bs-target="#tab-schedule" type="button" role="tab">
                                <i class="bi bi-calendar-check me-1"></i> 2. Schedule & Target
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold small" id="tab-question-btn" data-bs-toggle="pill" data-bs-target="#tab-question" type="button" role="tab">
                                <i class="bi bi-question-circle me-1"></i> 3. Initial Question
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="quizWizardTabContent">
                        
                        <!-- TAB 1: GENERAL SETTINGS -->
                        <div class="tab-pane fade show active" id="tab-general" role="tabpanel">
                            <div class="row g-3">
                                <div class="col-12 col-md-8">
                                    <label class="form-label fw-bold small">Quiz Title *</label>
                                    <input type="text" name="title" class="form-control" required
                                           value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                                           placeholder="e.g. Data Structures - Unit 2 Exam">
                                </div>

                                <div class="col-12 col-md-4">
                                    <label class="form-label fw-bold small">Category *</label>
                                    <select name="category_id" class="form-select" required>
                                        <option value="">-- Select Category --</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cat['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-12 col-md-4">
                                    <label class="form-label fw-bold small">Difficulty</label>
                                    <select name="difficulty" class="form-select">
                                        <option value="Easy" <?= ($_POST['difficulty'] ?? '') === 'Easy' ? 'selected' : '' ?>>Easy</option>
                                        <option value="Medium" <?= ($_POST['difficulty'] ?? 'Medium') === 'Medium' ? 'selected' : '' ?>>Medium</option>
                                        <option value="Hard" <?= ($_POST['difficulty'] ?? '') === 'Hard' ? 'selected' : '' ?>>Hard</option>
                                    </select>
                                </div>

                                <div class="col-6 col-md-4">
                                    <label class="form-label fw-bold small">Timer (Minutes) *</label>
                                    <input type="number" name="timer_minutes" class="form-control" min="1" required
                                           value="<?= (int) ($_POST['timer_minutes'] ?? 30) ?>">
                                </div>

                                <div class="col-6 col-md-4">
                                    <label class="form-label fw-bold small">Passing Mark (%) *</label>
                                    <input type="number" name="pass_percentage" class="form-control" min="0" max="100" required
                                           value="<?= (int) ($_POST['pass_percentage'] ?? 40) ?>">
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold small">Description / Instructions</label>
                                    <textarea name="description" class="form-control" rows="2"
                                              placeholder="Overview, syllabus topics, or special guidelines..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                                </div>

                                <?php $qcSecurityFormValues = $examSecuritySettings ?? qc_exam_security_defaults(); $qcSecurityPrefix = 'adminCreateSecurity'; include __DIR__ . '/../includes/exam_security_settings_fields.php'; ?>
                                <div class="col-12">
                                    <label class="form-label fw-bold small">Publish Status</label>
                                    <div class="d-flex flex-column flex-sm-row gap-2 gap-sm-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="status" id="mStatusActive" value="active" <?= ($_POST['status'] ?? 'active') === 'active' ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="mStatusActive">
                                                <strong>Published (Active)</strong> &mdash; Visible to students according to schedule.
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="status" id="mStatusDraft" value="inactive" <?= ($_POST['status'] ?? '') === 'inactive' ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="mStatusDraft">
                                                <strong>Draft (Inactive)</strong> &mdash; Hide from students until ready.
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: SCHEDULE & TARGET -->
                        <div class="tab-pane fade" id="tab-schedule" role="tabpanel">
                            <div class="p-3 p-md-4 rounded-3 border border-surface bg-surface-2 mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div>
                                        <h6 class="fw-bold mb-1" style="color:var(--qc-text-heading);"><i class="bi bi-clock-history text-warning me-2"></i>Scheduled Assessment Window</h6>
                                        <small class="text-muted">Enforces strict start and end time window in <strong>Asia/Kolkata (IST)</strong> timezone</small>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_scheduled" value="1" id="modalEnableScheduleSwitch" 
                                               <?= !empty($_POST['is_scheduled']) ? 'checked' : 'checked' ?> 
                                               onchange="document.getElementById('modalScheduleFields').style.display = this.checked ? 'flex' : 'none'">
                                        <label class="form-check-label fw-bold small" for="modalEnableScheduleSwitch">Enable Scheduling</label>
                                    </div>
                                </div>

                                <div class="row g-3" id="modalScheduleFields">
                                    <div class="col-md-12">
                                        <label class="form-label fw-bold small">Target Semester *</label>
                                        <select name="target_semester" class="form-select">
                                            <option value="">-- Select Target Semester --</option>
                                            <?php foreach ($allSemesters as $semOpt): ?>
                                                <option value="<?= e($semOpt) ?>" <?= ($_POST['target_semester'] ?? '') === $semOpt ? 'selected' : '' ?>><?= e($semOpt) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-muted">Only enrolled students belonging to this semester will be allowed to access.</small>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">Exam Start Time (IST) *</label>
                                        <input type="datetime-local" name="schedule_start" class="form-control" 
                                               value="<?= htmlspecialchars($_POST['schedule_start'] ?? '') ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">Exam End Time (IST) *</label>
                                        <input type="datetime-local" name="schedule_end" class="form-control" 
                                               value="<?= htmlspecialchars($_POST['schedule_end'] ?? '') ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info py-2 small mb-0 d-flex align-items-center gap-2">
                                <i class="bi bi-bell text-info fs-5"></i>
                                <div>When published, eligible students in the target semester will automatically receive an email alert with exam timing details.</div>
                            </div>
                        </div>

                        <!-- TAB 3: FIRST QUESTION -->
                        <div class="tab-pane fade" id="tab-question" role="tabpanel">
                            <p class="text-muted small mb-3">You can add your first multiple choice question now, or leave it blank and add questions via the Question Bank / AI Generator later.</p>

                            <div class="mb-3">
                                <label class="form-label fw-bold small">Question Text</label>
                                <textarea name="question_text" class="form-control" rows="2"
                                          placeholder="e.g. What is the time complexity of binary search?"><?= htmlspecialchars($_POST['question_text'] ?? '') ?></textarea>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Option A</label>
                                    <input type="text" name="option_a" class="form-control form-control-sm" placeholder="Option A"
                                           value="<?= htmlspecialchars($_POST['option_a'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Option B</label>
                                    <input type="text" name="option_b" class="form-control form-control-sm" placeholder="Option B"
                                           value="<?= htmlspecialchars($_POST['option_b'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Option C</label>
                                    <input type="text" name="option_c" class="form-control form-control-sm" placeholder="Option C"
                                           value="<?= htmlspecialchars($_POST['option_c'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Option D</label>
                                    <input type="text" name="option_d" class="form-control form-control-sm" placeholder="Option D"
                                           value="<?= htmlspecialchars($_POST['option_d'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small">Correct Option</label>
                                    <select name="correct_option" class="form-select form-select-sm">
                                        <option value="">-- Choose Option --</option>
                                        <option value="A" <?= ($_POST['correct_option'] ?? '') === 'A' ? 'selected' : '' ?>>A</option>
                                        <option value="B" <?= ($_POST['correct_option'] ?? '') === 'B' ? 'selected' : '' ?>>B</option>
                                        <option value="C" <?= ($_POST['correct_option'] ?? '') === 'C' ? 'selected' : '' ?>>C</option>
                                        <option value="D" <?= ($_POST['correct_option'] ?? '') === 'D' ? 'selected' : '' ?>>D</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small">Marks</label>
                                    <input type="number" name="marks" class="form-control form-control-sm" min="1"
                                           value="<?= (int) ($_POST['marks'] ?? 1) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small">Negative Marks</label>
                                    <input type="number" name="negative_marks" class="form-control form-control-sm" min="0"
                                           value="<?= (int) ($_POST['negative_marks'] ?? 0) ?>">
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer border-top border-surface px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning fw-bold px-4">
                        <i class="bi bi-check-lg me-1"></i> Create & Launch Studio
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ===================== JAVASCRIPT: INSTANT SEARCH & VIEW TOGGLE ===================== -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. View Mode Persistence (Card Grid default)
    const savedMode = localStorage.getItem('qc_quiz_view_mode_v2') || 'grid';
    switchViewMode(savedMode, false);

    // 2. Client-side Realtime Quick Filtering
    const searchInput = document.getElementById('clientSearchInput');
    const rows = document.querySelectorAll('.quiz-row-item');
    const mobileCards = document.querySelectorAll('.quiz-mobile-item');
    const cards = document.querySelectorAll('.quiz-grid-item');
    const countText = document.getElementById('visibleQuizCountText');
    const totalCount = <?= count($quizzes) ?>;

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            let matched = 0;

            rows.forEach(r => {
                const title = r.dataset.title || '';
                const cat = r.dataset.category || '';
                const target = r.dataset.target || '';
                const isMatch = !q || title.includes(q) || cat.includes(q) || target.includes(q);
                r.style.display = isMatch ? '' : 'none';
                if (isMatch) matched++;
            });

            mobileCards.forEach(mc => {
                const title = mc.dataset.title || '';
                const cat = mc.dataset.category || '';
                const target = mc.dataset.target || '';
                const isMatch = !q || title.includes(q) || cat.includes(q) || target.includes(q);
                mc.style.display = isMatch ? '' : 'none';
            });

            cards.forEach(c => {
                const title = c.dataset.title || '';
                const cat = c.dataset.category || '';
                const target = c.dataset.target || '';
                const isMatch = !q || title.includes(q) || cat.includes(q) || target.includes(q);
                c.style.display = isMatch ? '' : 'none';
            });

            if (countText) {
                countText.textContent = `Showing ${matched} of ${totalCount}`;
            }
        });
    }

    // Auto open modal on error if needed
    <?php if ($showCreateModal && !empty($errors)): ?>
    const modalEl = document.getElementById('createQuizModal');
    if (modalEl) {
        const bsModal = new bootstrap.Modal(modalEl);
        bsModal.show();
    }
    <?php endif; ?>
});

function switchViewMode(mode, save = true) {
    const tableEl = document.getElementById('quizTableView');
    const gridEl = document.getElementById('quizGridView');
    const tableBtn = document.getElementById('viewModeTableBtn');
    const gridBtn = document.getElementById('viewModeGridBtn');

    if (mode === 'grid') {
        if (tableEl) tableEl.classList.add('d-none');
        if (gridEl) gridEl.classList.remove('d-none');
        if (tableBtn) { tableBtn.classList.remove('active', 'qc-btn'); tableBtn.classList.add('qc-btn-ghost', 'border-0'); }
        if (gridBtn) { gridBtn.classList.add('active', 'qc-btn'); gridBtn.classList.remove('qc-btn-ghost', 'border-0'); }
    } else {
        if (tableEl) tableEl.classList.remove('d-none');
        if (gridEl) gridEl.classList.add('d-none');
        if (tableBtn) { tableBtn.classList.add('active', 'qc-btn'); tableBtn.classList.remove('qc-btn-ghost', 'border-0'); }
        if (gridBtn) { gridBtn.classList.remove('active', 'qc-btn'); gridBtn.classList.add('qc-btn-ghost', 'border-0'); }
    }
    if (save) {
        localStorage.setItem('qc_quiz_view_mode_v2', mode);
    }
}
</script>

<style>
.qc-quiz-studio-tile {
    transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
}
.qc-quiz-studio-tile:hover {
    transform: translateY(-3px);
    border-color: var(--qc-primary) !important;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.18);
}
.qc-custom-table tbody tr {
    transition: background-color 0.15s ease;
}
.qc-custom-table tbody tr:hover {
    background-color: var(--qc-surface-2) !important;
}
.hover-primary:hover {
    color: var(--qc-primary) !important;
}
.qc-stat-icon-badge {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.nav-pills .nav-link.active {
    background-color: var(--qc-primary);
    color: #082522 !important;
}
html[data-bs-theme="light"] .nav-pills .nav-link.active {
    color: #ffffff !important;
}
.nav-pills .nav-link {
    color: var(--qc-muted);
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
