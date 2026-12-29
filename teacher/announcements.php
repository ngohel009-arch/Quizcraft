<?php
/**
 * QuizCraft - Teacher: Announcements
 * Allows teachers to create and manage announcements for their department.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';

require_role('Teacher');
require_permission('manage_announcements');

$currentUser = current_user();
$teacherId = (int) $currentUser['id'];
$departmentId = (int) $currentUser['department_id'];
$collegeId = (int) $currentUser['college_id'];

// Handle POST requests for actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    // Security check: Teacher can only act on their own announcements
    $announcement = null;
    if ($id > 0) {
        $announcement = db_one($conn, 'SELECT * FROM announcements WHERE id = ? AND created_by = ?', 'ii', [$id, $teacherId]);
        if (!$announcement) {
            set_flash('danger', 'Announcement not found or permission denied.');
            redirect(base_url('teacher/announcements.php'));
        }
    }

    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $priority = in_array($_POST['priority'] ?? '', ['low', 'normal', 'high', 'mandatory']) ? $_POST['priority'] : 'normal';
    $status = in_array($_POST['status'] ?? '', ['draft', 'published', 'archived']) ? $_POST['status'] : 'draft';

    if ($action === 'create' && !empty($title) && !empty($message)) {
        db_exec(
            $conn,
            'INSERT INTO announcements (title, message, created_by, college_id, department_id, priority, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
            'ssiiiss',
            [$title, $message, $teacherId, $collegeId, $departmentId, $priority, $status]
        );
        audit_log($conn, 'ANNOUNCEMENT_CREATED', $teacherId, 'announcement', $conn->insert_id);
        set_flash('success', 'Announcement created successfully.');
    } elseif ($action === 'update' && $id && !empty($title) && !empty($message)) {
        db_exec(
            $conn,
            'UPDATE announcements SET title = ?, message = ?, priority = ?, status = ? WHERE id = ?',
            'ssssi',
            [$title, $message, $priority, $status, $id]
        );
        audit_log($conn, 'ANNOUNCEMENT_UPDATED', $teacherId, 'announcement', $id);
        set_flash('success', 'Announcement updated successfully.');
    } elseif ($action === 'delete' && $id) {
        db_exec($conn, 'DELETE FROM announcements WHERE id = ?', 'i', [$id]);
        audit_log($conn, 'ANNOUNCEMENT_DELETED', $teacherId, 'announcement', $id);
        set_flash('success', 'Announcement deleted successfully.');
    }
    redirect(base_url('teacher/announcements.php'));
}

$announcements = db_all($conn, 'SELECT * FROM announcements WHERE created_by = ? ORDER BY created_at DESC', 'i', [$teacherId]);

$page_title = 'Manage Announcements';
portal_header($page_title, 'teacher');

function render_announcement_form($ann = null) {
    ob_start(); ?>
    <div class="row g-3">
        <div class="col-12"><label class="form-label">Title</label><input type="text" name="title" class="form-control" value="<?= e($ann['title'] ?? '') ?>" required></div>
        <div class="col-12"><label class="form-label">Message</label><textarea name="message" rows="4" class="form-control" required><?= e($ann['message'] ?? '') ?></textarea></div>
        <div class="col-md-6"><label class="form-label">Priority</label><select name="priority" class="form-select">
            <option value="low" <?= ($ann['priority'] ?? 'normal') === 'low' ? 'selected' : '' ?>>Low</option>
            <option value="normal" <?= ($ann['priority'] ?? 'normal') === 'normal' ? 'selected' : '' ?>>Normal</option>
            <option value="high" <?= ($ann['priority'] ?? 'normal') === 'high' ? 'selected' : '' ?>>High</option>
            <option value="mandatory" <?= ($ann['priority'] ?? 'normal') === 'mandatory' ? 'selected' : '' ?>>Mandatory</option>
        </select></div>
        <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select">
            <option value="draft" <?= ($ann['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
            <option value="published" <?= ($ann['status'] ?? 'draft') === 'published' ? 'selected' : '' ?>>Published</option>
            <option value="archived" <?= ($ann['status'] ?? 'draft') === 'archived' ? 'selected' : '' ?>>Archived</option>
        </select></div>
    </div>
    <?php return ob_get_clean();
}
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h3 class="mb-0">Manage Announcements</h3>
        <p class="text-muted mb-0 small">Create and publish announcements for your department.</p>
    </div>
    <button class="btn qc-btn" data-bs-toggle="modal" data-bs-target="#createModal"><i class="bi bi-plus-lg"></i> New Announcement</button>
</div>

<div class="qc-card p-0" style="overflow:hidden">
    <div class="table-responsive">
        <table class="qc-table">
            <thead><tr><th>Title</th><th>Priority</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
                <?php if (empty($announcements)): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">You have not created any announcements.</td></tr>
                <?php else: ?>
                    <?php foreach ($announcements as $ann): ?>
                        <tr>
                            <td><?= e($ann['title']) ?></td>
                            <td><span class="badge bg-secondary"><?= e(ucfirst($ann['priority'])) ?></span></td>
                            <td><span class="badge bg-<?= $ann['status'] === 'published' ? 'success' : 'secondary' ?>"><?= e(ucfirst($ann['status'])) ?></span></td>
                            <td class="small text-muted"><?= e(nice_date($ann['created_at'])) ?></td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= (int)$ann['id'] ?>"><i class="bi bi-pencil"></i></button>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this announcement?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$ann['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?><input type="hidden" name="action" value="create"><div class="modal-header"><h5 class="modal-title">New Announcement</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><?= render_announcement_form() ?></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Create</button></div></form></div></div>

<!-- Edit Modals -->
<?php foreach ($announcements as $ann): ?>
<div class="modal fade" id="editModal<?= (int)$ann['id'] ?>" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$ann['id'] ?>"><div class="modal-header"><h5 class="modal-title">Edit Announcement</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><?= render_announcement_form($ann) ?></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Changes</button></div></form></div></div>
<?php endforeach; ?>

<?php portal_footer(); ?>