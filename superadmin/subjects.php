<?php
/**
 * QuizCraft - Super Admin: Semester-wise Subject Management
 */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$adminId = (int)(current_user()['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_subject') {
        $semId = (int)($_POST['semester_id'] ?? 0) ?: null;
        $deptId = (int)($_POST['department_id'] ?? 0) ?: null;
        $collegeId = (int)($_POST['college_id'] ?? 0) ?: null;
        $name = clean_input($_POST['name'] ?? '');
        $code = clean_input($_POST['code'] ?? '');
        $desc = clean_input($_POST['description'] ?? '');
        $credits = (int)($_POST['credits'] ?? 0) ?: null;

        if ($name === '') {
            set_flash('danger', 'Enter a subject name.');
        } else {
            $dup = db_one(
                $conn,
                'SELECT id FROM subjects WHERE (semester_id <=> ?) AND name = ? AND (department_id <=> ?)',
                'isi',
                [$semId, $name, $deptId]
            );
            if ($dup) {
                set_flash('danger', 'This subject already exists for the selected semester/department.');
            } else {
                $subId = db_exec(
                    $conn,
                    'INSERT INTO subjects (college_id, department_id, semester_id, name, code, description, credits, status) VALUES (?, ?, ?, ?, ?, ?, ?, "active")',
                    'iiisssi',
                    [$collegeId, $deptId, $semId, $name, ($code !== '' ? $code : null), ($desc !== '' ? $desc : null), $credits]
                );
                audit_log($conn, 'SUBJECT_CREATED', $adminId, 'subject', $subId, "Created subject $name for " . ($semId ? "semester #$semId" : 'All Semesters'));
                set_flash('success', 'Subject created.');
            }
        }
        redirect(base_url('superadmin/subjects.php'));
    }

    if ($action === 'update_subject') {
        $subId = (int)($_POST['subject_id'] ?? 0);
        $semId = (int)($_POST['semester_id'] ?? 0) ?: null;
        $deptId = (int)($_POST['department_id'] ?? 0) ?: null;
        $name = clean_input($_POST['name'] ?? '');
        $code = clean_input($_POST['code'] ?? '');
        $desc = clean_input($_POST['description'] ?? '');
        $credits = (int)($_POST['credits'] ?? 0) ?: null;
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($subId <= 0 || $name === '') {
            set_flash('danger', 'Provide valid subject details.');
        } else {
            db_exec(
                $conn,
                'UPDATE subjects SET semester_id = ?, department_id = ?, name = ?, code = ?, description = ?, credits = ?, status = ? WHERE id = ?',
                'iisssisi',
                [$semId, $deptId, $name, ($code !== '' ? $code : null), ($desc !== '' ? $desc : null), $credits, $status, $subId]
            );
            audit_log($conn, 'SUBJECT_UPDATED', $adminId, 'subject', $subId, "Updated subject $name");
            set_flash('success', 'Subject updated.');
        }
        redirect(base_url('superadmin/subjects.php'));
    }

    if ($action === 'delete_subject') {
        $subId = (int)($_POST['subject_id'] ?? 0);
        $inUse = (int)db_scalar($conn, 'SELECT (SELECT COUNT(*) FROM teacher_subject_assignments WHERE subject_id = ?) + (SELECT COUNT(*) FROM quizzes WHERE subject_id = ?)', 'ii', [$subId, $subId]);
        if ($inUse > 0) {
            db_exec($conn, 'UPDATE subjects SET status = "inactive" WHERE id = ?', 'i', [$subId]);
            set_flash('warning', 'Subject has linked assignments or quizzes, so it was deactivated instead of deleted.');
        } else {
            db_exec($conn, 'DELETE FROM subjects WHERE id = ?', 'i', [$subId]);
            set_flash('success', 'Subject deleted.');
        }
        redirect(base_url('superadmin/subjects.php'));
    }
}

$filterSem = (int)($_GET['semester_id'] ?? 0);
$filterDept = (int)($_GET['department_id'] ?? 0);
$search = trim($_GET['q'] ?? '');

$semesters = qc_get_all_semesters($conn);
$departments = db_all($conn, 'SELECT id, name, college_id FROM departments WHERE status = "active" ORDER BY name');
$colleges = db_all($conn, 'SELECT id, name FROM colleges WHERE status = "active" ORDER BY name');

