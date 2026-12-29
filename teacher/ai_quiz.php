<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ai.php';
require_role('Teacher');
require_permission('manage_quizzes');

require_once __DIR__ . '/../includes/quiz_targeting.php';
$errors  = [];
$success = '';
$generatedQuestions = [];

// Load categories
$categories = db_all($conn, 'SELECT id, name FROM categories ORDER BY name');

// Optional: load classes
$classes = array_column(
    db_all($conn, 'SELECT label AS name FROM classes WHERE status = "active" ORDER BY sort_order, name'),
    'name'
);

$action = $_POST['action'] ?? '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
}
$selectedCategoryId = (int) ($_POST['category_id'] ?? $_GET['category_id'] ?? 0);

if ($action === 'create_category') {
    $categoryName = trim($_POST['category_name'] ?? '');
    $categoryDescription = trim($_POST['category_description'] ?? '');
    $categoryIcon = trim($_POST['category_icon'] ?? 'bi-folder') ?: 'bi-folder';

    if ($categoryName === '') {
        $errors[] = 'Category name is required.';
    } elseif (db_one($conn, 'SELECT id FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1', 's', [$categoryName])) {
        $errors[] = 'A category with this name already exists.';
    } else {
        $selectedCategoryId = (int) db_exec($conn, 'INSERT INTO categories (name, description, icon, college_id) VALUES (?, ?, ?, NULL)', 'sss', [$categoryName, $categoryDescription, $categoryIcon]);
        $success = 'Category created. You can now use it for this quiz.';
    }
    $categories = db_all($conn, 'SELECT id, name FROM categories ORDER BY name');
}

