<?php
/**
 * QuizCraft - Admin: User Management
 * This file provides an interface for administrators to view, manage, edit,
 * and reset passwords or device locks for user accounts.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_admin(); // Only admins can access this page

// 'manage_users' permission is required for all actions on this page.
require_permission('manage_users');

$errors = [];
$success = '';

// Handle POST requests for actions like password reset
if (isset($_POST['action'])) {
    csrf_verify();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'reset_password') {
        $userIdToReset = (int)($_POST['user_id'] ?? 0);
        if ($userIdToReset > 0) {
            $userToReset = db_one($conn, 'SELECT id, name, email, role FROM users WHERE id = ?', 'i', [$userIdToReset]);
            if ($userToReset && in_array($userToReset['role'], ['user', 'teacher'])) {
                // Call the new function to generate and email the temporary password
                $mailError = '';
                $mailSent  = generate_and_email_temp_password(
                    $conn,
                    (int) $userToReset['id'],
                    $userToReset['email'],
                    $userToReset['name'],
                    $mailError
                );

                if ($mailSent) {
                    set_flash('success', 'A new temporary password has been sent to ' . htmlspecialchars($userToReset['email']) . '.');
                } else {
                    set_flash('danger', 'Temporary password was not sent: ' . e($mailError ?: 'Unknown mail error.'));
                }
            } else {
                set_flash('danger', 'Only student and teacher accounts can be reset from this page.');
            }
        } else {
            set_flash('danger', 'Invalid user ID for password reset.');
        }
        redirect(base_url('superadmin/users.php'));
    }

    if ($action === 'reset_device') {
        $userIdToReset = (int)($_POST['user_id'] ?? 0);
        if ($userIdToReset > 0) {
            $userToReset = db_one($conn, 'SELECT id, name, email, role FROM users WHERE id = ?', 'i', [$userIdToReset]);
            if ($userToReset && in_array($userToReset['role'], ['user', 'teacher'])) {
                if (reset_user_device($conn, $userIdToReset)) {
                    audit_log($conn, 'DEVICE_RESET_ADMIN', current_user()['id'] ?? null, 'user', $userIdToReset, 'Admin reset device lock for ' . $userToReset['email']);
                    set_flash('success', 'Device lock has been reset for ' . e($userToReset['name']) . '. They can now log in on a new device.');
                } else {
                    set_flash('danger', 'Failed to reset device lock.');
                }
            } else {
                set_flash('danger', 'Device lock can only be reset for student and teacher accounts.');
            }
        } else {
            set_flash('danger', 'Invalid user ID for device reset.');
        }
        redirect(base_url('superadmin/users.php'));
    }

    if ($action === 'update_user') {
        $userIdToUpdate = (int)($_POST['user_id'] ?? 0);
        $name = clean_input($_POST['name'] ?? '');
        $email = clean_input($_POST['email'] ?? '');
        $class = clean_input($_POST['class'] ?? '');
        $college_id = (int)($_POST['college_id'] ?? 0);
        $department_id = (int)($_POST['department_id'] ?? 0);

        if ($userIdToUpdate > 0 && !empty($name) && filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($class) <= 60) {
            // Check if email is already in use by another user
            $existing = db_one($conn, 'SELECT id FROM users WHERE email = ? AND id != ?', 'si', [$email, $userIdToUpdate]);
            if ($existing) {
                set_flash('danger', 'Email address is already in use by another account.');
            } else {
                $classVal = $class !== '' ? $class : null;
                db_exec(
                    $conn,
                    'UPDATE users SET name = ?, email = ?, class = ?, college_id = ?, department_id = ? WHERE id = ?',
                    'sssiii',
                    [$name, $email, $classVal, ($college_id > 0 ? $college_id : null), ($department_id > 0 ? $department_id : null), $userIdToUpdate]
                );
                audit_log($conn, 'USER_UPDATED_ADMIN', current_user()['id'] ?? null, 'user', $userIdToUpdate, 'Admin updated details for user (Semester/Class: ' . ($classVal ?? 'Unassigned') . ').');
                set_flash('success', 'User details updated successfully.');
            }
        } else {
            set_flash('danger', 'Invalid data provided. Please check the name, email address, and semester.');
        }
        redirect(base_url('superadmin/users.php'));
    }

    if ($action === 'toggle_quiz_block') {
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $blockVal = (int)($_POST['quiz_blocked'] ?? 0) === 1 ? 1 : 0;
        $reason = (string)($_POST['block_reason'] ?? '');
        $res = qc_toggle_student_quiz_block($conn, $targetUserId, (int)(current_user()['id'] ?? 0), 'Admin', $blockVal, $reason);
        if (!empty($res['ok'])) {
            set_flash('success', e($res['message']));
        } else {
            set_flash('danger', e($res['error'] ?? 'Could not update quiz block status.'));
        }
        redirect(base_url('superadmin/users.php'));
    }

    if ($action === 'delete_user') {
        $userIdToDelete = (int)($_POST['user_id'] ?? 0);
        $currentUser = current_user();

        if ($userIdToDelete > 0 && $userIdToDelete !== (int) $currentUser['id']) {
            $userToDelete = db_one($conn, 'SELECT id, name, role FROM users WHERE id = ?', 'i', [$userIdToDelete]);

            if ($userToDelete && in_array($userToDelete['role'], ['user', 'teacher'])) {
                // Safety check: prevent deleting users with quiz results to avoid orphaned data
                // Cascade delete: remove all associated data before deleting the user.
                $resultIds = array_column(db_all($conn, 'SELECT id FROM results WHERE user_id = ?', 'i', [$userIdToDelete]), 'id');
                if (!empty($resultIds)) {
                    $placeholders = implode(',', array_fill(0, count($resultIds), '?'));
                    $types = str_repeat('i', count($resultIds));
                    db_exec($conn, "DELETE FROM answers WHERE result_id IN ($placeholders)", $types, $resultIds);
                    db_exec($conn, 'DELETE FROM results WHERE user_id = ?', 'i', [$userIdToDelete]);
                }
                db_exec($conn, 'DELETE FROM users WHERE id = ?', 'i', [$userIdToDelete]);
                audit_log($conn, 'USER_DELETED', $currentUser['id'], 'user', $userIdToDelete, 'Admin deleted user ' . $userToDelete['name'] . ' and all their data.');
                set_flash('success', 'User ' . e($userToDelete['name']) . ' and all their associated data have been permanently deleted.');
            } else {
                set_flash('danger', 'You can only delete student or teacher accounts.');
            }
        } else {
            set_flash('danger', 'Invalid request. You cannot delete your own account.');
        }
        redirect(base_url('superadmin/users.php'));
    }
}

// --- Data Fetching ---
$filter_role = (int)($_GET['role'] ?? 0);
$search = trim($_GET['q'] ?? '');

$where = ['u.role_id IN (1, 2, 3)']; // Show Admins, Teachers, and Students
$params = [];
$types = '';

if ($filter_role > 0) {
    $where[] = 'u.role_id = ?';
    $params[] = $filter_role;
    $types .= 'i';
}
if ($search !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR p.enrollment_number LIKE ? OR u.class LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ssss';
}

$whereSql = implode(' AND ', $where);

// Fetch all users for display, with department name
$users = db_all($conn, "
    SELECT u.id, u.name, u.email, u.role, u.role_id, u.account_status, u.progression_status, u.class, u.created_at, u.device_info,
           u.quiz_blocked, u.quiz_block_reason,
           u.college_id, c.name AS college_name, u.department_id, d.name AS department_name
    FROM users u
    LEFT JOIN user_profiles p ON p.user_id=u.id
    LEFT JOIN departments d ON u.department_id = d.id
    LEFT JOIN colleges c ON u.college_id = c.id
    WHERE $whereSql ORDER BY u.created_at DESC", $types, $params);
$roles = db_all($conn, 'SELECT id, name FROM roles ORDER BY name');
$colleges = db_all($conn, 'SELECT id, name FROM colleges ORDER BY name');
$departments = db_all($conn, 'SELECT id, name, college_id FROM departments ORDER BY name');
$semesterOptions = class_list();

$page_title = 'Manage Users';
include __DIR__ . '/../includes/header.php'; // Adjust path as necessary for admin folder
?>

<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div>
                    <h3 class="mb-0">Manage Users</h3>
                    <p class="text-muted mb-0 small">View and manage all user accounts.</p>
                </div>
                <div class="d-flex gap-2">
                    <form method="get" class="d-flex gap-2">
                        <input type="text" name="q" class="form-control" placeholder="Search..." value="<?= e($search) ?>">
                        <select name="role" class="form-select" onchange="this.form.submit()">
                            <option value="0">All Roles</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= (int)$role['id'] ?>" <?= $filter_role === (int)$role['id'] ? 'selected' : '' ?>><?= e($role['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn qc-btn"><i class="bi bi-funnel"></i></button>
                    </form>

                    <a href="<?= e(base_url('superadmin/graduated_students.php')) ?>" class="btn qc-btn-ghost text-nowrap">
                        <i class="bi bi-mortarboard-fill text-amber me-1"></i> Alumni
                    </a>

                    <?php if (defined('SMTP_CONFIGURED') && !SMTP_CONFIGURED): ?>
                        <a href="<?= e(base_url('superadmin/mail_settings.php')) ?>" class="btn btn-outline-warning">
                            <i class="bi bi-envelope-gear me-1"></i> Configure Email
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($flash = get_flash()): ?>
                <div class="alert alert-<?= $flash['type'] ?> border-0 shadow-sm mb-4">
                    <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i><?= $flash['message'] ?>
                </div>
            <?php endif; ?>

            <div class="qc-card p-0" style="overflow:hidden">
                <div class="table-responsive">
                    <table class="qc-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>College / Department</th>
                                <th>Semester / Class</th>
                                <th>Device Info</th>
                                <th>Registered</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr><td colspan="7" class="text-center py-4 text-muted">No users found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold d-flex align-items-center gap-2">
                                                <span><?= e($user['name']) ?></span>
                                                <?php 
                                                    $st = strtolower($user['account_status'] ?? 'approved');
                                                    if ($st === 'inactive'): ?>
                                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" style="font-size:0.65rem">Inactive</span>
                                                <?php elseif ($st === 'suspended'): ?>
                                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25" style="font-size:0.65rem">Suspended</span>
                                                <?php elseif ($st === 'pending'): ?>
                                                        <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25" style="font-size:0.65rem">Pending</span>
                                                <?php endif; ?>
                                                <?php if (($user['progression_status'] ?? '') === 'graduation_completed'): ?>
                                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size:0.65rem"><i class="bi bi-mortarboard-fill me-1"></i>Graduated</span>
                                                <?php endif; ?>
                                                <?php if ((int)($user['quiz_blocked'] ?? 0) === 1): ?>
                                                        <span class="badge bg-danger text-white" style="font-size:0.65rem" title="<?= e($user['quiz_block_reason'] ?? '') ?>"><i class="bi bi-slash-circle me-1"></i>Quiz Blocked</span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted"><?= e($user['email']) ?></small>
                                        </td>
                                        <td><?= e(ucfirst($user['role'])) ?></td>
                                        <td>
                                            <?php if ($user['college_name']): ?>
                                                <div class="fw-bold"><?= e($user['college_name']) ?></div>
                                            <?php endif; ?>
                                            <?php if ($user['department_name']): ?>
                                                <span class="badge bg-primary-subtle text-primary"><?= e($user['department_name'] ?? 'N/A') ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($user['class'])): ?>
                                                <span class="badge bg-info-subtle text-info border border-info border-opacity-25">
                                                    <i class="bi bi-mortarboard me-1"></i><?= e($user['class'] === 'All' ? 'All Semesters' : $user['class']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted small">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted"><?= e($user['device_info'] ?? '-') ?></td>
                                        <td class="small text-muted"><?= e(nice_date($user['created_at'])) ?></td>
                                        <td class="text-end">
                                            <div class="d-flex justify-content-end gap-1">
                                                <?php if (($user['role'] === 'teacher' || (int)$user['role_id'] === 2) && ($user['account_status'] ?? '') === 'inactive'): ?>
                                                    <a href="<?= e(base_url('superadmin/teacher_rollback.php')) ?>" class="btn btn-sm btn-warning text-dark fw-bold" title="Rollback Rights / Reactivate Teacher">
                                                        <i class="bi bi-arrow-counterclockwise me-1"></i> Rollback
                                                    </a>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal<?= (int) $user['id'] ?>" title="Edit User">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <?php if ((int)($user['role_id'] ?? 0) === 3 || ($user['role'] ?? '') === 'user'): ?>
                                                    <?php $isQBlocked = (int)($user['quiz_blocked'] ?? 0) === 1; ?>
                                                    <button type="button" class="btn btn-sm <?= $isQBlocked ? 'btn-success' : 'btn-outline-secondary' ?>" data-bs-toggle="modal" data-bs-target="#quizBlockModal<?= (int) $user['id'] ?>" title="<?= $isQBlocked ? 'Unblock Student Quiz Access' : 'Block Student From Quizzes' ?>">
                                                        <i class="bi bi-<?= $isQBlocked ? 'unlock' : 'slash-circle' ?>"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (in_array($user['role'], ['user', 'teacher'])): ?>
                                                    <form method="post" class="d-inline" onsubmit="return confirm('Reset the password for <?= e($user['name']) ?>? A temporary password will be sent to their email address.')">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="reset_password">
                                                        <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Reset Password"><i class="bi bi-key"></i></button>
                                                    </form>
                                                    <form method="post" class="d-inline" onsubmit="return confirm('Reset device lock for <?= e($user['name']) ?>? This will allow them to log in on a new device.')">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="reset_device">
                                                        <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Reset Device Lock"><i class="bi bi-phone"></i></button>
                                                    </form>
                                                    <?php if ((int) $user['id'] !== (int) current_user()['id']): ?>
                                                        <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to permanently delete <?= e($user['name']) ?>? This action cannot be undone.')">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="delete_user">
                                                            <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger" title="Delete User"><i class="bi bi-trash"></i></button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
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

<!-- Edit User Modals -->
<?php foreach ($users as $user): ?>
<div class="modal fade" id="editUserModal<?= (int) $user['id'] ?>" tabindex="-1" aria-labelledby="editUserModalLabel<?= (int) $user['id'] ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel<?= (int) $user['id'] ?>">Edit User: <?= e($user['name']) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name<?= (int) $user['id'] ?>" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="name<?= (int) $user['id'] ?>" name="name" value="<?= e($user['name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="email<?= (int) $user['id'] ?>" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email<?= (int) $user['id'] ?>" name="email" value="<?= e($user['email']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="college<?= (int) $user['id'] ?>" class="form-label">College</label>
                        <select name="college_id" id="college<?= (int) $user['id'] ?>" class="form-select college-select-filter">
                            <option value="0">-- Unassigned --</option>
                            <?php foreach ($colleges as $coll): ?>
                                <option value="<?= (int)$coll['id'] ?>" <?= (int)$user['college_id'] === (int)$coll['id'] ? 'selected' : '' ?>>
                                    <?= e($coll['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="department<?= (int) $user['id'] ?>" class="form-label">Department</label>
                        <select name="department_id" id="department<?= (int) $user['id'] ?>" class="form-select department-select-filter">
                            <option value="0">-- Unassigned --</option>
                            <?php foreach ($departments as $dept): ?>
                                <?php if ((int)$dept['college_id'] === (int)$user['college_id']): ?>
                                <option value="<?= (int)$dept['id'] ?>" <?= (int)$user['department_id'] === (int)$dept['id'] ? 'selected' : '' ?>>
                                    <?= e($dept['name']) ?>
                                </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="class<?= (int) $user['id'] ?>" class="form-label">Semester / Class</label>
                        <?php $currentClass = (string)($user['class'] ?? ''); ?>
                        <select name="class" id="class<?= (int) $user['id'] ?>" class="form-select">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($semesterOptions as $semOpt): ?>
                                <option value="<?= e($semOpt) ?>" <?= $currentClass === $semOpt ? 'selected' : '' ?>>
                                    <?= e($semOpt) ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="All" <?= $currentClass === 'All' ? 'selected' : '' ?>>All Semesters</option>
                            <?php if ($currentClass !== '' && $currentClass !== 'All' && !in_array($currentClass, $semesterOptions, true)): ?>
                                <option value="<?= e($currentClass) ?>" selected><?= e($currentClass) ?></option>
                            <?php endif; ?>
                        </select>
                        <div class="form-text">Assign or change semester for faculty (e.g., for another subject) or students.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- Quiz Block / Unblock Modals -->
<?php foreach ($users as $user): if ((int)($user['role_id'] ?? 0) !== 3 && ($user['role'] ?? '') !== 'user') continue; $isQBlocked = (int)($user['quiz_blocked'] ?? 0) === 1; ?>
<div class="modal fade" id="quizBlockModal<?= (int) $user['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_quiz_block">
                <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                <input type="hidden" name="quiz_blocked" value="<?= $isQBlocked ? '0' : '1' ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $isQBlocked ? 'Unblock Student Quiz Access' : 'Block Student Quiz Access' ?>: <?= e($user['name']) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if ($isQBlocked && !empty($user['quiz_block_reason'])): ?>
                        <div class="alert alert-warning small">Currently blocked: <?= e($user['quiz_block_reason']) ?></div>
                    <?php endif; ?>
                    <label class="form-label fw-semibold" for="adminBlockReason<?= (int) $user['id'] ?>">Reason (mandatory) *</label>
                    <textarea id="adminBlockReason<?= (int) $user['id'] ?>" name="block_reason" class="form-control" rows="3" required maxlength="255" placeholder="<?= $isQBlocked ? 'Reason for restoring quiz access...' : 'e.g., Repeated exam security violation / malpractice' ?>"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn <?= $isQBlocked ? 'btn-success' : 'btn-danger' ?>">
                        <i class="bi bi-<?= $isQBlocked ? 'unlock' : 'slash-circle' ?> me-1"></i> <?= $isQBlocked ? 'Confirm Unblock' : 'Confirm Block' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
const qcDepartments = <?= json_encode($departments ?: [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function populateDepartmentSelect(modal, collegeId) {
  const deptSelect = modal.querySelector('.department-select-filter');
  if (!deptSelect) return;

  const currentDeptId = deptSelect.value;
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
      if (String(d.id) === String(currentDeptId)) {
          opt.selected = true;
      }
      deptSelect.appendChild(opt);
    }
  });
}

document.addEventListener('change', function (e) {
  if (e.target && e.target.classList.contains('college-select-filter')) {
    populateDepartmentSelect(e.target.closest('.modal'), e.target.value);
  }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>


