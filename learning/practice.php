<?php
require_once __DIR__.'/../includes/learning_ui.php';require_login();$u=current_user();
try{$id=ql_int($_GET['id']??null);$state=ql_practice_state($conn,$u,$id);ql_fail($state['kind']==='online','Open your offline packet from the study plan.');}catch(DomainException $e){http_response_code(404);exit(e($e->getMessage()));}
ql_begin('Daily adaptive practice',$u);echo '<section class="ql-card ql-practice" data-practice="'.$id.'" data-api="'.e(base_url('learning/api.php')).'"><p id="practice-progress" class="ql-eyebrow"></p><div id="practice-content"></div><p id="practice-message" role="status" aria-live="polite"></p><noscript>JavaScript is required for adaptive practice. Offline packets support local answer saving through JavaScript as well.</noscript></section>';ql_end();