$where = ['1=1'];
$params = [];
$types = '';
if ($filterSem > 0) { $where[] = 'sub.semester_id = ?'; $params[] = $filterSem; $types .= 'i'; }
if ($filterDept > 0) { $where[] = 'sub.department_id = ?'; $params[] = $filterDept; $types .= 'i'; }
if ($search !== '') {
    $where[] = '(sub.name LIKE ? OR COALESCE(sub.code, "") LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $types .= 'ss';
}
$whereSql = implode(' AND ', $where);

$subjects = db_all(
    $conn,
    "SELECT sub.*, s.name AS semester_name, s.number AS semester_number, d.name AS department_name,
            (SELECT COUNT(*) FROM teacher_subject_assignments tsa WHERE tsa.subject_id = sub.id AND tsa.status = 'active') AS teacher_count
     FROM subjects sub
     LEFT JOIN semesters s ON s.id = sub.semester_id
     LEFT JOIN departments d ON d.id = sub.department_id
     WHERE $whereSql
     ORDER BY s.number ASC, sub.name ASC",
    $types,
    $params
);

$page_title = 'Semester Subjects';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <main class="qc-admin-main">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h3 class="mb-0">Semester-wise Subjects</h3>
          <p class="text-muted small mb-0">Manage subjects for each semester. Teachers request and get approved on these subjects.</p>
        </div>
        <button class="btn qc-btn" data-bs-toggle="modal" data-bs-target="#createSubjectModal"><i class="bi bi-plus-lg me-1"></i> Add Subject</button>
      </div>

      <div class="qc-card mb-4">
        <form method="get" class="row g-2 align-items-end">
          <div class="col-12 col-md-4"><label class="form-label small mb-1">Search</label><input name="q" class="form-control" value="<?= e($search) ?>" placeholder="Subject name or code..."></div>
          <div class="col-6 col-md-3"><label class="form-label small mb-1">Semester</label>
            <select name="semester_id" class="form-select">
              <option value="0">All Semesters</option>
              <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $filterSem === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-6 col-md-3"><label class="form-label small mb-1">Department</label>
            <select name="department_id" class="form-select">
              <option value="0">All Departments</option>
              <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $filterDept === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-2"><button class="btn qc-btn w-100"><i class="bi bi-funnel me-1"></i> Filter</button></div>
        </form>
      </div>

      <div class="qc-card p-0">
        <!-- Desktop / Tablet Table -->
        <div class="table-responsive d-none d-md-block">
          <table class="qc-table">
            <thead>
              <tr><th>Subject</th><th>Code</th><th>Semester</th><th>Department</th><th>Teachers</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
              <?php if (!$subjects): ?>
                <tr><td colspan="7" class="text-center py-4 text-muted">No subjects defined yet. Click "Add Subject" to create one.</td></tr>
              <?php else: ?>
                <?php foreach ($subjects as $sub): ?>
                  <tr>
                    <td>
                      <div class="fw-bold"><?= e($sub['name']) ?></div>
                      <?php if (!empty($sub['description'])): ?><small class="text-muted"><?= e(mb_strimwidth($sub['description'], 0, 70, '...')) ?></small><?php endif; ?>
                    </td>
                    <td><span class="badge bg-secondary-subtle text-secondary"><?= e($sub['code'] ?: '—') ?></span></td>
                    <td><span class="badge bg-info-subtle text-info"><?= e($sub['semester_name'] ?? 'All Semesters') ?></span></td>
                    <td class="small"><?= e($sub['department_name'] ?? 'All Departments') ?></td>
                    <td><span class="badge bg-primary-subtle text-primary"><?= (int)$sub['teacher_count'] ?> assigned</span></td>
                    <td><span class="qc-badge <?= $sub['status'] === 'active' ? 'badge-pass' : 'badge-fail' ?>"><?= e($sub['status']) ?></span></td>
                    <td class="text-end">
                      <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSubjectModal<?= (int)$sub['id'] ?>"><i class="bi bi-pencil"></i></button>
                      <form method="post" class="d-inline" onsubmit="return confirm('Delete or deactivate this subject?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete_subject"><input type="hidden" name="subject_id" value="<?= (int)$sub['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Mobile Subject Card List (shown below md breakpoint) -->
        <div class="d-md-none p-3">
          <?php if (!$subjects): ?>
            <div class="text-center py-4 text-muted">No subjects defined yet. Click "Add Subject" to create one.</div>
          <?php else: ?>
            <div class="d-flex flex-column gap-3">
              <?php foreach ($subjects as $sub): ?>
                <article class="qc-mobile-quiz-card border rounded-4 p-3 bg-surface-2">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="min-w-0 flex-grow-1">
                      <div class="fw-bold" style="color:var(--qc-text-heading);line-height:1.35;"><?= e($sub['name']) ?></div>
                      <?php if (!empty($sub['description'])): ?>
                        <small class="text-muted d-block mt-1"><?= e(mb_strimwidth($sub['description'], 0, 100, '...')) ?></small>
                      <?php endif; ?>
                    </div>
                    <span class="qc-badge flex-shrink-0 <?= $sub['status'] === 'active' ? 'badge-pass' : 'badge-fail' ?>"><?= e($sub['status']) ?></span>
                  </div>

                  <div class="d-flex flex-wrap gap-1 mb-3">
                    <span class="badge bg-secondary-subtle text-secondary"><?= e($sub['code'] ?: 'No code') ?></span>
                    <span class="badge bg-info-subtle text-info"><?= e($sub['semester_name'] ?? 'All Semesters') ?></span>
                    <span class="badge bg-surface border text-muted"><?= e($sub['department_name'] ?? 'All Departments') ?></span>
                    <span class="badge bg-primary-subtle text-primary"><?= (int)$sub['teacher_count'] ?> assigned</span>
                  </div>

                  <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1" data-bs-toggle="modal" data-bs-target="#editSubjectModal<?= (int)$sub['id'] ?>">
                      <i class="bi bi-pencil me-1"></i> Edit
                    </button>
                    <form method="post" class="m-0" onsubmit="return confirm('Delete or deactivate this subject?')">
                      <?= csrf_field() ?><input type="hidden" name="action" value="delete_subject"><input type="hidden" name="subject_id" value="<?= (int)$sub['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete or deactivate">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- Create Subject Modal -->
