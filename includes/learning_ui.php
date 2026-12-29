<?php
require_once __DIR__.'/learning_actions.php';
function ql_form(string $action,array $hidden=[],bool $upload=false): void {
    $nonce=bin2hex(random_bytes(16));$_SESSION['learning_forms'][$nonce]=time();
    foreach($_SESSION['learning_forms'] as $k=>$v)if($v<time()-7200)unset($_SESSION['learning_forms'][$k]);
    if(count($_SESSION['learning_forms'])>500)array_shift($_SESSION['learning_forms']);
    echo '<form method="post" action="'.e(base_url('learning/index.php')).'" class="ql-form"'.($upload?' enctype="multipart/form-data"':'').'>'.csrf_field();
    $actor = current_user() ?: ($GLOBALS['u'] ?? null);
    $defaultTab = (is_array($actor) && ql_staff($actor)) ? 'resources' : 'plan';
    foreach(array_merge(['action'=>$action,'request_token'=>$nonce,'tab'=>$_GET['tab']??$defaultTab], $hidden) as $key=>$val)echo '<input type="hidden" name="'.e($key).'" value="'.e($val).'">';
}
function ql_input(string $name,string $label,string $type='text',$value='',string $extra=''): void {
    $id='f_'.bin2hex(random_bytes(4));echo '<label class="form-label" for="'.$id.'">'.e($label).'</label><input class="form-control" id="'.$id.'" name="'.e($name).'" type="'.e($type).'" value="'.e($value).'" '.$extra.'>';
}
function ql_area(string $name,string $label,$value='',int $max=3000): void {
    $id='f_'.bin2hex(random_bytes(4));echo '<label class="form-label" for="'.$id.'">'.e($label).'</label><textarea class="form-control" id="'.$id.'" name="'.e($name).'" rows="3" maxlength="'.$max.'">'.e($value).'</textarea>';
}
function ql_select(string $name,string $label,array $options,$value=null): void {
    $id='f_'.bin2hex(random_bytes(4));echo '<label class="form-label" for="'.$id.'">'.e($label).'</label><select required class="form-select" id="'.$id.'" name="'.e($name).'">';
    foreach($options as $key=>$text)echo '<option value="'.e($key).'"'.((string)$key===(string)$value?' selected':'').'>'.e($text).'</option>';echo '</select>';
}
function ql_submit(string $text='Save'): void { echo '<button class="btn btn-primary mt-3" type="submit">'.e($text).'</button></form>'; }
function ql_empty(string $text): void { echo '<div class="ql-empty"><i class="bi bi-journal-check" aria-hidden="true"></i><p>'.e($text).'</p></div>'; }
function ql_begin(string $title,array $u,string $tab='plan'): void {
    global $conn; $page_title=$title;require __DIR__.'/header.php';
    $tabs=[];
    if(!ql_staff($u))$tabs['plan']='Study plan';
    $tabs=array_merge($tabs,['resources'=>'Resources','doubts'=>'Questions & help','live'=>'Live classroom','reviews'=>'Result reviews','portfolio'=>'Portfolio & reports','security'=>'Security']);
    if(ql_staff($u))$tabs['quality']='Question quality';if((int)$u['role_id']===1)$tabs['settings']='Planner settings';
    echo '<link rel="stylesheet" href="'.e(base_url('assets/css/learning.css')).'?v='.filemtime(__DIR__.'/../assets/css/learning.css').'"><div class="ql-shell" id="learning-main"><header class="ql-heading"><div><span class="ql-eyebrow">QUIZCRAFT · LEARNING WORKSPACE</span><h1>'.e($title).'</h1><p>Small steps. Clear progress. Help when you need it.</p></div><a class="btn btn-outline-light" href="'.e(role_home_url()).'">Back to dashboard</a></header><nav class="ql-tabs" aria-label="Learning workspace">';
    foreach($tabs as $key=>$label)echo '<a '.($tab===$key?'aria-current="page" ':'').'href="'.e(base_url('learning/index.php?tab='.$key)).'">'.e($label).'</a>';echo '</nav>';
    if(!empty($_SESSION['learning_flash'])){[$kind,$msg]=$_SESSION['learning_flash'];unset($_SESSION['learning_flash']);echo '<div role="status" class="alert alert-'.e($kind).'">'.e($msg).'</div>';}
}
function ql_end(): void { global $conn; echo '</div><script src="'.e(base_url('assets/js/learning.js')).'?v='.(int)@filemtime(__DIR__.'/../assets/js/learning.js').'" defer></script>';require __DIR__.'/footer.php'; }
function ql_task_cards(mysqli $c,array $u,array $subject): void {
    // Study tasks table has been removed.
}
