<?php
/**
 * QuizCraft - Admin: Import Quizzes
 * Imports quizzes and their questions from a JSON file.
 */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (empty($_FILES['quiz_file']['tmp_name'])) {
        $errors[] = 'Please upload a JSON file.';
    } else {
        $fileContent = file_get_contents($_FILES['quiz_file']['tmp_name']);
        $importData = json_decode($fileContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $errors[] = 'Invalid JSON file: ' . json_last_error_msg();
        } elseif (!is_array($importData)) {
            $errors[] = 'Invalid file format. Expected a JSON array of quizzes.';
        } else {
            $importedCount = 0;
            foreach ($importData as $quizData) {
                if (!isset($quizData['title'], $quizData['questions']) || !is_array($quizData['questions'])) {
                    $errors[] = 'Skipping malformed quiz entry.';
                    continue;
                }

                // Check if quiz with same title already exists
                $existingQuiz = db_one($conn, 'SELECT id FROM quizzes WHERE title = ?', 's', [$quizData['title']]);
                if ($existingQuiz) {
                    // Option: Skip, Update, or Create new with modified title
                    $errors[] = 'Quiz "' . e($quizData['title']) . '" already exists. Skipping import for this quiz.';
                    continue;
                }

                // Insert quiz
                $newQuizId = db_exec(
                    $conn,
                    'INSERT INTO quizzes (category_id, title, description, difficulty, class, timer_minutes, pass_percentage, total_marks, status, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                    'issssiiss',
                    [
                        (int) ($quizData['category_id'] ?? 1), // Default to category 1 if not set
                        $quizData['title'],
                        $quizData['description'] ?? '',
                        $quizData['difficulty'] ?? 'Medium',
                        $quizData['class'] ?? 'All',
                        (int) ($quizData['timer_minutes'] ?? 30),
                        (int) ($quizData['pass_percentage'] ?? 40),
                        (int) ($quizData['total_marks'] ?? 0),
                        $quizData['status'] ?? 'inactive'
                    ]
                );

                if ($newQuizId) {
                    $totalMarks = 0;
                    foreach ($quizData['questions'] as $questionData) {
                        db_exec(
                            $conn,
                            'INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                            'isssssssii',
                            [
                                $newQuizId,
                                $questionData['question_text'] ?? '',
                                $questionData['option_a'] ?? '',
                                $questionData['option_b'] ?? '',
                                $questionData['option_c'] ?? '',
                                $questionData['option_d'] ?? '',
                                $questionData['correct_option'] ?? 'A',
                                $questionData['explanation'] ?? '',
                                (int) ($questionData['marks'] ?? 1),
                                (int) ($questionData['negative_marks'] ?? 0)
                            ]
                        );
                        $totalMarks += (int) ($questionData['marks'] ?? 1);
                    }
                    db_exec($conn, 'UPDATE quizzes SET total_marks = ? WHERE id = ?', 'ii', [$totalMarks, $newQuizId]);
                    $importedCount++;
                }
            }
            $success = "Successfully imported $importedCount quizzes.";
        }
    }
    if ($success) set_flash('success', $success);
    if ($errors) set_flash('danger', implode('<br>', $errors));
    redirect(base_url('superadmin/import_quiz.php'));
}

$page_title = 'Import Quizzes';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div>
                    <h3 class="mb-1"><i class="bi bi-upload text-amber me-2"></i>Import Quizzes</h3>
                    <p class="text-muted mb-0">Upload a JSON file to import quizzes and their questions.</p>
                </div>
            </div>

            <?php if ($flash = get_flash()): ?>
                <div class="alert alert-<?= $flash['type'] ?> border-0 shadow-sm mb-4">
                    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i><?= $flash['message'] ?>
                </div>
            <?php endif; ?>

            <div class="qc-card p-4">
                <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="quiz_file" class="form-label fw-semibold">Upload JSON File</label>
                        <input class="form-control" type="file" id="quiz_file" name="quiz_file" accept=".json" required>
                        <div class="form-text">File must be a valid QuizCraft JSON export.</div>
                    </div>
                    <button type="submit" class="btn qc-btn"><i class="bi bi-upload me-1"></i> Import Quizzes</button>
                </form>
            </div>
        </main>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