<div class="modal fade" id="createSubjectModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?><input type="hidden" name="action" value="create_subject">
      <div class="modal-header"><h5 class="modal-title">Add Subject</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Semester *</label>
          <select name="semester_id" class="form-select" required>
            <option value="0">-- All Semesters --</option>
            <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name'] . (!empty($s['session_name']) ? ' (' . $s['session_name'] . ')' : '')) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3"><label class="form-label">Department (Optional)</label>
          <select name="department_id" class="form-select">
            <option value="0">-- All Departments --</option>
            <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-12 col-sm-8"><label class="form-label">Subject Name *</label><input name="name" class="form-control" placeholder="e.g., Mathematics" required></div>
          <div class="col-12 col-sm-4"><label class="form-label">Code</label><input name="code" class="form-control" placeholder="MATH101"></div>
        </div>
        <div class="mb-3"><label class="form-label">Description (Optional)</label><textarea name="description" class="form-control" rows="2"></textarea></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button class="btn qc-btn">Create Subject</button></div>
    </form>
  </div>
</div>

<!-- Edit Subject Modals -->
<?php foreach ($subjects as $sub): ?>
<div class="modal fade" id="editSubjectModal<?= (int)$sub['id'] ?>" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?><input type="hidden" name="action" value="update_subject"><input type="hidden" name="subject_id" value="<?= (int)$sub['id'] ?>">
      <div class="modal-header"><h5 class="modal-title">Edit Subject</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Semester *</label>
          <select name="semester_id" class="form-select" required>
            <option value="0" <?= empty($sub['semester_id']) ? 'selected' : '' ?>>-- All Semesters --</option>
            <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$sub['semester_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name'] . (!empty($s['session_name']) ? ' (' . $s['session_name'] . ')' : '')) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3"><label class="form-label">Department</label>
          <select name="department_id" class="form-select">
            <option value="0">-- All Departments --</option>
            <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (int)$sub['department_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-12 col-sm-8"><label class="form-label">Subject Name *</label><input name="name" class="form-control" value="<?= e($sub['name']) ?>" required></div>
          <div class="col-12 col-sm-4"><label class="form-label">Code</label><input name="code" class="form-control" value="<?= e($sub['code'] ?? '') ?>"></div>
        </div>
        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"><?= e($sub['description'] ?? '') ?></textarea></div>
        <div class="mb-3"><label class="form-label">Status</label>
          <select name="status" class="form-select"><option value="active" <?= $sub['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $sub['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button class="btn qc-btn">Save Changes</button></div>
    </form>
  </div>
</div>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
