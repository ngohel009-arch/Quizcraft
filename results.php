<?php
/**
 * QuizCraft - Student: Quiz Attempt History & Analytics
 * Full portal integration with KPI stats and review links
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$uid = (int) $user['id'];

// Staff should use superadmin or teacher results
if (is_admin() || (function_exists('has_role') && has_role('Teacher'))) {
    redirect(base_url(is_admin() ? 'superadmin/results.php' : 'teacher/results.php'));
}

$rows = db_all(
    $conn,
    'SELECT r.*, q.title, q.pass_percentage, q.allow_student_review, q.status AS quiz_status, q.is_scheduled, q.attempt_limit,
            c.name AS category_name, c.icon AS category_icon,
            (SELECT id FROM certificates cert WHERE cert.result_id = r.id LIMIT 1) AS certificate_id,
            (SELECT COUNT(*) FROM results r2 WHERE r2.user_id = r.user_id AND r2.quiz_id = r.quiz_id) AS user_attempt_count
     FROM results r
     JOIN quizzes q ON q.id = r.quiz_id
     LEFT JOIN categories c ON c.id = q.category_id
     WHERE r.user_id = ?
     ORDER BY r.attempted_at DESC',
    'i',
    [$uid]
);

$totalAttempts = count($rows);
$passedAttempts = count(array_filter($rows, fn($r) => ($r['status'] ?? '') === 'PASS'));
$avgScore = $totalAttempts > 0 ? round(array_sum(array_column($rows, 'percentage')) / $totalAttempts, 1) : 0;

$page_title = 'My Results History';
portal_header($page_title, 'student');
?>

<!-- Header -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h2 class="mb-1 fw-bold"><i class="bi bi-clock-history text-amber me-2"></i>My Results History</h2>
    <p class="text-muted mb-0">Track all your completed assessments, scores, certificates, and growth metrics.</p>
  </div>
  <a href="<?= e(base_url('quizzes.php')) ?>" class="btn qc-btn btn-sm shadow-sm">
    <i class="bi bi-play-fill me-1"></i> Attempt a New Quiz
  </a>
</div>

<!-- KPI Metrics Grid -->
<div class="row g-2 g-sm-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 h-100 d-flex flex-column flex-sm-row align-items-center text-center text-sm-start gap-2 gap-sm-3">
      <div class="qc-icon mb-0 flex-shrink-0 bg-primary bg-opacity-10 text-primary" style="width:44px;height:44px;font-size:1.25rem;">
        <i class="bi bi-journal-check"></i>
      </div>
      <div class="min-w-0">
        <div class="fs-4 fw-bold lh-1 mb-1"><?= $totalAttempts ?></div>
        <div class="text-muted small">Total Attempts</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 h-100 d-flex flex-column flex-sm-row align-items-center text-center text-sm-start gap-2 gap-sm-3">
      <div class="qc-icon mb-0 flex-shrink-0 bg-success bg-opacity-10 text-success" style="width:44px;height:44px;font-size:1.25rem;">
        <i class="bi bi-patch-check-fill"></i>
      </div>
      <div class="min-w-0">
        <div class="fs-4 fw-bold lh-1 mb-1 text-success"><?= $passedAttempts ?></div>
        <div class="text-muted small">Quizzes Passed</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 h-100 d-flex flex-column flex-sm-row align-items-center text-center text-sm-start gap-2 gap-sm-3">
      <div class="qc-icon mb-0 flex-shrink-0 bg-warning bg-opacity-10 text-warning" style="width:44px;height:44px;font-size:1.25rem;">
        <i class="bi bi-graph-up-arrow"></i>
      </div>
      <div class="min-w-0">
        <div class="fs-4 fw-bold lh-1 mb-1 text-amber"><?= $avgScore ?>%</div>
        <div class="text-muted small">Average Score</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 h-100 d-flex flex-column flex-sm-row align-items-center text-center text-sm-start gap-2 gap-sm-3">
      <div class="qc-icon mb-0 flex-shrink-0 bg-info bg-opacity-10 text-info" style="width:44px;height:44px;font-size:1.25rem;">
        <i class="bi bi-trophy-fill"></i>
      </div>
      <div class="min-w-0">
        <div class="fs-4 fw-bold lh-1 mb-1 text-info"><?= (int)($user['xp'] ?? 0) ?></div>
        <div class="text-muted small">Total XP</div>
      </div>
    </div>
  </div>
</div>

<!-- Results History -->
<?php if (empty($rows)): ?>
  <div class="qc-card text-center py-5">
    <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width:58px;height:58px;font-size:1.6rem;">
      <i class="bi bi-journal-x"></i>
    </div>
    <h5>No quiz attempts found</h5>
    <p class="text-muted mb-3">You haven't attempted any quizzes yet. Explore our quiz arena to start earning XP!</p>
    <a href="<?= e(base_url('quizzes.php')) ?>" class="btn qc-btn btn-sm">Explore Quizzes</a>
  </div>
<?php else: ?>
  <!-- Mobile Card List (< 768px) -->
  <div class="d-md-none d-flex flex-column gap-3 mb-4">
    <?php foreach ($rows as $r):
      $isPass = (($r['status'] ?? '') === 'PASS');
      $isApproved = ((int)($r['answers_approved'] ?? 0) === 1) || ((int)($r['allow_student_review'] ?? 0) === 1);
      $attLimit = (int)($r['is_scheduled'] ?? 0) === 1 ? 1 : (int)($r['attempt_limit'] ?? 0);
      $canReattemptRow = !$isPass && empty($user['quiz_blocked']) && ($r['quiz_status'] ?? '') === 'active'
          && ($attLimit === 0 || (int)($r['user_attempt_count'] ?? 0) < $attLimit);
    ?>
      <div class="qc-card p-3 d-flex flex-column gap-2">
        <div class="d-flex justify-content-between align-items-start gap-2">
          <div class="fw-bold min-w-0" style="color: var(--qc-text-heading); font-size: 1rem; line-height: 1.3;">
            <?= e($r['title']) ?>
          </div>
          <span class="badge flex-shrink-0 <?= $isPass ? 'bg-success' : 'bg-danger' ?> px-2 py-1">
            <?= $isPass ? 'PASS' : 'FAIL' ?>
          </span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 small">
          <span class="badge bg-surface-2 text-muted border">
            <i class="bi <?= e($r['category_icon'] ?: 'bi-folder') ?> text-amber me-1"></i><?= e($r['category_name'] ?? 'General') ?>
          </span>
          <?php if ($isApproved): ?>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size: 0.7rem;">
              <i class="bi bi-unlock-fill me-1"></i>Answers Available
            </span>
          <?php else: ?>
            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25" style="font-size: 0.7rem;">
              <i class="bi bi-lock-fill me-1"></i>Pending Approval
            </span>
          <?php endif; ?>
        </div>

        <div class="qc-alumni-metrics my-1">
          <div class="qc-alumni-metric">
            <div class="qc-alumni-metric-val <?= $isPass ? 'text-success' : 'text-danger' ?>"><?= round((float)$r['percentage'], 1) ?>%</div>
            <div class="qc-alumni-metric-lbl">Accuracy</div>
          </div>
          <div class="qc-alumni-metric-div"></div>
          <div class="qc-alumni-metric">
            <div class="qc-alumni-metric-val"><?= (int)$r['score'] ?> / <?= (int)$r['total_marks'] ?></div>
            <div class="qc-alumni-metric-lbl">Score</div>
          </div>
          <div class="qc-alumni-metric-div"></div>
          <div class="qc-alumni-metric">
            <div class="qc-alumni-metric-val" style="font-size:0.86rem;"><?= (int)$r['pass_percentage'] ?>%</div>
            <div class="qc-alumni-metric-lbl">Pass Mark</div>
          </div>
        </div>

        <div class="small text-muted">
          <i class="bi bi-calendar3 me-1"></i><?= e(nice_date($r['attempted_at'])) ?>
        </div>

        <div class="d-flex flex-wrap gap-2 pt-2 border-top">
          <a href="<?= e(base_url('result.php?id=' . (int)$r['id'])) ?>" class="btn btn-sm flex-grow-1 <?= $isApproved ? 'btn-outline-primary' : 'qc-btn-ghost' ?>">
            <i class="bi <?= $isApproved ? 'bi-journal-check' : 'bi-bar-chart-line' ?> me-1"></i> <?= $isApproved ? 'Review' : 'Scorecard' ?>
          </a>
          <?php if ($canReattemptRow): ?>
            <a href="<?= e(base_url('quiz.php?id=' . (int)$r['quiz_id'])) ?>" class="btn btn-sm qc-btn flex-grow-1">
              <i class="bi bi-arrow-repeat me-1"></i> Reattempt
            </a>
          <?php endif; ?>
          <?php if (!empty($r['certificate_id'])): ?>
            <a href="<?= e(base_url('certificate.php?id=' . (int)$r['certificate_id'])) ?>" class="btn btn-sm btn-outline-warning" title="View Certificate">
              <i class="bi bi-award"></i>
            </a>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Desktop / Tablet Table (>= 768px) -->
  <div class="qc-card p-0 d-none d-md-block" style="overflow:hidden">
    <div class="table-responsive">
      <table class="qc-table">
        <thead>
          <tr>
            <th>Quiz Assessment</th>
            <th>Category</th>
            <th class="text-center">Score</th>
            <th class="text-center">Percentage</th>
            <th class="text-center">Status</th>
            <th>Attempted Date</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): 
            $isPass = (($r['status'] ?? '') === 'PASS');
            $isApproved = ((int)($r['answers_approved'] ?? 0) === 1) || ((int)($r['allow_student_review'] ?? 0) === 1);
            $badgeClass = $isPass ? 'bg-success' : 'bg-danger';
          ?>
            <tr>
              <td>
                <div class="fw-bold"><?= e($r['title']) ?></div>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                  <small class="text-muted">Pass Mark: <?= (int)$r['pass_percentage'] ?>%</small>
                  <?php if ($isApproved): ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-0" style="font-size: 0.7rem;">
                      <i class="bi bi-unlock-fill me-1"></i>Answers Available
                    </span>
                  <?php else: ?>
                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-0" style="font-size: 0.7rem;">
                      <i class="bi bi-lock-fill me-1"></i>Pending Approval
                    </span>
                  <?php endif; ?>
                </div>
              </td>
              <td class="text-nowrap">
                <span class="badge bg-surface-2 text-muted border">
                  <i class="bi <?= e($r['category_icon'] ?: 'bi-folder') ?> text-amber me-1"></i><?= e($r['category_name'] ?? 'General') ?>
                </span>
              </td>
              <td class="text-center fw-semibold text-nowrap">
                <?= (int)$r['score'] ?> / <?= (int)$r['total_marks'] ?>
              </td>
              <td class="text-center text-nowrap">
                <span class="fw-bold <?= $isPass ? 'text-success' : 'text-danger' ?>">
                  <?= round((float)$r['percentage'], 1) ?>%
                </span>
              </td>
              <td class="text-center text-nowrap">
                <span class="badge <?= $badgeClass ?> px-2 py-1">
                  <?= $isPass ? 'PASS' : 'FAIL' ?>
                </span>
              </td>
              <td class="small text-muted text-nowrap">
                <?= e(nice_date($r['attempted_at'])) ?>
              </td>
              <td class="text-end text-nowrap">
                <div class="d-flex justify-content-end gap-1">
                  <a href="<?= e(base_url('result.php?id=' . (int)$r['id'])) ?>" class="btn btn-sm <?= $isApproved ? 'btn-outline-primary' : 'btn-outline-secondary' ?>" title="<?= $isApproved ? 'Review Solutions & Explanations' : 'View Scorecard (Answers Pending Approval)' ?>">
                    <i class="bi <?= $isApproved ? 'bi-journal-check' : 'bi-bar-chart-line' ?> me-1"></i> <?= $isApproved ? 'Review' : 'Scorecard' ?>
                  </a>
                  <?php
                    $attLimit = (int)($r['is_scheduled'] ?? 0) === 1 ? 1 : (int)($r['attempt_limit'] ?? 0);
                    $canReattemptRow = !$isPass && empty($user['quiz_blocked']) && ($r['quiz_status'] ?? '') === 'active'
                        && ($attLimit === 0 || (int)($r['user_attempt_count'] ?? 0) < $attLimit);
                  ?>
                  <?php if ($canReattemptRow): ?>
                    <a href="<?= e(base_url('quiz.php?id=' . (int)$r['quiz_id'])) ?>" class="btn btn-sm qc-btn" title="Reattempt failed quiz">
                      <i class="bi bi-arrow-repeat me-1"></i> Reattempt
                    </a>
                  <?php endif; ?>
                  <?php if (!empty($r['certificate_id'])): ?>
                    <a href="<?= e(base_url('certificate.php?id=' . (int)$r['certificate_id'])) ?>" class="btn btn-sm btn-outline-warning" title="View Certificate">
                      <i class="bi bi-award"></i>
                    </a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php portal_footer(); ?>
