<?php
/**
 * admin/battles.php - View all student battles
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_battles');

$status = $_GET['status'] ?? '';
$where = '1=1';
$params = [];
$types = '';

if (in_array($status, ['pending','active','completed','declined'], true)) {
    $where = 'b.status = ?';
    $params[] = $status;
    $types = 's';
}

$sql = "
  SELECT b.*, q.title AS quiz_title,
         c.name AS challenger_name, o.name AS opponent_name,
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

$pageTitle = 'Battles';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <main class="qc-admin-main">

      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
          <h3 class="mb-0">Quiz Battles</h3>
          <small class="text-muted">Overview of all student-initiated quiz battles.</small>
        </div>
      </div>

      <div class="qc-card mb-4">
        <div class="d-flex gap-2 flex-wrap">
          <a class="btn btn-sm <?= $status === '' ? 'qc-btn' : 'qc-btn-ghost' ?>" href="?">All</a>
          <?php foreach (['pending', 'active', 'completed', 'declined'] as $s): ?>
            <a class="btn btn-sm <?= $status === $s ? 'qc-btn' : 'qc-btn-ghost' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="qc-card p-0" style="overflow:hidden">
        <div class="table-responsive">
          <table class="qc-table">
            <thead>
              <tr>
                <th>Quiz</th>
                <th>Challenger</th>
                <th>Opponent</th>
                <th>Scores</th>
                <th>Winner</th>
                <th>Status</th>
                <th>Created</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No battles yet.</td></tr>
              <?php else: foreach ($rows as $r): ?>
                <tr>
                  <td><?= htmlspecialchars($r['quiz_title']) ?></td>
                  <td><?= htmlspecialchars($r['challenger_name']) ?><?= $r['is_anonymous'] ? ' <small>(anon)</small>' : '' ?></td>
                  <td><?= htmlspecialchars($r['opponent_name']) ?></td>
                  <td>
                    <?= $r['challenger_score'] !== null ? $r['challenger_score'] : '-' ?>
                    :
                    <?= $r['opponent_score'] !== null ? $r['opponent_score'] : '-' ?>
                  </td>
                  <td><?= $r['winner_name'] ? htmlspecialchars($r['winner_name']) : ($r['status'] === 'completed' ? 'Tie' : '-') ?></td>
                  <td><span class="qc-badge badge-medium"><?= htmlspecialchars($r['status']) ?></span></td>
                  <td><small><?= date('d M Y H:i', strtotime($r['created_at'])) ?></small></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>  

