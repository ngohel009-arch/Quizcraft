<?php
/**
 * QuizCraft - Super Admin: Payment Approvals & Transaction Verification
 * Allows the administrator to review student payment confirmation requests for
 * coins, AI subscriptions, avatars, and animated frames, and approve or reject them.
 */
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('Super Admin');

$admin = current_user();
$adminId = (int)$admin['id'];
ensure_payment_requests_schema($conn);

// Handle Actions (Approve or Reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    csrf_verify();
    $action = $_POST['action'];
    $reqId = (int)($_POST['request_id'] ?? 0);

    if ($action === 'approve_payment') {
        $notes = trim($_POST['admin_notes'] ?? '');
        $res = approve_payment_request($conn, $reqId, $adminId, $notes ?: 'Approved by Administrator');
        if ($res['ok']) {
            $_SESSION['payment_just_approved'] = [
                'req_id'  => $reqId,
                'message' => $res['message']
            ];
            set_flash('success', $res['message']);
        } else {
            set_flash('danger', $res['error']);
        }
    } elseif ($action === 'reject_payment') {
        $reason = trim($_POST['rejection_reason'] ?? 'Payment could not be verified in bank records.');
        $res = reject_payment_request($conn, $reqId, $adminId, $reason);
        if ($res['ok']) {
            set_flash('info', $res['message']);
        } else {
            set_flash('danger', $res['error']);
        }
    }

    redirect(base_url('superadmin/payments.php'));
    exit;
}

$justApproved = $_SESSION['payment_just_approved'] ?? null;
unset($_SESSION['payment_just_approved']);

// Filters & Search
$statusFilter = clean_input($_GET['status'] ?? 'pending');
$search = trim($_GET['q'] ?? '');

$where = [];
$params = [];
$types = '';

if (in_array($statusFilter, ['pending', 'approved', 'rejected'])) {
    $where[] = 'pr.status = ?';
    $params[] = $statusFilter;
    $types .= 's';
}

