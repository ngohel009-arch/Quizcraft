<?php
require_once __DIR__.'/learning.php';
function ql_live_create(mysqli $c,array $u,int $qid,int $seconds): int {
    $q=ql_quiz($c,$u,$qid,true);ql_fail(ql_released($q),'Release an unscheduled quiz for practice before hosting it.');ql_fail($seconds>=20 && $seconds<=180,'Choose 20–180 seconds per question.');
    $qs=db_all($c,'SELECT id,question_text,option_a,option_b,option_c,option_d,correct_option,explanation FROM questions WHERE quiz_id=? ORDER BY id LIMIT 30','i',[$qid]);ql_fail(count($qs)>0,'Add questions first.');
    ql_fail((int)db_scalar($c,'SELECT COUNT(*) FROM live_rooms WHERE teacher_id=? AND state<>"closed" AND expires_at>NOW()','i',[(int)$u['id']])<5,'Close an existing classroom before creating another.');
    for($try=0;$try<5;$try++)try{return db_exec($c,'INSERT INTO live_rooms(teacher_id,quiz_id,join_code,questions_json,seconds_per_question,expires_at) VALUES(?,?,?,?,?,DATE_ADD(NOW(),INTERVAL 4 HOUR))','iissi',[(int)$u['id'],$qid,strtoupper(bin2hex(random_bytes(3))),json_encode($qs,JSON_THROW_ON_ERROR),$seconds]);}catch(mysqli_sql_exception $e){if($e->getCode()!==1062)throw $e;}
    throw new DomainException('Could not create a unique room code. Retry.');
}
function ql_live_room(mysqli $c,array $u,int $id,bool $lock=false): array {
    $r=db_one($c,'SELECT * FROM live_rooms WHERE id=?'.($lock?' FOR UPDATE':''),'i',[$id]);ql_fail((bool)$r,'Classroom unavailable.');
    if(ql_staff($u))ql_fail((int)$u['role_id']===1 || (int)$r['teacher_id']===(int)$u['id'],'Classroom unavailable.');
    else {
        $member=db_one($c,'SELECT status FROM live_members WHERE room_id=? AND user_id=?','ii',[$id,(int)$u['id']]);
        ql_fail($member && $member['status']==='approved','Join this classroom first (or wait for teacher approval).');
    }
    return $r;
}
function ql_live_join(mysqli $c,array $u,string $code): int {
    $code=strtoupper(trim($code));
    ql_fail((int)$u['role_id']===3,'Student access required.');ql_fail((bool)preg_match('/^[A-F0-9]{6}$/',$code),'Enter the six-character classroom code.');
    $c->begin_transaction();try{
        $r=db_one($c,'SELECT * FROM live_rooms WHERE join_code=? FOR UPDATE','s',[$code]);ql_fail($r && in_array($r['state'],['waiting','active'],true) && strtotime($r['expires_at'])>time(),'This classroom is closed or expired.');
        $q=db_one($c,'SELECT * FROM quizzes WHERE id=?','i',[(int)$r['quiz_id']]);ql_fail($q && ql_released($q),'Classroom quiz unavailable.');
        $existing=db_one($c,'SELECT status FROM live_members WHERE room_id=? AND user_id=? FOR UPDATE','ii',[(int)$r['id'],(int)$u['id']]);
        if($existing && $existing['status']==='approved'){$c->commit();return (int)$r['id'];}
        if(is_student_eligible_for_quiz($u,$q)){
            db_exec($c,'INSERT INTO live_members(room_id,user_id,status) VALUES(?,?,"approved") ON DUPLICATE KEY UPDATE status="approved"','ii',[(int)$r['id'],(int)$u['id']]);
            $c->commit();return (int)$r['id'];
        }
        $sameCollege=empty($q['college_id']) || (int)$q['college_id']===(int)($u['college_id']??0);
        ql_fail($sameCollege,'Classroom quiz unavailable for your college.');
        if($existing && $existing['status']==='rejected'){throw new DomainException('Your join request was declined by the teacher.');}
        db_exec($c,'INSERT IGNORE INTO live_members(room_id,user_id,status) VALUES(?,?,"pending")','ii',[(int)$r['id'],(int)$u['id']]);
        $c->commit();
        throw new DomainException('Your semester/class differs from this quiz. A join request has been sent to the teacher for approval.');
    }catch(Throwable $e){if($c->errno){$c->rollback();}else{try{$c->rollback();}catch(Throwable $ignored){}}throw $e;}
}
function ql_live_member_decide(mysqli $c,array $u,int $roomId,int $studentId,string $decision): void {
    ql_fail(ql_staff($u),'Teacher access required.');
    ql_fail(in_array($decision,['approved','rejected'],true),'Invalid decision.');
    $r=ql_live_room($c,$u,$roomId);
    db_exec($c,'UPDATE live_members SET status=? WHERE room_id=? AND user_id=?','sii',[$decision,(int)$r['id'],$studentId]);
}
function ql_live_control(mysqli $c,array $u,int $id,string $action,int $expected): void {
    ql_fail(ql_staff($u),'Teacher access required.');$c->begin_transaction();try{
        $r=ql_live_room($c,$u,$id,true);ql_fail(strtotime($r['expires_at'])>time(),'The room expired.');$qs=json_decode($r['questions_json'],true,512,JSON_THROW_ON_ERROR);
        if($action==='close'){db_exec($c,'UPDATE live_rooms SET state="closed" WHERE id=?','i',[$id]);}
        elseif($action==='start'){ql_fail($r['state']==='waiting','This classroom has already started.');db_exec($c,'UPDATE live_rooms SET state="active",question_deadline=? WHERE id=?','si',[date('Y-m-d H:i:s',time()+(int)$r['seconds_per_question']),$id]);}
        elseif($action==='next'){
            ql_fail($r['state']==='active' && $expected===(int)$r['question_index'],'Classroom changed. Refresh before advancing.');
            $members=(int)db_scalar($c,'SELECT COUNT(*) FROM live_members WHERE room_id=? AND status="approved"','i',[$id]);
            $answered=(int)db_scalar($c,'SELECT COUNT(*) FROM live_answers WHERE room_id=? AND question_index=?','ii',[$id,(int)$r['question_index']]);
            $allAnswered=($members>0 && $answered>=$members);
            ql_fail(strtotime($r['question_deadline'])<=time() || $allAnswered,'Wait until the timer ends or all joined students answer.');
            $next=(int)$r['question_index']+1;$done=$next>=count($qs);
            db_exec($c,'UPDATE live_rooms SET state=?,question_index=?,question_deadline=? WHERE id=?','sisi',[$done?'closed':'active',$done?(int)$r['question_index']:$next,date('Y-m-d H:i:s',time()+(int)$r['seconds_per_question']),$id]);
        }else throw new DomainException('Unknown classroom action.');$c->commit();
    }catch(Throwable $e){$c->rollback();throw $e;}
}
function ql_live_answer(mysqli $c,array $u,int $id,int $index,string $choice): void {
    ql_fail((int)$u['role_id']===3 && in_array($choice,['A','B','C','D'],true),'Choose a valid answer.');$c->begin_transaction();try{
        $r=ql_live_room($c,$u,$id,true);ql_fail($r['state']==='active' && strtotime($r['expires_at'])>time() && strtotime($r['question_deadline'])>time() && (int)$r['question_index']===$index,'This question is closed.');
        $qs=json_decode($r['questions_json'],true,512,JSON_THROW_ON_ERROR);$correct=(int)($qs[$index]['correct_option']===$choice);
        db_exec($c,'INSERT IGNORE INTO live_answers(room_id,user_id,question_index,choice,is_correct) VALUES(?,?,?,?,?)','iiisi',[$id,(int)$u['id'],$index,$choice,$correct]);$c->commit();
    }catch(Throwable $e){$c->rollback();throw $e;}
}
function ql_live_state(mysqli $c,array $u,int $id): array {
    $r=ql_live_room($c,$u,$id);$qs=json_decode($r['questions_json'],true,512,JSON_THROW_ON_ERROR);$expired=strtotime($r['expires_at'])<=time();
    $quizTitle=(string)(db_scalar($c,'SELECT title FROM quizzes WHERE id=?','i',[(int)$r['quiz_id']])??'Live Classroom');
    $passPct=(float)(db_scalar($c,'SELECT pass_percentage FROM quizzes WHERE id=?','i',[(int)$r['quiz_id']])??40);
    $memberCount=(int)db_scalar($c,'SELECT COUNT(*) FROM live_members WHERE room_id=? AND status="approved"','i',[$id]);
    $out=['id'=>$id,'quiz_title'=>$quizTitle,'join_code'=>$r['join_code'],'seconds_per_question'=>(int)$r['seconds_per_question'],'pass_percentage'=>$passPct,'state'=>$expired?'closed':$r['state'],'index'=>(int)$r['question_index'],'count'=>count($qs),'deadline'=>$r['question_deadline']?strtotime($r['question_deadline'])*1000:null,'members'=>$memberCount,'server_time'=>time()*1000,'all_answered'=>false];
    if($out['state']==='active'){
        $out['question']=array_intersect_key($qs[$r['question_index']],array_flip(['id','question_text','option_a','option_b','option_c','option_d']));
        $out['answered']=(bool)db_one($c,'SELECT choice FROM live_answers WHERE room_id=? AND user_id=? AND question_index=?','iii',[$id,(int)$u['id'],(int)$r['question_index']]);
        $ansCount=(int)db_scalar($c,'SELECT COUNT(*) FROM live_answers WHERE room_id=? AND question_index=?','ii',[$id,(int)$r['question_index']]);
        $out['answered_count']=$ansCount;
        $out['all_answered']=($memberCount>0 && $ansCount>=$memberCount);
    }
    if(ql_staff($u)){
        $out['joined_students']=db_all($c,'SELECT m.user_id,u.name,u.email,u.class,m.joined_at FROM live_members m JOIN users u ON u.id=m.user_id WHERE m.room_id=? AND m.status="approved" ORDER BY m.joined_at ASC,u.name ASC','i',[$id]);
        $out['pending_requests']=db_all($c,'SELECT m.user_id,u.name,u.email,u.class,m.joined_at FROM live_members m JOIN users u ON u.id=m.user_id WHERE m.room_id=? AND m.status="pending" ORDER BY m.joined_at ASC','i',[$id]);
        if($out['state']==='active'){
            $out['question_responses']=db_all($c,'SELECT m.user_id,u.name,a.choice,a.is_correct,a.created_at AS answered_at FROM live_members m JOIN users u ON u.id=m.user_id LEFT JOIN live_answers a ON a.room_id=m.room_id AND a.user_id=m.user_id AND a.question_index=? WHERE m.room_id=? AND m.status="approved" ORDER BY (a.choice IS NULL) ASC,a.created_at ASC,u.name ASC','ii',[(int)$r['question_index'],$id]);
        }
    }
    if($out['state']==='closed'){
        $totalQ=max(0,count($qs));
        if(ql_staff($u)){
            $rows=db_all($c,'SELECT u.id AS user_id,u.name,u.email,u.class,COALESCE(SUM(a.is_correct),0) AS score FROM live_members m JOIN users u ON u.id=m.user_id LEFT JOIN live_answers a ON a.room_id=m.room_id AND a.user_id=m.user_id WHERE m.room_id=? AND m.status="approved" GROUP BY u.id,u.name,u.email,u.class ORDER BY score DESC,u.name ASC','i',[$id]);
            $passed=[];$failed=[];
            foreach($rows as &$row){
                $sc=(int)$row['score'];
                $pct=$totalQ>0?round(100*$sc/$totalQ,1):0.0;
                $st=$pct>=$passPct?'PASS':'FAIL';
                $row['percentage']=$pct;
                $row['status']=$st;
                if($st==='PASS')$passed[]=$row;else $failed[]=$row;
            }
            unset($row);
            $out['scores']=$rows;
            $out['passed_students']=$passed;
            $out['failed_students']=$failed;
        }
        else {
            $myScore=(int)db_scalar($c,'SELECT COALESCE(SUM(is_correct),0) FROM live_answers WHERE room_id=? AND user_id=?','ii',[$id,(int)$u['id']]);
            $myPct=$totalQ>0?round(100*$myScore/$totalQ,1):0.0;
            $out['scores']=[['name'=>'Your score','score'=>$myScore,'percentage'=>$myPct,'status'=>$myPct>=$passPct?'PASS':'FAIL']];
        }
    }return $out;
}
