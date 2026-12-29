<?php
/**
 * battle_create.php - Challenge another student to a quiz battle
 */
require_once __DIR__ . '/includes/auth.php';
require_role('Student');
if (is_admin()) {
  set_flash('warning', 'Battles are for students.');
  redirect(base_url('dashboard.php'));
}

$quiz_id = (int) ($_GET['quiz_id'] ?? 0);
if ($quiz_id <= 0) {
  set_flash('danger', 'Invalid quiz.');
  redirect(base_url('quizzes.php'));
}

$quiz = db_one(
  $conn,
  'SELECT * FROM quizzes WHERE id = ? AND status = "active"',
  'i',
  [$quiz_id]
);
if (!$quiz || !qc_can_compete(current_user(), $quiz)) {
  set_flash('danger', 'Quiz not found or not active.');
  redirect(base_url('quizzes.php'));
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify();
  $opponent_email = trim($_POST['opponent_email'] ?? '');
  $is_anonymous = !empty($_POST['is_anonymous']) ? 1 : 0;

  if ($opponent_email === '' || !filter_var($opponent_email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Enter a valid student email.';
  } else {
    $opponent = db_one(
      $conn,
      'SELECT * FROM users WHERE email = ? AND role = "user"',
      's',
      [$opponent_email]
    );

    if (!$opponent || !qc_can_compete($opponent, $quiz)) {
      $errors[] = 'No student found with that email.';
    } elseif ((int) $opponent['id'] === (int) $_SESSION['user_id']) {
      $errors[] = 'You cannot challenge yourself.';
    } else {
      // Avoid duplicate pending battle on same quiz between same pair
      $exists = db_one(
        $conn,
        'SELECT id FROM battles 
                 WHERE quiz_id = ? AND status IN ("pending","active")
                   AND ((challenger_id = ? AND opponent_id = ?) OR (challenger_id = ? AND opponent_id = ?))
                 LIMIT 1',
        'iiiii',
        [$quiz_id, $_SESSION['user_id'], $opponent['id'], $opponent['id'], $_SESSION['user_id']]
      );
      if ($exists) {
        $errors[] = 'An open battle already exists between you two for this quiz.';
      } else {
        $battleId = db_exec(
          $conn,
          'INSERT INTO battles (quiz_id, challenger_id, opponent_id, is_anonymous, status, created_at)
                     VALUES (?, ?, ?, ?, "pending", NOW())',
          'iiii',
          [$quiz_id, $_SESSION['user_id'], $opponent['id'], $is_anonymous]
        );
        notify_user(
          $conn,
          (int) $opponent['id'],
          'New battle challenge',
          (current_user()['name'] ?? 'A student') . ' challenged you on "' . $quiz['title'] . '".',
          base_url('take_quiz_battle.php?battle_id=' . $battleId),
          'battle'
        );
        set_flash('success', 'Challenge sent to ' . e($opponent_email) . '. Waiting for them to accept...');
        redirect(base_url('take_quiz_battle.php?battle_id=' . $battleId));
      }
    }
  }
}

$page_title = 'Create Battle';
include __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="qc-card">
        <h3 class="mb-1">Create Battle</h3>
        <p class="text-muted">Quiz: <strong><?= e($quiz['title']) ?></strong></p>

        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger py-2 small"><?= e($err) ?></div>
        <?php endforeach; ?>

        <?php if ($success): ?>
          <div class="alert alert-success"><?= $success ?></div>
          <a href="<?= e(base_url('my_battles.php')) ?>" class="btn qc-btn">My Battles</a>
        <?php else: ?>
          <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Opponent’s email</label>
              <input type="email" name="opponent_email" class="form-control" required placeholder="student@email.com">
            </div>
            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" name="is_anonymous" value="1" id="anon">
              <label class="form-check-label" for="anon">Anonymous (hide my name)</label>
            </div>
            <button type="submit" class="btn qc-btn w-100">Send Challenge</button>
          </form>
        <?php endif; ?>

        <p class="mt-3 mb-0">
          <a href="<?= e(base_url('quizzes.php')) ?>">← Back to quizzes</a>
        </p>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>