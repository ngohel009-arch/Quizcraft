<?php
/**
 * Public certificate verification (QR target)
 */
require_once __DIR__ . '/../includes/auth.php';

$code = trim($_GET['id'] ?? $_GET['code'] ?? '');
$cert = null;
if ($code !== '') {
    $cert = db_one(
        $conn,
        'SELECT c.*, u.name AS student_name, u.email, (SELECT enrollment_number FROM user_profiles WHERE user_id=u.id) AS enrollment_no, u.class,
                col.name AS college_name, d.name AS department_name
         FROM certificates c
         JOIN users u ON u.id = c.user_id
         LEFT JOIN colleges col ON col.id = u.college_id
         LEFT JOIN departments d ON d.id = u.department_id
         WHERE c.certificate_code = ?',
        's',
        [$code]
    );
}
$page_title = 'Certificate Verification';
include __DIR__ . '/../includes/header.php';
?>
<div class="container py-5" style="max-width:640px">
  <div class="card shadow border-0">
    <div class="card-body p-4">
      <h3 class="mb-3"><i class="bi bi-shield-check"></i> Certificate Verification</h3>
      <?php if ($code === ''): ?>
        <form method="get" class="mb-0">
          <label class="form-label">Certificate ID</label>
          <input name="id" class="form-control mb-3" placeholder="QZ-2026-..." required>
          <button class="btn qc-btn">Verify</button>
        </form>
      <?php elseif (!$cert): ?>
        <div class="alert alert-danger">Invalid certificate. This ID was not found.</div>
        <a href="verify.php" class="btn btn-outline-secondary btn-sm">Try again</a>
      <?php else: ?>
        <div class="alert alert-success">Valid certificate</div>
        <div class="table-responsive">
        <table class="table table-sm mb-0">
          <tr><th>Certificate ID</th><td><?= e($cert['certificate_code']) ?></td></tr>
          <tr><th>Student</th><td><?= e($cert['student_name']) ?></td></tr>
          <tr><th>Enrollment</th><td><?= e($cert['enrollment_no'] ?? '—') ?></td></tr>
          <tr><th>College</th><td><?= e($cert['college_name'] ?? '—') ?></td></tr>
          <tr><th>Department</th><td><?= e($cert['department_name'] ?? '—') ?></td></tr>
          <tr><th>Title</th><td><?= e($cert['title']) ?></td></tr>
          <tr><th>Score</th><td><?= e($cert['score_text'] ?? '') ?></td></tr>
          <tr><th>Issued</th><td><?= e($cert['issued_at'] ?? '') ?></td></tr>
        </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
