<?php
/**
 * QuizCraft - Teacher: User Management
 * This file provides an interface for teachers to view and manage students
 * in their department.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/quiz_access.php';

// Require Teacher role and specific permission
require_role('Teacher');
require_permission('manage_users');

$currentUser = current_user();

// Handle POST requests for actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $userId = (int) ($_POST['user_id'] ?? 0);

    // Fetch the user being acted upon to ensure they are in the teacher's scope
    $userToActOn = db_one($conn, 'SELECT id, name, email, role, role_id, college_id, department_id, semester_id, account_status, progression_status FROM users WHERE id = ?', 'i', [$userId]);
    $approvedSemIds = qc_teacher_approved_semester_ids($conn, (int)$currentUser['id']);
    $sameDept = (int)($userToActOn['department_id'] ?? 0) === (int)($currentUser['department_id'] ?? 0)
        && (empty($currentUser['college_id']) || empty($userToActOn['college_id']) || (int)$userToActOn['college_id'] === (int)$currentUser['college_id']);
    $sameCollege = !empty($currentUser['college_id']) && (int)($userToActOn['college_id'] ?? 0) === (int)$currentUser['college_id'];
    $taughtStudent = (int)db_scalar($conn, 'SELECT COUNT(*) FROM results r JOIN quizzes q ON q.id = r.quiz_id WHERE r.user_id = ? AND q.created_by = ?', 'ii', [$userId, (int)$currentUser['id']]) > 0;
    $inScope = $userToActOn && ($userToActOn['role'] === 'user' || (int)($userToActOn['role_id'] ?? 0) === 3) && (
        ($approvedSemIds && $sameDept && in_array((int)($userToActOn['semester_id'] ?? 0), $approvedSemIds, true))
        || $sameDept
        || $sameCollege
        || $taughtStudent
        || empty($userToActOn['department_id'])
    );

    // Security check: Teacher can only act on students in their approved semesters (or department if no assignments yet)
    if ($inScope) {

        if ($action === 'reset_password') {
            $mailError = '';
            $mailSent = generate_and_email_temp_password($conn, $userId, $userToActOn['email'], $userToActOn['name'], $mailError);
            if ($mailSent) {
                set_flash('success', 'A new temporary password has been sent to ' . e($userToActOn['email']) . '.');
            } else {
                set_flash('danger', 'Could not send email: ' . e($mailError ?: 'Unknown mail error.'));
            }
        }

        if ($action === 'reset_device') {
            if (reset_user_device($conn, $userId)) {
                audit_log($conn, 'DEVICE_RESET_TEACHER', $currentUser['id'], 'user', $userId, 'Teacher reset device lock for ' . $userToActOn['email']);
                set_flash('success', 'Device lock has been reset for ' . e($userToActOn['name']) . '.');
            } else {
                set_flash('danger', 'Failed to reset device lock.');
            }
        }

        if ($action === 'update_user') {
            $name = clean_input($_POST['name'] ?? '');
            $email = clean_input($_POST['email'] ?? '');
            $enrollment = trim((string)($_POST['enrollment_number'] ?? ''));
            $newClass = trim((string)($_POST['class'] ?? ''));
            $newCollegeId = (int)($_POST['college_id'] ?? 0);
            $newDeptId = (int)($_POST['department_id'] ?? 0);
            $newAccStatus = in_array($_POST['account_status'] ?? '', ['approved', 'pending', 'suspended', 'inactive'], true) ? $_POST['account_status'] : ($userToActOn['account_status'] ?? 'approved');
            $newProgStatus = in_array($_POST['progression_status'] ?? '', ['active', 'eligible_for_promotion', 'promoted', 'detained', 'repeating', 'graduation_completed', 'inactive'], true) ? $_POST['progression_status'] : ($userToActOn['progression_status'] ?? 'active');
            $mobile = mb_substr(preg_replace('/[^0-9+\-\s]/', '', trim((string)($_POST['mobile_number'] ?? ''))), 0, 20);
            $dob = trim((string)($_POST['dob'] ?? ''));
            $address = mb_substr(trim((string)($_POST['address'] ?? '')), 0, 500);

            if (!empty($name) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $existing = db_one($conn, 'SELECT id FROM users WHERE email = ? AND id != ?', 'si', [$email, $userId]);
                $dupEnroll = ($enrollment !== '') ? db_one($conn, 'SELECT user_id FROM user_profiles WHERE enrollment_number = ? AND user_id != ?', 'si', [$enrollment, $userId]) : null;
                if ($existing) {
                    set_flash('danger', 'Email is already in use by another account.');
                } elseif ($dupEnroll) {
                    set_flash('danger', 'Enrollment number is already assigned to another student.');
                } else {
                    $semIdUpdate = $userToActOn['semester_id'] ? (int)$userToActOn['semester_id'] : null;
                    if ($newClass !== '') {
                        $normClass = normalize_semester_name($newClass);
                        foreach (qc_get_all_semesters($conn) as $semRow) {
                            if (normalize_semester_name((string)$semRow['name']) === $normClass) {
                                $semIdUpdate = (int)$semRow['id'];
                                break;
                            }
                        }
                    }
                    $colVal = $newCollegeId > 0 ? $newCollegeId : ($userToActOn['college_id'] ? (int)$userToActOn['college_id'] : null);
                    $deptVal = $newDeptId > 0 ? $newDeptId : ($userToActOn['department_id'] ? (int)$userToActOn['department_id'] : null);
                    db_exec(
                        $conn,
                        'UPDATE users SET name = ?, email = ?, college_id = ?, department_id = ?, class = ?, semester_id = ?, account_status = ?, progression_status = ? WHERE id = ?',
                        'ssiissssi',
                        [$name, $email, $colVal, $deptVal, ($newClass !== '' ? $newClass : null), $semIdUpdate, $newAccStatus, $newProgStatus, $userId]
                    );
                    $dobVal = ($dob !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) ? $dob : null;
                    db_exec(
                        $conn,
                        'INSERT INTO user_profiles (user_id, enrollment_number, mobile_number, dob, address)
                         VALUES (?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE
                           enrollment_number = COALESCE(NULLIF(VALUES(enrollment_number), ""), enrollment_number),
                           mobile_number = VALUES(mobile_number),
                           dob = VALUES(dob),
                           address = VALUES(address)',
                        'issss',
                        [$userId, $enrollment !== '' ? $enrollment : null, $mobile !== '' ? $mobile : null, $dobVal, $address !== '' ? $address : null]
                    );
                    audit_log($conn, 'USER_UPDATED_TEACHER', $currentUser['id'], 'user', $userId, 'Updated student college/dept/class/profile/status');
                    set_flash('success', 'Student details updated successfully.');
                }
            } else {
                set_flash('danger', 'Invalid data provided.');
            }
        }

        if ($action === 'toggle_quiz_block') {
            $blockVal = (int)($_POST['quiz_blocked'] ?? 0) === 1 ? 1 : 0;
            $reason = (string)($_POST['block_reason'] ?? '');
            $res = qc_toggle_student_quiz_block($conn, $userId, (int)$currentUser['id'], 'Teacher', $blockVal, $reason);
            if (!empty($res['ok'])) {
                set_flash('success', e($res['message']));
            } else {
                set_flash('danger', e($res['error'] ?? 'Could not update quiz block status.'));
            }
        }

        if ($action === 'delete_user') {
            // Cascade delete: remove all associated data before deleting the user.
            $resultIds = array_column(db_all($conn, 'SELECT id FROM results WHERE user_id = ?', 'i', [$userId]), 'id');
            if (!empty($resultIds)) {
                $placeholders = implode(',', array_fill(0, count($resultIds), '?'));
                $types = str_repeat('i', count($resultIds));
                db_exec($conn, "DELETE FROM answers WHERE result_id IN ($placeholders)", $types, $resultIds);
                db_exec($conn, 'DELETE FROM results WHERE user_id = ?', 'i', [$userId]);
            }
            // Also delete from other related tables if necessary (e.g., bookmarks)
            db_exec($conn, 'DELETE FROM bookmarked_questions WHERE user_id = ?', 'i', [$userId]);
            db_exec($conn, 'DELETE FROM users WHERE id = ?', 'i', [$userId]);
            audit_log($conn, 'USER_DELETED_TEACHER', $currentUser['id'], 'user', $userId, 'Teacher deleted student ' . $userToActOn['name']);
            set_flash('success', 'Student ' . e($userToActOn['name']) . ' and all their associated data have been permanently deleted.');
        }

    } else if ($userId > 0) {
        set_flash('danger', 'You do not have permission to manage this user.');
    }
    redirect(base_url('teacher/users.php'));
}

// Fetch students from the teacher's approved semesters, class coordinator classes, or department scope
$teacherId = (int)$currentUser['id'];
$colleges = db_all($conn, 'SELECT id, name FROM colleges WHERE status = "active" ORDER BY name');
$departments = db_all($conn, 'SELECT id, name, college_id FROM departments WHERE status = "active" ORDER BY name');
$semesterOptions = class_list();

$students = qc_teacher_assigned_students($conn, $teacherId);
if (!$students) {
    $scopeSql = qc_teacher_student_scope_sql('u');
    $students = db_all(
        $conn,
        "SELECT DISTINCT u.id, u.name, u.email, u.class, u.semester_id, u.session_id, u.progression_status, u.account_status,
                u.quiz_blocked, u.quiz_block_reason, u.college_id, u.department_id, u.device_info, u.created_at,
                c.name AS college_name, d.name AS department_name,
                p.enrollment_number, p.mobile_number, p.dob, p.address, COALESCE(p.avatar, 'default.png') AS avatar
         FROM users u
         LEFT JOIN user_profiles p ON p.user_id = u.id
         LEFT JOIN colleges c ON c.id = u.college_id
         LEFT JOIN departments d ON d.id = u.department_id
         WHERE u.role_id = 3 AND $scopeSql
         ORDER BY u.name ASC",
        'iiii',
        [(int)($currentUser['college_id'] ?? 0), (int)($currentUser['department_id'] ?? 0), $teacherId, $teacherId]
    );
} else {
    // Enrich profile & status fields for edit modal
    $sIds = array_map(static fn($s) => (int)$s['id'], $students);
    if ($sIds) {
        $ph = implode(',', array_fill(0, count($sIds), '?'));
        $extraRows = db_all($conn, "SELECT u.id, u.account_status, u.progression_status, u.college_id, u.department_id, c.name AS college_name, d.name AS department_name, p.mobile_number, p.dob, p.address FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id LEFT JOIN colleges c ON c.id = u.college_id LEFT JOIN departments d ON d.id = u.department_id WHERE u.id IN ($ph)", str_repeat('i', count($sIds)), $sIds);
        $extraMap = [];
        foreach ($extraRows as $er) $extraMap[(int)$er['id']] = $er;
        foreach ($students as &$stRef) {
            if (isset($extraMap[(int)$stRef['id']])) $stRef = array_merge($stRef, $extraMap[(int)$stRef['id']]);
        }
        unset($stRef);
    }
}

$page_title = 'Manage Students';
portal_header($page_title, 'teacher');
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h3 class="mb-0">Manage Students</h3>
        <p class="text-muted mb-0 small">View and manage students in your department.</p>
    </div>
</div>

<div class="qc-card p-0" style="overflow:hidden">
    <div class="table-responsive">
        <table class="qc-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Enrollment #</th>
                    <th>Class</th>
                    <th>Quiz Status</th>
                    <th>Registered</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">No students found in your department.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= e($student['name']) ?></div>
                                <small class="text-muted"><?= e($student['email']) ?></small>
                            </td>
                            <td><code><?= e($student['enrollment_number'] ?: 'Not set') ?></code></td>
                            <td><?= e($student['class'] ?? 'N/A') ?></td>
                            <td>
                              <?php if (!empty($student['quiz_blocked'])): ?>
                                <span class="badge bg-danger">Blocked</span>
                                <div class="small text-danger" style="max-width:180px;"><?= e($student['quiz_block_reason'] ?? '') ?></div>
                              <?php else: ?>
                                <span class="badge bg-success-subtle text-success">Active</span>
                              <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= e(nice_date($student['created_at'])) ?></td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal<?= (int) $student['id'] ?>" title="Edit Student &amp; Enrollment">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm <?= !empty($student['quiz_blocked']) ? 'btn-outline-success' : 'btn-outline-secondary' ?>" data-bs-toggle="modal" data-bs-target="#blockUserModal<?= (int) $student['id'] ?>" title="<?= !empty($student['quiz_blocked']) ? 'Unblock Student' : 'Block Student from Quizzes' ?>">
                                        <i class="bi <?= !empty($student['quiz_blocked']) ? 'bi-unlock' : 'bi-slash-circle' ?>"></i>
                                    </button>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Reset password for <?= e($student['name']) ?>?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reset_password">
                                        <input type="hidden" name="user_id" value="<?= (int) $student['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Reset Password"><i class="bi bi-key"></i></button>
                                    </form>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Reset device lock for <?= e($student['name']) ?>?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reset_device">
                                        <input type="hidden" name="user_id" value="<?= (int) $student['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Reset Device Lock"><i class="bi bi-phone"></i></button>
                                    </form>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to permanently delete <?= e($student['name']) ?>? This action cannot be undone.')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?= (int) $student['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete Student"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit User Modals -->
<?php foreach ($students as $student): ?>
<div class="modal fade" id="editUserModal<?= (int) $student['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_user">
            <input type="hidden" name="user_id" value="<?= (int) $student['id'] ?>">
            <div class="modal-header"><h5 class="modal-title">Edit Student: <?= e($student['name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Full Name *</label><input type="text" class="form-control" name="name" value="<?= e($student['name']) ?>" required></div>
                    <div class="col-md-6"><label class="form-label">Email Address *</label><input type="email" class="form-control" name="email" value="<?= e($student['email']) ?>" required></div>
                    <div class="col-md-6"><label class="form-label">Enrollment Number</label><input type="text" class="form-control" name="enrollment_number" value="<?= e($student['enrollment_number'] ?? '') ?>" maxlength="50" placeholder="e.g. 246270307001"></div>
                    <div class="col-md-6">
                        <label class="form-label">Class / Semester</label>
                        <?php $stuCurClass = (string)($student['class'] ?? ''); ?>
                        <select class="form-select" name="class">
                            <option value="">-- Select Semester / Class --</option>
                            <?php foreach ($semesterOptions as $semOpt): ?>
                                <option value="<?= e($semOpt) ?>" <?= $stuCurClass === $semOpt ? 'selected' : '' ?>><?= e($semOpt) ?></option>
                            <?php endforeach; ?>
                            <?php if ($stuCurClass !== '' && !in_array($stuCurClass, $semesterOptions, true)): ?>
                                <option value="<?= e($stuCurClass) ?>" selected><?= e($stuCurClass) ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">College</label>
                        <select class="form-select teacher-college-filter" name="college_id" data-dept-target="teacherEditDept<?= (int)$student['id'] ?>">
                            <option value="0">-- Unassigned --</option>
                            <?php foreach ($colleges as $colOpt): ?>
                                <option value="<?= (int)$colOpt['id'] ?>" <?= (int)($student['college_id'] ?? 0) === (int)$colOpt['id'] ? 'selected' : '' ?>><?= e($colOpt['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Department</label>
                        <select class="form-select" id="teacherEditDept<?= (int)$student['id'] ?>" name="department_id">
                            <option value="0">-- Unassigned --</option>
                            <?php foreach ($departments as $deptOpt): ?>
                                <option value="<?= (int)$deptOpt['id'] ?>" data-college="<?= (int)$deptOpt['college_id'] ?>" <?= (int)($student['department_id'] ?? 0) === (int)$deptOpt['id'] ? 'selected' : '' ?>><?= e($deptOpt['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Progression Status</label>
                        <?php $curProg = (string)($student['progression_status'] ?? 'active'); ?>
                        <select class="form-select" name="progression_status">
                            <?php foreach (['active'=>'Active','eligible_for_promotion'=>'Eligible for Promotion','promoted'=>'Promoted','detained'=>'Detained','repeating'=>'Repeating','graduation_completed'=>'Graduated'] as $pk=>$pv): ?>
                                <option value="<?= e($pk) ?>" <?= $curProg === $pk ? 'selected' : '' ?>><?= e($pv) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Account Status</label>
                        <?php $curAcc = (string)($student['account_status'] ?? 'approved'); ?>
                        <select class="form-select" name="account_status">
                            <?php foreach (['approved'=>'Approved','pending'=>'Pending','suspended'=>'Suspended','inactive'=>'Inactive'] as $ak=>$av): ?>
                                <option value="<?= e($ak) ?>" <?= $curAcc === $ak ? 'selected' : '' ?>><?= e($av) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Mobile Number</label><input type="text" class="form-control" name="mobile_number" value="<?= e($student['mobile_number'] ?? '') ?>" maxlength="20"></div>
                    <div class="col-md-6"><label class="form-label">Date of Birth</label><input type="date" class="form-control" name="dob" value="<?= e($student['dob'] ?? '') ?>"></div>
                    <div class="col-12"><label class="form-label">Address</label><input type="text" class="form-control" name="address" value="<?= e($student['address'] ?? '') ?>" maxlength="500"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save Changes</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="blockUserModal<?= (int) $student['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_quiz_block">
            <input type="hidden" name="user_id" value="<?= (int) $student['id'] ?>">
            <input type="hidden" name="quiz_blocked" value="<?= !empty($student['quiz_blocked']) ? 0 : 1 ?>">
            <div class="modal-header">
                <h5 class="modal-title"><?= !empty($student['quiz_blocked']) ? 'Unblock Student' : 'Block Student from Quizzes' ?>: <?= e($student['name']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted"><?= !empty($student['quiz_blocked']) ? 'Restore quiz attempt access for this student.' : 'Blocked students can still view their past results and certificates, but cannot start or take quizzes.' ?></p>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Reason (visible to student) *</label>
                    <textarea class="form-control" name="block_reason" rows="2" maxlength="255" required placeholder="e.g. Pending attendance clearance / Exam conduct review"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn <?= !empty($student['quiz_blocked']) ? 'btn-success' : 'btn-danger' ?>"><?= !empty($student['quiz_blocked']) ? 'Unblock Student' : 'Block Student' ?></button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<script>
document.addEventListener('change', function (e) {
  if (!e.target || !e.target.classList.contains('teacher-college-filter')) return;
  var deptSel = document.getElementById(e.target.getAttribute('data-dept-target'));
  if (!deptSel) return;
  var colId = e.target.value;
  Array.from(deptSel.options).forEach(function (opt) {
    if (opt.value === '0') { opt.hidden = false; return; }
    var optCol = opt.getAttribute('data-college');
    opt.hidden = (colId !== '0' && optCol !== colId);
  });
  if (deptSel.selectedOptions[0] && deptSel.selectedOptions[0].hidden) {
    deptSel.value = '0';
  }
});
</script>

<?php portal_footer(); ?>