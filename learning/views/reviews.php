<?php if(!isset($u)){http_response_code(403);exit;}
echo '<p>Explain why a score needs re-evaluation. Requests are routed directly to your semester\'s quiz teacher for review and score update.</p>';
if(!ql_staff($u)){
    echo '<section class="ql-card"><h2>Request re-evaluation</h2>';
    $rs=db_all($conn,'SELECT id,quiz_title FROM results WHERE user_id=? ORDER BY id DESC LIMIT 100','i',[(int)$u['id']]);
    if ($rs) {
        ql_form('review_request');
        ql_select('result_id','Quiz result',array_column($rs,'quiz_title','id'));
        ql_area('reason','Reason for review');
        ql_submit('Submit request');
    } else {
        ql_empty('No submitted quiz results available for re-evaluation yet.');
    }
    echo '</section>';
}
$rows=db_all($conn,'SELECT v.*,r.quiz_id,r.quiz_title,r.score AS current_score,r.total_marks,u.name,u.class AS student_class,COALESCE(s.name, u.class) AS semester_label FROM result_reviews v JOIN results r ON r.id=v.result_id JOIN users u ON u.id=v.user_id LEFT JOIN semesters s ON s.id=u.semester_id ORDER BY v.id DESC LIMIT 200');
$shown=0;
foreach($rows as $r){
    try{
        ql_student($conn,$u,(int)$r['user_id']);
        if(ql_staff($u)) ql_quiz($conn,$u,(int)$r['quiz_id'],true);
    }catch(DomainException $e){continue;}
    $shown++;
    echo '<article class="ql-card"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2"><span class="ql-eyebrow">'.e(strtoupper($r['state'])).'</span><span class="badge bg-info-subtle text-info border border-info border-opacity-25">'.e($r['semester_label'] ?: 'Semester N/A').'</span></div>';
    echo '<h2>'.e($r['quiz_title']).'</h2>';
    echo '<p class="mb-1"><strong>'.e($r['name']).'</strong> (Current Score: '.(int)$r['current_score'].' / '.(int)$r['total_marks'].')</p>';
    echo '<p>'.e($r['reason']).'</p>';
    if (!empty($r['decision_note'])) echo '<p class="text-muted small">'.nl2br(e($r['decision_note'])).'</p>';
    if ($r['proposed_score']!==null) echo '<p class="fw-semibold text-success">Re-evaluated Score: '.(int)$r['proposed_score'].' / '.(int)$r['total_marks'].'</p>';
    if (ql_staff($u) && $r['state']==='requested') {
        ql_form('review_propose',['id'=>$r['id']]);
        ql_select('decision','Teacher Decision',['approve'=>'Approve & Update Score','reject'=>'Reject Request']);
        ql_input('score','New Score (if approved)','number',(int)$r['current_score'],'min="0" max="'.(int)$r['total_marks'].'"');
        ql_area('note','Re-evaluation Remarks (min 5 chars)');
        ql_submit('Save Re-evaluation');
    }
    echo '</article>';
}
if(!$shown) ql_empty('No result re-evaluation requests.');
