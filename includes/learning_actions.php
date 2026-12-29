<?php
require_once __DIR__.'/learning_live.php';
require_once __DIR__.'/quiz_targeting.php';
function ql_question(mysqli $c,array $u,int $id,bool $owner=false): array {
    $x=db_one($c,'SELECT * FROM questions WHERE id=?','i',[$id]);ql_fail((bool)$x,'Question unavailable.');$q=ql_quiz($c,$u,(int)$x['quiz_id'],$owner);
    if(!$owner)ql_fail(ql_released($q),'Only released practice questions may be discussed here.');return [$x,$q];
}
function ql_resource_allowed(mysqli $c,array $u,array $r): bool {
    try{ql_topic($c,$u,(int)$r['category_id']);}catch(DomainException $e){return false;}
    if((int)$u['role_id']===1 || (int)$r['teacher_id']===(int)$u['id'])return true;
    $owner=db_one($c,'SELECT * FROM users WHERE id=?','i',[(int)$r['teacher_id']]);return $owner && ql_scope($owner,$u);
}
function ql_action(mysqli $c,array $u,string $action,array $p): ?string {
    $uid=(int)$u['id'];$staff=ql_staff($u);$admin=(int)$u['role_id']===1;
    switch($action){
    case 'practice_start':
        $topic=empty($p['category_id'])?null:ql_int($p['category_id']);$kind=($p['kind']??'online')==='offline'?'offline':'online';
        $id=ql_practice_start($c,$u,$topic,$kind);return $kind==='offline'?'offline.php?id='.$id:'practice.php?id='.$id;
    case 'task_save':
    case 'task_update':
        throw new DomainException('Study plan tasks have been removed.');
    case 'resource_add':
        ql_fail($staff,'Teacher access required.');$topic=ql_int($p['category_id']??null);ql_topic($c,$u,$topic);$title=ql_text($p['title']??'',3,180);$notes=ql_text($p['notes']??'',0,5000);$url=ql_text($p['url']??'',0,2048);$file=null;$name=null;$mime=null;$size=null;
        if($url!=='')ql_fail(filter_var($url,FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($url,PHP_URL_SCHEME)??''),['https','http'],true) && !parse_url($url,PHP_URL_USER),'Use a public HTTP or HTTPS resource URL.');
        $up=$_FILES['resource']??null;if($up && $up['error']!==UPLOAD_ERR_NO_FILE){
            ql_fail($up['error']===UPLOAD_ERR_OK && is_uploaded_file($up['tmp_name']),'Upload failed.');$size=filesize($up['tmp_name']);ql_fail($size>0 && $size<=5*1024*1024,'Files must be 5 MB or smaller.');
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($up['tmp_name']);ql_fail(in_array($mime,['application/pdf','text/plain'],true),'Upload a PDF or plain text file.');
            if($mime==='application/pdf')ql_fail(file_get_contents($up['tmp_name'],false,null,0,5)==='%PDF-','Invalid PDF.');
            $file=bin2hex(random_bytes(24)).($mime==='application/pdf'?'.pdf':'.txt');$name=mb_substr(basename($up['name']),0,180);$dir=qs_private_dir().'/resources';if(!is_dir($dir))mkdir($dir,0700,true);
            ql_fail(move_uploaded_file($up['tmp_name'],$dir.'/'.$file),'Unable to store this file.');chmod($dir.'/'.$file,0600);
        }
        ql_fail($file || $url || $notes,'Add notes, a link, or a file.');
        try{db_exec($c,'INSERT INTO learning_resources(category_id,teacher_id,title,notes,url,stored_file,original_name,mime,file_size) VALUES(?,?,?,?,?,?,?,?,?)','iissssssi',[$topic,$uid,$title,$notes,$url?:null,$file,$name,$mime,$size]);}catch(Throwable $e){if($file)@unlink(qs_private_dir().'/resources/'.$file);throw $e;}break;
    case 'resource_hide':
        $r=db_one($c,'SELECT * FROM learning_resources WHERE id=?','i',[ql_int($p['id']??null)]);ql_fail($r && $staff && ($admin || (int)$r['teacher_id']===$uid),'Resource unavailable.');db_exec($c,'UPDATE learning_resources SET active=0 WHERE id=?','i',[(int)$r['id']]);break;
    case 'doubt_add':
        ql_fail((int)$u['role_id']===3,'Student access required.');$topic=ql_int($p['category_id']??null);ql_topic($c,$u,$topic);$qid=empty($p['question_id'])?null:ql_int($p['question_id']);$quizId=empty($p['quiz_id'])?null:ql_int($p['quiz_id']);$teacher=ql_int($p['teacher_id']??null);
        if($quizId){$selectedQuiz=ql_quiz($c,$u,$quizId);ql_fail(ql_released($selectedQuiz),'Only released practice quizzes may be discussed here.');ql_fail((int)$selectedQuiz['category_id']===$topic,'Quiz and topic do not match.');$teacher=(int)$selectedQuiz['created_by'];}
        if($qid){[$question,$quiz]=ql_question($c,$u,$qid);ql_fail((int)$quiz['category_id']===$topic,'Question and topic do not match.');ql_fail(!$quizId || (int)$quiz['id']===$quizId,'Question does not belong to the selected quiz.');$teacher=(int)$quiz['created_by'];}
        $t=db_one($c,'SELECT * FROM users WHERE id=? AND role_id IN (1,2) AND account_status="approved"','i',[$teacher]);ql_fail($t && ql_scope($t,$u),'Choose a teacher assigned to your class.');
        $message=ql_text($p['message']??'',10,3000);db_exec($c,'INSERT INTO learning_doubts(user_id,teacher_id,category_id,question_id,message) VALUES(?,?,?,?,?)','iiiis',[$uid,$teacher,$topic,$qid,$message]);
        notify_user($c,$teacher,'Student needs help','A student asked for help with a learning topic.',base_url('learning/index.php?tab=doubts'));break;
    case 'doubt_reply':
        $d=db_one($c,'SELECT * FROM learning_doubts WHERE id=?','i',[ql_int($p['id']??null)]);ql_fail($d && $staff && ($admin || (int)$d['teacher_id']===$uid),'Doubt unavailable.');ql_student($c,$u,(int)$d['user_id']);
        $reply=ql_text($p['response']??'',3,5000);db_exec($c,'UPDATE learning_doubts SET response=?,state="answered" WHERE id=?','si',[$reply,(int)$d['id']]);notify_user($c,(int)$d['user_id'],'Your teacher replied','Open your question to read the reply.',base_url('learning/index.php?tab=doubts'));break;
    case 'doubt_resolve':
        db_exec($c,'UPDATE learning_doubts SET state="resolved" WHERE id=? AND user_id=? AND state="answered"','ii',[ql_int($p['id']??null),$uid]);break;
    case 'release_quiz':
        $q=ql_quiz($c,$u,ql_int($p['quiz_id']??null),true);$on=ql_int($p['enabled']??null,0,1);ql_fail(!$on || empty($q['is_scheduled']),'Scheduled exams cannot be released for practice.');
        db_exec($c,'UPDATE quizzes SET learning_enabled=? WHERE id=?','ii',[$on,(int)$q['id']]);break;
    case 'alert_review':
        ql_fail($staff,'Teacher access required.');$r=db_one($c,'SELECT * FROM learning_alerts WHERE id=?','i',[ql_int($p['id']??null)]);ql_fail((bool)$r,'Alert unavailable.');ql_student($c,$u,(int)$r['user_id']);
        $state=$p['state']??'';ql_fail(in_array($state,['reviewed','resolved'],true),'Invalid alert state.');db_exec($c,'UPDATE learning_alerts SET state=?,reviewed_by=?,note=? WHERE id=?','sisi',[$state,$uid,ql_text($p['note']??'',3,1000),(int)$r['id']]);break;
    case 'settings':
        ql_fail($admin,'Administrator access required.');qs_require_stepup();db_exec($c,'UPDATE learning_settings SET enabled=?,passing_percent=?,daily_limit=?,updated_by=? WHERE id=1','iiii',[ql_int($p['enabled']??null,0,1),ql_int($p['passing_percent']??null,1,100),ql_int($p['daily_limit']??null,1,30),$uid]);break;
    case 'live_quiz_create':
        ql_fail($staff,'Teacher access required.');
        $category=ql_int($p['category_id']??null);ql_topic($c,$u,$category);
        $title=ql_text($p['title']??'',3,180);$question=ql_text($p['question_text']??'',5,3000);
        $options=[];foreach(['a','b','c','d'] as $letter)$options[$letter]=ql_text($p['option_'.$letter]??'',1,500);
        $correct=strtoupper(ql_text($p['correct_option']??'',1,1));ql_fail(in_array($correct,['A','B','C','D'],true),'Choose the correct option.');
        $difficulty=$p['difficulty']??'Medium';ql_fail(in_array($difficulty,['Easy','Medium','Hard'],true),'Choose a valid difficulty.');
        $marks=ql_int($p['marks']??1,1,100);$current=$u;
        $targetClass=ql_text($p['class']??'',1,60);
        ql_fail(qc_validate_quiz_target($c,$u,$targetClass), 'Select an active target class. Your account must have a college and department.');
        $quizId=db_exec($c,'INSERT INTO quizzes (created_by,category_id,title,description,difficulty,class,timer_minutes,pass_percentage,total_marks,status,learning_enabled,is_scheduled,created_at) VALUES (?,?,?,?,?,?,30,40,?,"active",1,0,NOW())','iissssi',[(int)$current['id'],$category,$title,'Live classroom practice quiz',$difficulty,$targetClass,$marks]);
        db_exec($c,'UPDATE quizzes SET college_id=?,department_id=? WHERE id=?','iii',[(int)$u['college_id'],(int)$u['department_id'],$quizId]);
        db_exec($c,'INSERT INTO questions (quiz_id,question_text,option_a,option_b,option_c,option_d,correct_option,explanation,marks,negative_marks) VALUES (?,?,?,?,?,?,?,?,?,?)','isssssssii',[$quizId,$question,$options['a'],$options['b'],$options['c'],$options['d'],$correct,'',$marks,0]);
        break;
    case 'live_quiz_release':
        ql_fail($staff,'Teacher access required.');
        $releaseQuiz=ql_quiz($c,$u,ql_int($p['quiz_id']??null),true);
        ql_fail(empty($releaseQuiz['is_scheduled']),'Scheduled quizzes cannot be used for practice.');
        ql_fail($releaseQuiz['status']==='active','Activate the quiz before releasing it for practice.');
        ql_fail((int)db_scalar($c,'SELECT COUNT(*) FROM questions WHERE quiz_id=?','i',[(int)$releaseQuiz['id']])>0,'Add questions before releasing the quiz.');
        db_exec($c,'UPDATE quizzes SET learning_enabled=1 WHERE id=?','i',[(int)$releaseQuiz['id']]);
        break;
    case 'live_create':return 'classroom.php?id='.ql_live_create($c,$u,ql_int($p['quiz_id']??null),ql_int($p['seconds']??null,20,180));
    case 'live_join':qc_rate_limit($c,'classroom_join:'.$uid,12,900);return 'classroom.php?id='.ql_live_join($c,$u,strtoupper(ql_text($p['code']??'',6,6)));
    case 'live_control':ql_live_control($c,$u,ql_int($p['id']??null),ql_text($p['control']??'',1,10),ql_int($p['index']??0,0,30));return 'classroom.php?id='.(int)$p['id'];
    case 'live_member_decide':ql_live_member_decide($c,$u,ql_int($p['id']??null),ql_int($p['student_id']??null),ql_text($p['decision']??'',1,12));return 'classroom.php?id='.(int)$p['id'];
    case 'review_request':
        ql_fail((int)$u['role_id']===3,'Student access required.');$r=db_one($c,'SELECT * FROM results WHERE id=? AND user_id=?','ii',[ql_int($p['result_id']??null),$uid]);ql_fail((bool)$r,'Result unavailable.');
        db_exec($c,'INSERT IGNORE INTO result_reviews(result_id,user_id,reason) VALUES(?,?,?)','iis',[(int)$r['id'],$uid,ql_text($p['reason']??'',10,3000)]);break;
    case 'review_propose':
        ql_fail($staff,'Teacher access required.');$c->begin_transaction();try{
            $v=db_one($c,'SELECT * FROM result_reviews WHERE id=? FOR UPDATE','i',[ql_int($p['id']??null)]);ql_fail($v && $v['state']==='requested','Review no longer accepts re-evaluation.');
            $r=db_one($c,'SELECT * FROM results WHERE id=? FOR UPDATE','i',[(int)$v['result_id']]);$q=ql_quiz($c,$u,(int)$r['quiz_id'],true);ql_student($c,$u,(int)$v['user_id']);
            $decision = ($p['decision'] ?? 'approve') === 'reject' ? 'reject' : 'approve';
            $note = ql_text($p['note']??'',5,3000);
            $before=json_encode(['score'=>(int)$r['score'],'percentage'=>(float)$r['percentage'],'status'=>$r['status']],JSON_THROW_ON_ERROR);
            if ($decision === 'approve') {
                $score=ql_int($p['score']??null,0,max(0,(int)$r['total_marks']));
                $percent=$r['total_marks']>0?round(100*$score/(int)$r['total_marks'],2):0;
                $status=$percent>=(int)$q['pass_percentage']?'PASS':'FAIL';
                $after=['score'=>$score,'percentage'=>$percent,'status'=>$status];
                db_exec($c,'UPDATE results SET score=?,percentage=?,status=?,is_reviewed=1 WHERE id=?','idsi',[$score,$percent,$status,(int)$r['id']]);
                db_exec($c,'UPDATE result_reviews SET state="approved",proposed_by=?,decided_by=?,proposed_score=?,before_json=?,after_json=?,decision_note=? WHERE id=?','iiisssi',[$uid,$uid,$score,$before,json_encode($after),$note,(int)$v['id']]);
                qs_audit($c,$uid,'result_reevaluated_by_teacher',['review'=>(int)$v['id'],'before'=>json_decode($before,true),'after'=>$after]);
                notify_user($c,(int)$v['user_id'],'Result re-evaluated','Your teacher updated your score to '.$score.'/'.(int)$r['total_marks'].'.',base_url('result.php?id='.(int)$r['id']),'success');
            } else {
                db_exec($c,'UPDATE result_reviews SET state="rejected",proposed_by=?,decided_by=?,before_json=?,decision_note=? WHERE id=?','iissi',[$uid,$uid,$before,$note,(int)$v['id']]);
                qs_audit($c,$uid,'result_reevaluation_rejected',['review'=>(int)$v['id'],'note'=>$note]);
                notify_user($c,(int)$v['user_id'],'Result review rejected','Your teacher reviewed and kept your original score. Note: '.$note,base_url('learning/index.php?tab=reviews'),'info');
            }
            $c->commit();
        }catch(Throwable $e){$c->rollback();throw $e;}break;
    case 'review_decide':
        ql_fail($admin,'Administrator access required.');qs_require_stepup();$c->begin_transaction();try{
            $v=db_one($c,'SELECT * FROM result_reviews WHERE id=? FOR UPDATE','i',[ql_int($p['id']??null)]);ql_fail($v && in_array($v['state'],['requested','proposed'],true),'Review is already closed.');
            ql_fail((int)$v['proposed_by']!==$uid && (int)$v['user_id']!==$uid,'A different administrator must decide this request.');
            $approve=($p['decision']??'')==='approve';$note=ql_text($p['note']??'',10,3000);$after=null;
            if($approve){ql_fail($v['state']==='proposed','A teacher proposal is required first.');$r=db_one($c,'SELECT * FROM results WHERE id=? FOR UPDATE','i',[(int)$v['result_id']]);$before=json_decode($v['before_json'],true,512,JSON_THROW_ON_ERROR);
                ql_fail((int)$r['score']===$before['score'] && (float)$r['percentage']===(float)$before['percentage'] && $r['status']===$before['status'],'Result changed since the proposal. Do not overwrite it.');
                $q=ql_quiz($c,$u,(int)$r['quiz_id']);$percent=$r['total_marks']>0?round(100*(int)$v['proposed_score']/(int)$r['total_marks'],2):0;$status=$percent>=(int)$q['pass_percentage']?'PASS':'FAIL';$after=['score'=>(int)$v['proposed_score'],'percentage'=>$percent,'status'=>$status];
                db_exec($c,'UPDATE results SET score=?,percentage=?,status=? WHERE id=?','idsi',[$after['score'],$percent,$status,(int)$r['id']]);
            }
            db_exec($c,'UPDATE result_reviews SET state=?,decided_by=?,after_json=?,decision_note=CONCAT(COALESCE(decision_note,""),"\nDecision: ",?) WHERE id=?','sissi',[$approve?'approved':'rejected',$uid,$after?json_encode($after):null,$note,(int)$v['id']]);
            qs_audit($c,$uid,$approve?'result_correction_approved':'result_correction_rejected',['review'=>(int)$v['id'],'after'=>$after,'note'=>$note]);$c->commit();
            notify_user($c,(int)$v['user_id'],'Result review updated','An administrator decided your result review.',base_url('learning/index.php?tab=reviews'));
        }catch(Throwable $e){$c->rollback();throw $e;}break;
    case 'stepup':qs_stepup($c,$u,ql_text($p['password']??'',1,1024));break;
    case 'session_revoke':
        qs_require_stepup();$id=ql_int($p['id']??null);$r=db_one($c,'SELECT * FROM user_sessions WHERE id=? AND user_id=?','ii',[$id,$uid]);ql_fail((bool)$r,'Session unavailable.');
        db_exec($c,'UPDATE user_sessions SET revoked_at=NOW() WHERE id=?','i',[$id]);qs_event($c,$uid,'session_revoked','Session '.$id.' revoked.');
        if(hash_equals($r['token_hash'],hash('sha256',$_SESSION['session_inventory_token']??'')))db_exec($c,'UPDATE users SET device_token=NULL WHERE id=?','i',[$uid]);break;
    case 'session_revoke_others':
        qs_require_stepup();db_exec($c,'UPDATE user_sessions SET revoked_at=NOW() WHERE user_id=? AND token_hash<>? AND revoked_at IS NULL','is',[$uid,hash('sha256',$_SESSION['session_inventory_token']??'')]);qs_event($c,$uid,'sessions_revoked','Other sessions revoked.');break;
    case 'security_review':
        ql_fail($admin,'Administrator access required.');db_exec($c,'UPDATE security_events SET state="reviewed",reviewed_by=?,review_note=? WHERE id=?','isi',[$uid,ql_text($p['note']??'',3,1000),ql_int($p['id']??null)]);break;
    case 'verify_audit':
        ql_fail($admin,'Administrator access required.');$_SESSION['audit_verification']=qs_verify_audit($c);break;
    case 'privacy_request':
        $kind=$p['kind']??'';ql_fail(in_array($kind,['export','deletion'],true),'Invalid request type.');
        db_exec($c,'INSERT INTO privacy_requests(user_id,kind,reason) VALUES(?,?,?)','iss',[$uid,$kind,ql_text($p['reason']??'',10,1000)]);break;
    case 'privacy_review':
        ql_fail($admin,'Administrator access required.');qs_require_stepup();$state=$p['state']??'';ql_fail(in_array($state,['reviewed','completed','declined'],true),'Invalid request state.');
        db_exec($c,'UPDATE privacy_requests SET state=?,reviewed_by=?,note=? WHERE id=?','sisi',[$state,$uid,ql_text($p['note']??'',10,1000),ql_int($p['id']??null)]);break;
    default:throw new DomainException('Unknown action.');
    }
    audit_log($c,'LEARNING_'.strtoupper($action),$uid);return null;
}
