<?php
require_once __DIR__.'/../includes/learning_ui.php';require_login();$u=current_user();
ql_fail(in_array((int)$u['role_id'],[1,2,3],true),'This workspace is unavailable for your role.');
$isStaff = ql_staff($u);
$defaultTab = $isStaff ? 'resources' : 'plan';
$valid=['plan','resources','doubts','live','reviews','portfolio','security','quality','settings'];
$tab=in_array($_GET['tab']??$defaultTab,$valid,true)?($_GET['tab']??$defaultTab):$defaultTab;
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    $tab=in_array($_POST['tab']??$defaultTab,$valid,true)?($_POST['tab']??$defaultTab):$defaultTab;
    if($isStaff && $tab==='plan')$tab='resources';
    $target='index.php?tab='.$tab;
    try{
        $token=$_POST['request_token']??'';ql_fail(is_string($token)&&isset($_SESSION['learning_forms'][$token]),'This form expired or was already submitted. Reload and try again.');
        unset($_SESSION['learning_forms'][$token]);qc_rate_limit($conn,'learning_actions:'.$u['id'],100,300);
        $next=ql_action($conn,$u,ql_text($_POST['action']??'',1,50),$_POST);if($next)$target=$next;elseif(!empty($_POST['student']))$target.='&student='.ql_int($_POST['student']);
        $_SESSION['learning_flash']=['success','Saved successfully.'];
    }catch(DomainException $e){$_SESSION['learning_flash']=['warning',$e->getMessage()];}
    catch(Throwable $e){$ref=bin2hex(random_bytes(5));error_log('Learning '.$ref.': '.$e);$_SESSION['learning_flash']=['danger','Unable to save. Please retry or contact your administrator. Reference '.$ref];}
    redirect(base_url('learning/'.$target));
}
if($isStaff && $tab==='plan'){$tab='resources';}
if(in_array($tab,['quality'],true)&&!ql_staff($u)){$tab=$defaultTab;}
if($tab==='settings' && (int)$u['role_id']!==1)$tab=$defaultTab;
$titles=['plan'=>'Today’s learning plan','resources'=>'Learning resource library','doubts'=>'Questions & teacher support','live'=>'Live classroom','reviews'=>'Result re-evaluation','portfolio'=>'Learning portfolio & reports','security'=>'Account security','quality'=>'Question quality studio','settings'=>'Planner settings'];
ql_begin($titles[$tab],$u,$tab);
try{require __DIR__.'/views/'.$tab.'.php';}catch(DomainException $e){echo '<div class="alert alert-warning">'.e($e->getMessage()).'</div>';}
ql_end();
