<?php
/**
 * QuizCraft - Student: Bookmarked Questions & Flashcard Revision Vault
 * Features categorized revision cards, AI explanation triggers, and quick removal
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();

$bookmarkedQuestions = db_all($conn, '
    SELECT bq.id AS bookmark_id, q.id AS question_id, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d,
           q.correct_option, q.explanation, q.marks, q.negative_marks, qz.title AS quiz_title, c.name AS category_name
    FROM bookmarked_questions bq
    JOIN questions q ON q.id = bq.question_id
    JOIN quizzes qz ON qz.id = q.quiz_id
    LEFT JOIN categories c ON c.id = qz.category_id
    WHERE bq.user_id = ?
    ORDER BY bq.created_at DESC', 'i', [(int) $user['id']]);

$bookmarkedQuestions = array_values(array_filter($bookmarkedQuestions, function ($row) use ($conn, $user) {
    $q = db_one($conn, 'SELECT q.* FROM quizzes q JOIN questions x ON x.quiz_id=q.id WHERE x.id=?', 'i', [(int)$row['question_id']]);
    return $q && qc_can_review_question($conn, $user, $q);
}));
$page_title = 'Saved Questions Vault';
portal_header($page_title, 'student');
?>

<!-- Header -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h2 class="mb-1 fw-bold"><i class="bi bi-bookmark-star-fill text-amber me-2"></i>Saved Revision Vault</h2>
    <p class="text-muted mb-0">Study and revise all the tricky questions you bookmarked during assessments.</p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-3 py-2" id="topBookmarkCountBadge">
      <i class="bi bi-bookmark-fill me-1"></i> <span id="topBookmarkCountNum"><?= count($bookmarkedQuestions) ?></span> Saved Questions
    </span>
  </div>
</div>

<?php if (empty($bookmarkedQuestions)): ?>
  <div class="qc-card text-center py-5">
    <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width:58px;height:58px;font-size:1.6rem;">
      <i class="bi bi-bookmark-x"></i>
    </div>
    <h4>No Bookmarked Questions Yet</h4>
    <p class="text-muted mb-3">While reviewing quiz results, click the bookmark icon on any challenging question to save it here for revision.</p>
    <a href="<?= e(base_url('quizzes.php')) ?>" class="btn qc-btn btn-sm">Explore Quizzes</a>
  </div>
<?php else: ?>
  <div class="row g-4" id="bookmarkList">
    <?php foreach ($bookmarkedQuestions as $bq): ?>
      <div class="col-md-6 bookmark-item" id="bm-card-<?= (int)$bq['question_id'] ?>">
        <div class="qc-card h-100 d-flex flex-column p-4 shadow-sm border-2">
          
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-surface-2 text-muted border px-2 py-1 small">
              <i class="bi bi-journal-text text-amber me-1"></i><?= e($bq['quiz_title']) ?>
            </span>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 remove-bm-btn" data-question-id="<?= (int)$bq['question_id'] ?>" title="Remove bookmark">
              <i class="bi bi-trash3 me-1"></i> Remove
            </button>
          </div>

          <h5 class="fw-bold my-2" style="line-height: 1.45;"><?= e($bq['question_text']) ?></h5>

          <!-- Options Breakdown -->
          <div class="d-flex flex-column gap-2 my-3">
            <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $key => $col): 
              if (empty($bq[$col]) && $bq[$col] !== '0') continue;
              $isCorrect = ($key === $bq['correct_option']);
            ?>
              <div class="p-2 rounded d-flex align-items-center gap-2 <?= $isCorrect ? 'border-success bg-success bg-opacity-10 text-success fw-semibold' : 'border bg-surface-2 text-muted' ?>">
                <span class="badge <?= $isCorrect ? 'bg-success text-white' : 'bg-surface-2 text-muted' ?>" style="width: 26px; text-align: center;"><?= $key ?></span>
                <span class="flex-grow-1 small"><?= e($bq[$col]) ?></span>
                <?php if ($isCorrect): ?>
                  <i class="bi bi-check-circle-fill text-success"></i>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if (!empty($bq['explanation'])): ?>
            <div class="p-3 rounded bg-surface-2 border border-info border-opacity-25 mb-3 small">
              <div class="fw-bold text-amber mb-1"><i class="bi bi-lightbulb me-1"></i> Explanation:</div>
              <div class="text-muted"><?= e($bq['explanation']) ?></div>
            </div>
          <?php endif; ?>

          <div class="mt-auto pt-2 border-top">
            <a href="<?= e(base_url('ai_tutor.php')) ?>" class="btn qc-btn-ghost btn-sm w-100">
              <i class="bi bi-robot text-amber me-1"></i> Ask AI Tutor More on This
            </a>
          </div>

        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script>
const QC_CSRF = <?= json_encode(csrf_token()) ?>;
function updateSidebarBookmarkBadge(count) {
  const badges = document.querySelectorAll('.qc-sidebar-bookmark-badge, #sidebarBookmarkBadge');
  badges.forEach(b => {
    b.textContent = count;
    if (count > 0) {
      b.classList.remove('d-none');
    } else {
      b.classList.add('d-none');
    }
  });
}

document.querySelectorAll('.remove-bm-btn').forEach(btn => {
  btn.addEventListener('click', async function() {
    const qid = this.dataset.questionId;
    const card = document.getElementById('bm-card-' + qid);
    if (card) card.remove();

    try {
      const body = new URLSearchParams({ csrf_token: QC_CSRF, question_id: qid });
      const res = await fetch('<?= e(base_url('toggle_bookmark.php')) ?>', { method: 'POST', body });
      const data = await res.json();
      if (data && typeof data.count !== 'undefined') {
        updateSidebarBookmarkBadge(data.count);
        const topNum = document.getElementById('topBookmarkCountNum');
        if (topNum) topNum.textContent = data.count;

        if (data.count === 0) {
          const list = document.getElementById('bookmarkList');
          if (list) {
            list.outerHTML = `
              <div class="qc-card text-center py-5">
                <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width:58px;height:58px;font-size:1.6rem;">
                  <i class="bi bi-bookmark-x"></i>
                </div>
                <h4>No Bookmarked Questions Yet</h4>
                <p class="text-muted mb-3">While reviewing quiz results, click the bookmark icon on any challenging question to save it here for revision.</p>
                <a href="<?= e(base_url('quizzes.php')) ?>" class="btn qc-btn btn-sm">Explore Quizzes</a>
              </div>`;
          }
        }
      }
    } catch (e) {
      console.error(e);
    }
  });
});
</script>

<?php portal_footer(); ?>