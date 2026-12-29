<?php
/**
 * QuizCraft - Admin: class / section management (CRUD)
 * Classes defined here power the signup dropdown, quiz targeting
 * and the class leaderboards.
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_classes');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action  = $_POST['action'] ?? '';
    $id      = (int) ($_POST['id'] ?? 0);
    $name    = trim($_POST['name'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $desc    = trim($_POST['description'] ?? '');
    $status  = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $sort    = (int) ($_POST['sort_order'] ?? 0);
    $label   = $section !== '' ? $name . ' - ' . $section : $name;

    if ($action === 'assign_teacher') {
        $classId=(int)($_POST['class_id'] ?? 0);
        $teacherId=(int)($_POST['teacher_id'] ?? 0);
        $teacher=db_one($conn,'SELECT u.* FROM users u JOIN departments d ON d.id=u.department_id AND d.college_id=u.college_id AND d.status="active" JOIN colleges co ON co.id=u.college_id AND co.status="active" WHERE u.id=? AND u.role_id=2 AND u.account_status="approved"','i',[$teacherId]);
        $class=db_one($conn,'SELECT id FROM classes WHERE id=? AND status="active"','i',[$classId]);
        if (!$teacher || !$class) set_flash('danger','Choose an active class and an approved teacher with an active college and department.');
        else {
            db_exec($conn,'INSERT INTO class_teachers (college_id,department_id,class_id,teacher_id) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE teacher_id=VALUES(teacher_id)','iiii',[(int)$teacher['college_id'],(int)$teacher['department_id'],$classId,$teacherId]);
            set_flash('success','Class teacher assigned. Pending requests for this class and department now appear for this teacher.');
        }
        redirect(base_url('superadmin/classes.php'));
    }
    if ($action === 'remove_assignment') {
        db_exec($conn,'DELETE FROM class_teachers WHERE id=?','i',[$id]);
        set_flash('success','Assignment removed. Assign another teacher before students can register for this class and department.');
        redirect(base_url('superadmin/classes.php'));
    }
    if (in_array($action,['create','update'],true) && ($name === '' || mb_strlen($name)>50 || mb_strlen($section)>20 || mb_strlen($label)>60 || strcasecmp($label,'All')===0)) { set_flash('danger','Enter a class name (up to 50 characters) and section (up to 20), with a total label up to 60. All is reserved.'); redirect(base_url('superadmin/classes.php')); }
    if ($action === 'create' && $name !== '') {
        if (db_one($conn, 'SELECT id FROM classes WHERE label = ?', 's', [$label])) {
            set_flash('danger', 'That class already exists.');
        } else {
            db_exec(
                $conn,
                'INSERT INTO classes (name, section, label, description, status, sort_order) VALUES (?,?,?,?,?,?)',
                'sssssi',
                [$name, $section, $label, $desc, $status, $sort]
            );
            set_flash('success', 'Class created. Students can now pick it during signup.');
        }
    } elseif ($action === 'update' && $id && $name !== '') {
        if (db_one($conn,'SELECT id FROM classes WHERE label=? AND id<>?','si',[$label,$id])) { set_flash('danger','That class label already exists.'); redirect(base_url('superadmin/classes.php')); }
        $conn->begin_transaction();
        $old = db_one($conn, 'SELECT label FROM classes WHERE id = ? FOR UPDATE', 'i', [$id]);
        db_exec(
            $conn,
            'UPDATE classes SET name = ?, section = ?, label = ?, description = ?, status = ?, sort_order = ? WHERE id = ?',
            'sssssii',
            [$name, $section, $label, $desc, $status, $sort, $id]
        );
        /* Keep already-registered students and quizzes pointing at the renamed class. */
        if ($old && $old['label'] !== $label) {
            db_exec($conn, 'UPDATE users SET class = ? WHERE class = ?', 'ss', [$label, $old['label']]);
            db_exec($conn, 'UPDATE quizzes SET class = ? WHERE class = ?', 'ss', [$label, $old['label']]);
            db_exec($conn,'UPDATE quizzes SET target_semester=? WHERE target_semester=?','ss',[$label,$old['label']]);
            db_exec($conn,'UPDATE pending_registrations SET requested_class=? WHERE requested_class=?','ss',[$label,$old['label']]);
            db_exec($conn,'UPDATE pending_registrations SET allocated_class=? WHERE allocated_class=?','ss',[$label,$old['label']]);
        }
        $conn->commit();
        set_flash('success', 'Class updated.');
    } elseif ($action === 'delete' && $id) {
        $row = db_one($conn, 'SELECT label FROM classes WHERE id = ?', 'i', [$id]);
        $inUse = $row ? (int)db_scalar($conn,'SELECT (SELECT COUNT(*) FROM users WHERE class=?) + (SELECT COUNT(*) FROM quizzes WHERE class=? OR target_semester=?) + (SELECT COUNT(*) FROM pending_registrations WHERE requested_class=? OR allocated_class=?) + (SELECT COUNT(*) FROM class_teachers WHERE class_id=?)','sssssi',[$row['label'],$row['label'],$row['label'],$row['label'],$row['label'],$id]) : 0;
        if ($inUse > 0) {
            set_flash('danger', 'Cannot delete: ' . $inUse . ' linked record(s) still use this class. Deactivate it instead.');
        } else {
            db_exec($conn, 'DELETE FROM classes WHERE id = ?', 'i', [$id]);
            set_flash('success', 'Class deleted.');
        }
    }
    redirect(base_url('superadmin/classes.php'));
}

