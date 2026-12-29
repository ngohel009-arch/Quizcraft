<?php
/** Learning domain: all mutations are authenticated by the entry point; scope is rechecked here. */
require_once __DIR__ . '/auth.php';
function ql_fail(bool $condition, string $message): void { if (!$condition) throw new DomainException($message); }
function ql_text($value, int $min=1, int $max=2000): string {
    ql_fail(is_string($value), 'Enter a valid text value.'); $value=trim($value);
    ql_fail(mb_strlen($value)>=$min && mb_strlen($value)<=$max,'Text must contain '.$min.'–'.$max.' characters.'); return $value;
}
function ql_int($value, int $min=1, int $max=2147483647): int {
    $n=filter_var($value,FILTER_VALIDATE_INT); ql_fail($n!==false && $n>=$min && $n<=$max,'Enter a number from '.$min.' to '.$max.'.'); return $n;
}
function ql_settings(mysqli $c): array { return db_one($c,'SELECT * FROM learning_settings WHERE id=1'); }
function ql_staff(array $u): bool { return in_array((int)$u['role_id'],[1,2],true); }
function ql_scope(array $actor,array $subject): bool {
    if ((int)$actor['role_id']===1 || (int)$actor['id']===(int)$subject['id']) return true;
    return (int)$actor['role_id']===2 && !empty($actor['college_id']) && (int)$actor['college_id']===(int)$subject['college_id']
        && (empty($actor['department_id']) || (int)$actor['department_id']===(int)$subject['department_id'])
        && (empty($actor['class']) || $actor['class']==='All' || $actor['class']===($subject['class']??''));
}
function ql_student(mysqli $c,array $actor,int $id): array {
    $u=db_one($c,'SELECT * FROM users WHERE id=? AND role_id=3','i',[$id]);
    ql_fail($u && ql_scope($actor,$u),'This student is outside your assigned scope.'); return $u;
}
function ql_students(mysqli $c,array $actor): array {
    if ((int)$actor['role_id']===1) return db_all($c,'SELECT id,name,college_id,department_id,class,role_id FROM users WHERE role_id=3 AND account_status="approved" ORDER BY name');
    ql_fail((int)$actor['role_id']===2,'Teacher access required.');
    $rows=db_all($c,'SELECT id,name,college_id,department_id,class,role_id FROM users WHERE role_id=3 AND college_id=? AND account_status="approved" ORDER BY name','i',[(int)$actor['college_id']]);
    return array_values(array_filter($rows,fn($u)=>ql_scope($actor,$u)));
}
function ql_topic(mysqli $c,array $u,int $id): array {
    $t=db_one($c,'SELECT * FROM categories WHERE id=?','i',[$id]);
    ql_fail($t && ((int)$u['role_id']===1 || empty($t['college_id']) || (!empty($u['college_id']) && (int)$u['college_id']===(int)$t['college_id'])),'Topic unavailable.'); return $t;
}
function ql_topics(mysqli $c,array $u): array {
    return (int)$u['role_id']===1 ? db_all($c,'SELECT * FROM categories ORDER BY name') : db_all($c,'SELECT * FROM categories WHERE college_id IS NULL OR college_id=? ORDER BY name','i',[(int)$u['college_id']]);
}
function ql_quiz(mysqli $c,array $u,int $id,bool $owner=false): array {
    $q=db_one($c,'SELECT * FROM quizzes WHERE id=?','i',[$id]); ql_fail((bool)$q,'Quiz unavailable.');
    if ($owner) ql_fail(ql_staff($u) && ((int)$u['role_id']===1 || (int)$q['created_by']===(int)$u['id']),'Only the quiz owner can do this.');
    else ql_fail(is_student_eligible_for_quiz($u,$q),'Quiz unavailable for your account.');
    return $q;
}
function ql_released(array $q): bool {
    return (bool)$q['learning_enabled'] && $q['status']==='active' && empty($q['is_scheduled']);
}
function ql_pool(mysqli $c,array $u,?int $topic=null): array {
    $quizRows=db_all($c,'SELECT * FROM quizzes WHERE learning_enabled=1 AND status="active" AND is_scheduled=0'.($topic?' AND category_id=?':''),$topic?'i':'',$topic?[$topic]:[]); $out=[];
    foreach ($quizRows as $q) {
        if (!is_student_eligible_for_quiz($u,$q)) continue;
        // Opt-in only: a scheduled assessment must never enter the practice pool.
        foreach(db_all($c,'SELECT id,quiz_id,question_text,option_a,option_b,option_c,option_d,correct_option,explanation FROM questions WHERE quiz_id=? ORDER BY id LIMIT 200','i',[(int)$q['id']]) as $x){
            $x['difficulty']=array_search($q['difficulty'],['Easy','Medium','Hard'],true); $x['difficulty']=$x['difficulty']===false?1:$x['difficulty'];
            $x['category_id']=$q['category_id']; $out[]=$x; if(count($out)>=600) return $out;
        }
    } return $out;
}
function ql_metrics(mysqli $c,array $u): array {
    $rows=db_all($c,'SELECT r.percentage,r.attempted_at,q.category_id,c.name FROM results r JOIN quizzes q ON q.id=r.quiz_id LEFT JOIN categories c ON c.id=q.category_id WHERE r.user_id=? ORDER BY r.attempted_at DESC,r.id DESC LIMIT 100','i',[(int)$u['id']]);
    $topics=[]; foreach($rows as $r){ if (!$r['category_id']) continue; $id=(int)$r['category_id']; if(!isset($topics[$id]))$topics[$id]=['id'=>$id,'name'=>$r['name'],'values'=>[]]; if(count($topics[$id]['values'])<5)$topics[$id]['values'][]=(float)$r['percentage']; }
    $practice=db_all($c,'SELECT * FROM practice_sessions WHERE user_id=? AND kind="online" AND state="completed" ORDER BY completed_at DESC LIMIT 30','i',[(int)$u['id']]);
    foreach($practice as $p){$id=(int)$p['category_id']; if(!$id)continue; if(!isset($topics[$id])){$t=db_one($c,'SELECT name FROM categories WHERE id=?','i',[$id]);$topics[$id]=['id'=>$id,'name'=>$t['name']??'Topic','values'=>[]];} if(count($topics[$id]['values'])<8 && $p['total']>0)$topics[$id]['values'][]=100*$p['score']/$p['total'];}
    foreach($topics as &$t){$t['score']=round(array_sum($t['values'])/count($t['values']));$t['samples']=count($t['values']);}unset($t);
    uasort($topics,fn($a,$b)=>$a['score']<=>$b['score']);
    $readiness=$topics?round(array_sum(array_column($topics,'score'))/count($topics)):null;
    $days=array_column(db_all($c,'SELECT DISTINCT DATE(completed_at) AS day FROM practice_sessions WHERE user_id=? AND kind="online" AND state="completed" ORDER BY day DESC LIMIT 366','i',[(int)$u['id']]),'day');
    $day=date('Y-m-d');if(!in_array($day,$days,true))$day=date('Y-m-d',strtotime('-1 day'));$streak=0;
    while(in_array($day,$days,true)){$streak++;$day=date('Y-m-d',strtotime($day.' -1 day'));}
    $recent=array_slice(array_column($rows,'percentage'),0,3); $before=array_slice(array_column($rows,'percentage'),3,3);
    return ['topics'=>$topics,'readiness'=>$readiness,'streak'=>$streak,'recent'=>$recent?round(array_sum($recent)/count($recent),1):null,'before'=>$before?round(array_sum($before)/count($before),1):null,'last_quiz'=>$rows[0]['attempted_at']??null];
}
function ql_sync(mysqli $c,array $u): array {
    $m=ql_metrics($c,$u); $s=ql_settings($c); if(!$s['enabled'])return $m;
    $weak=array_filter($m['topics'],fn($t)=>$t['score']<(int)$s['passing_percent']);
    $chosen=array_slice($weak?:$m['topics'],0,3,true);
    foreach($chosen as $t){
        try{ql_topic($c,$u,(int)$t['id']);}catch(DomainException $e){continue;}
    }
    $reason=[];
    if($m['recent']!==null && $m['before']!==null && $m['before']-$m['recent']>=20)$reason[]='Recent quiz average decreased by at least 20 percentage points.';
    if($m['recent']!==null && $m['recent']<(int)$s['passing_percent'])$reason[]='Recent quiz average is below the configured learning threshold.';
    if($m['last_quiz'] && strtotime($m['last_quiz'])<strtotime('-14 days'))$reason[]='No quiz submission in the last 14 days.';
    if($reason)db_exec($c,'INSERT IGNORE INTO learning_alerts(user_id,alert_day,reason) VALUES(?,CURDATE(),?)','is',[(int)$u['id'],implode(' ',$reason)]);
    $qs=db_all($c,'SELECT * FROM quizzes WHERE status="active" AND schedule_start BETWEEN NOW() AND DATE_ADD(NOW(),INTERVAL 2 DAY)');
    foreach($qs as $q){if(!is_student_eligible_for_quiz($u,$q))continue;
        $st=$c->prepare('INSERT IGNORE INTO learning_reminders(user_id,quiz_id) VALUES(?,?)');$id=(int)$u['id'];$qid=(int)$q['id'];$st->bind_param('ii',$id,$qid);$st->execute();$new=$st->affected_rows;$st->close();
        if($new)notify_user($c,$id,'Upcoming quiz',$q['title'].' starts '.$q['schedule_start'],base_url('quizzes.php'),'info');
    }return $m;
}
function ql_pick(array $pool,array $answers,int $level): ?int {
    $candidates=array_filter($pool,fn($q)=>!array_key_exists((string)$q['id'],$answers)); if(!$candidates)return null;
    usort($candidates,fn($a,$b)=>abs($a['difficulty']-$level)<=>abs($b['difficulty']-$level)); return (int)$candidates[0]['id'];
}
function ql_practice_start(mysqli $c,array $u,?int $topic,string $kind='online'): int {
    ql_fail((int)$u['role_id']===3,'Student access required.');$s=ql_settings($c); ql_fail((bool)$s['enabled'],'The planner is paused by your administrator.');
    ql_fail(in_array($kind,['online','offline'],true),'Invalid practice type.');if($topic)ql_topic($c,$u,$topic);
    $c->begin_transaction();try{
        db_one($c,'SELECT id FROM users WHERE id=? FOR UPDATE','i',[(int)$u['id']]);
        $existing=db_one($c,'SELECT id FROM practice_sessions WHERE user_id=? AND practice_day=CURDATE() AND kind=?','is',[(int)$u['id'],$kind]);
        if($existing){$c->commit();return (int)$existing['id'];}
        $pool=ql_pool($c,$u,$topic);ql_fail(count($pool)>0,'No practice questions have been released for this topic yet. Ask your teacher.');shuffle($pool);
        $n=min((int)$s['daily_limit'],count($pool));if($kind==='offline')$pool=array_slice($pool,0,$n);
        $first=ql_pick($pool,[],1);$deadline=date('Y-m-d H:i:s',time()+($kind==='offline'?7*86400:2700));
        $id=db_exec($c,'INSERT INTO practice_sessions(user_id,category_id,practice_day,kind,pool_json,answers_json,current_question,question_limit,deadline) VALUES(?,?,CURDATE(),?,?,"{}",?,?,?)','iissiis',[(int)$u['id'],$topic,$kind,json_encode($pool,JSON_THROW_ON_ERROR),$first,$n,$deadline]);
        $c->commit();return $id;
    }catch(Throwable $e){$c->rollback();throw $e;}
}
function ql_practice_state(mysqli $c,array $u,int $id): array {
    $p=db_one($c,'SELECT * FROM practice_sessions WHERE id=? AND user_id=?','ii',[$id,(int)$u['id']]);ql_fail((bool)$p,'Practice session unavailable.');
    $pool=json_decode($p['pool_json'],true,512,JSON_THROW_ON_ERROR);$answers=json_decode($p['answers_json'],true,512,JSON_THROW_ON_ERROR);
    $out=['id'=>$id,'state'=>$p['state'],'kind'=>$p['kind'],'total'=>(int)$p['total'],'limit'=>(int)$p['question_limit'],'deadline'=>strtotime($p['deadline'])*1000];
    if($p['state']==='completed'){$out['score']=(int)$p['score'];$out['review']=[];foreach($pool as $q){if(isset($answers[$q['id']]))$out['review'][]=['question'=>$q['question_text'],'choice'=>$answers[$q['id']],'correct'=>$q['correct_option'],'explanation'=>$q['explanation']];}return $out;}
    if(strtotime($p['deadline'])<=time()){$out['state']='expired';return $out;}
    foreach($pool as $q)if((int)$q['id']===(int)$p['current_question']){$out['question']=array_intersect_key($q,array_flip(['id','question_text','option_a','option_b','option_c','option_d']));break;}
    return $out;
}
function ql_practice_answer(mysqli $c,array $u,int $id,int $question,string $choice): array {
    ql_fail(in_array($choice,['A','B','C','D','-'],true),'Select an answer or skip.');
    $c->begin_transaction();try{
        $p=db_one($c,'SELECT * FROM practice_sessions WHERE id=? AND user_id=? FOR UPDATE','ii',[$id,(int)$u['id']]);ql_fail($p && $p['kind']==='online','Practice unavailable.');
        if($p['state']!=='active'){$c->commit();return ql_practice_state($c,$u,$id);}
        if(strtotime($p['deadline'])<=time()){db_exec($c,'UPDATE practice_sessions SET state="expired" WHERE id=?','i',[$id]);$c->commit();return ql_practice_state($c,$u,$id);}
        $answers=json_decode($p['answers_json'],true,512,JSON_THROW_ON_ERROR);
        if(array_key_exists((string)$question,$answers)){$c->commit();return ql_practice_state($c,$u,$id);}
        ql_fail($question===(int)$p['current_question'],'This question is no longer current. Refresh to continue.');
        $pool=json_decode($p['pool_json'],true,512,JSON_THROW_ON_ERROR);$q=null;foreach($pool as $x)if((int)$x['id']===$question)$q=$x;ql_fail((bool)$q,'Question unavailable.');
        $answers[(string)$question]=$choice;$correct=$choice===$q['correct_option'];$score=(int)$p['score']+(int)$correct;$total=(int)$p['total']+1;$level=max(0,min(2,(int)$p['difficulty']+($correct?1:-1)));
        $next=ql_pick($pool,$answers,$level);$done=$total>=(int)$p['question_limit'] || $next===null;
        db_exec($c,'UPDATE practice_sessions SET answers_json=?,score=?,total=?,difficulty=?,current_question=?,state=?,completed_at=? WHERE id=?','siiiissi',[json_encode($answers,JSON_THROW_ON_ERROR),$score,$total,$level,$next,$done?'completed':'active',$done?date('Y-m-d H:i:s'):null,$id]);
        $c->commit();if($done)ql_sync($c,$u);return ql_practice_state($c,$u,$id);
    }catch(Throwable $e){$c->rollback();throw $e;}
}
function ql_offline_submit(mysqli $c,array $u,int $id,array $answers): void {
    ql_fail(count($answers)<=30,'Too many answers.');$c->begin_transaction();try{
        $p=db_one($c,'SELECT * FROM practice_sessions WHERE id=? AND user_id=? FOR UPDATE','ii',[$id,(int)$u['id']]);ql_fail($p && $p['kind']==='offline','Offline packet unavailable.');
        if($p['state']==='completed'){$c->commit();return;}ql_fail(strtotime($p['deadline'])>time(),'This packet has expired.');
        $pool=json_decode($p['pool_json'],true,512,JSON_THROW_ON_ERROR);$stored=[];$score=0;
        foreach($pool as $q){$choice=$answers[$q['id']]??'-';ql_fail(is_string($choice)&&in_array($choice,['A','B','C','D','-'],true),'Invalid answer.');$stored[$q['id']]=$choice;$score+=(int)($choice===$q['correct_option']);}
        db_exec($c,'UPDATE practice_sessions SET answers_json=?,state="completed",score=?,total=?,completed_at=NOW() WHERE id=?','siii',[json_encode($stored),$score,count($pool),$id]);$c->commit();
    }catch(Throwable $e){$c->rollback();throw $e;}
}
