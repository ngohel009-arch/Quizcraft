<?php
require_once __DIR__.'/../includes/learning_actions.php';require_login();$u=current_user();
try{$r=db_one($conn,'SELECT * FROM learning_resources WHERE id=? AND active=1','i',[ql_int($_GET['id']??null)]);ql_fail($r && $r['stored_file'] && ql_resource_allowed($conn,$u,$r),'Resource unavailable.');$path=qs_private_dir().'/resources/'.$r['stored_file'];ql_fail(is_file($path),'File unavailable.');
 header('Content-Type: application/octet-stream');header('Content-Disposition: attachment; filename="learning-resource-'.(int)$r['id'].($r['mime']==='application/pdf'?'.pdf':'.txt').'"');header('Content-Length: '.filesize($path));header('X-Content-Type-Options: nosniff');readfile($path);
}catch(DomainException $e){http_response_code(404);echo e($e->getMessage());}
