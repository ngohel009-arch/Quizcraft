<?php
/**
 * QuizCraft - Admin: Audit Log Viewer
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('view_audit_log');

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 25;
$offset = ($page - 1) * $limit;

$filter_action = trim($_GET['action'] ?? '');
$filter_user   = trim($_GET['user'] ?? '');

$where  = [];
$params = [];
$types  = '';

if ($filter_action !== '') {
    $where[]  = 'a.action = ?';
    $params[] = $filter_action;
    $types   .= 's';
}
if ($filter_user !== '') {
    $where[]  = '(u.name LIKE ? OR u.email LIKE ?)';
    $likeUser = '%' . $filter_user . '%';
    $params[] = $likeUser;
    $params[] = $likeUser;
    $types   .= 'ss';
}

// Principal: only own college logs
$cid = get_accessible_college_id();
if ($cid !== null) {
    $where[] = 'a.college_id = ?';
    $params[] = $cid;
    $types .= 'i';
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$logs = db_all($conn, "
    SELECT a.*, u.name AS user_name, u.email AS user_email
    FROM audit_logs a
    LEFT JOIN users u ON u.id = a.user_id
    {$where_sql}
    ORDER BY a.id DESC
    LIMIT ? OFFSET ?
", $types . 'ii', array_merge($params, [$limit, $offset]));

$total = (int) db_scalar($conn, "SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id {$where_sql}", $types, $params);
$totalPages = ceil($total / $limit);

$distinct_actions = array_column(db_all($conn, 'SELECT DISTINCT action FROM audit_logs ORDER BY action'), 'action');

$page_title = 'Audit Log';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h3 class="mb-0">Audit Log</h3>
                    <small class="text-muted">Track important actions performed across the platform.</small>
                </div>
            </div>

            <div class="qc-card mb-4">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-bold small">Filter by Action</label>
                <select name="action" class="form-select">
                    <option value="">All Actions</option>
                    <?php foreach ($distinct_actions as $act): ?>
                        <option value="<?= e($act) ?>" <?= $filter_action === $act ? 'selected' : '' ?>><?= e($act) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold small">Filter by User</label>
                <input type="text" name="user" class="form-control" placeholder="Name or email..." value="<?= e($filter_user) ?>">
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn qc-btn w-100"><i class="bi bi-funnel"></i> Filter Logs</button>
            </div>
        </form>
    </div>

            <div class="qc-card p-0" style="overflow:hidden">
                <div class="table-responsive">
                    <table class="qc-table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Target</th>
                        <th>Details</th>
                        <th>Gmail ID</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No log entries yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="small text-muted"><?= e(nice_date($log['created_at'])) ?></td>
                                <td><?= e($log['user_name'] ?? 'System') ?></td>
                                <td class="fw-semibold"><?= e($log['action']) ?></td>
                                <td>
                                    <?php if ($log['entity_type']): ?>
                                        <span class="badge bg-secondary"><?= e($log['entity_type']) ?> #<?= e($log['entity_id']) ?></span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= e($log['details']) ?></td>
                                <td class="small text-muted"><?= e($log['gmail_id'] ?? '-') ?></td>
                                <td class="small text-muted"><?= e($log['ip_address']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPages; $i++):
                $query = http_build_query(array_merge($_GET, ['page' => $i]));
            ?>
            <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                <a class="page-link" href="?<?= $query ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
