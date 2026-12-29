<?php
require_once __DIR__.'/../includes/learning_ui.php';require_login();$u=current_user();
try{
 $id=ql_int($_GET['id']??$_POST['id']??null);$p=db_one($conn,'SELECT * FROM practice_sessions WHERE id=? AND user_id=? AND kind="offline"','ii',[$id,(int)$u['id']]);ql_fail((bool)$p,'Offline packet unavailable.');
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    csrf_verify();
    qc_rate_limit($conn,'offline_import:'.$u['id'],20,300);$f=$_FILES['answers']??null;ql_fail($f && $f['error']===UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name']) && filesize($f['tmp_name'])<=65536,'Upload an answers JSON file no larger than 64 KB.');
    $data=json_decode(file_get_contents($f['tmp_name']),true,32,JSON_THROW_ON_ERROR);ql_fail(is_array($data)&&($data['packet_id']??null)===$id&&is_array($data['answers']??null),'The file does not belong to this packet.');ql_offline_submit($conn,$u,$id,$data['answers']);$_SESSION['learning_flash']=['success','Offline answers imported. This practice score is not an official grade.'];redirect(base_url('learning/offline.php?id='.$id));
 }
 if(isset($_GET['download'])){
    $pool=json_decode($p['pool_json'],true,512,JSON_THROW_ON_ERROR);$public=[];foreach($pool as $q)$public[]=array_intersect_key($q,array_flip(['id','question_text','option_a','option_b','option_c','option_d']));
    header('Content-Type: text/html; charset=utf-8');header('Content-Disposition: attachment; filename="quizcraft-practice-'.$id.'.html"');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>QuizCraft offline practice</title><style>body{font:18px system-ui;max-width:48rem;margin:2rem auto;padding:1rem;background:#102332;color:#fff}fieldset{margin:1.5rem 0;padding:1rem}label{display:block;padding:.65rem}button{padding:1rem;font:inherit}input{margin-right:1rem}</style><h1>QuizCraft offline practice</h1><p>Packet #'.$id.' · Import before '.e($p['deadline']).'. Practice only; no official grades or rewards.</p><form id="practice">';
    foreach($public as $i=>$q){echo '<fieldset><legend>'.($i+1).'. '.e($q['question_text']).'</legend>';foreach(['A','B','C','D'] as $letter)echo '<label><input type="radio" name="q'.$q['id'].'" value="'.$letter.'">'.e($q['option_'.strtolower($letter)]).'</label>';echo '</fieldset>';}
    echo '</form><p id="status" role="status">Export answers before closing this file.</p><button id="export">Save answers file</button><script>const packetId='.$id.'; const ids='.json_encode(array_column($public,'id')).';';
    echo <<<'JS'
const form=document.getElementById('practice'), status=document.getElementById('status'), key='quizcraft-offline-'+packetId;
try { const saved=JSON.parse(localStorage.getItem(key)||'{}');for(const id of ids){const choice=saved[id];if(['A','B','C','D'].includes(choice)){const radio=form.querySelector('[name="q'+id+'"][value="'+choice+'"]');if(radio)radio.checked=true;}} } catch(e) {}
function answers(){const a={};for(const id of ids){a[id]=form.querySelector('[name="q'+id+'"]:checked')?.value||'-';}return a;}
form.addEventListener('change',()=>{try{localStorage.setItem(key,JSON.stringify(answers()));status.textContent='Saved in this browser. Export a file to keep a portable copy.';}catch(e){status.textContent='Browser storage unavailable. Export your answers before closing.';}});
document.getElementById('export').onclick=()=>{const blob=new Blob([JSON.stringify({packet_id:packetId,answers:answers()},null,2)],{type:'application/json'}),url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='quizcraft-answers-'+packetId+'.json';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);};
</script></html>
JS;
    exit;
 }
 ql_begin('Offline practice',$u);echo '<section class="ql-card"><h2>Packet #'.$id.'</h2><p>Download the page, open it on your device, and save the answers file. Return here with an internet connection to your QuizCraft server to import it.</p><a class="btn btn-primary" href="?id='.$id.'&download=1">Download offline practice page</a><form class="ql-form mt-4" method="post" enctype="multipart/form-data">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'">';ql_input('answers','Saved answers JSON file','file','','required accept=".json"');echo '<button class="btn btn-primary mt-3">Import answers</button></form></section>';
 $state=ql_practice_state($conn,$u,$id);if($state['state']==='completed'){echo '<section class="ql-card"><h2>Practice score: '.$state['score'].' / '.$state['total'].'</h2><p>Unverified offline practice. Excluded from readiness, streaks, grades and rewards.</p>';foreach($state['review'] as $r)echo '<h3>'.e($r['question']).'</h3><p>Your choice: '.e($r['choice']).' · Correct option: '.e($r['correct']).'</p><p>'.nl2br(e($r['explanation'])).'</p>';echo '</section>';}ql_end();
}catch(DomainException|JsonException $e){http_response_code(400);ql_begin('Offline practice',$u);echo '<div class="alert alert-warning">'.e($e instanceof JsonException?'Invalid answers JSON.':$e->getMessage()).'</div>';ql_end();}
