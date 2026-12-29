<?php if(!isset($u)){http_response_code(403);exit;}
if(!ql_staff($u)){
 $teachers=array_filter(db_all($conn,'SELECT * FROM users WHERE role_id IN (1,2) AND account_status="approved" ORDER BY name'),fn($t)=>ql_scope($t,$u));
 $helpQuizzes=[];
 foreach(db_all($conn,'SELECT * FROM quizzes WHERE learning_enabled=1 AND status="active" AND is_scheduled=0 ORDER BY title') as $quiz){
  if(!is_student_eligible_for_quiz($u,$quiz))continue;
  $questions=db_all($conn,'SELECT id,question_text FROM questions WHERE quiz_id=? ORDER BY id LIMIT 200','i',[(int)$quiz['id']]);
  if($questions)$helpQuizzes[(int)$quiz['id']]=['title'=>$quiz['title'],'category_id'=>(int)$quiz['category_id'],'created_by'=>(int)$quiz['created_by'],'questions'=>$questions];
 }
 echo '<section class="ql-card"><h2>I don’t understand this topic</h2><p class="ql-meta">Choose the quiz and question you need help with, if applicable.</p>';ql_form('doubt_add');ql_select('category_id','Topic',array_column(ql_topics($conn,$u),'name','id'));ql_select('teacher_id','Responsible teacher',array_column($teachers,'name','id'));
 echo '<label class="form-label" for="helpQuiz">Quiz (optional)</label><select class="form-select" id="helpQuiz" name="quiz_id"><option value="">Choose a quiz</option>';
 foreach($helpQuizzes as $id=>$quiz)echo '<option value="'.$id.'">'.e($quiz['title']).'</option>';
 echo '</select><label class="form-label mt-3" for="helpQuestion">Question (optional)</label><select class="form-select" id="helpQuestion" name="question_id" disabled><option value="">Choose a quiz first</option></select>';
 ql_area('message','What have you tried? What is confusing?');ql_submit('Ask for help');echo '</section>';
 echo '<script>const helpQuizData='.json_encode($helpQuizzes,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';const helpQuiz=document.getElementById("helpQuiz");const helpQuestion=document.getElementById("helpQuestion");helpQuiz.addEventListener("change",function(){const quiz=helpQuizData[this.value];helpQuestion.replaceChildren();if(!quiz){helpQuestion.disabled=true;helpQuestion.add(new Option("Choose a quiz first",""));return;}helpQuestion.disabled=false;helpQuestion.add(new Option("Any question in this quiz",""));quiz.questions.forEach(function(question){const text=question.question_text.replace(/\\s+/g," ").trim();helpQuestion.add(new Option("Question #"+question.id+": "+(text.length>100?text.slice(0,100)+"…":text),question.id));});});</script>';
}
$rows=(int)$u['role_id']===1?db_all($conn,'SELECT d.*,u.name,q.title AS quiz_title FROM learning_doubts d JOIN users u ON u.id=d.user_id LEFT JOIN questions x ON x.id=d.question_id LEFT JOIN quizzes q ON q.id=x.quiz_id ORDER BY d.id DESC LIMIT 200'):db_all($conn,'SELECT d.*,u.name,q.title AS quiz_title FROM learning_doubts d JOIN users u ON u.id=d.user_id LEFT JOIN questions x ON x.id=d.question_id LEFT JOIN quizzes q ON q.id=x.quiz_id WHERE '.(ql_staff($u)?'d.teacher_id':'d.user_id').'=? ORDER BY d.id DESC LIMIT 100','i',[(int)$u['id']]);$shown=0;
foreach($rows as $d){try{ql_student($conn,$u,(int)$d['user_id']);}catch(DomainException $e){continue;}$shown++;echo '<article class="ql-card"><h2>'.e($d['name']).' <span class="badge text-bg-secondary">'.e($d['state']).'</span></h2><p>'.nl2br(e($d['message'])).'</p><p class="ql-meta">'.e($d['created_at']).($d['quiz_title']?' · '.e($d['quiz_title']):'').($d['question_id']?' · Question #'.(int)$d['question_id']:'').'</p>';if($d['response'])echo '<blockquote class="ql-reply">'.nl2br(e($d['response'])).'</blockquote>';
 if(ql_staff($u)){ql_form('doubt_reply',['id'=>$d['id']]);ql_area('response','Teacher response',$d['response']??'',5000);ql_submit('Send response');}elseif($d['state']==='answered'){ql_form('doubt_resolve',['id'=>$d['id']]);ql_submit('This helped — resolve');}echo '</article>';
}if(!$shown)ql_empty('No questions yet. Asking for help is part of learning.');
