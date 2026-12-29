<?php
require_once __DIR__ . '/includes/auth.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    $page_title='Sign out'; include __DIR__.'/includes/header.php';
    echo '<main class="container py-5"><section class="qc-card p-4"><h1>Sign out</h1><form method="post">'.csrf_field().'<button class="btn qc-btn" type="submit">Confirm sign out</button></form></section></main>';
    include __DIR__.'/includes/footer.php'; exit;
}
csrf_verify();
if (!empty($_SESSION['user_id']) && !empty($_SESSION['device_token'])) {
    db_exec($conn,'UPDATE users SET device_token=NULL, device_info=NULL WHERE id=? AND device_token=?','is',[(int)$_SESSION['user_id'],$_SESSION['device_token']]);
    audit_log($conn,'LOGOUT',(int)$_SESSION['user_id']);
}
if (!empty($_SESSION['session_inventory_token'])) db_exec($conn,'UPDATE user_sessions SET revoked_at=NOW() WHERE token_hash=?','s',[hash('sha256',$_SESSION['session_inventory_token'])]);
$_SESSION=[];
$p=session_get_cookie_params();
setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$p['path'],'domain'=>$p['domain'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']);
session_destroy();
redirect(base_url('login.php'));
