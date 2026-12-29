<?php
/**
 * QuizCraft - Admin: category CRUD
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_categories');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);
    $name   = trim($_POST['name'] ?? '');
    $desc   = trim($_POST['description'] ?? '');
    $icon   = trim($_POST['icon'] ?? 'bi-folder');

    $collegeId = null;
    if (false) {
        $me = current_user();
        $collegeId = $me['college_id'];
    }

    if ($action === 'create' && $name !== '') {
        db_exec($conn, 'INSERT INTO categories (name, description, icon, college_id) VALUES (?,?,?,?)', 'sssi', [$name, $desc, $icon, $collegeId]);
        set_flash('success', 'Category created.');
    } elseif ($action === 'update' && $id && $name !== '') {
        // Note: We don't update college_id on edit to prevent data from being orphaned.
        db_exec($conn, 'UPDATE categories SET name = ?, description = ?, icon = ? WHERE id = ?', 'sssi', [$name, $desc, $icon, $id]);
        set_flash('success', 'Category updated.');
    } elseif ($action === 'delete' && $id) {
        db_exec($conn, 'DELETE FROM categories WHERE id = ?', 'i', [$id]);
        set_flash('success', 'Category deleted along with its quizzes.');
    }
    redirect(base_url('superadmin/categories.php'));
}

$collegeScope = get_college_scope_sql('c');
// Principals see their college's categories + global categories (college_id IS NULL)
if (false) {
    $collegeScope['sql'] = " AND (c.college_id = ? OR c.college_id IS NULL)";
}

$categories = db_all($conn, '
    SELECT c.*, (SELECT COUNT(*) FROM quizzes q WHERE q.category_id = c.id) AS quiz_count
    FROM categories c WHERE 1=1 ' . $collegeScope['sql'] . ' ORDER BY c.id',
    $collegeScope['types'], $collegeScope['params']);

$page_title = 'Manage Categories';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <div class="qc-admin-main">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h3 class="mb-0">Categories</h3><small class="text-muted"><?= count($categories) ?> total</small></div>
        <div class="d-flex gap-2">
          <a href="<?= e(base_url('superadmin/admin_quizzes.php')) ?>" class="btn qc-btn-ghost"><i class="bi bi-journal-plus me-1"></i> Create quiz</a>
          <button class="btn qc-btn" data-bs-toggle="modal" data-bs-target="#createModal"><i class="bi bi-plus-lg"></i> Add category</button>
        </div>
      </div>

      <div class="qc-card p-0" style="overflow:hidden">
        <div class="table-responsive">
          <table class="qc-table">
            <thead><tr><th>#</th><th>Name</th><th>Description</th><th>Quizzes</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
              <?php foreach ($categories as $c): ?>
                <tr>
                  <td><?= (int) $c['id'] ?></td>
                  <td><i class="bi <?= e($c['icon']) ?> text-amber"></i> <?= e($c['name']) ?></td>
                  <td class="text-muted small" style="max-width:340px"><?= e($c['description']) ?></td>
                  <td><span class="qc-badge badge-medium"><?= (int) $c['quiz_count'] ?></span></td>
                  <td class="text-end">
                    <button class="btn qc-btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#edit<?= (int) $c['id'] ?>"><i class="bi bi-pencil"></i></button>
                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this category and all its quizzes?')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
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

<div class="modal fade" id="createModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-body p-4">
        <h5 class="mb-3">New category</h5>
        <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"></textarea></div>
        <div class="mb-3"><label class="form-label">Bootstrap icon class</label><input name="icon" class="form-control" value="bi-folder"></div>
        <div class="d-flex justify-content-end gap-2">
          <button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
          <button class="btn qc-btn">Create</button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php foreach ($categories as $c): ?>
  <div class="modal fade" id="edit<?= (int) $c['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <form method="post" class="modal-content">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <div class="modal-body p-4">
          <h5 class="mb-3">Edit category</h5>
          <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" value="<?= e($c['name']) ?>" required></div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"><?= e($c['description']) ?></textarea></div>
          <div class="mb-3"><label class="form-label">Bootstrap icon class</label><input name="icon" class="form-control" value="<?= e($c['icon']) ?>"></div>
          <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
            <button class="btn qc-btn">Save</button>
          </div>
        </div>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>


