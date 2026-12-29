<?php
require_once __DIR__ . '/exam_security.php';

/** Durable timed attempts. The browser never supplies deadlines or grades. */
function qc_start_attempt(mysqli $conn, array $user, int $quizId): array {
    if ((int)$user['role_id'] !== 3) throw new InvalidArgumentException('Only students may start assessed attempts.');
    if (!empty($user['quiz_blocked'])) {
        $reason = trim((string)($user['quiz_block_reason'] ?? ''));
        throw new InvalidArgumentException('Your quiz access is currently blocked.' . ($reason !== '' ? ' Reason: ' . $reason : ' Contact your teacher.'));
    }
    $conn->begin_transaction();
    try {
        $quiz = db_one($conn,'SELECT * FROM quizzes WHERE id=? FOR UPDATE','i',[$quizId]);
        $uid=(int)$user['id'];
        db_one($conn,'SELECT id FROM users WHERE id=? FOR UPDATE','i',[$uid]);
        $existing=db_one($conn,'SELECT * FROM quiz_attempts WHERE user_id=? AND quiz_id=? AND status="in_progress" ORDER BY id DESC LIMIT 1','ii',[$uid,$quizId]);
        if (!$quiz || $quiz['status']!=='active' || !is_student_eligible_for_quiz($user,$quiz)) throw new InvalidArgumentException('This quiz is not available to your class.');
        if ($existing) { $conn->commit(); return $existing; }
        $start=!empty($quiz['schedule_start'])?strtotime($quiz['schedule_start']):(!empty($quiz['start_date'])?strtotime($quiz['start_date']):0);
        $end=!empty($quiz['schedule_end'])?strtotime($quiz['schedule_end']):(!empty($quiz['end_date'])?strtotime($quiz['end_date']):0);
        if (($start && time()<$start) || ($end && time()>=$end)) throw new InvalidArgumentException('The quiz is outside its available time window.');
        $limit=(int)$quiz['is_scheduled']===1 ? 1 : (int)$quiz['attempt_limit'];
        $count=(int)db_scalar($conn,'SELECT COUNT(*) FROM results WHERE user_id=? AND quiz_id=?','ii',[$uid,$quizId]);
        if ($limit>0 && $count>=$limit) throw new InvalidArgumentException('You have reached the attempt limit.');
        $questions=db_all($conn,'SELECT * FROM questions WHERE quiz_id=? ORDER BY id','i',[$quizId]);
        if (!$questions) throw new InvalidArgumentException('This quiz has no questions yet.');

        // Freeze the configuration and both display sequences at attempt creation.
        $security = qc_exam_security_from_quiz($quiz);
        $questionOrder = array_map('intval', array_column($questions, 'id'));
        if ($security['randomize_questions'] === 1) qc_exam_secure_shuffle($questionOrder);
        $optionOrders = [];
        foreach ($questions as $question) {
            $options = qc_exam_option_columns($question);
            if ($security['shuffle_options'] === 1) qc_exam_secure_shuffle($options);
            $optionOrders[(string)(int)$question['id']] = $options;
        }

        $deadline=time()+max(1,(int)$quiz['timer_minutes'])*60;
        if ($end) $deadline=min($deadline,$end);
        $snapshot=json_encode([
            'quiz'=>$quiz,
            'questions'=>$questions,
            'security'=>$security,
            'question_order'=>$questionOrder,
            'option_orders'=>$optionOrders,
        ],JSON_THROW_ON_ERROR);
        $id=db_exec($conn,
            'INSERT INTO quiz_attempts (user_id,quiz_id,deadline,snapshot_json,question_order,option_orders,security_settings) VALUES (?,?,?,?,?,?,?)',
            'iisssss',
            [$uid,$quizId,date('Y-m-d H:i:s',$deadline),$snapshot,json_encode($questionOrder,JSON_THROW_ON_ERROR),json_encode($optionOrders,JSON_THROW_ON_ERROR),json_encode($security,JSON_THROW_ON_ERROR)]
        );
        $attempt=db_one($conn,'SELECT * FROM quiz_attempts WHERE id=?','i',[$id]);
        audit_log($conn,'QUIZ_STARTED',$uid,'quiz',$quizId);
        $conn->commit(); return $attempt;
    } catch(Throwable $e) { $conn->rollback(); throw $e; }
}
function qc_grade_answers(array $questions,array $given,float $pass): array {
    $score=0.0;$marks=0.0;$negativeTotal=0.0;$correct=0;$graded=[];
    foreach($questions as $q) {
        $value=$given[$q['id']]??null;
        $answer=qc_exam_option_letter($value);
        $optCols = qc_exam_option_columns($q);
        $allowedLetters = $optCols ? array_map(static fn($key) => strtoupper(substr($key, -1)), $optCols) : ['A','B','C','D'];
        if($answer !== null && !in_array($answer, $allowedLetters, true)) $answer = null;
        $right=$answer!==null && $answer===$q['correct_option'];
        $questionMarks=(float)$q['marks'];
        $awarded=0.0;
        $marks+=$questionMarks;
        if($right){$awarded=$questionMarks;$score+=$awarded;$correct++;}
        elseif($answer!==null){$awarded=-(float)$q['negative_marks'];$score+=$awarded;$negativeTotal+=abs($awarded);}
        $graded[]=['question_id'=>(int)$q['id'],'answer'=>$answer,'correct'=>(int)$right,'awarded_marks'=>$awarded,'marks_possible'=>$questionMarks];
    }
    $percent=$marks>0?round(100*$score/$marks,2):0;
    return ['score'=>$score,'total_marks'=>$marks,'negative_marks'=>$negativeTotal,'correct'=>$correct,'percentage'=>$percent,'status'=>$percent >= $pass?'PASS':'FAIL','answers'=>$graded];
}
/** Called inside a transaction holding the attempt lock. Late payloads never change saved answers. */
function qc_save_locked(mysqli $conn,array $attempt,array $given): array {
    $saved=json_decode($attempt['answers_json'] ?: '{}',true) ?: [];
    if(time()>=strtotime($attempt['deadline'])) return $saved;
    $snapshot=json_decode($attempt['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
    $questionMap=[];
    foreach($snapshot['questions'] as $question) $questionMap[(string)(int)$question['id']]=$question;
    foreach($given as $id=>$value){
        $id=(string)$id;
        if(!isset($questionMap[$id])) continue;
        if($value===null || $value===''){unset($saved[$id]);continue;}
        $stableKey=qc_exam_option_key($value);
        if($stableKey===null || !in_array($stableKey,qc_exam_option_columns($questionMap[$id]),true)) throw new InvalidArgumentException('Invalid answer option.');
        $saved[$id]=$stableKey;
    }
    db_exec($conn,'UPDATE quiz_attempts SET answers_json=?,updated_at=NOW() WHERE id=?','si',[json_encode($saved,JSON_THROW_ON_ERROR),(int)$attempt['id']]);
    return $saved;
}
function qc_save_attempt(mysqli $conn,int $uid,int $attemptId,array $given): array {
    $conn->begin_transaction();
    try {
        $a=db_one($conn,'SELECT * FROM quiz_attempts WHERE id=? AND user_id=? FOR UPDATE','ii',[$attemptId,$uid]);
        if(!$a) throw new InvalidArgumentException('Attempt not found.');
        if($a['status']==='submitted'){$conn->commit();return ['result_id'=>(int)$a['result_id'],'remaining'=>0];}
        qc_save_locked($conn,$a,$given);
        $remaining=max(0,strtotime($a['deadline'])-time());
        $conn->commit();
        if($remaining===0) return ['result_id'=>qc_finish_attempt($conn,$uid,$attemptId,[],'timeout'),'remaining'=>0];
        return ['result_id'=>null,'remaining'=>$remaining,'saved_at'=>date(DATE_ATOM)];
    }catch(Throwable $e){$conn->rollback();throw $e;}
}
function qc_finish_attempt(mysqli $conn,int $uid,int $attemptId,array $given=[],string $source='manual'): int {
    $conn->begin_transaction();
    $certificate=null;
    try {
        $a=db_one($conn,'SELECT * FROM quiz_attempts WHERE id=? AND user_id=? FOR UPDATE','ii',[$attemptId,$uid]);
        if(!$a) throw new InvalidArgumentException('Attempt not found.');
        if($a['status']==='submitted'){$conn->commit();return (int)$a['result_id'];}
        $user=db_one($conn,'SELECT * FROM users WHERE id=? FOR UPDATE','i',[$uid]);
        $snapshot=json_decode($a['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
        $quiz=$snapshot['quiz'];$questions=$snapshot['questions'];
        $saved=qc_save_locked($conn,$a,$given);
        $grade=qc_grade_answers($questions,$saved,(float)$quiz['pass_percentage']);
        $expired=time()>=strtotime($a['deadline']);
        $source=$expired?'timeout':(in_array($source,['manual','auto'],true)?$source:'manual');
        $spent=(int)ceil((min(time(),strtotime($a['deadline']))-strtotime($a['started_at']))/60);
        $approved=(int)db_scalar($conn,'SELECT allow_student_review FROM quizzes WHERE id=?','i',[(int)$a['quiz_id']]);
        $tabSwitchCount=(int)db_scalar($conn,'SELECT COUNT(*) FROM quiz_exam_security_events WHERE attempt_id=? AND event_type IN ("tab_hidden","window_blur")','i',[$attemptId]);
        $resultId=db_exec($conn,'INSERT INTO results (user_id,quiz_id,user_email,quiz_title,total_questions,correct_answers,score,total_marks,percentage,status,time_spent_minutes,submit_source,device_info,browser_name,answers_approved,negative_marks,tab_switch_count) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)','iissiiiidsisssidi',[$uid,(int)$a['quiz_id'],$user['email'],$quiz['title'],count($questions),$grade['correct'],$grade['score'],$grade['total_marks'],$grade['percentage'],$grade['status'],$spent,$source,'session',substr($_SERVER['HTTP_USER_AGENT']??'Scheduled finalizer',0,80),$approved,$grade['negative_marks'],$tabSwitchCount]);
        foreach($grade['answers'] as $g) db_exec($conn,'INSERT INTO answers (result_id,question_id,user_answer,is_correct,awarded_marks,marks_possible) VALUES (?,?,?,?,?,?)','iisidd',[$resultId,$g['question_id'],$g['answer'],$g['correct'],$g['awarded_marks'],$g['marks_possible']]);
        db_exec($conn,'UPDATE quiz_attempts SET status="submitted",result_id=?,submitted_at=NOW(),updated_at=NOW() WHERE id=?','ii',[$resultId,$attemptId]);
        // Attach any consent-based screenshots already collected during this attempt.
        try { db_exec($conn,'UPDATE quiz_attempt_screenshots SET result_id=? WHERE attempt_id=?','ii',[$resultId,$attemptId]); }
        catch (Throwable $screenshotError) { error_log('Screenshot result linking skipped for attempt '.$attemptId.': '.$screenshotError->getMessage()); }
        if($grade['status']==='PASS'){
            award_xp($conn,$uid,max(10,$grade['correct']*10));award_coins($conn,$uid,50);
            $certificate=issue_certificate($conn,$uid,'quiz',(int)$quiz['id'],$quiz['title'],'Successfully completed the quiz.','Score: '.$grade['score'].'/'.$grade['total_marks'],(int)$quiz['id'],$resultId);
        }else{deduct_xp($conn,$uid,25);deduct_coins($conn,$uid,15);}
        update_mastery($conn,$uid,(int)$quiz['category_id']);
        check_and_grant_achievements($conn,$uid,'quiz_completed',['result_id'=>$resultId,'percentage'=>$grade['percentage'],'time_spent_minutes'=>$spent,'total_questions'=>count($questions),'quiz_id'=>(int)$quiz['id']]);
        notify_user($conn,$uid,'Quiz submitted','Your result for '.$quiz['title'].' is ready.',base_url('result.php?id='.$resultId),'success');
        audit_log($conn,'QUIZ_SUBMITTED',$uid,'quiz',(int)$quiz['id'],'Result #'.$resultId.' '.$grade['status']);
        $conn->commit();
    }catch(Throwable $e){$conn->rollback();throw $e;}
    try { require_once __DIR__.'/learning.php'; ql_sync($conn,$user); } catch (Throwable $e) { error_log('Planner sync deferred for user '.$uid.': '.$e->getMessage()); }
    // External mail must never roll back a completed result.
    if($certificate){try { [$sent,$message]=email_certificate_with_pdf($conn,$certificate,$user); if(!$sent)error_log('Certificate mail failed for result '.$resultId.': '.$message); }catch(Throwable $e){error_log('Certificate mail error for result '.$resultId.': '.$e->getMessage());}}
    // Generate a durable HTML report for every result. Delivery failure never affects the saved result.
    try {
        require_once __DIR__ . '/quiz_reports.php';
        $sendTeacherCopy = filter_var(getenv('QC_REPORT_EMAIL_TEACHER') ?: '0', FILTER_VALIDATE_BOOLEAN);
        $reportReply = qc_send_quiz_result_report($conn, $resultId, $sendTeacherCopy);
        if (empty($reportReply['success'])) error_log('Quiz report email failed for result '.$resultId.': '.($reportReply['message'] ?? 'Unknown error'));
    } catch (Throwable $reportError) {
        error_log('Quiz report generation/delivery failed for result '.$resultId.': '.$reportError->getMessage());
    }
    return $resultId;
}