if ($action === 'generate') {
    $category_id     = (int)($_POST['category_id'] ?? 0);
    $title           = clean_input($_POST['title'] ?? '');
    $description     = clean_input($_POST['description'] ?? '');
    $difficulty      = clean_input($_POST['difficulty'] ?? 'Medium');
    $class           = clean_input($_POST['class'] ?? '');
    $timer_minutes   = (int)($_POST['timer_minutes'] ?? 30);
    $pass_percentage = (int)($_POST['pass_percentage'] ?? 40);
    $topic           = clean_input($_POST['topic'] ?? '');
    $count           = min((int)($_POST['count'] ?? 5), defined('AI_MAX_QUESTIONS') ? AI_MAX_QUESTIONS : 15);
    $marks_per_q     = (int)($_POST['marks_per_q'] ?? 1);
    $negative_marks  = max(0, (int)($_POST['negative_marks'] ?? 0));

    if (!qc_validate_quiz_target($conn, current_user(), $class)) $errors[] = 'Select an active target class; your account must have a college and department.';
    // Validation
    if ($category_id <= 0)          $errors[] = "Category is required.";
    if ($title === '')              $errors[] = "Quiz title is required.";
    if ($topic === '')              $errors[] = "Topic is required.";
    if ($timer_minutes < 1)         $errors[] = "Timer must be at least 1 minute.";
    if (!in_array($difficulty, ['Easy', 'Medium', 'Hard'])) {
        $errors[] = "Invalid difficulty.";
    }

    if (empty($errors)) {
        $aiQuestions = ai_generate_mcqs($topic, $count, strtolower($difficulty));

        if ($aiQuestions === null) {
            $errors[] = "AI generation failed. Check AI_API_KEY and model in config.";
        } else {
            $_SESSION['ai_latest_questions'] = [
                'questions'       => $aiQuestions,
                'category_id'     => $category_id,
                'title'           => $title,
                'description'     => $description,
                'difficulty'      => $difficulty,
                'class'           => $class,
                'timer_minutes'   => $timer_minutes,
                'pass_percentage' => $pass_percentage,
                'marks_per_q'     => $marks_per_q,
                'negative_marks'  => $negative_marks,
                'topic'           => $topic,
            ];
            $generatedQuestions = $aiQuestions;
            $success = "Generated " . count($aiQuestions) . " questions. Review them below and create the quiz.";
        }
    }
} elseif ($action === 'save') {
    $selectedIndexes = $_POST['save_index'] ?? [];

    if (empty($selectedIndexes)) {
        $errors[] = "Please select at least one question.";
    } elseif (empty($_SESSION['ai_latest_questions']['questions'])) {
        $errors[] = "Session expired. Please generate questions again.";
    } else {
        $data = $_SESSION['ai_latest_questions'];
        $aiQuestions     = $data['questions'];
        $category_id     = (int)$data['category_id'];
        $title           = $data['title'];
        $description     = $data['description'];
        $difficulty      = $data['difficulty'];
        $class           = $data['class'];
        $timer_minutes   = (int)$data['timer_minutes'];
        $pass_percentage = (int)$data['pass_percentage'];
        $marks_per_q     = (int)$data['marks_per_q'];
        $negative_marks  = max(0, (int)($data['negative_marks'] ?? 0));

        $selectedCount = 0;
        foreach ($selectedIndexes as $idx) {
            if (isset($aiQuestions[(int)$idx])) $selectedCount++;
        }

        if (!qc_validate_quiz_target($conn, current_user(), $class)) {
            $errors[] = 'Target class or department is no longer valid. Generate again.';
        } elseif ($selectedCount === 0) {
            $errors[] = "No valid questions selected.";
        } else {
            $total_marks = $selectedCount * $marks_per_q;

            // 1. Create the quiz (status = inactive so admin can review before activating)
            $quizId = db_exec(
                $conn,
                'INSERT INTO quizzes 
                 (category_id, title, description, difficulty, class, timer_minutes, pass_percentage, total_marks, status, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, "inactive", NOW())',
                'issssiii',
                [
                    $category_id,
                    $title,
                    $description,
                    $difficulty,
                    $class,
                    $timer_minutes,
                    $pass_percentage,
                    $total_marks,
                ]
            );

            db_exec($conn,'UPDATE quizzes SET created_by=?, college_id=?, department_id=? WHERE id=?','iiii',[(int)current_user()['id'],current_user()['college_id'],current_user()['department_id'],$quizId]);
            // 2. Insert selected questions
            $insertCount = 0;
            foreach ($selectedIndexes as $idx) {
                $i = (int)$idx;
                if (!isset($aiQuestions[$i])) continue;

                $q = $aiQuestions[$i];
                $questionText = trim($q['question'] ?? '');
                $options      = $q['options'] ?? [];
                $correctIndex = isset($q['correct_index']) ? (int)$q['correct_index'] : -1;
                $explanation  = trim($q['explanation'] ?? '');

                if ($questionText === '' || count($options) < 4) continue;
                if ($correctIndex < 0 || $correctIndex > 3) continue;

                $correctLetter = ['A', 'B', 'C', 'D'][$correctIndex];

                db_exec(
                    $conn,
                    'INSERT INTO questions 
                     (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    'isssssssii',
                    [
                        $quizId,
                        $questionText,
                        trim($options[0] ?? ''),
                        trim($options[1] ?? ''),
                        trim($options[2] ?? ''),
                        trim($options[3] ?? ''),
                        $correctLetter,
                        $explanation,
                        $marks_per_q,
                        $negative_marks,
                    ]
                );
                $insertCount++;
            }

            if ($insertCount > 0) {
                // Update total_marks in case some questions were skipped
                db_exec($conn, 'UPDATE quizzes SET total_marks = ? WHERE id = ?', 'ii', [$insertCount * $marks_per_q, $quizId]);

                $success = "Quiz <strong>" . htmlspecialchars($title) . "</strong> created successfully with $insertCount questions!";
                unset($_SESSION['ai_latest_questions']);
            } else {
                db_exec($conn, 'DELETE FROM quizzes WHERE id = ?', 'i', [$quizId]);
                $errors[] = "No valid questions could be saved. Make sure AI returned 4 options each.";
            }
        }
    }
}

// Restore questions from session
if ($action !== 'generate' && !empty($_SESSION['ai_latest_questions']['questions'])) {
    $generatedQuestions = $_SESSION['ai_latest_questions']['questions'];
}

$pageTitle = 'AI Quiz Generator';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ========== PAGE CONTENT ========== -->
<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">
            <!-- Header -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div>
                    <h3 class="mb-1"><i class="bi bi-robot text-amber me-2"></i>AI Quiz Generator</h3>
                    <p class="text-muted mb-0">Generate a complete quiz with title, timer, category & questions in one go</p>
                </div>
            </div>

    <!-- Alerts -->
    <?php if ($errors): ?>
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <?php foreach ($errors as $e): ?>
                <div><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success border-0 shadow-sm mb-4">
            <i class="bi bi-check-circle-fill me-2"></i><?= $success ?>
            <?php if (isset($quizId)): ?>
                <div class="mt-3 d-flex flex-wrap gap-2">
                    <a href="<?= e(base_url('teacher/quizzes.php')) ?>" class="btn btn-primary btn-sm">View All Quizzes</a>
                    <a href="quiz_edit.php?id=<?= $quizId ?>" class="btn btn-outline-primary btn-sm">Edit this Quiz</a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- ===================== STEP 1 ===================== -->
    <div class="qc-card mb-4 shadow-sm">
        <div class="p-3 p-md-4">
            <h4 class="fw-bold mb-3 mb-md-4">
                <span class="badge bg-warning text-dark me-2">1</span>
                Quiz Configuration &amp; AI Prompt
            </h4>

            <form method="post" class="row g-3 g-md-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="generate">

                <!-- Title -->
                <div class="col-12 col-md-8">
                    <label class="form-label fw-bold">Quiz Title *</label>
                    <input type="text" name="title" class="form-control" required
                           placeholder="e.g. Java OOP - Inheritance Test"
                           value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
                </div>

                <!-- Category -->
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold">Category *</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"
                                <?= $selectedCategoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="btn btn-outline-primary btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#addCategoryModal"><i class="bi bi-plus-circle me-1"></i>Add category</button>
                </div>

                <!-- Class -->
                <div class="col-6 col-md-4">
                    <label class="form-label fw-bold">Class</label>
                    <?php if (!empty($classes)): ?>
                        <select name="class" class="form-select">
                            <option value="">-- Optional --</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>"
                                    <?= (isset($_POST['class']) && $_POST['class'] === $c) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="text" name="class" class="form-control"
                               placeholder="e.g. CSE-A, 3rd Year"
                               value="<?= htmlspecialchars($_POST['class'] ?? '') ?>">
                    <?php endif; ?>
                </div>

                <!-- Difficulty -->
                <div class="col-6 col-md-4">
                    <label class="form-label fw-bold">Difficulty</label>
                    <select name="difficulty" class="form-select">
                        <option value="Easy"   <?= ($_POST['difficulty'] ?? '') === 'Easy'   ? 'selected' : '' ?>>Easy</option>
                        <option value="Medium" <?= ($_POST['difficulty'] ?? 'Medium') === 'Medium' ? 'selected' : '' ?>>Medium</option>
                        <option value="Hard"   <?= ($_POST['difficulty'] ?? '') === 'Hard'   ? 'selected' : '' ?>>Hard</option>
                    </select>
                </div>

                <!-- Timer + Pass % -->
                <div class="col-6 col-md-2">
                    <label class="form-label fw-bold">Timer (min)</label>
                    <input type="number" name="timer_minutes" class="form-control" min="1"
                           value="<?= (int)($_POST['timer_minutes'] ?? 30) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-bold">Pass %</label>
                    <input type="number" name="pass_percentage" class="form-control" min="0" max="100"
                           value="<?= (int)($_POST['pass_percentage'] ?? 40) ?>">
                </div>

                <!-- Topic -->
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">Topic / Focus *</label>
                    <input type="text" name="topic" class="form-control" required
                           placeholder="e.g. Inheritance, Polymorphism, Constructors"
                           value="<?= htmlspecialchars($_POST['topic'] ?? '') ?>">
                </div>

                <!-- Count + Marks -->
                <div class="col-6 col-md-2">
                    <label class="form-label fw-bold">Questions</label>
                    <input type="number" name="count" class="form-control" min="1" max="20"
                           value="<?= (int)($_POST['count'] ?? 5) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-bold">Marks / Q</label>
                    <input type="number" name="marks_per_q" class="form-control" min="1"
                           value="<?= (int)($_POST['marks_per_q'] ?? 1) ?>">
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label fw-bold">Neg. Marks</label>
                    <input type="number" name="negative_marks" class="form-control" min="0"
                           value="<?= (int)($_POST['negative_marks'] ?? 0) ?>">
                </div>

                <!-- Description -->
                <div class="col-12">
                    <label class="form-label fw-bold">Description (optional)</label>
                    <textarea name="description" class="form-control" rows="2"
                              placeholder="Short description for students..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>

                <div class="col-12 d-grid d-sm-flex">
                    <button type="submit" class="btn qc-btn btn-lg px-sm-4">
                        <i class="bi bi-magic me-2"></i> Generate Questions with AI
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===================== STEP 2 ===================== -->
    <div class="qc-card shadow-sm">
        <div class="p-3 p-md-4">
            <h4 class="fw-bold mb-3 mb-md-4">
                <span class="badge bg-warning text-dark me-2">2</span>
                Review &amp; Publish Quiz
            </h4>

            <?php if (!$generatedQuestions): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-robot display-4 d-block mb-3 opacity-50 text-amber"></i>
                    <p class="mb-0">Generate questions above to review and publish your quiz.</p>
                </div>
            <?php else: ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                        <p class="mb-0 fw-semibold">Select questions to include in the generated quiz:</p>
                        <div class="d-grid d-sm-flex">
                            <button type="submit" class="btn qc-btn shadow">
                                <i class="bi bi-check2-circle me-1"></i> Save &amp; Create Quiz
                            </button>
                        </div>
                    </div>

                    <?php foreach ($generatedQuestions as $i => $q): ?>
                        <div class="qc-card mb-3 border-2 border-warning border-opacity-50">
                            <div class="p-3">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="save_index[]"
                                           value="<?= $i ?>" id="q<?= $i ?>" checked>
                                    <label class="form-check-label fw-bold text-amber" for="q<?= $i ?>">
                                        Include Question #<?= $i + 1 ?>
                                    </label>
                                </div>

                                <h5 class="quiz-title mb-3">
                                    Q<?= $i + 1 ?>. <?= nl2br(htmlspecialchars($q['question'] ?? '')) ?>
                                </h5>

                                <ol type="A" class="mb-3 ps-3">
                                    <?php if (!empty($q['options']) && is_array($q['options'])): ?>
                                        <?php foreach ($q['options'] as $idx => $opt): ?>
                                            <?php $isCorrect = isset($q['correct_index']) && (int)$q['correct_index'] === $idx; ?>
                                            <li class="mb-1 <?= $isCorrect ? 'text-success fw-bold' : '' ?>">
                                                <?= htmlspecialchars($opt) ?>
                                                <?= $isCorrect ? ' <i class="bi bi-check-circle-fill"></i>' : '' ?>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ol>

                                <?php if (!empty($q['explanation'])): ?>
                                    <div class="p-3 rounded-3 bg-surface-2 border small">
                                        <small class="text-muted fw-bold text-uppercase">Explanation</small><br>
                                        <?= nl2br(htmlspecialchars($q['explanation'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-grid d-sm-flex justify-content-sm-end mt-4">
                        <button type="submit" class="btn qc-btn btn-lg px-sm-4">
                            <i class="bi bi-plus-circle me-2"></i> Create Quiz with Selected Questions
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
        </main>
    </div>
</div>

<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_category">
            <div class="modal-body p-4">
                <h5 class="mb-3" id="addCategoryModalLabel"><i class="bi bi-folder-plus text-primary me-2"></i>Add category</h5>
                <div class="mb-3"><label class="form-label">Category name</label><input type="text" name="category_name" class="form-control" required maxlength="100" autofocus></div>
                <div class="mb-3"><label class="form-label">Description <span class="text-muted">(optional)</span></label><textarea name="category_description" class="form-control" rows="2" maxlength="255"></textarea></div>
                <div class="mb-3"><label class="form-label">Icon class</label><input type="text" name="category_icon" class="form-control" value="bi-folder" maxlength="60"></div>
                <div class="d-flex justify-content-end gap-2"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn qc-btn"><i class="bi bi-plus-lg me-1"></i>Create category</button></div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


