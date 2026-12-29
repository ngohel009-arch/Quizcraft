<?php
/**
 * QuizCraft - Admin: Export Quizzes
 * Exports selected quizzes and their questions to a JSON file.
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_quizzes');

$quizId = (int) ($_GET['id'] ?? 0); // Optional: export a single quiz

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $selectedQuizIds = $_POST['quiz_ids'] ?? [];
    if (!is_array($selectedQuizIds) || empty($selectedQuizIds)) {
        set_flash('danger', 'Please select at least one quiz to export.');
        redirect(base_url('superadmin/export_quiz.php'));
    }
    $quizIdsToExport = array_map('intval', $selectedQuizIds);
} elseif ($quizId > 0) {
    $quizIdsToExport = [$quizId];
} else {
    $quizIdsToExport = []; // Will fetch all if none selected
}

$exportData = [];

$quizzesToFetch = empty($quizIdsToExport)
    ? db_all($conn, 'SELECT * FROM quizzes ORDER BY title')
    : db_all($conn, 'SELECT * FROM quizzes WHERE id IN (' . implode(',', $quizIdsToExport) . ') ORDER BY title');

foreach ($quizzesToFetch as $quiz) {
    $questions = db_all($conn, 'SELECT * FROM questions WHERE quiz_id = ? ORDER BY id', 'i', [$quiz['id']]);
    $quiz['questions'] = $questions;
    $exportData[] = $quiz;
}

if (!empty($exportData)) {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="quizcraft_export_' . date('Ymd_His') . '.json"');
    echo json_encode($exportData, JSON_PRETTY_PRINT);
    exit;
} else {
    set_flash('warning', 'No quizzes found to export.');
    redirect(base_url('superadmin/admin_quizzes.php'));
}

$allQuizzes = db_all($conn, 'SELECT id, title FROM quizzes ORDER BY title');

$page_title = 'Export Quizzes';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div>
                    <h3 class="mb-1"><i class="bi bi-download text-amber me-2"></i>Export Quizzes</h3>
                    <p class="text-muted mb-0">Select quizzes to export as a QuizCraft JSON file.</p>
                </div>
            </div>

            <?php if ($flash = get_flash()): ?>
                <div class="alert alert-<?= $flash['type'] ?> border-0 shadow-sm mb-4">
                    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i><?= $flash['message'] ?>
                </div>
            <?php endif; ?>

            <div class="qc-card p-4">
                <form method="post">
                    <?= csrf_field() ?>
                    <h5 class="mb-3">Select Quizzes</h5>
                    <?php if (empty($allQuizzes)): ?>
                        <p class="text-muted">No quizzes available to export.</p>
                    <?php else: ?>
                        <div class="mb-3 p-3 rounded" style="max-height: 320px; overflow-y: auto; border: 1px solid var(--qc-line); background: var(--qc-surface-2);">
                            <?php foreach ($allQuizzes as $quiz): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="quiz_ids[]" value="<?= (int) $quiz['id'] ?>" id="quiz_<?= (int) $quiz['id'] ?>">
                                    <label class="form-check-label" for="quiz_<?= (int) $quiz['id'] ?>">
                                        <?= e($quiz['title']) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn qc-btn"><i class="bi bi-download me-1"></i> Export Selected Quizzes</button>
                    <?php endif; ?>
                </form>
            </div>
        </main>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

