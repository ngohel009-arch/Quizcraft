<?php
/**
 * QuizCraft - Administrator Faculty Handover & Rights Rollback Console
 * Allows administrators to reverse account closures / handovers, restore quizzes,
 * announcements, cosmetics, and reactivate faculty accounts.
 */
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();
require_permission('manage_users');

ensure_payment_requests_schema($conn);

$admin = current_user();
$adminId = (int)$admin['id'];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    csrf_verify();

    $action = $_POST['action'];

    if ($action === 'rollback_handover') {
        $handoverId = (int)($_POST['handover_id'] ?? 0);
        $reason = clean_input($_POST['rollback_reason'] ?? 'Admin approved rollback');

        if ($handoverId <= 0) {
            set_flash('danger', 'Invalid handover ID provided.');
        } else {
            $res = teacher_rollback_handover($conn, $handoverId, $adminId, $reason);
            if ($res['ok']) {
                set_flash('success', $res['message']);
            } else {
                set_flash('danger', $res['error']);
            }
        }
        redirect(base_url('superadmin/teacher_rollback.php'));
    }

    if ($action === 'reactivate_direct') {
        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        $notes = clean_input($_POST['reactivation_notes'] ?? 'Reactivated by admin');

        if ($teacherId <= 0) {
            set_flash('danger', 'Invalid teacher ID provided.');
        } else {
            $res = teacher_reactivate_account($conn, $teacherId, $adminId, $notes);
            if ($res['ok']) {
                set_flash('success', $res['message']);
            } else {
                set_flash('danger', $res['error']);
            }
        }
        redirect(base_url('superadmin/teacher_rollback.php'));
    }
}

// Fetch stats
$totalHandovers = (int) db_scalar($conn, 'SELECT COUNT(*) FROM teacher_handovers');
$inactiveFacultyCount = (int) db_scalar($conn, "SELECT COUNT(*) FROM users WHERE (role_id = 2 OR role = 'teacher') AND account_status = 'inactive'");
$rolledBackCount = (int) db_scalar($conn, "SELECT COUNT(*) FROM teacher_handovers WHERE status = 'rolled_back'");

