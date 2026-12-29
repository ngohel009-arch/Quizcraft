<?php
require_once __DIR__.'/../includes/auth.php';
require_role('Student');
require_once __DIR__.'/../includes/quiz_attempts.php';
header('Content-Type: application/json; charset=utf-8');
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){http_response_code(405);header('Allow: POST');exit;}
$data=json_decode(file_get_contents('php://input'),true);
if(!is_array($data))$data=$_POST;
$token=$data['csrf_token']??($_SERVER['HTTP_X_CSRF_TOKEN']??'');
if(!is_string($token)||!hash_equals(csrf_token(),$token)){http_response_code(419);echo json_encode(['success'=>false,'message'=>'Invalid CSRF token.']);exit;}
try{
    $reply=qc_save_attempt($conn,(int)current_user()['id'],(int)($data['attempt_id']??0),is_array($data['answers']??null)?$data['answers']:[]);
    echo json_encode(['success'=>true]+$reply);
}catch(InvalidArgumentException $e){http_response_code(400);echo json_encode(['success'=>false,'message'=>$e->getMessage()]);}
catch(Throwable $e){error_log('Quiz autosave failed: '.$e->getMessage());http_response_code(500);echo json_encode(['success'=>false,'message'=>'Answer saving is temporarily unavailable.']);}
