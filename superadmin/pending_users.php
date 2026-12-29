<?php
/**
 * admin/pending_users.php
 * Approve / reject student registrations
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/class_assignments.php';
require_permission('view_pending_registrations');

$errors = [];
$success = '';

$action = $_POST['action'] ?? '';
if ($action !== '') {
    csrf_verify();
}

/* Administrators retain oversight; class and department are never guessed. */
if (in_array($action,['approve','reject','route'],true)) {
    try {
        $conn->begin_transaction();
        $pending=db_one($conn,'SELECT * FROM pending_registrations WHERE id=? AND role_id=3 AND status="pending" FOR UPDATE','i',[(int)($_POST['id'] ?? 0)]);
        if (!$pending) throw new InvalidArgumentException('Pending registration not found or already processed.');
        $reviewer=(int)current_user()['id'];
        if ($action === 'route') {
            if (trim((string)$pending['requested_class']) !== '') throw new InvalidArgumentException('This request already has a class.');
            $class=trim($_POST['allocated_class'] ?? '');
            $mapping=qc_class_teacher($conn,(int)$pending['college_id'],(int)$pending['department_id'],$class);
            if (!$mapping) throw new InvalidArgumentException('Choose a class with an assigned teacher in this request’s college and department.');
            db_exec($conn,'UPDATE pending_registrations SET requested_class=? WHERE id=?','si',[$class,(int)$pending['id']]);
            notify_user($conn,(int)$mapping['teacher_id'],'Student registration request',$pending['name'].' has requested enrollment in '.$class,base_url('teacher/pending_users.php'));
            $success='Missing class corrected. The request is now in the assigned class teacher’s queue.';
        } elseif ($action === 'approve') {
            qc_approve_student($conn,$pending,$reviewer,trim($_POST['enrollment_number'] ?? ''));
            $success='Student approved with their requested class and original registration password.';
        } else {
            $reason=trim($_POST['admin_note'] ?? '') ?: 'Rejected by administrator';
            db_exec($conn,'UPDATE pending_registrations SET status="rejected",admin_note=?,rejection_reason=?,reviewed_at=NOW(),reviewed_by=? WHERE id=?','ssii',[$reason,$reason,$reviewer,(int)$pending['id']]);
            audit_log($conn,'USER_REJECTED',$reviewer,'pending_registration',(int)$pending['id'],'Administrator rejected registration');
            $success='Registration rejected.';
        }
        $conn->commit();
        if ($action === 'approve') qc_student_approval_mail($pending);
    } catch (InvalidArgumentException $error) {
        $conn->rollback(); $errors[]=$error->getMessage();
    } catch (Throwable $error) {
        $conn->rollback(); throw $error;
    }
}

/* ---------- DATA ---------- */
$filter = $_GET['status'] ?? 'pending';
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'], true)) {
    $filter = 'pending';
}

if ($filter === 'all') {
  $rows = db_all($conn, 'SELECT * FROM pending_registrations WHERE role_id = 3 ORDER BY created_at DESC');
} else {
    $rows = db_all(
        $conn,
    'SELECT * FROM pending_registrations WHERE role_id = 3 AND status = ? ORDER BY created_at DESC',
        's',
        [$filter]
    );
}

$classes = array_column(
    db_all($conn, 'SELECT label AS name FROM classes WHERE status = "active" ORDER BY sort_order, name'),
    'name'
);
if (empty($classes) && function_exists('class_list')) {
    $classes = class_list();
}

$page_title = 'Pending Registrations';

