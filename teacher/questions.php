<?php
/**
 * QuizCraft - Teacher: Question Bank
 * Manages questions for quizzes created by the teacher.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/ai.php';
require_role('Teacher');
require_permission('manage_questions');

$currentUser = current_user();
$teacherId = (int) $currentUser['id'];

// Fetch quizzes owned by the teacher for dropdowns
$myQuizzes = db_all($conn, 'SELECT id, title FROM quizzes WHERE created_by = ? ORDER BY title', 'i', [$teacherId]);
$myQuizIds = array_column($myQuizzes, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $quizId = (int) ($_POST['quiz_id'] ?? 0);
    $back = base_url('teacher/questions.php' . ($quizId ? '?quiz=' . $quizId : ''));

    // Security: Ensure the target quiz is owned by the teacher
    if ($quizId > 0 && !in_array($quizId, $myQuizIds)) {
        set_flash('danger', 'You do not have permission to modify this quiz.');
        redirect($back);
    }

    if (in_array($action, ['update', 'delete'], true)) {
        $owned = db_one($conn, 'SELECT qs.id FROM questions qs JOIN quizzes q ON q.id = qs.quiz_id WHERE qs.id = ? AND q.created_by = ?', 'ii', [$id, $teacherId]);
        if (!$owned) { http_response_code(403); exit('Question access denied.'); }
    }
    if ($quizId > 0) qc_assert_quiz_editable($conn,$quizId);
    if (isset($owned) && in_array($action,['update','delete'],true)) { $sourceQuiz=(int)db_scalar($conn,'SELECT quiz_id FROM questions WHERE id=?','i',[$id]);qc_assert_quiz_editable($conn,$sourceQuiz); }

    if ($action === 'generate_ai') {
        $topic = trim($_POST['topic'] ?? '');
        $difficulty = $_POST['difficulty'] ?? 'medium';
        $count = min(15, max(1, (int) ($_POST['count'] ?? 5)));
        $marks = max(1, (int) ($_POST['marks'] ?? 1));
        $negMarks = max(0, (int) ($_POST['negative_marks'] ?? 0));

        if ($quizId <= 0 || $topic === '' || !in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
            set_flash('warning', 'Choose a quiz, topic, and valid difficulty.');
            redirect($back);
        }

        $generated = ai_generate_mcqs($topic, $count, $difficulty);
        $inserted = 0;
        if (is_array($generated)) {
            foreach ($generated as $question) {
                if (!is_array($question)) {
                    continue;
                }
                $questionText = trim($question['question'] ?? '');
                $options = $question['options'] ?? [];
                $correctIndex = (int) ($question['correct_index'] ?? -1);
                if ($questionText === '' || !is_array($options) || count($options) < 4 || $correctIndex < 0 || $correctIndex > 3 || !is_scalar($options[0]) || !is_scalar($options[1]) || !is_scalar($options[2]) || !is_scalar($options[3])) {
                    continue;
                }

                db_exec($conn, 'INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks) VALUES (?,?,?,?,?,?,?,?,?,?)', 'isssssssii', [
                    $quizId,
                    $questionText,
                    trim($options[0]),
                    trim($options[1]),
                    trim($options[2]),
                    trim($options[3]),
                    ['A', 'B', 'C', 'D'][$correctIndex],
                    trim($question['explanation'] ?? ''),
                    $marks,
                    $negMarks,
                ]);
                $inserted++;
            }
        }

        if ($inserted > 0) {
            db_exec($conn, 'UPDATE quizzes SET total_marks=(SELECT COALESCE(SUM(marks),0) FROM questions WHERE quiz_id=?) WHERE id=?', 'ii', [$quizId, $quizId]);
            set_flash('success', $inserted . ' AI-generated question' . ($inserted === 1 ? '' : 's') . ' added to the question bank.');
        } else {
            set_flash('danger', 'AI generation failed or returned no valid questions. Check your AI configuration and try again.');
        }
        redirect($back);
    }

    $text = trim($_POST['question_text'] ?? '');
    $a = trim($_POST['option_a'] ?? '');
    $b = trim($_POST['option_b'] ?? '');
    $c = trim($_POST['option_c'] ?? '');
    $d = trim($_POST['option_d'] ?? '');
    $correct = in_array($_POST['correct_option'] ?? '', ['A', 'B', 'C', 'D'], true) ? $_POST['correct_option'] : 'A';
    $expl = trim($_POST['explanation'] ?? '');
    $marks = max(1, (int) ($_POST['marks'] ?? 1));
    $negMarks = max(0, (int) ($_POST['negative_marks'] ?? 0));

    if (in_array($action,['create','update'],true) && ($quizId<=0 || $text==='' || $a==='' || $b==='' || $c==='' || $d==='')) { set_flash('warning','Enter a question and all four answer options.');redirect($back); }
    if ($action === 'create' && $quizId && $text !== '') {
        db_exec($conn, 'INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks) VALUES (?,?,?,?,?,?,?,?,?,?)', 'isssssssii', [$quizId, $text, $a, $b, $c, $d, $correct, $expl, $marks, $negMarks]);
        set_flash('success', 'Question added.');
    } elseif ($action === 'update' && $id) {
        db_exec($conn, 'UPDATE questions SET quiz_id=?, question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, explanation=?, marks=?, negative_marks=? WHERE id=?', 'isssssssiii', [$quizId, $text, $a, $b, $c, $d, $correct, $expl, $marks, $negMarks, $id]);
        set_flash('success', 'Question updated.');
    } elseif ($action === 'delete' && $id) {
        // Verify question belongs to one of the teacher's quizzes before deleting
        $q_to_del = db_one($conn, 'SELECT quiz_id FROM questions WHERE id = ?', 'i', [$id]);
        if ($q_to_del && in_array((int)$q_to_del['quiz_id'], $myQuizIds)) {
            db_exec($conn, 'DELETE FROM questions WHERE id = ?', 'i', [$id]);
            set_flash('success', 'Question deleted.');
        } else {
            set_flash('danger', 'Permission denied.');
        }
    }
    if ($quizId>0) db_exec($conn,'UPDATE quizzes SET total_marks=(SELECT COALESCE(SUM(marks),0) FROM questions WHERE quiz_id=?) WHERE id=?','ii',[$quizId,$quizId]);
    redirect($back);
}

$quizFilter = (int) ($_GET['quiz'] ?? 0);

$sql = 'SELECT q.*, z.title AS quiz_title FROM questions q JOIN quizzes z ON z.id = q.quiz_id WHERE z.created_by = ?';
$types = 'i';
$params = [$teacherId];
if ($quizFilter > 0) {
    $sql .= ' AND q.quiz_id = ?';
    $types .= 'i';
    $params[] = $quizFilter;
}
$sql .= ' ORDER BY q.quiz_id, q.id';
$questions = db_all($conn, $sql, $types, $params);

function teacher_question_fields(array $quizzes, $q = null, $preselect = 0) {
    ob_start(); ?>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Quiz</label><select name="quiz_id" class="form-select" required><?php foreach ($quizzes as $z): $sel = $q ? (int) $q['quiz_id'] === (int) $z['id'] : (int) $preselect === (int) $z['id']; ?><option value="<?= (int) $z['id'] ?>" <?= $sel ? 'selected' : '' ?>><?= e($z['title']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label class="form-label">Marks</label><input type="number" min="1" name="marks" class="form-control" value="<?= (int) ($q['marks'] ?? 1) ?>"></div>
      <div class="col-md-3"><label class="form-label">Negative</label><input type="number" min="0" name="negative_marks" class="form-control" value="<?= (int) ($q['negative_marks'] ?? 0) ?>"></div>
      <div class="col-12"><label class="form-label">Question</label><textarea name="question_text" rows="2" class="form-control" required><?= e($q['question_text'] ?? '') ?></textarea></div>
      <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $key => $col): ?>
        <div class="col-md-6"><label class="form-label">Option <?= $key ?></label><input name="<?= $col ?>" class="form-control" value="<?= e($q[$col] ?? '') ?>" required></div>
      <?php endforeach; ?>
      <div class="col-md-4"><label class="form-label">Correct</label><select name="correct_option" class="form-select"><?php foreach (['A', 'B', 'C', 'D'] as $k): ?><option value="<?= $k ?>" <?= ($q['correct_option'] ?? 'A') === $k ? 'selected' : '' ?>><?= $k ?></option><?php endforeach; ?></select></div>
      <div class="col-md-8"><label class="form-label">Explanation</label><input name="explanation" class="form-control" value="<?= e($q['explanation'] ?? '') ?>"></div>
    </div>
    <?php return ob_get_clean();
}

$page_title = 'Question Bank';
portal_header($page_title, 'teacher');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div><h3 class="mb-0">My Question Bank</h3><small class="text-muted"><?= count($questions) ?> question<?= count($questions) === 1 ? '' : 's' ?> found</small></div>
    <div class="d-flex gap-2">
        <form method="get"><select name="quiz" class="form-select" onchange="this.form.submit()"><option value="0">All My Quizzes</option><?php foreach ($myQuizzes as $z): ?><option value="<?= (int) $z['id'] ?>" <?= $quizFilter === (int) $z['id'] ? 'selected' : '' ?>><?= e($z['title']) ?></option><?php endforeach; ?></select></form>
        <button class="btn btn-outline-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#aiQuestionBank" <?= $myQuizzes ? '' : 'disabled' ?>><i class="bi bi-stars"></i> AI</button>
        <button class="btn qc-btn text-nowrap" data-bs-toggle="modal" data-bs-target="#createQ"><i class="bi bi-plus-lg"></i> Add</button>
    </div>
</div>

<?php foreach ($questions as $i => $q): ?>
<div class="qc-card mb-3">
    <div class="d-flex justify-content-between align-items-start gap-3">
        <div class="flex-grow-1">
            <div class="d-flex flex-wrap gap-2 mb-2"><span class="text-muted small align-self-center"><?= e($q['quiz_title']) ?></span></div>
            <h6 class="mb-2"><?= e($q['question_text']) ?></h6>
            <div class="row g-2 small">
                <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $key => $col): ?>
                <div class="col-md-6"><span class="<?= $q['correct_option'] === $key ? 'text-success fw-semibold' : 'text-muted' ?>"><i class="bi <?= $q['correct_option'] === $key ? 'bi-check-circle-fill' : 'bi-circle' ?>"></i> <?= $key ?>. <?= e($q[$col]) ?></span></div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="text-nowrap">
            <button class="btn qc-btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#editQ<?= (int) $q['id'] ?>"><i class="bi bi-pencil"></i></button>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete this question?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $q['id'] ?>"><input type="hidden" name="quiz_id" value="<?= $quizFilter ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php if (!$questions): ?>
<div class="qc-card text-center py-5"><div class="qc-icon mx-auto"><i class="bi bi-question-square"></i></div><h5>No questions found</h5><p class="text-muted mb-0">Create a quiz first, then add questions to it.</p></div>
<?php endif; ?>

<div class="modal fade" id="aiQuestionBank" tabindex="-1"><div class="modal-dialog modal-md modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?><input type="hidden" name="action" value="generate_ai"><div class="modal-body p-4"><h5 class="mb-1"><i class="bi bi-stars text-primary me-1"></i> Generate with AI</h5><p class="text-muted small mb-3">Create MCQs and add them directly to your question bank.</p><div class="mb-3"><label class="form-label">Quiz</label><select name="quiz_id" class="form-select" required><option value="">Choose a quiz</option><?php foreach ($myQuizzes as $z): ?><option value="<?= (int) $z['id'] ?>" <?= $quizFilter === (int) $z['id'] ? 'selected' : '' ?>><?= e($z['title']) ?></option><?php endforeach; ?></select></div><div class="mb-3"><label class="form-label">Topic</label><input name="topic" class="form-control" placeholder="e.g. Photosynthesis" required maxlength="200"></div><div class="row g-3"><div class="col-6"><label class="form-label">Questions</label><input type="number" name="count" class="form-control" min="1" max="15" value="5" required></div><div class="col-6"><label class="form-label">Difficulty</label><select name="difficulty" class="form-select"><option value="easy">Easy</option><option value="medium" selected>Medium</option><option value="hard">Hard</option></select></div><div class="col-6"><label class="form-label">Marks each</label><input type="number" name="marks" class="form-control" min="1" value="1"></div><div class="col-6"><label class="form-label">Negative marks</label><input type="number" name="negative_marks" class="form-control" min="0" value="0"></div></div><div class="d-flex justify-content-end gap-2 mt-4"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="bi bi-stars me-1"></i> Generate questions</button></div></div></form></div></div>

<div class="modal fade" id="createQ" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?><input type="hidden" name="action" value="create"><div class="modal-body p-4"><h5 class="mb-3">New Question</h5><?= teacher_question_fields($myQuizzes, null, $quizFilter) ?><div class="d-flex justify-content-end gap-2 mt-4"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button class="btn qc-btn">Add Question</button></div></div></form></div></div>

<?php foreach ($questions as $q): ?>
<div class="modal fade" id="editQ<?= (int) $q['id'] ?>" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int) $q['id'] ?>"><div class="modal-body p-4"><h5 class="mb-3">Edit Question</h5><?= teacher_question_fields($myQuizzes, $q) ?><div class="d-flex justify-content-end gap-2 mt-4"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button class="btn qc-btn">Save Changes</button></div></div></form></div></div>
<?php endforeach; ?>

<?php portal_footer(); ?>