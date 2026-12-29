<?php
/**
 * QuizCraft - Admin: question bank CRUD
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_questions');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action  = $_POST['action'] ?? '';
    $id      = (int) ($_POST['id'] ?? 0);
    $quizId  = (int) ($_POST['quiz_id'] ?? 0);
    $text    = trim($_POST['question_text'] ?? '');
    $a       = trim($_POST['option_a'] ?? '');
    $b       = trim($_POST['option_b'] ?? '');
    $c       = trim($_POST['option_c'] ?? '');
    $d       = trim($_POST['option_d'] ?? '');
    $correct = in_array($_POST['correct_option'] ?? '', ['A', 'B', 'C', 'D'], true) ? $_POST['correct_option'] : 'A';
    $expl    = trim($_POST['explanation'] ?? '');
    $marks   = max(1, (int) ($_POST['marks'] ?? 10));
    $negMarks = max(0, (int) ($_POST['negative_marks'] ?? 0));
    $back    = base_url('superadmin/questions.php' . ($quizId ? '?quiz=' . $quizId : ''));

    if ($quizId>0) qc_assert_quiz_editable($conn,$quizId);
    if ($id>0) { $source=(int)db_scalar($conn,'SELECT quiz_id FROM questions WHERE id=?','i',[$id]);qc_assert_quiz_editable($conn,$source); }
    if ($action === 'create' && $quizId && $text !== '') {
        db_exec(
            $conn,
            'INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks)
             VALUES (?,?,?,?,?,?,?,?,?,?)',
            'isssssssii',
            [$quizId, $text, $a, $b, $c, $d, $correct, $expl, $marks, $negMarks]
        );
        set_flash('success', 'Question added to the bank.');
    } elseif ($action === 'update' && $id) {
        db_exec(
            $conn,
            'UPDATE questions SET quiz_id=?, question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, explanation=?, marks=?, negative_marks=? WHERE id=?',
            'isssssssiii',
            [$quizId, $text, $a, $b, $c, $d, $correct, $expl, $marks, $negMarks, $id]
        );
        set_flash('success', 'Question updated.');
    } elseif ($action === 'delete' && $id) {
        db_exec($conn, 'DELETE FROM questions WHERE id = ?', 'i', [$id]);
        set_flash('success', 'Question deleted.');
    }
    redirect($back);
}

$quizFilter = (int) ($_GET['quiz'] ?? 0);
$quizzes    = db_all($conn, 'SELECT id, title FROM quizzes ORDER BY title');

$sql = 'SELECT q.*, z.title AS quiz_title FROM questions q JOIN quizzes z ON z.id = q.quiz_id';
$types = '';
$params = [];
if ($quizFilter > 0) {
    $sql .= ' WHERE q.quiz_id = ?';
    $types = 'i';
    $params[] = $quizFilter;
}
$sql .= ' ORDER BY q.quiz_id, q.id';
$questions = db_all($conn, $sql, $types, $params);

function question_fields(array $quizzes, $q = null, $preselect = 0)
{
    ob_start(); ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Quiz</label>
        <select name="quiz_id" class="form-select" required>
          <?php foreach ($quizzes as $z):
              $sel = $q ? (int) $q['quiz_id'] === (int) $z['id'] : (int) $preselect === (int) $z['id']; ?>
            <option value="<?= (int) $z['id'] ?>" <?= $sel ? 'selected' : '' ?>><?= e($z['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Negative</label>
        <input type="number" min="0" name="negative_marks" class="form-control" value="<?= (int) ($q['negative_marks'] ?? 0) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Marks</label>
        <input type="number" min="1" name="marks" class="form-control" value="<?= (int) ($q['marks'] ?? 10) ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Question</label>
        <textarea name="question_text" rows="2" class="form-control" required><?= e($q['question_text'] ?? '') ?></textarea>
      </div>
      <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $key => $col): ?>
        <div class="col-md-6">
          <label class="form-label">Option <?= $key ?></label>
          <input name="<?= $col ?>" class="form-control" value="<?= e($q[$col] ?? '') ?>" required>
        </div>
      <?php endforeach; ?>
      <div class="col-md-4">
        <label class="form-label">Correct option</label>
        <select name="correct_option" class="form-select">
          <?php foreach (['A', 'B', 'C', 'D'] as $k): ?>
            <option value="<?= $k ?>" <?= ($q['correct_option'] ?? 'A') === $k ? 'selected' : '' ?>><?= $k ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-8">
        <label class="form-label">Explanation shown after submission</label>
        <input name="explanation" class="form-control" value="<?= e($q['explanation'] ?? '') ?>">
      </div>
    </div>
    <?php return ob_get_clean();
}

$page_title = 'Question Bank';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <div class="qc-admin-main">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div><h3 class="mb-0">Question bank</h3><small class="text-muted"><?= count($questions) ?> question<?= count($questions) === 1 ? '' : 's' ?></small></div>
        <div class="d-flex gap-2">
          <form method="get">
            <select name="quiz" class="form-select" onchange="this.form.submit()">
              <option value="0">All quizzes</option>
              <?php foreach ($quizzes as $z): ?>
                <option value="<?= (int) $z['id'] ?>" <?= $quizFilter === (int) $z['id'] ? 'selected' : '' ?>><?= e($z['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
          <button class="btn qc-btn text-nowrap" data-bs-toggle="modal" data-bs-target="#createQ"><i class="bi bi-plus-lg"></i> Add question</button>
        </div>
      </div>

      <?php foreach ($questions as $i => $q): ?>
        <div class="qc-card mb-3">
          <div class="d-flex justify-content-between align-items-start gap-3">
            <div class="flex-grow-1">
              <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="qc-badge badge-medium">#<?= (int) $q['id'] ?></span>
                <span class="qc-badge badge-easy"><?= (int) $q['marks'] ?> marks</span>
                <?php if (($q['negative_marks'] ?? 0) > 0): ?>
                  <span class="qc-badge badge-hard">-<?= (int) $q['negative_marks'] ?> marks</span>
                <?php endif; ?>
                <span class="text-muted small align-self-center"><?= e($q['quiz_title']) ?></span>
              </div>
              <h6 class="mb-2"><?= e($q['question_text']) ?></h6>
              <div class="row g-2 small">
                <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $key => $col): ?>
                  <div class="col-md-6">
                    <span class="<?= $q['correct_option'] === $key ? 'text-success fw-semibold' : 'text-muted' ?>">
                      <?= $q['correct_option'] === $key ? '<i class="bi bi-check-circle-fill"></i>' : '<i class="bi bi-circle"></i>' ?>
                      <?= $key ?>. <?= e($q[$col]) ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="text-nowrap">
              <button class="btn qc-btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#editQ<?= (int) $q['id'] ?>"><i class="bi bi-pencil"></i></button>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this question?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                <input type="hidden" name="quiz_id" value="<?= $quizFilter ?>">
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if (!$questions): ?>
        <div class="qc-card text-center py-5">
          <div class="qc-icon mx-auto"><i class="bi bi-question-square"></i></div>
          <h5>No questions here yet</h5>
          <p class="text-muted mb-0">Use "Add question" to build the question bank.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="modal fade" id="createQ" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-body p-4">
        <h5 class="mb-3">New question</h5>
        <?= question_fields($quizzes, null, $quizFilter) ?>
        <div class="d-flex justify-content-end gap-2 mt-4">
          <button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
          <button class="btn qc-btn">Add question</button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php foreach ($questions as $q): ?>
  <div class="modal fade" id="editQ<?= (int) $q['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <form method="post" class="modal-content">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
        <div class="modal-body p-4">
          <h5 class="mb-3">Edit question</h5>
          <?= question_fields($quizzes, $q) ?>
          <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
            <button class="btn qc-btn">Save changes</button>
          </div>
        </div>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>