$allColleges = db_all($conn, 'SELECT id, name FROM colleges ORDER BY name');
$allDepartments = db_all($conn, 'SELECT id, name, college_id FROM departments ORDER BY name');

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <main class="qc-admin-main">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
          <h3 class="mb-0">Student Registrations</h3>
          <small class="text-muted">Review student requests; new requests are routed to the assigned class teacher</small>
        </div>
        <a href="<?= e(base_url('superadmin/index.php')) ?>" class="btn qc-btn-ghost"><i class="bi bi-arrow-left me-1"></i> Dashboard</a>
      </div>

      <?php if ($success): ?>
        <div class="alert alert-success border-0 shadow-sm mb-4">
          <i class="bi bi-check-circle-fill me-2"></i><?= $success ?>
        </div>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div class="alert alert-danger border-0 shadow-sm mb-4">
          <?php foreach ($errors as $err): ?>
            <div><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="qc-card mb-4">
        <div class="d-flex flex-wrap gap-2">
          <?php
          $tabs = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'];
          foreach ($tabs as $key => $label):
              $active = $filter === $key ? 'qc-btn' : 'qc-btn-ghost';
              ?>
            <a href="?status=<?= e($key) ?>" class="btn btn-sm <?= $active ?>"><?= e($label) ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="qc-card p-0" style="overflow:hidden">
        <div class="table-responsive">
          <table class="qc-table">
            <thead>
              <tr>
                <th>Student</th>
                <th>Email</th>
                <th>Requested Class</th>
                <th>Status</th>
                <th>Registered</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($rows)): ?>
                <tr>
                  <td colspan="6" class="text-center py-5 text-muted">
                    <i class="bi bi-inbox display-6 d-block mb-2 opacity-50"></i>
                    No registrations found for this filter.
                    <?php if ($filter === 'pending'): ?>
                      <br><small>New student registrations appear here while awaiting review.</small>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($rows as $row): ?>
                  <tr>
                    <td>
                      <div class="fw-bold"><?= htmlspecialchars($row['name']) ?></div>
                      <?php if (!empty($row['bio'])): ?>
                        <small class="text-muted"><?= htmlspecialchars(mb_strimwidth($row['bio'], 0, 60, '...')) ?></small>
                      <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td>
                      <span class="badge bg-primary-subtle text-primary">
                        <?= htmlspecialchars($row['requested_class'] ?: '-') ?>
                      </span>
                      <?php if (!empty($row['allocated_class']) && $row['allocated_class'] !== $row['requested_class']): ?>
                        <br><small class="text-muted">Allocated: <?= htmlspecialchars($row['allocated_class']) ?></small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php
                      if ($row['status'] === 'approved') {
                          $badge = 'bg-success';
                      } elseif ($row['status'] === 'rejected') {
                          $badge = 'bg-danger';
                      } else {
                          $badge = 'bg-warning text-dark';
                      }
                      ?>
                      <span class="badge <?= $badge ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></span>
                    </td>
                    <td>
                      <small><?= !empty($row['created_at']) ? date('d M Y, h:i A', strtotime($row['created_at'])) : '-' ?></small>
                    </td>
                    <td class="text-end">
                      <?php if ($row['status'] === 'pending'): ?>
                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal"
                          data-bs-target="#approveModal<?= (int) $row['id'] ?>">
                          <i class="bi bi-check-lg"></i> Approve
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                          data-bs-target="#rejectModal<?= (int) $row['id'] ?>">
                          <i class="bi bi-x-lg"></i>
                        </button>

                        <div class="modal fade" id="approveModal<?= (int) $row['id'] ?>" tabindex="-1">
                          <div class="modal-dialog">
                            <div class="modal-content">
                              <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="<?= empty($row['requested_class']) ? 'route' : 'approve' ?>">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <div class="modal-header">
                                  <h5 class="modal-title">Approve <?= htmlspecialchars($row['name']) ?></h5>
                                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body text-start">
                                  <p class="small text-muted mb-3">
                                    Email: <strong><?= htmlspecialchars($row['email']) ?></strong><br>
                                    Requested class: <strong><?= htmlspecialchars($row['requested_class'] ?: '-') ?></strong>
                                  </p>
                                  <?php if (empty($row['requested_class'])): ?>
                                  <div class="alert alert-warning">This older request has no class. Select its correct class to route it to the class teacher before approval.</div>
                                  <label class="form-label">Correct missing class</label>
                                  <select name="allocated_class" class="form-select mb-3" required>
                                    <option value="">Select class</option>
                                    <?php foreach ($classes as $cl): ?><option value="<?= e($cl) ?>"><?= e($cl) ?></option><?php endforeach; ?>
                                  </select>
                                  <?php else: ?>
                                  <p>Approval preserves the requested class, college and department.</p>
                                  <label class="form-label">Enrollment number</label>
                                  <input name="enrollment_number" class="form-control mb-3" required>
                                  <?php endif; ?>
                                  <div class="mb-0">
                                    <label class="form-label">Admin note (optional)</label>
                                    <input type="text" name="admin_note" class="form-control" placeholder="Any note...">
                                  </div>
                                </div>
                                <div class="modal-footer">
                                  <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                  <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-lg me-1"></i> <?= empty($row['requested_class']) ? 'Save class & route request' : 'Approve & create user' ?>
                                  </button>
                                </div>
                              </form>
                            </div>
                          </div>
                        </div>

                        <div class="modal fade" id="rejectModal<?= (int) $row['id'] ?>" tabindex="-1">
                          <div class="modal-dialog">
                            <div class="modal-content">
                              <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <div class="modal-header">
                                  <h5 class="modal-title">Reject <?= htmlspecialchars($row['name']) ?></h5>
                                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body text-start">
                                  <label class="form-label">Reason (optional)</label>
                                  <input type="text" name="admin_note" class="form-control" placeholder="Why rejecting?">
                                </div>
                                <div class="modal-footer">
                                  <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                  <button type="submit" class="btn btn-danger">Reject</button>
                                </div>
                              </form>
                            </div>
                          </div>
                        </div>
                      <?php else: ?>
                        <small class="text-muted">
                          <?= !empty($row['reviewed_at']) ? date('d M Y', strtotime($row['reviewed_at'])) : '-' ?>
                          <?php if (!empty($row['admin_note'])): ?>
                            <br><?= htmlspecialchars($row['admin_note']) ?>
                          <?php endif; ?>
                        </small>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

<script>
const qcDepartments = <?= json_encode($allDepartments ?: [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function populateDepartmentSelect(modal, collegeId) {
  const deptSelect = modal.querySelector('select[name="allocated_department_id"]');
  if (!deptSelect) return;
  deptSelect.innerHTML = '';
  const noneOption = document.createElement('option');
  noneOption.value = '0';
  noneOption.textContent = '-- None --';
  deptSelect.appendChild(noneOption);
  (qcDepartments || []).forEach(function (d) {
    if (String(d.college_id) === String(collegeId)) {
      const opt = document.createElement('option');
      opt.value = String(d.id);
      opt.textContent = d.name;
      deptSelect.appendChild(opt);
    }
  });
}

document.addEventListener('change', function (e) {
  const target = e.target;
  if (target && target.name === 'allocated_college_id') {
    const modal = target.closest('.modal') || target.closest('form') || document;
    populateDepartmentSelect(modal, target.value);
  }
});

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.qc-table .modal').forEach(function(modal){ document.body.appendChild(modal); });
  document.querySelectorAll('select[name="allocated_college_id"]').forEach(function (sel) {
    const modal = sel.closest('.modal') || sel.closest('form') || document;
    populateDepartmentSelect(modal, sel.value);
  });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>