// Fetch handovers with teacher and recipient details
$handovers = db_all($conn, "
    SELECT h.*,
           t.name AS teacher_name, t.email AS teacher_email, t.account_status AS teacher_status, (SELECT avatar FROM user_profiles WHERE user_id=t.id) AS teacher_avatar,
           r.name AS recipient_name, r.email AS recipient_email, r.role AS recipient_role,
           a.name AS admin_name
    FROM teacher_handovers h
    LEFT JOIN users t ON t.id = h.teacher_id
    LEFT JOIN users r ON r.id = h.recipient_id
    LEFT JOIN users a ON a.id = h.rolled_back_by
    ORDER BY h.id DESC
");

// Fetch all inactive faculty accounts (for quick direct reactivations)
$inactiveTeachers = db_all($conn, "
    SELECT u.id, u.name, u.email, u.role, u.account_status, p.bio, u.created_at,
           d.name AS department_name, c.name AS college_name,
           (SELECT COUNT(*) FROM quizzes q WHERE q.created_by = u.id) AS active_quizzes_count
    FROM users u
    LEFT JOIN user_profiles p ON p.user_id = u.id
    LEFT JOIN departments d ON d.id = u.department_id
    LEFT JOIN colleges c ON c.id = u.college_id
    WHERE (u.role_id = 2 OR u.role = 'teacher') 
      AND u.account_status = 'inactive'
    ORDER BY u.id DESC
");

$page_title = 'Faculty Handover & Rollback Rights';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <main class="qc-admin-main">

      <!-- Breadcrumbs & Header -->
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1" style="font-size: 0.82rem;">
              <li class="breadcrumb-item"><a href="<?= e(base_url('superadmin/index.php')) ?>" class="text-decoration-none text-muted">Dashboard</a></li>
              <li class="breadcrumb-item"><a href="<?= e(base_url('superadmin/users.php')) ?>" class="text-decoration-none text-muted">Users</a></li>
              <li class="breadcrumb-item active text-white" aria-current="page">Faculty Rollback</li>
            </ol>
          </nav>
          <h3 class="mb-0 fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-arrow-counterclockwise text-warning"></i>
            Teacher Handover & Rights Rollback
          </h3>
          <p class="text-muted mb-0 small">
            Restore deactivated faculty accounts, rollback transferred quizzes and cosmetics, and reinstate full teaching privileges.
          </p>
        </div>
        <div class="d-flex gap-2">
          <a href="<?= e(base_url('superadmin/users.php')) ?>" class="btn qc-btn-ghost btn-sm">
            <i class="bi bi-people me-1"></i> User Directory
          </a>
          <a href="<?= e(base_url('superadmin/audit_log.php')) ?>" class="btn qc-btn-ghost btn-sm">
            <i class="bi bi-shield-check me-1"></i> Audit Logs
          </a>
        </div>
      </div>

      <!-- Flash Message -->
      <?php if ($flash = get_flash()): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
          <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i>
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <!-- Quick Explanation Callout -->
      <div class="alert bg-primary bg-opacity-10 border border-primary border-opacity-25 text-white mb-4 d-flex align-items-start gap-3">
        <i class="bi bi-info-circle-fill fs-4 text-info mt-1"></i>
        <div class="small">
          <strong class="text-info">How Rollback Works:</strong>
          When a teacher executes an account handover, their account status is set to <code>inactive</code>, preventing login, and their quizzes, announcements, and shop cosmetics are assigned to a designated colleague.
          Clicking the <strong>Rollback Rights</strong> button immediately restores the teacher's account status to <code>approved</code>, reinstates their <strong>Teacher</strong> role, returns ownership of their quizzes & assets, and notifies both faculty members.
        </div>
      </div>

      <!-- Stat Cards -->
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="qc-card p-3 d-flex align-items-center gap-3">
            <div class="p-3 rounded-3 bg-warning bg-opacity-10 text-warning fs-3">
              <i class="bi bi-person-x-fill"></i>
            </div>
            <div>
              <div class="text-muted small">Inactive Faculty Requiring Action</div>
              <div class="fs-4 fw-bold text-white"><?= $inactiveFacultyCount ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="qc-card p-3 d-flex align-items-center gap-3">
            <div class="p-3 rounded-3 bg-info bg-opacity-10 text-info fs-3">
              <i class="bi bi-arrow-left-right"></i>
            </div>
            <div>
              <div class="text-muted small">Total Handover Events</div>
              <div class="fs-4 fw-bold text-white"><?= $totalHandovers ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="qc-card p-3 d-flex align-items-center gap-3">
            <div class="p-3 rounded-3 bg-success bg-opacity-10 text-success fs-3">
              <i class="bi bi-check2-circle"></i>
            </div>
            <div>
              <div class="text-muted small">Successfully Rolled Back</div>
              <div class="fs-4 fw-bold text-white"><?= $rolledBackCount ?></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Primary Tabs -->
      <ul class="nav nav-tabs mb-4 border-secondary border-opacity-25" id="rollbackTab" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active fw-semibold text-light" id="handovers-tab" data-bs-toggle="tab" data-bs-target="#handovers-pane" type="button" role="tab">
            <i class="bi bi-clock-history me-1"></i> Handover Events & Rollback (<?= count($handovers) ?>)
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link fw-semibold text-light" id="inactive-tab" data-bs-toggle="tab" data-bs-target="#inactive-pane" type="button" role="tab">
            <i class="bi bi-person-exclamation me-1"></i> All Inactive Faculty (<?= count($inactiveTeachers) ?>)
          </button>
        </li>
      </ul>

      <div class="tab-content" id="rollbackTabContent">
        <!-- TAB 1: Handover Logs & Rollback -->
        <div class="tab-pane fade show active" id="handovers-pane" role="tabpanel">
          <div class="qc-card p-0" style="overflow:hidden">
            <div class="p-3 border-bottom border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
              <div>
                <h5 class="mb-0 fw-bold">Faculty Handover Log</h5>
                <small class="text-muted">Review handover details and click Rollback to restore teacher privileges and assets.</small>
              </div>
            </div>

            <div class="table-responsive">
              <table class="qc-table mb-0">
                <thead>
                  <tr>
                    <th>Original Teacher</th>
                    <th>Recipient Colleague</th>
                    <th>Assets Transferred</th>
                    <th>Handover Date & Reason</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Rollback Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($handovers)): ?>
                    <tr>
                      <td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-journal-check fs-1 d-block mb-2 text-secondary"></i>
                        No faculty account handovers recorded in the system.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($handovers as $h): 
                      $isRolledBack = ($h['status'] === 'rolled_back');
                      $teacherIsInactive = ($h['teacher_status'] === 'inactive');
                    ?>
                      <tr>
                        <td>
                          <div class="fw-bold text-white d-flex align-items-center gap-2">
                            <span><?= e($h['teacher_name'] ?? 'Unknown Faculty') ?></span>
                            <?php if ($teacherIsInactive): ?>
                              <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" style="font-size:0.68rem;">Inactive</span>
                            <?php else: ?>
                              <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size:0.68rem;">Active</span>
                            <?php endif; ?>
                          </div>
                          <small class="text-muted d-block"><?= e($h['teacher_email'] ?? '') ?></small>
                          <small class="text-muted" style="font-size: 0.72rem;">User ID: #<?= (int)$h['teacher_id'] ?></small>
                        </td>
                        <td>
                          <div class="fw-semibold text-white"><?= e($h['recipient_name'] ?? 'Unknown') ?></div>
                          <small class="text-muted d-block"><?= e($h['recipient_email'] ?? '') ?></small>
                          <span class="badge bg-secondary bg-opacity-25 text-light" style="font-size: 0.68rem;"><?= e(ucfirst($h['recipient_role'] ?? 'Teacher')) ?></span>
                        </td>
                        <td>
                          <div class="d-flex flex-wrap gap-1">
                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">
                              <i class="bi bi-ui-checks-grid me-1"></i> <?= (int)$h['quizzes_count'] ?> Quizzes
                            </span>
                            <?php if ((int)$h['announcements_count'] > 0): ?>
                              <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                                <i class="bi bi-megaphone me-1"></i> <?= (int)$h['announcements_count'] ?> Announcements
                              </span>
                            <?php endif; ?>
                            <?php if ((int)$h['cosmetics_count'] > 0): ?>
                              <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">
                                <i class="bi bi-stars me-1"></i> <?= (int)$h['cosmetics_count'] ?> Cosmetics
                              </span>
                            <?php endif; ?>
                          </div>
                        </td>
                        <td>
                          <div class="text-white small"><?= date('d M, Y h:i A', strtotime($h['transferred_at'])) ?></div>
                          <?php if (!empty($h['reason'])): ?>
                            <small class="text-muted fst-italic">"<?= e($h['reason']) ?>"</small>
                          <?php else: ?>
                            <small class="text-muted fst-italic">No reason provided</small>
                          <?php endif; ?>
                          <?php if (!empty($h['ip_address'])): ?>
                            <div class="text-muted" style="font-size: 0.7rem;">IP: <?= e($h['ip_address']) ?></div>
                          <?php endif; ?>
                        </td>
                        <td>
                          <?php if ($isRolledBack): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                              <i class="bi bi-check2-all me-1"></i> Rolled Back
                            </span>
                            <div class="text-muted" style="font-size: 0.7rem; margin-top: 2px;">
                              by <?= e($h['admin_name'] ?? 'Admin') ?> on <?= date('d M, Y', strtotime($h['rolled_back_at'])) ?>
                            </div>
                          <?php else: ?>
                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
                              <i class="bi bi-clock me-1"></i> Transferred (Pending Rollback)
                            </span>
                          <?php endif; ?>
                        </td>
                        <td class="text-end pe-4">
                          <?php if (!$isRolledBack || $teacherIsInactive): ?>
                            <!-- PROMINENT BUTTON FORMAT FOR ROLLBACK RIGHTS -->
                            <button type="button" 
                                    class="btn btn-warning text-dark fw-bold btn-sm shadow-sm px-3 py-1"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#rollbackModal<?= (int)$h['id'] ?>"
                                    title="Click to rollback rights to this teacher">
                              <i class="bi bi-arrow-counterclockwise me-1"></i> Rollback Rights
                            </button>
                          <?php else: ?>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" disabled>
                              <i class="bi bi-check-lg me-1"></i> Rights Restored
                            </button>
                          <?php endif; ?>
                        </td>
                      </tr>

                      <!-- Rollback Confirmation Modal for each Handover Record -->
                      <div class="modal fade" id="rollbackModal<?= (int)$h['id'] ?>" tabindex="-1" aria-labelledby="rollbackModalLabel<?= (int)$h['id'] ?>" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                          <div class="modal-content qc-card border-warning border-opacity-50">
                            <form method="post">
                              <?= csrf_field() ?>
                              <input type="hidden" name="action" value="rollback_handover">
                              <input type="hidden" name="handover_id" value="<?= (int)$h['id'] ?>">

                              <div class="modal-header border-bottom border-secondary border-opacity-25">
                                <h5 class="modal-title text-warning fw-bold d-flex align-items-center gap-2" id="rollbackModalLabel<?= (int)$h['id'] ?>">
                                  <i class="bi bi-arrow-counterclockwise"></i> Confirm Rights Rollback
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                              </div>

                              <div class="modal-body">
                                <div class="alert bg-warning bg-opacity-10 border border-warning border-opacity-25 text-light mb-3">
                                  <div class="fw-bold mb-1 text-warning"><i class="bi bi-exclamation-triangle-fill me-1"></i> Action Details:</div>
                                  You are rolling back rights for <strong><?= e($h['teacher_name']) ?></strong> (<code><?= e($h['teacher_email']) ?></code>).
                                </div>

                                <div class="qc-card p-3 mb-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                                  <h6 class="fw-bold text-white mb-2 small text-uppercase">What will happen:</h6>
                                  <ul class="list-unstyled mb-0 small text-light space-y-1">
                                    <li class="mb-1"><i class="bi bi-check2 text-success me-2 fw-bold"></i><strong>Reactivate Account:</strong> Status will change from <code>inactive</code> to <code>approved</code> so they can log in.</li>
                                    <li class="mb-1"><i class="bi bi-check2 text-success me-2 fw-bold"></i><strong>Restore Role:</strong> Full faculty Teacher role & permissions reinstated.</li>
                                    <li class="mb-1"><i class="bi bi-check2 text-success me-2 fw-bold"></i><strong>Return Quizzes:</strong> <?= (int)$h['quizzes_count'] ?> quiz(zes) returned from <em><?= e($h['recipient_name']) ?></em> back to <em><?= e($h['teacher_name']) ?></em>.</li>
                                    <?php if ((int)$h['announcements_count'] > 0): ?>
                                      <li class="mb-1"><i class="bi bi-check2 text-success me-2 fw-bold"></i><strong>Return Announcements:</strong> <?= (int)$h['announcements_count'] ?> announcement(s) returned.</li>
                                    <?php endif; ?>
                                    <?php if ((int)$h['cosmetics_count'] > 0): ?>
                                      <li class="mb-1"><i class="bi bi-check2 text-success me-2 fw-bold"></i><strong>Return Cosmetics:</strong> <?= (int)$h['cosmetics_count'] ?> shop item(s) returned.</li>
                                    <?php endif; ?>
                                    <li><i class="bi bi-check2 text-success me-2 fw-bold"></i><strong>Notifications:</strong> Both faculty members will be notified in their portals.</li>
                                  </ul>
                                </div>

                                <div class="mb-3">
                                  <label class="form-label small fw-semibold text-muted">Rollback Reason / Administrator Note (Optional)</label>
                                  <input type="text" name="rollback_reason" class="form-control" placeholder="e.g. Faculty resumed duties or handover reversed upon request" value="Faculty account restored and rights rolled back by Administrator">
                                </div>
                              </div>

                              <div class="modal-footer border-top border-secondary border-opacity-25">
                                <button type="button" class="btn qc-btn-ghost btn-sm" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-warning text-dark fw-bold btn-sm px-3 shadow">
                                  <i class="bi bi-arrow-counterclockwise me-1"></i> Confirm & Rollback Rights
                                </button>
                              </div>
                            </form>
                          </div>
                        </div>
                      </div>

                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- TAB 2: All Inactive Faculty Accounts -->
        <div class="tab-pane fade" id="inactive-pane" role="tabpanel">
          <div class="qc-card p-0" style="overflow:hidden">
            <div class="p-3 border-bottom border-secondary border-opacity-25">
              <h5 class="mb-0 fw-bold">Currently Inactive Teacher Accounts</h5>
              <small class="text-muted">Directly reinstate any teacher account that is locked or marked inactive.</small>
            </div>

            <div class="table-responsive">
              <table class="qc-table mb-0">
                <thead>
                  <tr>
                    <th>Teacher Name & Email</th>
                    <th>College / Department</th>
                    <th>Quizzes Owned</th>
                    <th>Account Notes / Bio</th>
                    <th class="text-end pe-4">Quick Reactivate</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($inactiveTeachers)): ?>
                    <tr>
                      <td colspan="5" class="text-center py-5 text-muted">
                        <i class="bi bi-check-circle fs-1 d-block mb-2 text-success"></i>
                        No inactive faculty accounts found. All teacher accounts are active!
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($inactiveTeachers as $it): ?>
                      <tr>
                        <td>
                          <div class="fw-bold text-white"><?= e($it['name']) ?></div>
                          <small class="text-muted"><?= e($it['email']) ?></small>
                          <div class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 mt-1" style="font-size: 0.68rem;">Inactive</div>
                        </td>
                        <td>
                          <div class="fw-semibold text-white"><?= e($it['college_name'] ?? 'Main Campus') ?></div>
                          <small class="text-muted"><?= e($it['department_name'] ?? 'General') ?></small>
                        </td>
                        <td>
                          <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">
                            <?= (int)$it['active_quizzes_count'] ?> Quizzes
                          </span>
                        </td>
                        <td>
                          <div class="text-muted small" style="max-width: 320px; white-space: normal; font-size: 0.78rem;">
                            <?= e($it['bio'] ?? 'No closure notes') ?>
                          </div>
                        </td>
                        <td class="text-end pe-4">
                          <button type="button" 
                                  class="btn btn-success text-white fw-bold btn-sm px-3 py-1"
                                  data-bs-toggle="modal" 
                                  data-bs-target="#directReactivateModal<?= (int)$it['id'] ?>">
                            <i class="bi bi-person-check-fill me-1"></i> Reactivate Account
                          </button>
                        </td>
                      </tr>

                      <!-- Direct Reactivate Modal -->
                      <div class="modal fade" id="directReactivateModal<?= (int)$it['id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                          <div class="modal-content qc-card border-success border-opacity-50">
                            <form method="post">
                              <?= csrf_field() ?>
                              <input type="hidden" name="action" value="reactivate_direct">
                              <input type="hidden" name="teacher_id" value="<?= (int)$it['id'] ?>">

                              <div class="modal-header border-bottom border-secondary border-opacity-25">
                                <h5 class="modal-title text-success fw-bold d-flex align-items-center gap-2">
                                  <i class="bi bi-person-check-fill"></i> Reactivate Faculty Account
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                              </div>

                              <div class="modal-body">
                                <p class="text-light small">
                                  Reactivating <strong><?= e($it['name']) ?></strong> (<code><?= e($it['email']) ?></code>) will immediately restore their account status to <strong>Approved</strong> and allow them to log into QuizCraft.
                                </p>
                                <div class="mb-3">
                                  <label class="form-label small fw-semibold text-muted">Reactivation Note (Optional)</label>
                                  <input type="text" name="reactivation_notes" class="form-control" placeholder="e.g. Account unlocked by Administrator" value="Account reactivated and approved by Administrator">
                                </div>
                              </div>

                              <div class="modal-footer border-top border-secondary border-opacity-25">
                                <button type="button" class="btn qc-btn-ghost btn-sm" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success text-white fw-bold btn-sm px-3 shadow">
                                  <i class="bi bi-check-lg me-1"></i> Reactivate Now
                                </button>
                              </div>
                            </form>
                          </div>
                        </div>
                      </div>

                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
