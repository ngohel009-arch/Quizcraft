<?php
/**
 * verify_tournament_cert.php
 */
require_once __DIR__ . '/includes/auth.php';

$code = trim($_GET['code'] ?? '');
$record = null;
$searched = $code !== '';

if ($searched) {
    ensure_certificate_schema($conn);
    $record = db_one($conn, "
        SELECT c.*, c.title AS tournament_title, u.name AS student_name,
               IF(c.type = 'tournament_champion', 'champion', 'participant') AS type
        FROM certificates c
        JOIN users u ON u.id = c.user_id
        WHERE c.certificate_code = ?
    ", 's', [$code]);
}

$page_title = 'Verify Tournament Certificate';
include __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="text-center mb-4">
        <div class="qc-icon qc-icon-amber mx-auto"><i class="bi bi-award"></i></div>
        <h2>Verify tournament certificate</h2>
        <p class="text-muted">Enter the code from the email certificate.</p>
      </div>

      <div class="qc-card mb-4">
        <form method="get" class="row g-2">
          <div class="col-sm-8">
            <input type="text" name="code" class="form-control" placeholder="TCH-2026-XXXXXXXX"
                   value="<?= e($code) ?>" required>
          </div>
          <div class="col-sm-4">
            <button class="btn qc-btn w-100"><i class="bi bi-search"></i> Verify</button>
          </div>
        </form>
      </div>

      <?php if ($searched && $record): ?>
        <div class="qc-card" style="border-color:rgba(251,191,36,.45)">
          <h5 class="text-amber mb-3">
            <?= $record['type'] === 'champion' ? 'Champion Certificate' : 'Participant Certificate' ?>
          </h5>
          <div class="table-responsive">
          <table class="qc-table mb-0">
            <tr><th>Code</th><td><code><?= e($record['certificate_code']) ?></code></td></tr>
            <tr><th>Student</th><td><?= e($record['student_name']) ?></td></tr>
            <tr><th>Tournament</th><td><?= e($record['tournament_title']) ?></td></tr>
            <tr><th>Type</th><td><?= e(ucfirst($record['type'])) ?></td></tr>
            <tr><th>Issued</th><td><?= e(date('d M Y', strtotime($record['issued_at']))) ?></td></tr>
          </table>
          </div>
        </div>
      <?php elseif ($searched): ?>
        <div class="qc-card" style="border-color:rgba(248,113,113,.45)">
          <h5 class="mb-1">Not found</h5>
          <p class="text-muted mb-0">No certificate matches <code><?= e($code) ?></code>.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>