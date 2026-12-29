<?php
/**
 * QuizCraft - College management
 * Super Admin: create / edit / list all colleges (no delete of last college enforced)
 * Principal: view/edit own college only (no create/delete)
 */
require_once __DIR__ . '/../includes/auth.php';

$me = current_user();
$isSuper = is_admin();
$isPrincipal = false;

if ($isSuper) {
    require_permission('manage_colleges');
} else {
    require_permission('manage_college_profile');
}

$collegeId = get_accessible_college_id(); // null for super

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' && $isSuper) {
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        if ($name === '') {
            set_flash('danger', 'College name is required.');
        } else {
            db_exec(
                $conn,
                'INSERT INTO colleges (name, code, email, phone, address, status) VALUES (?,?,?,?,?,"active")',
                'sssss',
                [$name, $code, $email, $phone, $address]
            );
            audit_log($conn, 'COLLEGE_CREATED', (int)$_SESSION['user_id'], 'college', null, $name);
            set_flash('success', 'College created.');
        }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        $row = db_one($conn, 'SELECT * FROM colleges WHERE id = ?', 'i', [$id]);
        if (!$row) {
            set_flash('danger', 'College not found.');
        } elseif (!$isSuper && (int)$row['id'] !== (int)$collegeId) {
            http_response_code(403);
            set_flash('danger', 'Access Denied.');
        } elseif ($name === '') {
            set_flash('danger', 'College name is required.');
        } else {
            // Principal cannot change status if we want - allow active only edit of profile fields
            if (!$isSuper) {
                $status = $row['status'];
            }
            db_exec(
                $conn,
                'UPDATE colleges SET name=?, code=?, email=?, phone=?, address=?, status=? WHERE id=?',
                'ssssssi',
                [$name, $code, $email, $phone, $address, $status, $id]
            );
            audit_log($conn, 'COLLEGE_UPDATED', (int)$_SESSION['user_id'], 'college', $id, $name);
            set_flash('success', 'College updated.');
        }
    } elseif ($action === 'toggle' && $isSuper) {
        $id = (int)($_POST['id'] ?? 0);
        db_exec($conn, 'UPDATE colleges SET status = IF(status="active","inactive","active") WHERE id = ?', 'i', [$id]);
        audit_log($conn, 'COLLEGE_STATUS_TOGGLED', (int)$_SESSION['user_id'], 'college', $id);
        set_flash('success', 'College status updated.');
    }

    redirect(base_url('superadmin/manage_colleges.php'));
}

if ($isSuper) {
    $colleges = db_all($conn, 'SELECT c.*,
        (SELECT COUNT(*) FROM users u WHERE u.college_id = c.id) AS user_count,
        (SELECT COUNT(*) FROM departments d WHERE d.college_id = c.id) AS dept_count
        FROM colleges c ORDER BY c.id');
} else {
    $colleges = db_all(
        $conn,
        'SELECT c.*,
        (SELECT COUNT(*) FROM users u WHERE u.college_id = c.id) AS user_count,
        (SELECT COUNT(*) FROM departments d WHERE d.college_id = c.id) AS dept_count
        FROM colleges c WHERE c.id = ?',
        'i',
        [(int)$collegeId]
    );
}

$page_title = $isSuper ? 'Manage Colleges' : 'College Profile';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <div class="qc-admin-main">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h3 class="mb-0"><?= e($page_title) ?></h3>
          <small class="text-muted"><?= $isSuper ? 'Global college administration' : 'Edit your college information' ?></small>
        </div>
      </div>

      <?php if ($isSuper): ?>
      <div class="qc-card mb-4">
        <h5 class="mb-3">Add college</h5>
        <form method="post" class="row g-2">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create">
          <div class="col-md-3"><input name="name" class="form-control" placeholder="Name *" required></div>
          <div class="col-md-2"><input name="code" class="form-control" placeholder="Code"></div>
          <div class="col-md-2"><input name="email" class="form-control" placeholder="Email"></div>
          <div class="col-md-2"><input name="phone" class="form-control" placeholder="Phone"></div>
          <div class="col-md-2"><input name="address" class="form-control" placeholder="Address"></div>
          <div class="col-md-1"><button class="btn qc-btn w-100">Add</button></div>
        </form>
      </div>
      <?php endif; ?>

      <?php foreach ($colleges as $c): ?>
      <div class="qc-card mb-3">
        <form method="post" class="row g-2 align-items-end">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <div class="col-md-3">
            <label class="form-label small">Name</label>
            <input name="name" class="form-control" value="<?= e($c['name']) ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label small">Code</label>
            <input name="code" class="form-control" value="<?= e($c['code'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label small">Email</label>
            <input name="email" class="form-control" value="<?= e($c['email'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label small">Phone</label>
            <input name="phone" class="form-control" value="<?= e($c['phone'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label small">Address</label>
            <input name="address" class="form-control" value="<?= e($c['address'] ?? '') ?>">
          </div>
          <?php if ($isSuper): ?>
          <div class="col-md-1">
            <label class="form-label small">Status</label>
            <select name="status" class="form-select">
              <option value="active" <?= ($c['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
              <option value="inactive" <?= ($c['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
          </div>
          <?php endif; ?>
          <div class="col-12 d-flex gap-2 align-items-center mt-2">
            <span class="text-muted small"><?= (int)$c['user_count'] ?> users &bull; <?= (int)$c['dept_count'] ?> departments</span>
            <button type="submit" class="btn btn-sm qc-btn ms-auto">Save</button>
          </div>
        </form>
        <?php if ($isSuper): ?>
        <form method="post" class="mt-2">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="toggle">
          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="btn btn-sm btn-outline-secondary">Toggle status</button>
        </form>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>

      <?php if (!$colleges): ?>
        <div class="alert alert-warning">No college assigned. Ask Super Admin to set your college_id.</div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