if ($search !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR pr.transaction_ref LIKE ? OR pr.item_title LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Query Payment Requests
$requests = db_all($conn, "
    SELECT pr.*, u.name AS student_name, u.email AS student_email, COALESCE(p.avatar, 'default.png') AS student_avatar,
           c.name AS college_name, d.name AS department_name,
           adm.name AS reviewer_name
    FROM payment_requests pr
    JOIN users u ON u.id = pr.user_id
    LEFT JOIN user_profiles p ON p.user_id = u.id
    LEFT JOIN colleges c ON c.id = u.college_id
    LEFT JOIN departments d ON d.id = u.department_id
    LEFT JOIN users adm ON adm.id = pr.reviewed_by
    $whereSql
    ORDER BY pr.id DESC
", $types, $params);

// Overall KPIs
$countPending = (int) db_scalar($conn, "SELECT COUNT(*) FROM payment_requests WHERE status = 'pending'");
$sumPending = (float) db_scalar($conn, "SELECT COALESCE(SUM(amount), 0) FROM payment_requests WHERE status = 'pending'");
$countApproved = (int) db_scalar($conn, "SELECT COUNT(*) FROM payment_requests WHERE status = 'approved'");
$sumApproved = (float) db_scalar($conn, "SELECT COALESCE(SUM(amount), 0) FROM payment_requests WHERE status = 'approved'");
$countRejected = (int) db_scalar($conn, "SELECT COUNT(*) FROM payment_requests WHERE status = 'rejected'");

$page_title = 'Payment Approvals';
portal_header($page_title, 'superadmin');
?>

<!-- Header -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="badge bg-warning text-dark px-2.5 py-1.5 rounded-pill"><i class="bi bi-wallet2 me-1"></i> Finance</span>
      <h2 class="mb-0 fw-bold">Student Payment Approvals</h2>
    </div>
    <p class="text-muted mb-0">Verify transaction references, approve payment requests, and unlock purchased coins, AI passes, and shop cosmetics.</p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <a href="<?= e(base_url('superadmin/cosmetics.php')) ?>" class="btn qc-btn-ghost btn-sm shadow-sm">
      <i class="bi bi-stars me-1"></i> Manage Shop Items
    </a>
  </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-lg-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3 border-warning border-opacity-50">
      <div class="qc-icon bg-warning bg-opacity-10 border border-warning border-opacity-25 text-warning mb-0" style="width:50px;height:50px;font-size:1.5rem;">
        <i class="bi bi-hourglass-split"></i>
      </div>
      <div>
        <div class="fs-4 fw-bold text-white"><?= $countPending ?></div>
        <div class="text-muted small">Pending Approvals (₹<?= number_format($sumPending, 2) ?>)</div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3 border-success border-opacity-50">
      <div class="qc-icon bg-success bg-opacity-10 border border-success border-opacity-25 text-success mb-0" style="width:50px;height:50px;font-size:1.5rem;">
        <i class="bi bi-check-circle-fill"></i>
      </div>
      <div>
        <div class="fs-4 fw-bold text-white"><?= $countApproved ?></div>
        <div class="text-muted small">Total Approved (₹<?= number_format($sumApproved, 2) ?>)</div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3 border-danger border-opacity-50">
      <div class="qc-icon bg-danger bg-opacity-10 border border-danger border-opacity-25 text-danger mb-0" style="width:50px;height:50px;font-size:1.5rem;">
        <i class="bi bi-x-circle-fill"></i>
      </div>
      <div>
        <div class="fs-4 fw-bold text-white"><?= $countRejected ?></div>
        <div class="text-muted small">Rejected Requests</div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3 border-info border-opacity-50">
      <div class="qc-icon bg-info bg-opacity-10 border border-info border-opacity-25 text-info mb-0" style="width:50px;height:50px;font-size:1.5rem;">
        <i class="bi bi-cash-stack"></i>
      </div>
      <div>
        <div class="fs-4 fw-bold text-white">₹<?= number_format($sumApproved, 2) ?></div>
        <div class="text-muted small">Revenue Unlocked</div>
      </div>
    </div>
  </div>
</div>

<!-- Filter Bar & Search -->
<div class="qc-card p-3 mb-4">
  <form method="get" class="row g-3 align-items-center">
    <!-- Status Tabs -->
    <div class="col-md-6">
      <div class="btn-group btn-group-sm" role="group">
        <a href="?status=pending<?= $search ? '&q=' . urlencode($search) : '' ?>" class="btn <?= $statusFilter === 'pending' ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary' ?>">
          Pending (<?= $countPending ?>)
        </a>
        <a href="?status=approved<?= $search ? '&q=' . urlencode($search) : '' ?>" class="btn <?= $statusFilter === 'approved' ? 'btn-success fw-bold' : 'btn-outline-secondary' ?>">
          Approved (<?= $countApproved ?>)
        </a>
        <a href="?status=rejected<?= $search ? '&q=' . urlencode($search) : '' ?>" class="btn <?= $statusFilter === 'rejected' ? 'btn-danger fw-bold' : 'btn-outline-secondary' ?>">
          Rejected (<?= $countRejected ?>)
        </a>
        <a href="?status=all<?= $search ? '&q=' . urlencode($search) : '' ?>" class="btn <?= $statusFilter === 'all' ? 'btn-secondary active' : 'btn-outline-secondary' ?>">
          All Records
        </a>
      </div>
    </div>

    <!-- Search Input -->
    <div class="col-md-6">
      <div class="input-group input-group-sm">
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
        <input type="text" name="q" class="form-control" placeholder="Search student name, email, UTR, or item..." value="<?= e($search) ?>">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Search</button>
        <?php if ($search !== ''): ?>
          <a href="?status=<?= e($statusFilter) ?>" class="btn btn-outline-secondary"><i class="bi bi-x"></i></a>
        <?php endif; ?>
      </div>
    </div>
  </form>
</div>

<!-- Payment Requests Table -->
<div class="qc-card p-0 overflow-hidden shadow-sm">
  <div class="table-responsive">
    <table class="qc-table mb-0">
      <thead>
        <tr>
          <th>ID / Date</th>
          <th>Student Information</th>
          <th>Item Purchased</th>
          <th>Amount (₹)</th>
          <th>Payment Details &amp; UTR</th>
          <th class="text-center">Status</th>
          <th class="text-end">Verification Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($requests)): ?>
          <tr>
            <td colspan="7" class="text-center py-5 text-muted">
              <i class="bi bi-inbox fs-1 d-block mb-2 text-muted opacity-50"></i>
              No payment requests found matching the current filter.
            </td>
          </tr>
        <?php endif; ?>

        <?php foreach ($requests as $r): 
          $isPending = ($r['status'] === 'pending');
          $isApproved = ($r['status'] === 'approved');
          $isRejected = ($r['status'] === 'rejected');

          // Icon based on item_type
          $typeIcon = 'bi-box';
          $typeBadgeClass = 'bg-secondary';
          if ($r['item_type'] === 'coins') {
              $typeIcon = 'bi-coin';
              $typeBadgeClass = 'bg-warning text-dark';
          } elseif ($r['item_type'] === 'ai_subscription') {
              $typeIcon = 'bi-infinity';
              $typeBadgeClass = 'bg-info text-dark';
          } elseif ($r['item_type'] === 'avatar') {
              $typeIcon = 'bi-person-circle';
              $typeBadgeClass = 'bg-primary text-white';
          } elseif ($r['item_type'] === 'frame') {
              $typeIcon = 'bi-star-half';
              $typeBadgeClass = 'bg-danger text-white';
          } elseif ($r['item_type'] === 'badge') {
              $typeIcon = 'bi-award-fill';
              $typeBadgeClass = 'bg-success text-white';
          }
        ?>
          <tr>
            <!-- ID & Date -->
            <td>
              <div class="fw-bold text-white">#<?= (int)$r['id'] ?></div>
              <small class="text-muted"><?= e(nice_date($r['created_at'])) ?></small>
            </td>

            <!-- Student -->
            <td>
              <div class="d-flex align-items-center gap-2">
                <img src="<?= e(avatar_url($r['student_avatar'], $r['student_name'])) ?>" class="rounded-circle" width="34" height="34" alt="">
                <div>
                  <div class="fw-bold text-white"><?= e($r['student_name']) ?></div>
                  <small class="text-muted d-block" style="font-size:0.75rem;"><?= e($r['student_email']) ?></small>
                  <?php if (!empty($r['department_name'])): ?>
                    <span class="badge bg-surface-2 text-muted border px-1.5 py-0" style="font-size:0.68rem;"><?= e($r['department_name']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </td>

            <!-- Item -->
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="badge <?= $typeBadgeClass ?> px-2 py-1 rounded-pill small">
                  <i class="bi <?= $typeIcon ?> me-1"></i><?= ucfirst(str_replace('_', ' ', $r['item_type'])) ?>
                </span>
              </div>
              <div class="fw-bold text-white mt-1"><?= e($r['item_title']) ?></div>
            </td>

            <!-- Amount -->
            <td>
              <span class="fs-5 fw-bold text-warning">₹<?= number_format((float)$r['amount'], 2) ?></span>
            </td>

            <!-- Payment Details & UTR -->
            <td>
              <div class="d-flex flex-column gap-1">
                <div>
                  <span class="badge bg-surface-2 border text-muted px-2 py-0.5"><?= e($r['payment_method']) ?></span>
                </div>
                <div class="font-monospace small text-amber fw-bold">
                  UTR: <?= e($r['transaction_ref']) ?>
                </div>
                <?php if (!empty($r['receipt_image'])): ?>
                  <a href="<?= e(base_url($r['receipt_image'])) ?>" target="_blank" class="small text-info text-decoration-none">
                    <i class="bi bi-paperclip me-1"></i> View Receipt Proof
                  </a>
                <?php endif; ?>
              </div>
            </td>

            <!-- Status -->
            <td class="text-center">
              <?php if ($isPending): ?>
                <span class="badge bg-warning text-dark px-2.5 py-1.5 rounded-pill shadow-sm">
                  <i class="bi bi-hourglass-split me-1"></i> Pending Verification
                </span>
              <?php elseif ($isApproved): ?>
                <span class="badge bg-success text-white px-2.5 py-1.5 rounded-pill shadow-sm">
                  <i class="bi bi-check2-circle me-1"></i> Approved
                </span>
                <?php if (!empty($r['reviewer_name'])): ?>
                  <small class="text-muted d-block mt-1" style="font-size:0.7rem;">by <?= e($r['reviewer_name']) ?></small>
                <?php endif; ?>
              <?php else: ?>
                <span class="badge bg-danger text-white px-2.5 py-1.5 rounded-pill shadow-sm">
                  <i class="bi bi-x-circle me-1"></i> Declined
                </span>
                <?php if (!empty($r['admin_notes'])): ?>
                  <small class="text-danger d-block mt-1" style="font-size:0.7rem; max-width:140px;" title="<?= e($r['admin_notes']) ?>"><?= e(mb_strimwidth((string)$r['admin_notes'], 0, 30, '...')) ?></small>
                <?php endif; ?>
              <?php endif; ?>
            </td>

            <!-- Actions -->
            <td class="text-end">
              <?php if ($isPending): ?>
                <div class="d-flex justify-content-end gap-2">
                  <!-- Approve Trigger Button (Modal Popup) -->
                  <button type="button" class="btn btn-success btn-sm px-3 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#approveModal<?= (int)$r['id'] ?>">
                    <i class="bi bi-check-lg me-1"></i> Approve &amp; Credit
                  </button>

                  <!-- Reject Button (Modal Trigger) -->
                  <button type="button" class="btn btn-outline-danger btn-sm px-2.5 shadow-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?= (int)$r['id'] ?>" title="Reject Payment">
                    <i class="bi bi-x-lg"></i>
                  </button>
                </div>

                <!-- Approval Modal Popup -->
                <div class="modal fade" id="approveModal<?= (int)$r['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content qc-modal text-start shadow-lg">
                      <div class="modal-header border-secondary border-opacity-25">
                        <h5 class="modal-title fw-bold text-success d-flex align-items-center gap-2">
                          <i class="bi bi-check-circle-fill"></i> Approve Payment #<?= (int)$r['id'] ?>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                      </div>
                      <form method="post">
                        <div class="modal-body">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="approve_payment">
                          <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">

                          <p class="text-muted small mb-3">
                            Confirm verification for this payment. Upon approval, the requested coins or cosmetics will be immediately unlocked and credited to the student's account.
                          </p>

                          <div class="p-3 rounded-3 mb-3 border border-secondary border-opacity-25" style="background: var(--qc-surface-2);">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
                              <span class="text-muted small">Student:</span>
                              <span class="fw-bold text-white"><?= e($r['student_name']) ?> <small class="text-muted d-block text-end" style="font-size:0.75rem;"><?= e($r['student_email']) ?></small></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
                              <span class="text-muted small">Item / Package:</span>
                              <span class="fw-bold text-warning d-flex align-items-center gap-1">
                                <i class="bi <?= $typeIcon ?>"></i> <?= e($r['item_title']) ?>
                              </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
                              <span class="text-muted small">Amount to Credit:</span>
                              <span class="fs-5 fw-bold text-success">₹<?= number_format((float)$r['amount'], 2) ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                              <span class="text-muted small">Transaction Ref / UTR:</span>
                              <code class="text-amber fw-bold"><?= e($r['transaction_ref']) ?></code>
                            </div>
                          </div>

                          <div class="mb-3">
                            <label class="form-label fw-bold small">Admin Verification Note / Remarks</label>
                            <input type="text" name="admin_notes" class="form-control form-control-sm" placeholder="e.g. Verified in UPI / Bank records" value="Payment verified &amp; approved">
                            <div class="form-text small">This message will be attached to the student's transaction log.</div>
                          </div>
                        </div>
                        <div class="modal-footer border-secondary border-opacity-25">
                          <button type="button" class="btn qc-btn-ghost btn-sm" data-bs-dismiss="modal">Cancel</button>
                          <button type="submit" class="btn btn-success btn-sm px-4 fw-bold shadow-sm">
                            <i class="bi bi-check2-circle me-1"></i> Confirm &amp; Credit Coins Now
                          </button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>

                <!-- Rejection Modal -->
                <div class="modal fade" id="rejectModal<?= (int)$r['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content qc-modal text-start">
                      <div class="modal-header border-secondary border-opacity-25">
                        <h5 class="modal-title fw-bold text-danger"><i class="bi bi-x-circle me-1"></i> Reject Payment #<?= (int)$r['id'] ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                      </div>
                      <form method="post">
                        <div class="modal-body">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="reject_payment">
                          <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">

                          <p class="text-muted small mb-3">
                            You are about to decline the payment of <strong>₹<?= number_format((float)$r['amount'], 2) ?></strong> submitted by <strong><?= e($r['student_name']) ?></strong> for <em><?= e($r['item_title']) ?></em>.
                          </p>

                          <div class="mb-3">
                            <label class="form-label fw-bold">Reason for Rejection <span class="text-danger">*</span></label>
                            <textarea name="rejection_reason" rows="3" class="form-control" required placeholder="e.g. Transaction ID / UTR not found in bank statement, incorrect amount sent, or expired QR code..."></textarea>
                            <div class="form-text small">This message will be sent in a direct notification to the student.</div>
                          </div>
                        </div>
                        <div class="modal-footer border-secondary border-opacity-25">
                          <button type="button" class="btn qc-btn-ghost btn-sm" data-bs-dismiss="modal">Cancel</button>
                          <button type="submit" class="btn btn-danger btn-sm px-3 fw-bold">Confirm Rejection</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>

              <?php else: ?>
                <span class="text-muted small">
                  <?= $isApproved ? 'Verified & Unlocked' : 'Declined' ?>
                </span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (!empty($justApproved)): ?>
<!-- Admin Approved Confirmation Modal Popup -->
<div class="modal fade" id="adminApprovedSuccessModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content qc-modal text-center p-4 border-success border-opacity-50 shadow-lg">
      <div class="mb-3">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success bg-opacity-10 border border-success border-opacity-25 text-success" style="width:75px;height:75px;font-size:2.5rem;">
          <i class="bi bi-check2-circle"></i>
        </div>
      </div>
      <h4 class="fw-bold text-white mb-2">Payment Approved &amp; Credited! 🎉</h4>
      <p class="text-muted small mb-4" style="line-height:1.6;">
        <?= e($justApproved['message']) ?><br>
        <span class="text-light">The student's wallet has been updated and a popup confirmation notification has been dispatched to their dashboard.</span>
      </p>
      <div class="d-flex justify-content-center">
        <button type="button" class="btn btn-success px-4 py-2 fw-semibold shadow-sm" data-bs-dismiss="modal">
          <i class="bi bi-check-lg me-1"></i> Great, Done
        </button>
      </div>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var successModalEl = document.getElementById('adminApprovedSuccessModal');
  if (successModalEl && typeof bootstrap !== 'undefined') {
    new bootstrap.Modal(successModalEl).show();
  }
});
</script>
<?php endif; ?>

<?php portal_footer(); ?>
