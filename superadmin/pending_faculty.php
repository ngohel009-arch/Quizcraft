<?php
/**
 * QuizCraft - Admin: Pending Faculty Registrations
 * Allows admins to approve or reject new faculty sign-ups.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_admin();
require_permission('approve_users');

$currentUser = current_user();
$adminId = (int)$currentUser['id'];

$colleges = db_all($conn, 'SELECT id, name FROM colleges ORDER BY name');
$departments = db_all($conn, 'SELECT id, name, college_id FROM departments ORDER BY name');
$semesterOptions = class_list();

// Handle POST actions (Approve/Reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $pendingId = (int)($_POST['pending_id'] ?? 0);

    $conn->begin_transaction();
    $pendingUser = db_one($conn,
        'SELECT * FROM pending_registrations WHERE id = ? AND role_id = 2 AND status = "pending" FOR UPDATE',
        'i', [$pendingId]
    );

    if (!$pendingUser) {
        $conn->rollback();
        set_flash('danger', 'Registration not found or already processed.');
        redirect(base_url('superadmin/pending_faculty.php'));
    }

    if ($action === 'approve') {
        $college_id = (int)($_POST['college_id'] ?? 0);
        $department_id = (int)($_POST['department_id'] ?? 0);
        $semester = clean_input($_POST['semester'] ?? '');

        if ($college_id <= 0) {
            $conn->rollback();
            set_flash('danger', 'A college must be assigned for approval.');
        } elseif ($semester === '' || !in_array($semester, $semesterOptions, true)) {
            $conn->rollback();
            set_flash('danger', 'A valid semester must be assigned for approval.');
        } elseif (db_one($conn, 'SELECT id FROM users WHERE email = ?', 's', [$pendingUser['email']])) {
            $conn->rollback();
            set_flash('danger', 'An account with this email address already exists.');
        } else {
            // All good, create the user
            $userId = db_exec($conn,
                'INSERT INTO users (name, email, password, role, role_id, college_id, department_id, class, account_status, created_at)
                 VALUES (?, ?, ?, "teacher", 2, ?, ?, ?, "approved", NOW())', 'sssiis',
                [
                    $pendingUser['name'],
                    $pendingUser['email'],
                    $pendingUser['password'],
                    $college_id,
                    ($department_id > 0 ? $department_id : null),
                    $semester
                ]
            );

            if ($userId) {
                db_exec($conn,
                    'INSERT INTO user_profiles (user_id, mobile_number, dob, bio, avatar, address)
                     VALUES (?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE mobile_number = VALUES(mobile_number), dob = VALUES(dob), bio = VALUES(bio), avatar = VALUES(avatar), address = VALUES(address)',
                    'isssss',
                    [
                        $userId,
                        $pendingUser['mobile_number'] ?? null,
                        $pendingUser['dob'] ?? null,
                        $pendingUser['bio'] ?? null,
                        $pendingUser['profile_photo'] ?: 'default.png',
                        $pendingUser['address'] ?? null
                    ]
                );
                db_exec($conn, 'UPDATE pending_registrations SET status = "approved", allocated_class = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?', 'sii', [$semester, $adminId, $pendingId]);
                audit_log($conn, 'FACULTY_APPROVED', $adminId, 'user', $userId, 'Approved pending faculty registration for ' . $pendingUser['email'] . ' (Semester: ' . $semester . ')');

                $conn->commit();
                // Send approval email to the new faculty member
                send_mail(
                    $pendingUser['email'],
                    'Welcome to QuizCraft - Your Faculty Account is Approved!',
                    faculty_approved_email_template($pendingUser['name'], base_url('login.php'), $semester)
                );

                set_flash('success', 'Faculty account for ' . e($pendingUser['name']) . ' (' . e($semester) . ') has been approved and created.');
            } else {
                $conn->rollback();
                set_flash('danger', 'Failed to create the user account.');
            }
        }
    } elseif ($action === 'reject') {
        $reason = trim($_POST['rejection_reason'] ?? 'Details were incorrect or incomplete.');
        db_exec($conn, 'UPDATE pending_registrations SET status = "rejected", reviewed_by = ?, reviewed_at = NOW(), rejection_reason = ? WHERE id = ?', 'isi', [$adminId, $reason, $pendingId]);
        audit_log($conn, 'FACULTY_REJECTED', $adminId, 'pending_registration', $pendingId, 'Rejected pending faculty registration for ' . $pendingUser['email']);
        $conn->commit();
        set_flash('info', 'Registration for ' . e($pendingUser['name']) . ' has been rejected.');
    } else {
        $conn->rollback();
    }

    redirect(base_url('superadmin/pending_faculty.php'));
}

// Fetch pending faculty registrations
$pending = db_all($conn,
    'SELECT * FROM pending_registrations WHERE role_id = 2 AND status = "pending" ORDER BY created_at ASC'
);

$page_title = 'Pending Faculty';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div>
                    <h3 class="mb-0">Pending Faculty</h3>
                    <p class="text-muted mb-0 small">Review and approve new faculty accounts.</p>
                </div>
            </div>

            <?php if (empty($pending)): ?>
                <div class="qc-card text-center py-5"><div class="qc-icon mx-auto"><i class="bi bi-person-check"></i></div><h5>No pending faculty registrations</h5></div>
            <?php else: ?>
                <?php foreach ($pending as $p): ?>
                <div class="qc-card mb-3">
                    <div class="row g-3">
                        <div class="col-md-2 text-center"><img src="<?= e(base_url($p['profile_photo'] ?: 'assets/img/default-avatar.png')) ?>" class="rounded-circle" width="80" height="80" alt="Avatar"></div>
                        <div class="col-md-5"><h5 class="mb-1"><?= e($p['name']) ?></h5><p class="mb-1"><i class="bi bi-envelope me-2"></i><?= e($p['email']) ?></p><p class="mb-0"><i class="bi bi-phone me-2"></i><?= e($p['mobile_number']) ?></p></div>
                        <div class="col-md-5"><p class="mb-1"><i class="bi bi-calendar-event me-2"></i><strong>DOB:</strong> <?= e(date('d M Y', strtotime($p['dob']))) ?></p><p class="mb-1"><i class="bi bi-geo-alt me-2"></i><strong>Address:</strong> <?= e($p['address']) ?></p></div>
                        <div class="col-12"><hr class="my-2"><div class="d-flex flex-wrap gap-2 justify-content-end"><button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?= (int)$p['id'] ?>"><i class="bi bi-x-circle me-1"></i> Reject</button><button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#approveModal<?= (int)$p['id'] ?>"><i class="bi bi-check-circle me-1"></i> Approve</button></div></div>
                    </div>
                </div>

                <!-- Approve Modal -->
                <div class="modal fade" id="approveModal<?= (int)$p['id'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form method="post" class="modal-content">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="pending_id" value="<?= (int)$p['id'] ?>">
                            <div class="modal-header"><h5 class="modal-title">Approve: <?= e($p['name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <p>To approve this faculty member, please assign them to a college, an optional department, and their semester.</p>
                                <div class="mb-3">
                                    <label class="form-label">College *</label>
                                    <select name="college_id" class="form-select college-select-filter" required>
                                        <option value="">-- Select College --</option>
                                        <?php foreach ($colleges as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($p['college_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3"><label class="form-label">Department (Optional)</label><select name="department_id" class="form-select department-select-filter" data-selected-id="<?= (int)($p['department_id'] ?? 0) ?>"><option value="0">-- Unassigned --</option></select></div>
                                <div class="mb-3">
                                    <label class="form-label">Semester *</label>
                                    <select name="semester" class="form-select" required>
                                        <option value="">-- Select Semester --</option>
                                        <?php foreach ($semesterOptions as $semOpt): ?>
                                            <option value="<?= e($semOpt) ?>" <?= ($p['requested_class'] ?? '') === $semOpt ? 'selected' : '' ?>><?= e($semOpt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Approve and Create Account</button></div>
                        </form>
                    </div>
                </div>

                <!-- Reject Modal -->
                <div class="modal fade" id="rejectModal<?= (int)$p['id'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form method="post" class="modal-content">
                            <?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="pending_id" value="<?= (int)$p['id'] ?>">
                            <div class="modal-header"><h5 class="modal-title">Reject: <?= e($p['name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body"><p>You can provide an optional reason for rejection.</p><div class="mb-3"><label class="form-label">Reason for Rejection (Optional)</label><textarea name="rejection_reason" class="form-control" rows="3" placeholder="e.g., Incomplete profile."></textarea></div></div>
                            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger">Confirm Rejection</button></div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
</div>
<script>
const qcDepartments = <?= json_encode($departments ?: [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
function populateDepartmentSelect(modal, collegeId) {
  const deptSelect = modal.querySelector('.department-select-filter');
  if (!deptSelect) return;
  const selectedId = deptSelect.dataset.selectedId || '0';
  deptSelect.innerHTML = '';
  const noneOption = document.createElement('option');
  noneOption.value = '0';
  noneOption.textContent = '-- Unassigned --';
  deptSelect.appendChild(noneOption);

  (qcDepartments || []).forEach(function (d) {
    if (String(d.college_id) === String(collegeId)) {
      const opt = document.createElement('option');
      opt.value = String(d.id);
      opt.textContent = d.name;
      if (String(d.id) === selectedId) {
        opt.selected = true;
      }
      deptSelect.appendChild(opt);
    }
  });
}

document.addEventListener('show.bs.modal', function(event) {
    const collegeSelect = event.target.querySelector('.college-select-filter');
    if (collegeSelect) {
        populateDepartmentSelect(event.target, collegeSelect.value);
    }
});

document.addEventListener('change', function (e) {
  if (e.target && e.target.classList.contains('college-select-filter')) {
    populateDepartmentSelect(e.target.closest('.modal'), e.target.value);
  }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>


