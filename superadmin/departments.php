<?php
/**
 * QuizCraft - Admin: Department Management
 * Allows Super Admins and Principals to manage departments and assign faculty.
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_departments');

$collegeId = (int) ($_GET['college_id'] ?? 0);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $name = clean_input($_POST['name'] ?? '');
    $code = clean_input($_POST['code'] ?? '');
    $postCollegeId = (int) ($_POST['college_id'] ?? 0);
    $facultyId = (int) ($_POST['faculty_id'] ?? 0);

    if ($action === 'create' && !empty($name) && $postCollegeId > 0) {
        db_exec(
            $conn,
            'INSERT INTO departments (college_id, name, code) VALUES (?, ?, ?)',
            'iss',
            [$postCollegeId, $name, $code]
        );
        set_flash('success', 'Department created successfully.');
    } elseif ($action === 'update' && $id > 0 && !empty($name)) {
        db_exec(
            $conn,
            'UPDATE departments SET name = ?, code = ? WHERE id = ?',
            'ssi',
            [$name, $code, $id]
        );
        set_flash('success', 'Department updated successfully.');
    } elseif ($action === 'delete' && $id > 0) {
        // Prevent deletion if users are assigned to this department
        $userCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM users WHERE department_id = ?', 'i', [$id]);
        if ($userCount > 0) {
            set_flash('danger', 'Cannot delete department because ' . $userCount . ' user(s) are still assigned to it.');
        } else {
            db_exec($conn, 'DELETE FROM departments WHERE id = ?', 'i', [$id]);
            set_flash('success', 'Department deleted successfully.');
        }
    } elseif ($action === 'add_faculty' && $id > 0 && $facultyId > 0) {
        // Move faculty to this department
        db_exec($conn, 'UPDATE users SET department_id = ? WHERE id = ?', 'ii', [$id, $facultyId]);
        set_flash('success', 'Faculty member assigned to the department.');
    } elseif ($action === 'remove_faculty' && $facultyId > 0) {
        // Unassign faculty from their department
        $user = db_one($conn, 'SELECT department_id FROM users WHERE id = ?', 'i', [$facultyId]);
        if ($user) {
            db_exec($conn, 'UPDATE users SET department_id = NULL WHERE id = ?', 'i', [$facultyId]);
            set_flash('success', 'Faculty member has been unassigned.');
        }
    }
    redirect(base_url('superadmin/departments.php' . ($collegeId > 0 ? '?college_id=' . $collegeId : '')));
}

// Data Fetching
$departments = [];
$colleges = db_all($conn, 'SELECT id, name FROM colleges ORDER BY name');
$collegeName = '';

if ($collegeId > 0) {
    $departments = db_all($conn, "
        SELECT d.*
        FROM departments d
        WHERE d.college_id = ?
        ORDER BY d.name
    ", 'i', [$collegeId]);
    $college = db_one($conn, 'SELECT name FROM colleges WHERE id = ?', 'i', [$collegeId]);
    $collegeName = $college['name'] ?? '';
} else {
    // Default view for Super Admin (all departments) - HOD join removed
    $departments = db_all($conn, 'SELECT d.*, c.name as college_name FROM departments d LEFT JOIN colleges c ON d.college_id = c.id ORDER BY c.name, d.name');
}

// Get Faculty for dropdowns (scoped to the current college)
$availableFaculty = [];
$assignedFacultyByDept = [];
if ($collegeId > 0) {
    // All teachers in the college
    $allFaculty = db_all($conn, 'SELECT id, name, department_id, class FROM users WHERE college_id = ? AND role_id = 2 ORDER BY name', 'i', [$collegeId]);
    foreach ($allFaculty as $faculty) {
        if ($faculty['department_id']) {
            $assignedFacultyByDept[$faculty['department_id']][] = $faculty;
        } else {
            $availableFaculty[] = $faculty;
        }
    }
}

$page_title = 'Manage Departments';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h3 class="mb-0">Manage Departments</h3>
                    <small class="text-muted">All departments across all colleges</small>
                </div>
                <?php if ($collegeId > 0): ?>
                <button class="btn qc-btn" data-bs-toggle="modal" data-bs-target="#createDepartmentModal">
                    <i class="bi bi-plus-lg me-1"></i> New Department
                </button>
                <?php endif; ?>
            </div>

            <div class="qc-card mb-4">
                <form method="get">
                    <label class="form-label fw-bold">Filter by College</label>
                    <select name="college_id" class="form-select" onchange="this.form.submit()">
                        <option value="0">-- Show All Colleges --</option>
                        <?php foreach ($colleges as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $collegeId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <?php if ($collegeId > 0 && empty($departments)): ?>
                <div class="qc-card text-center py-5">
                    <div class="qc-icon mx-auto"><i class="bi bi-building"></i></div>
                    <h5>No departments found for <?= e($collegeName) ?>.</h5>
                    <p class="text-muted mb-0">Use the "New Department" button to add the first one.</p>
                </div>
            <?php endif; ?>

            <?php foreach ($departments as $dept): ?>
                <div class="qc-card mb-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="mb-1"><?= e($dept['name']) ?> <span class="badge bg-secondary-subtle text-secondary fw-normal"><?= e($dept['code']) ?></span></h5>
                        </div>
                        <button class="btn qc-btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#editDepartmentModal<?= (int)$dept['id'] ?>"><i class="bi bi-pencil me-1"></i> Edit Details</button>
                    </div>
                    <hr>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6>Assigned Faculty (<?= count($assignedFacultyByDept[$dept['id']] ?? []) ?>)</h6>
                            <div class="list-group">
                                <?php if (empty($assignedFacultyByDept[$dept['id']])): ?>
                                    <div class="list-group-item text-muted small">No faculty assigned.</div>
                                <?php else: ?>
                                    <?php foreach ($assignedFacultyByDept[$dept['id']] as $faculty): ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <?= e($faculty['name']) ?>
                                                <?php if (!empty($faculty['class'])): ?>
                                                    <span class="badge bg-info-subtle text-info ms-1"><?= e($faculty['class'] === 'All' ? 'All Semesters' : $faculty['class']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <form method="post" onsubmit="return confirm('Unassign this faculty member?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="remove_faculty">
                                                <input type="hidden" name="faculty_id" value="<?= (int)$faculty['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove from department"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6>Available Faculty (<?= count($availableFaculty) ?>)</h6>
                            <div class="list-group">
                                <?php if (empty($availableFaculty)): ?>
                                    <div class="list-group-item text-muted small">No unassigned faculty in this college.</div>
                                <?php else: ?>
                                    <?php foreach ($availableFaculty as $faculty): ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <?= e($faculty['name']) ?>
                                                <?php if (!empty($faculty['class'])): ?>
                                                    <span class="badge bg-info-subtle text-info ms-1"><?= e($faculty['class'] === 'All' ? 'All Semesters' : $faculty['class']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <form method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="add_faculty">
                                                <input type="hidden" name="id" value="<?= (int)$dept['id'] ?>">
                                                <input type="hidden" name="faculty_id" value="<?= (int)$faculty['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Add to this department"><i class="bi bi-plus-lg"></i></button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </main>
    </div>
</div>

<!-- Create Modal -->
<?php if ($collegeId > 0): ?>
<div class="modal fade" id="createDepartmentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="college_id" value="<?= $collegeId ?>">
            <div class="modal-header"><h5 class="modal-title">New Department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Department Name</label><input type="text" name="name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Department Code</label><input type="text" name="code" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn qc-btn">Create</button></div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Edit Modals -->
<?php foreach ($departments as $dept): ?>
<div class="modal fade" id="editDepartmentModal<?= (int)$dept['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$dept['id'] ?>">
            <input type="hidden" name="college_id" value="<?= (int)$dept['college_id'] ?>">
            <div class="modal-header"><h5 class="modal-title">Edit Department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Department Name</label><input type="text" name="name" class="form-control" value="<?= e($dept['name']) ?>" required></div>
                <div class="mb-3"><label class="form-label">Department Code</label><input type="text" name="code" class="form-control" value="<?= e($dept['code']) ?>"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn qc-btn">Save Changes</button></div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>