$classes = db_all($conn, '
    SELECT c.*,
      (SELECT COUNT(*) FROM users u   WHERE u.class = c.label) AS student_count,
      (SELECT COUNT(*) FROM quizzes q WHERE q.class = c.label) AS quiz_count
    FROM classes c ORDER BY c.sort_order, c.id');

$teachers=db_all($conn,'SELECT u.id,u.name,d.name AS department_name,co.name AS college_name FROM users u JOIN departments d ON d.id=u.department_id AND d.college_id=u.college_id AND d.status="active" JOIN colleges co ON co.id=u.college_id AND co.status="active" WHERE u.role_id=2 AND u.account_status="approved" ORDER BY co.name,d.name,u.name');
$assignments=db_all($conn,'SELECT ct.id,c.label,u.name AS teacher_name,d.name AS department_name,co.name AS college_name FROM class_teachers ct JOIN classes c ON c.id=ct.class_id JOIN users u ON u.id=ct.teacher_id JOIN departments d ON d.id=ct.department_id JOIN colleges co ON co.id=ct.college_id ORDER BY co.name,d.name,c.sort_order,c.label');
$page_title = 'Manage Classes';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <div class="qc-admin-main">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h3 class="mb-0">Classes &amp; sections</h3>
          <small class="text-muted"><?= count($classes) ?> defined &middot; used by signup, quiz targeting and leaderboards</small>
        </div>
        <button class="btn qc-btn" data-bs-toggle="modal" data-bs-target="#createClass"><i class="bi bi-plus-lg"></i> Add class</button>
      </div>

      <section class="qc-card p-4 mb-4" aria-labelledby="classTeacherHeading">
        <h4 id="classTeacherHeading">Class teacher assignments</h4>
        <p class="text-muted">Choose the class and its teacher. The teacher’s college and department determine the enrollment queue. Each class in a department has one assigned teacher; assigning another replaces the current teacher.</p>
        <form method="post" class="row g-3 align-items-end">
          <?= csrf_field() ?><input type="hidden" name="action" value="assign_teacher">
          <div class="col-md-4"><label for="assignmentClass" class="form-label">Class / semester</label><select id="assignmentClass" name="class_id" class="form-select" required><option value="">Select active class</option><?php foreach ($classes as $cl): if ($cl['status'] !== 'active') continue; ?><option value="<?= (int)$cl['id'] ?>"><?= e($cl['label']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-6"><label for="assignmentTeacher" class="form-label">Teacher · department · college</label><select id="assignmentTeacher" name="teacher_id" class="form-select" required><option value="">Select approved teacher</option><?php foreach ($teachers as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name'].' · '.$t['department_name'].' · '.$t['college_name']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-2"><button class="btn qc-btn w-100">Assign</button></div>
        </form>
        <div class="table-responsive mt-4"><table class="qc-table"><thead><tr><th>Class</th><th>Department</th><th>College</th><th>Class teacher</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($assignments as $a): ?><tr><td><?= e($a['label']) ?></td><td><?= e($a['department_name']) ?></td><td><?= e($a['college_name']) ?></td><td><?= e($a['teacher_name']) ?></td><td><form method="post" onsubmit="return confirm('Remove this class teacher assignment? New enrollments will pause until another teacher is assigned.')"><?= csrf_field() ?><input type="hidden" name="action" value="remove_assignment"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr><?php endforeach; ?>
        <?php if (!$assignments): ?><tr><td colspan="5" class="text-muted">No class teachers assigned. Add a class and approve a teacher, then assign them here.</td></tr><?php endif; ?>
        </tbody></table></div>
      </section>

      <div class="qc-card p-0" style="overflow:hidden">
        <div class="table-responsive">
          <table class="qc-table">
            <thead>
              <tr><th>#</th><th>Class</th><th>Description</th><th>Students</th><th>Quizzes</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($classes as $c): ?>
                <tr>
                  <td><?= (int) $c['id'] ?></td>
                  <td><i class="bi bi-mortarboard text-amber"></i> <strong><?= e($c['label']) ?></strong></td>
                  <td class="text-muted small" style="max-width:320px"><?= e($c['description']) ?></td>
                  <td><span class="qc-badge badge-medium"><?= (int) $c['student_count'] ?></span></td>
                  <td><span class="qc-badge badge-easy"><?= (int) $c['quiz_count'] ?></span></td>
                  <td><span class="qc-badge <?= $c['status'] === 'active' ? 'badge-pass' : 'badge-fail' ?>"><?= e($c['status']) ?></span></td>
                  <td class="text-end">
                    <button class="btn qc-btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#editClass<?= (int) $c['id'] ?>"><i class="bi bi-pencil"></i></button>
                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this class?')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$classes): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No classes yet. Add the first one.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="createClass" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-body p-4">
        <h5 class="mb-3">New class</h5>
        <div class="row g-3">
          <div class="col-md-7"><label class="form-label">Class name</label><input name="name" class="form-control" placeholder="Class 10" required></div>
          <div class="col-md-5"><label class="form-label">Section <span class="text-muted fw-normal">(optional)</span></label><input name="section" class="form-control" placeholder="A"></div>
          <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
          <div class="col-md-6"><label class="form-label">Status</label>
            <select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select>
          </div>
          <div class="col-md-6"><label class="form-label">Sort order</label><input type="number" name="sort_order" class="form-control" value="0"></div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
          <button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
          <button class="btn qc-btn">Create class</button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php foreach ($classes as $c): ?>
  <div class="modal fade" id="editClass<?= (int) $c['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <form method="post" class="modal-content">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <div class="modal-body p-4">
          <h5 class="mb-3">Edit class</h5>
          <div class="row g-3">
            <div class="col-md-7"><label class="form-label">Class name</label><input name="name" class="form-control" value="<?= e($c['name']) ?>" required></div>
            <div class="col-md-5"><label class="form-label">Section</label><input name="section" class="form-control" value="<?= e($c['section']) ?>"></div>
            <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control"><?= e($c['description']) ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="active" <?= $c['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $c['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
              </select>
            </div>
            <div class="col-md-6"><label class="form-label">Sort order</label><input type="number" name="sort_order" class="form-control" value="<?= (int) $c['sort_order'] ?>"></div>
          </div>
          <p class="text-muted small mt-3 mb-0">Renaming a class automatically updates every student and quiz already assigned to it.</p>
          <div class="d-flex justify-content-end gap-2 mt-3">
            <button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
            <button class="btn qc-btn">Save changes</button>
          </div>
        </div>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>


