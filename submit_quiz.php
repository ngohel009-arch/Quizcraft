<?php
require_once __DIR__.'/includes/auth.php';
require_role('Student');
require_once __DIR__.'/includes/quiz_attempts.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit;}
csrf_verify();
try {
    $resultId=qc_finish_attempt($conn,(int)current_user()['id'],(int)($_POST['attempt_id']??0),is_array($_POST['answers']??null)?$_POST['answers']:[],(string)($_POST['submit_source']??'manual'));
    redirect(base_url('result.php?id='.$resultId));
}catch(InvalidArgumentException $e){set_flash('warning',$e->getMessage());redirect(base_url('quizzes.php'));}
