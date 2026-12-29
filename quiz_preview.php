<?php
require_once __DIR__.'/includes/auth.php';require_login();
$u=current_user();$q=db_one($conn,'SELECT * FROM quizzes WHERE id=?','i',[(int)($_GET['id']??0)]);
if (!$q || !in_array((int)$u['role_id'],[1,2],true) || !is_student_eligible_for_quiz($u,$q)){http_response_code(403);exit('This quiz is not available to your account.');}
$questions=db_all($conn,'SELECT * FROM questions WHERE quiz_id=? ORDER BY id','i',[(int)$q['id']]);
$page_title='Preview quiz';include __DIR__.'/includes/header.php';
?>
<div class="container py-4"><h1><?= e($q['title']) ?></h1><p class="text-muted">Creator preview · <?= e($q['class']) ?> · <?= (int)$q['timer_minutes'] ?> minutes</p><div class="alert alert-info">This preview does not create a student attempt or result.</div>
<?php foreach($questions as $i=>$question): ?><section class="qc-card p-4 mb-3"><h5><?= $i+1 ?>. <?= e($question['question_text']) ?></h5><?php foreach(['A','B','C','D'] as $letter): ?><div class="border rounded p-3 mt-2 <?= $letter===$question['correct_option']?'border-success':'' ?>"><?= $letter ?>. <?= e($question['option_'.strtolower($letter)]) ?><?= $letter===$question['correct_option']?' ✓':'' ?></div><?php endforeach; ?></section><?php endforeach; if(!$questions): ?><p>No questions yet. Add questions before publishing.</p><?php endif; ?>
<a class="btn qc-btn" href="<?= e(base_url((int)$u['role_id']===2?'teacher/quizzes.php':'superadmin/admin_quizzes.php')) ?>">Back to quizzes</a></div>
<?php include __DIR__.'/includes/footer.php'; ?>
