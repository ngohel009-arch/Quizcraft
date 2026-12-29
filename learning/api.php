<?php
require_once __DIR__.'/../includes/learning_live.php';require_login();$u=current_user();header('Content-Type: application/json');
try{
 $method=$_SERVER['REQUEST_METHOD']??'GET';ql_fail(in_array($method,['GET','POST'],true),'Unsupported request method.');
 $p=$method==='POST'?json_decode(file_get_contents('php://input'),true,16,JSON_THROW_ON_ERROR):$_GET;ql_fail(is_array($p),'Invalid request.');$action=$p['action']??'';$id=ql_int($p['id']??null);
 if($method==='POST'){csrf_verify();qc_rate_limit($conn,'learning_api:'.$u['id'],180,300);}
 switch($action){
 case 'practice_state':$out=ql_practice_state($conn,$u,$id);break;
 case 'practice_answer':ql_fail($method==='POST','Use POST.');$out=ql_practice_answer($conn,$u,$id,ql_int($p['question']??null),ql_text($p['choice']??'',1,1));break;
 case 'live_state':$out=ql_live_state($conn,$u,$id);break;
 case 'live_answer':ql_fail($method==='POST','Use POST.');ql_live_answer($conn,$u,$id,ql_int($p['index']??null,0,30),ql_text($p['choice']??'',1,1));$out=ql_live_state($conn,$u,$id);break;
 default:throw new DomainException('Unknown action.');
 }echo json_encode(['success'=>true,'data'=>$out],JSON_THROW_ON_ERROR);
}catch(DomainException|JsonException $e){http_response_code(400);echo json_encode(['success'=>false,'message'=>$e instanceof JsonException?'Invalid request data.':$e->getMessage()]);}
