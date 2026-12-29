<?php
/** Session inventory and independently verifiable audit chain. No schema changes at runtime. */
function qs_private_dir(): string {
    $envPath = trim((string)(function_exists('qc_env') ? qc_env('QC_PRIVATE_PATH', '') : (getenv('QC_PRIVATE_PATH') ?: '')));
    // Safely ignore Windows drive paths (e.g. C:/...) when deployed on Linux shared hosts like InfinityFree.
    if ($envPath !== '' && DIRECTORY_SEPARATOR === '/' && preg_match('/^[A-Za-z]:[\\\\\/]/', $envPath)) {
        $envPath = '';
    }
    $dir = $envPath !== '' ? $envPath : QC_ROOT . '/storage/private';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Private storage unavailable');
    }
    return rtrim($dir, '/\\');
}
function qs_key(): string {
    $env = function_exists('qc_env') ? qc_env('QC_AUDIT_KEY', '') : (getenv('QC_AUDIT_KEY') ?: '');
    if ($env && strlen($env) >= 32) return $env;
    $file = qs_private_dir() . '/audit.key';
    if (!is_file($file)) {
        $f = @fopen($file, 'x');
        if ($f) { fwrite($f, bin2hex(random_bytes(32))); fclose($f); @chmod($file, 0600); }
    }
    $key = @file_get_contents($file);
    if (!$key || strlen($key) < 32) throw new RuntimeException('Invalid audit key');
    return $key;
}
function qs_event(mysqli $c,?int $uid,string $type,string $details,string $severity='info'): void {
    db_exec($c,'INSERT INTO security_events(user_id,event_type,severity,details) VALUES(?,?,?,?)','isss',[$uid,$type,$severity,mb_substr($details,0,1000)]);
}
/** Call inside a transaction. Locking a single chain head serializes concurrent appenders. */
function qs_audit(mysqli $c,int $actor,string $action,array $data=[]): void {
    $head=db_one($c,'SELECT * FROM audit_chain_head WHERE id=1 FOR UPDATE');
    $payload=json_encode(['actor'=>$actor,'action'=>$action,'data'=>$data,'at'=>gmdate('c'),'nonce'=>bin2hex(random_bytes(8))],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $hash=hash_hmac('sha256',$head['last_hash'].'\n'.$payload,qs_key());
    $id=db_exec($c,'INSERT INTO security_audit(payload,previous_hash,entry_hash) VALUES(?,?,?)','sss',[$payload,$head['last_hash'],$hash]);
    db_exec($c,'UPDATE audit_chain_head SET last_hash=?,last_id=? WHERE id=1','si',[$hash,$id]);
}
function qs_verify_audit(mysqli $c): array {
    $c->begin_transaction();try{
        $head=db_one($c,'SELECT * FROM audit_chain_head WHERE id=1 FOR UPDATE');$prev=str_repeat('0',64);$last=0;$ok=true;$count=0;
        $rows=$c->query('SELECT * FROM security_audit ORDER BY id');while($r=$rows->fetch_assoc()){
            if(!hash_equals($prev,$r['previous_hash']) || !hash_equals(hash_hmac('sha256',$prev.'\n'.$r['payload'],qs_key()),$r['entry_hash'])){$ok=false;break;}
            $prev=$r['entry_hash'];$last=(int)$r['id'];$count++;
        }
        $ok=$ok && hash_equals($prev,$head['last_hash']) && $last===(int)$head['last_id'];$c->commit();
        return ['ok'=>$ok,'entries'=>$count,'last_id'=>$last,'last_hash'=>$prev,'checked_at'=>gmdate('c')];
    }catch(Throwable $e){$c->rollback();throw $e;}
}
function qs_register_session(mysqli $c,int $uid): void {
    $token=bin2hex(random_bytes(32));$_SESSION['session_inventory_token']=$token;$_SESSION['authenticated_at']=time();
    $hash=hash('sha256',$token);$label=mb_substr(device_label(),0,200);
    $known=(int)db_scalar($c,'SELECT COUNT(*) FROM user_sessions WHERE user_id=? AND label=?','is',[$uid,$label]);
    db_exec($c,'INSERT INTO user_sessions(user_id,token_hash,label,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL 12 HOUR))','iss',[$uid,$hash,$label]);
    if(!$known)qs_event($c,$uid,'new_browser','A previously unseen browser label signed in. This is a signal, not proof of compromise.','warning');
}
function qs_valid_session(mysqli $c,array $u): bool {
    if(PHP_SAPI==='cli')return true;
    $token=$_SESSION['session_inventory_token']??'';if(!is_string($token)||!$token)return false;
    $hash=hash('sha256',$token);$r=db_one($c,'SELECT id,last_seen FROM user_sessions WHERE token_hash=? AND user_id=? AND revoked_at IS NULL AND expires_at>NOW()','si',[$hash,(int)$u['id']]);
    $idle=(int)$u['role_id']===1?1800:7200;
    if(!$r || strtotime($r['last_seen'])<time()-$idle)return false;
    db_exec($c,'UPDATE user_sessions SET last_seen=NOW() WHERE id=?','i',[(int)$r['id']]);return true;
}
function qs_stepup(mysqli $c,array $u,string $password): void {
    qc_rate_limit($c,'stepup:'.$u['id'],5,900);
    $hash=db_scalar($c,'SELECT password FROM users WHERE id=?','i',[(int)$u['id']]);
    if(!$hash || !password_verify($password,$hash)){qs_event($c,(int)$u['id'],'stepup_failed','Password confirmation failed.','warning');throw new DomainException('Password confirmation failed.');}
    session_regenerate_id(true);$_SESSION['stepup_at']=time();
}
function qs_require_stepup(): void {
    if(time()-(int)($_SESSION['stepup_at']??0)>300)throw new DomainException('Confirm your password in Security first, then retry within five minutes.');
}
