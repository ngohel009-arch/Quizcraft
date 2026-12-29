<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/portal.php';
require_role_portal('Super Admin');
if (!has_permission('manage_academic') && !has_permission('manage_departments') && !is_admin()) { require_permission('manage_academic'); }

$me = current_user();
$isSuper = is_admin();
$collegeFilter = $isSuper ? (int)($_GET['college_id'] ?? 0) : (int)($me['college_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $cid = $isSuper ? (int)($_POST['college_id'] ?? 0) : (int)($me['college_id'] ?? 0);

    if ($action === 'add_course' && $cid > 0) {
        $dept = (int)($_POST['department_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $sems = max(1, (int)($_POST['duration_semesters'] ?? 6));
        if ($name && $dept) {
            db_exec($conn, 'INSERT INTO courses (college_id, department_id, name, code, duration_semesters) VALUES (?,?,?,?,?)', 'iissi', [$cid, $dept, $name, $code, $sems]);
            set_flash('success', 'Course created.');
        }
    } elseif ($action === 'add_semester') {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $num = max(1, (int)($_POST['number'] ?? 1));
        $course = db_one($conn, 'SELECT * FROM courses WHERE id=?', 'i', [$courseId]);
        if ($course && $name) {
            if (!$isSuper && (int)$course['college_id'] !== (int)$me['college_id']) {
                set_flash('danger', 'Access Denied.');
            } else {
                db_exec($conn, 'INSERT INTO semesters (college_id, course_id, name, number) VALUES (?,?,?,?)', 'iisi', [(int)$course['college_id'], $courseId, $name, $num]);
                set_flash('success', 'Semester created.');
            }
        }
    } elseif ($action === 'add_subject') {
        $cid2 = $isSuper ? (int)($_POST['college_id'] ?? $cid) : $cid;
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $semId = (int)($_POST['semester_id'] ?? 0) ?: null;
        $dept = (int)($_POST['department_id'] ?? 0) ?: null;
        if ($name && $cid2) {
            db_exec($conn, 'INSERT INTO subjects (college_id, department_id, semester_id, name, code) VALUES (?,?,?,?,?)', 'iiiss', [$cid2, $dept, $semId, $name, $code]);
            set_flash('success', 'Subject created.');
        }
    }
    redirect(base_url('superadmin/academic/index.php' . ($collegeFilter ? '?college_id='.$collegeFilter : '')));
}

$colleges = $isSuper ? db_all($conn, 'SELECT id, name FROM colleges ORDER BY name') : [];
$depts = $collegeFilter
    ? db_all($conn, 'SELECT id, name FROM departments WHERE college_id=? ORDER BY name', 'i', [$collegeFilter])
    : db_all($conn, 'SELECT id, name, college_id FROM departments ORDER BY name');
$courses = $collegeFilter
    ? db_all($conn, 'SELECT c.*, d.name AS dept_name FROM courses c LEFT JOIN departments d ON d.id=c.department_id WHERE c.college_id=? ORDER BY c.id DESC', 'i', [$collegeFilter])
    : db_all($conn, 'SELECT c.*, d.name AS dept_name FROM courses c LEFT JOIN departments d ON d.id=c.department_id ORDER BY c.id DESC LIMIT 50');
$semesters = $collegeFilter
    ? db_all($conn, 'SELECT s.*, co.name AS course_name FROM semesters s JOIN courses co ON co.id=s.course_id WHERE s.college_id=? ORDER BY s.number', 'i', [$collegeFilter])
    : db_all($conn, 'SELECT s.*, co.name AS course_name FROM semesters s JOIN courses co ON co.id=s.course_id ORDER BY s.id DESC LIMIT 50');
$subjects = $collegeFilter
    ? db_all($conn, 'SELECT * FROM subjects WHERE college_id=? ORDER BY id DESC', 'i', [$collegeFilter])
    : db_all($conn, 'SELECT * FROM subjects ORDER BY id DESC LIMIT 50');

$page_title = 'Academic Structure';
include __DIR__ . '/../../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/../_sidebar.php'; ?>
        <main class="qc-admin-main">
            <h3 class="mb-3">Academic Structure</h3>
            <p class="text-muted">College &rarr; Department &rarr; Course &rarr; Semester &rarr; Division &rarr; Subject &rarr; Module</p>


<?php if ($isSuper): ?>
<form method="get" class="mb-3">
  <select name="college_id" class="form-select w-auto d-inline-block" onchange="this.form.submit()">
    <option value="0">All colleges</option>
    <?php foreach ($colleges as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= $collegeFilter===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
</form>
<?php endif; ?>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
      <h5>Add Course</h5>
      <form method="post" class="row g-2">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_course">
        <?php if ($isSuper): ?>
        <div class="col-12"><select name="college_id" class="form-select" required>
          <?php foreach ($colleges as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $collegeFilter===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
        <?php else: ?><input type="hidden" name="college_id" value="<?= (int)$me['college_id'] ?>"><?php endif; ?>
        <div class="col-12"><select name="department_id" class="form-select" required>
          <option value="">Department</option>
          <?php foreach ($depts as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-6"><input name="name" class="form-control" placeholder="Course name" required></div>
        <div class="col-3"><input name="code" class="form-control" placeholder="Code"></div>
        <div class="col-3"><input name="duration_semesters" type="number" min="1" value="6" class="form-control" title="Semesters"></div>
        <div class="col-12"><button class="btn btn-sm btn-primary">Create course</button></div>
      </form>
    </div></div>

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
      <h5>Add Semester</h5>
      <form method="post" class="row g-2">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_semester">
        <div class="col-12"><select name="course_id" class="form-select" required>
          <option value="">Course</option>
          <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-8"><input name="name" class="form-control" placeholder="Semester 1" required></div>
        <div class="col-4"><input name="number" type="number" min="1" value="1" class="form-control"></div>
        <div class="col-12"><button class="btn btn-sm btn-primary">Create semester</button></div>
      </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body">
      <h5>Add Subject</h5>
      <form method="post" class="row g-2">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_subject">
        <?php if ($isSuper): ?><input type="hidden" name="college_id" value="<?= (int)$collegeFilter ?>"><?php endif; ?>
        <div class="col-6"><input name="name" class="form-control" placeholder="Subject name" required></div>
        <div class="col-3"><input name="code" class="form-control" placeholder="Code"></div>
        <div class="col-3"><button class="btn btn-sm btn-primary w-100">Add</button></div>
      </form>
    </div></div>
  </div>

  <div class="col-md-6">
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
      <h5>Courses</h5>
      <ul class="list-group list-group-flush">
        <?php foreach ($courses as $c): ?>
          <li class="list-group-item px-0 d-flex justify-content-between"><span><?= e($c['name']) ?> <small class="text-muted">(<?= e($c['dept_name']??'') ?>)</small></span><span class="badge bg-secondary"><?= (int)$c['duration_semesters'] ?> sem</span></li>
        <?php endforeach; ?>
        <?php if (!$courses): ?><li class="list-group-item px-0 text-muted">No courses yet. Run migration then add courses.</li><?php endif; ?>
      </ul>
    </div></div>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
      <h5>Semesters</h5>
      <ul class="list-group list-group-flush">
        <?php foreach ($semesters as $s): ?>
          <li class="list-group-item px-0"><?= e($s['course_name']) ?> - <?= e($s['name']) ?></li>
        <?php endforeach; ?>
        <?php if (!$semesters): ?><li class="list-group-item px-0 text-muted">No semesters yet.</li><?php endif; ?>
      </ul>
    </div></div>
    <div class="card border-0 shadow-sm"><div class="card-body">
      <h5>Subjects</h5>
      <ul class="list-group list-group-flush">
        <?php foreach ($subjects as $s): ?>
          <li class="list-group-item px-0"><?= e($s['name']) ?> <?= $s['code']?'('.e($s['code']).')':'' ?></li>
        <?php endforeach; ?>
        <?php if (!$subjects): ?><li class="list-group-item px-0 text-muted">No subjects yet.</li><?php endif; ?>
      </ul>
    </div></div>
  </div>
</div>
</main>
</div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

