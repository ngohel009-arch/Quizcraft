<?php
/**
 * QuizCraft - Teacher: Student Battles Overview
 * Allows teachers to view, track, and monitor all student quiz battles.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_role('Teacher');

$currentUser = current_user();
$departmentId = (int) ($currentUser['department_id'] ?? 0);
$collegeId = (int) ($currentUser['college_id'] ?? 0);

$status = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');

$where = 'q.created_by = ?';
$params = [(int)$currentUser['id']];
$types = 'i';

if (in_array($status, ['pending', 'active', 'completed', 'declined'], true)) {
    $where .= ' AND b.status = ?';
    $params[] = $status;
    $types .= 's';
}

if ($search !== '') {
    $where .= ' AND (q.title LIKE ? OR c.name LIKE ? OR o.name LIKE ?)';
    $term = '%' . $search . '%';
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $types .= 'sss';
}

$sql = "
  SELECT b.*,
         q.title AS quiz_title,
         c.name AS challenger_name, (SELECT avatar FROM user_profiles WHERE user_id=c.id) AS challenger_avatar, (SELECT avatar_frame FROM user_profiles WHERE user_id=c.id) AS challenger_avatar_frame, c.class AS challenger_class,
         o.name AS opponent_name, (SELECT avatar FROM user_profiles WHERE user_id=o.id) AS opponent_avatar, (SELECT avatar_frame FROM user_profiles WHERE user_id=o.id) AS opponent_avatar_frame, o.class AS opponent_class,
         w.name AS winner_name
  FROM battles b
  JOIN quizzes q ON q.id = b.quiz_id
  JOIN users c ON c.id = b.challenger_id
  JOIN users o ON o.id = b.opponent_id
  LEFT JOIN users w ON w.id = b.winner_user_id
  WHERE $where
  ORDER BY b.created_at DESC
  LIMIT 200
";

$rows = $types ? db_all($conn, $sql, $types, $params) : db_all($conn, $sql);

// Statistics counts
$stats = db_one($conn, "SELECT COUNT(*) AS total,
SUM(b.status='active') AS active_count, SUM(b.status='completed') AS completed_count,
SUM(b.status='pending') AS pending_count FROM battles b JOIN quizzes q ON q.id=b.quiz_id
WHERE q.created_by=?", 'i', [(int)$currentUser['id']]) ?? ['total'=>0,'active_count'=>0,'completed_count'=>0,'pending_count'=>0];

$page_title = 'Student Battles';
portal_header($page_title, 'teacher');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h3 class="mb-1"><i class="bi bi-sword text-amber me-2"></i>Student Battles</h3>
    <p class="text-muted mb-0">Monitor 1v1 head-to-head student quiz challenges</p>
  </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-lg-3">
    <div class="qc-card d-flex align-items-center gap-3 py-3">
      <div class="qc-icon mb-0 bg-primary bg-opacity-10 text-primary"><i class="bi bi-sword"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?= (int)$stats['total'] ?></div>
        <small class="text-muted">Total Battles</small>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="qc-card d-flex align-items-center gap-3 py-3">
      <div class="qc-icon mb-0 bg-warning bg-opacity-10 text-warning"><i class="bi bi-hourglass-split"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?= (int)$stats['pending_count'] ?></div>
        <small class="text-muted">Pending Requests</small>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="qc-card d-flex align-items-center gap-3 py-3">
      <div class="qc-icon mb-0 bg-success bg-opacity-10 text-success"><i class="bi bi-play-circle-fill"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?= (int)$stats['active_count'] ?></div>
        <small class="text-muted">Active In-Progress</small>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="qc-card d-flex align-items-center gap-3 py-3">
      <div class="qc-icon mb-0 bg-info bg-opacity-10 text-info"><i class="bi bi-trophy-fill"></i></div>
      <div>
        <div class="fs-4 fw-bold"><?= (int)$stats['completed_count'] ?></div>
        <small class="text-muted">Completed</small>
      </div>
    </div>
  </div>
</div>

<!-- Filters -->
<div class="qc-card mb-4 p-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex gap-2 flex-wrap">
      <a class="btn btn-sm <?= $status === '' ? 'qc-btn' : 'qc-btn-ghost' ?>" href="?<?= $search ? 'search=' . urlencode($search) : '' ?>">All</a>
      <a class="btn btn-sm <?= $status === 'pending' ? 'qc-btn' : 'qc-btn-ghost' ?>" href="?status=pending<?= $search ? '&search=' . urlencode($search) : '' ?>">Pending</a>
      <a class="btn btn-sm <?= $status === 'active' ? 'qc-btn' : 'qc-btn-ghost' ?>" href="?status=active<?= $search ? '&search=' . urlencode($search) : '' ?>">Active</a>
      <a class="btn btn-sm <?= $status === 'completed' ? 'qc-btn' : 'qc-btn-ghost' ?>" href="?status=completed<?= $search ? '&search=' . urlencode($search) : '' ?>">Completed</a>
      <a class="btn btn-sm <?= $status === 'declined' ? 'qc-btn' : 'qc-btn-ghost' ?>" href="?status=declined<?= $search ? '&search=' . urlencode($search) : '' ?>">Declined</a>
    </div>
    <form method="get" class="d-flex gap-2 flex-grow-1 flex-sm-grow-0">
      <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
      <input type="text" name="search" class="form-control form-control-sm flex-grow-1" placeholder="Search quiz or student..." value="<?= e($search) ?>">
      <button type="submit" class="btn qc-btn btn-sm"><i class="bi bi-search"></i></button>
      <?php if ($search || $status): ?>
        <a href="battles.php" class="btn qc-btn-ghost btn-sm" title="Clear Filters"><i class="bi bi-x-circle"></i></a>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Battles Table -->
<div class="qc-card p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="qc-table align-middle mb-0">
      <thead>
        <tr>
          <th>Quiz</th>
          <th>Challenger</th>
          <th>Opponent</th>
          <th>Scores & Time</th>
          <th>Winner</th>
          <th>Status</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="7" class="text-center text-muted py-5">No student battles found.</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr>
            <td>
              <strong class="text-white"><?= e($r['quiz_title']) ?></strong>
            </td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <?= render_avatar($r['challenger_avatar'], 34, ['frame' => $r['challenger_avatar_frame'] ?? '', 'name' => $r['challenger_name']]) ?>
                <div>
                  <div class="fw-semibold small"><?= e($r['challenger_name']) ?></div>
                  <small class="text-muted"><?= e($r['challenger_class'] ?: 'Student') ?></small>
                </div>
              </div>
            </td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <?= render_avatar($r['opponent_avatar'], 34, ['frame' => $r['opponent_avatar_frame'] ?? '', 'name' => $r['opponent_name']]) ?>
                <div>
                  <div class="fw-semibold small"><?= e($r['opponent_name']) ?></div>
                  <small class="text-muted"><?= e($r['opponent_class'] ?: 'Student') ?></small>
                </div>
              </div>
            </td>
            <td>
              <?php if ($r['status'] === 'completed'): ?>
                <div class="small fw-semibold">
                  <span class="text-primary"><?= $r['challenger_score'] !== null ? e($r['challenger_score']) : '0' ?></span>
                  <span class="text-muted mx-1">:</span>
                  <span class="text-warning"><?= $r['opponent_score'] !== null ? e($r['opponent_score']) : '0' ?></span>
                </div>
                <small class="text-muted" style="font-size:0.75rem;">
                  (<?= (int)$r['challenger_time_seconds'] ?>s vs <?= (int)$r['opponent_time_seconds'] ?>s)
                </small>
              <?php elseif ($r['status'] === 'active'): ?>
                <span class="text-muted small">In Progress</span>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($r['status'] === 'completed'): ?>
                <?php if ($r['winner_name']): ?>
                  <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25">
                    <i class="bi bi-trophy-fill me-1"></i><?= e($r['winner_name']) ?>
                  </span>
                <?php else: ?>
                  <span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-25">Tie</span>
                <?php endif; ?>
              <?php elseif ($r['status'] === 'active'): ?>
                <span class="badge bg-info bg-opacity-25 text-info">Ongoing</span>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
            <td>
              <?php
              $statusBadges = [
                'pending' => 'bg-warning text-dark',
                'active' => 'bg-info text-dark',
                'completed' => 'bg-success',
                'declined' => 'bg-danger',
              ];
              $badge = $statusBadges[$r['status']] ?? 'bg-secondary';
              ?>
              <span class="badge <?= $badge ?>"><?= ucfirst(e($r['status'])) ?></span>
            </td>
            <td>
              <small class="text-muted"><?= date('d M Y, h:i A', strtotime($r['created_at'])) ?></small>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php portal_footer(); ?>
