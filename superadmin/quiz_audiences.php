<?php
require_once __DIR__.'/../includes/auth.php';
require_admin();
require_once __DIR__.'/../includes/quiz_targeting.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verify();
    $qid=(int)($_POST['quiz_id']??0);
    $owner=(int)($_POST['teacher_id']??0);
    $class=trim($_POST['class']??'');
    $teacher=db_one($conn,'SELECT * FROM users WHERE id=? AND role_id=2 AND account_status="approved"','i',[$owner]);
    if (!$teacher || !qc_validate_quiz_target($conn,$teacher,$class)) {
        set_flash('danger','Choose an approved teacher with a department and an active class.');
    } else {
        $conn->begin_transaction();
        try {
            $quiz=db_one($conn,'SELECT * FROM quizzes WHERE id=? FOR UPDATE','i',[$qid]);
            if (!$quiz) throw new InvalidArgumentException('Quiz not found.');
            if ((int)db_scalar($conn,'SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id=? AND status="in_progress"','i',[$qid])) throw new InvalidArgumentException('Wait until active attempts finish before changing the audience.');
            // Repair metadata only. Previously recorded answers and scores remain intact.
            db_exec($conn,'UPDATE quizzes SET created_by=?,college_id=?,department_id=?,class=?,target_semester=IF(is_scheduled=1,?,NULL),semester_id=NULL,subject_id=NULL,status="inactive" WHERE id=?','iiissi',[$owner,$teacher['college_id'],$teacher['department_id'],$class,$class,$qid]);
            audit_log($conn,'QUIZ_AUDIENCE_UPDATED',(int)current_user()['id'],'quiz',$qid,'Explicit owner, department and class assignment; saved as draft');
            $conn->commit();
            set_flash('success','Audience saved as a draft. Review the quiz and publish it from All Quizzes.');
        } catch (InvalidArgumentException $e) {$conn->rollback();set_flash('danger',$e->getMessage());}
        catch (Throwable $e) {$conn->rollback();throw $e;}
    }
    redirect(base_url('superadmin/quiz_audiences.php'));
}
$quizzes=db_all($conn,'SELECT q.*,u.name AS owner_name,d.name AS department_name FROM quizzes q LEFT JOIN users u ON u.id=q.created_by LEFT JOIN departments d ON d.id=q.department_id ORDER BY q.id DESC');
$teachers=db_all($conn,'SELECT u.*,d.name AS department_name,c.name AS college_name FROM users u JOIN departments d ON d.id=u.department_id AND d.college_id=u.college_id JOIN colleges c ON c.id=u.college_id WHERE u.role_id=2 AND u.account_status="approved" AND d.status="active" AND c.status="active" ORDER BY c.name,d.name,u.name');
$classes=class_list();
$page_title='Quiz audiences';include __DIR__.'/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4"><div class="qc-admin-wrap">
<?php include __DIR__.'/_sidebar.php'; ?><div class="qc-admin-main">
<div class="mb-4"><h2>Quiz audiences</h2><p class="text-muted">Assign each quiz to its creator and target semester/class so the right students see it safely.</p></div>
<div class="qc-card p-4 mb-4 border-info border-opacity-25">
  <h5 class="fw-bold text-info mb-2"><i class="bi bi-info-circle-fill me-2"></i>What is Quiz Audiences &amp; Why Is It Used?</h5>
  <p class="small text-muted mb-2">Every quiz in QuizCraft belongs to one <strong>Teacher (College + Department)</strong> and one <strong>Target Class / Semester</strong> (for example <code>Sem 5</code>).</p>
  <ul class="small text-muted mb-0 ps-3">
    <li><strong>Fixes invisible/imported quizzes:</strong> If an older quiz has no teacher, department, or says <em>Audience required</em>, students cannot see or start it until you link the teacher and class here.</li>
    <li><strong>Prevents cross-department leaks:</strong> Only students enrolled in that exact college, department, and semester/class can access the quiz.</li>
    <li><strong>Non-destructive:</strong> Saving updates only the quiz assignment (saved as Draft so you can publish from <em>All Quizzes</em>); past student marks and attempts stay 100% intact.</li>
  </ul>
</div>
<?php foreach ($quizzes as $q): $incomplete=empty($q['created_by'])||empty($q['college_id'])||empty($q['department_id'])||empty($q['class'])||$q['class']==='All'; ?>
<section class="qc-card p-4 mb-3"><div class="d-flex flex-wrap justify-content-between gap-2"><h5><?= e($q['title']) ?></h5><span class="badge <?= $incomplete?'bg-warning text-dark':'bg-secondary' ?>"><?= $incomplete?'Audience required':e($q['status']) ?></span></div>
<p class="small text-muted">#<?= (int)$q['id'] ?> · <?= e($q['owner_name']?:'No creator') ?> · <?= e($q['department_name']?:'No department') ?> · <?= e($q['class']?:'No class') ?></p>
<form method="post" class="row g-3 align-items-end"><?= csrf_field() ?><input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>">
<div class="col-lg-6"><label class="form-label" for="owner<?= (int)$q['id'] ?>">Creator · department · college</label><select id="owner<?= (int)$q['id'] ?>" name="teacher_id" class="form-select" required><option value="">Select teacher</option><?php foreach($teachers as $t): ?><option value="<?= (int)$t['id'] ?>" <?= (int)$q['created_by']===(int)$t['id']?'selected':'' ?>><?= e($t['name'].' · '.$t['department_name'].' · '.$t['college_name']) ?></option><?php endforeach; ?></select></div>
<div class="col-lg-3"><label class="form-label" for="class<?= (int)$q['id'] ?>">Target class / section</label><select id="class<?= (int)$q['id'] ?>" name="class" class="form-select" required><option value="">Select class</option><?php foreach($classes as $cl): ?><option <?= $q['class']===$cl?'selected':'' ?>><?= e($cl) ?></option><?php endforeach; ?></select></div>
<div class="col-lg-3"><button class="btn qc-btn w-100">Save audience as draft</button></div></form></section>
<?php endforeach; if (!$quizzes): ?><div class="qc-card p-4">No quizzes yet. Create one from Quiz Studio.</div><?php endif; ?>
</div></div></div><?php include __DIR__.'/../includes/footer.php'; ?>
