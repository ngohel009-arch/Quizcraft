<?php
/**
 * QuizCraft - Admin: issued certificates
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_certificates');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (($_POST['action'] ?? '') === 'revoke') {
        $certId = (int) ($_POST['id'] ?? 0);
        db_exec($conn, 'DELETE FROM certificates WHERE id = ?', 'i', [$certId]);
        audit_log($conn, 'CERTIFICATE_REVOKED', $_SESSION['user_id'], 'certificate', $certId, 'Administrator revoked certificate #' . $certId . '.');
        set_flash('success', 'Certificate revoked.');
    }
    redirect(base_url('superadmin/certificates.php'));
}

$search = trim($_GET['q'] ?? '');
$collegeScope = get_college_scope_sql('u');

$sql = '
    SELECT c.*, u.name AS student, COALESCE(p.avatar, "default.png") AS avatar,
           COALESCE(c.title, q.title) AS display_title, r.percentage
    FROM certificates c
    JOIN users u   ON u.id = c.user_id
    LEFT JOIN user_profiles p ON p.user_id = u.id
    LEFT JOIN quizzes q ON q.id = c.quiz_id
    LEFT JOIN results r ON r.id = c.result_id
    WHERE 1=1 ' . $collegeScope['sql'];
$types = $collegeScope['types'];
$params = $collegeScope['params'];

if ($search !== '') {
    $sql .= ' AND (c.certificate_code LIKE ? OR u.name LIKE ?)';
    $types .= 'ss';
    $params = array_merge($params, ['%' . $search . '%', '%' . $search . '%']);
}
$sql .= ' ORDER BY c.issued_at DESC';
$certs = db_all($conn, $sql, $types, $params);

$page_title = 'Certificates';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <div class="qc-admin-main">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div><h3 class="mb-0">Certificates</h3><small class="text-muted"><?= count($certs) ?> issued</small></div>
        <form method="get" class="d-flex gap-2">
          <input name="q" class="form-control" placeholder="Search code or student" value="<?= e($search) ?>">
          <button class="btn qc-btn"><i class="bi bi-search"></i></button>
        </form>
      </div>

      <div class="qc-card p-0" style="overflow:hidden">
        <div class="table-responsive">
          <table class="qc-table">
            <thead><tr><th>#</th><th>Code</th><th>Student</th><th>Type</th><th>Award</th><th>Score / Result</th><th>Issued</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
              <?php if (!$certs): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No certificates issued yet.</td></tr>
              <?php endif; ?>
              <?php foreach ($certs as $c): ?>
                <tr>
                  <td><?= (int) $c['id'] ?></td>
                  <td><code class="text-amber"><?= e($c['certificate_code']) ?></code></td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <img src="<?= e(avatar_url($c['avatar'], $c['student'])) ?>" class="qc-avatar-sm" alt="">
                      <?= e($c['student']) ?>
                    </div>
                  </td>
                  <td class="small text-capitalize"><?= e(str_replace('_', ' ', $c['type'] ?? 'quiz')) ?></td>
                  <td class="small" style="max-width:230px"><?= e($c['display_title'] ?? '') ?></td>
                  <td><?= $c['percentage'] !== null ? round($c['percentage'], 1) . '%' : e($c['score_text'] ?? '-') ?></td>
                  <td class="text-muted small"><?= e(nice_date($c['issued_at'])) ?></td>
                  <td class="text-end text-nowrap">
                    <a href="<?= e(base_url('certificate.php?id=' . (int) $c['id'])) ?>" class="btn qc-btn-ghost btn-sm"><i class="bi bi-eye"></i></a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Revoke this certificate?')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="revoke">
                      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


