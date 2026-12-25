<?php
declare(strict_types=1);
function e(mixed $v): string {return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function scalar(mixed $v): string {return is_string($v)?$v:'';}
function csrf_token(): string {return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));}
function csrf_check(): void {if (!isset($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'],scalar($_POST['_csrf']??null))) abort(419,'Invalid request. Refresh and try again.');}
function abort(int $status,string $message): never {http_response_code($status);exit($message);}
function seal(string $value,string $context): string {
    $nonce=random_bytes(12);$tag='';
    $cipher=openssl_encrypt($value,'aes-256-gcm',APP_KEY,OPENSSL_RAW_DATA,$nonce,$tag,$context,16);
    if($cipher===false||strlen($tag)!==16)throw new RuntimeException('Encryption failed.');
    return "MIMS1".$nonce.$tag.$cipher;
}
function unseal(string $value,string $context): string {
    if(strlen($value)<33||substr($value,0,5)!=='MIMS1')throw new RuntimeException('Invalid ciphertext.');
    $plain=openssl_decrypt(substr($value,33),'aes-256-gcm',APP_KEY,OPENSSL_RAW_DATA,substr($value,5,12),substr($value,17,16),$context);
    if($plain===false)throw new RuntimeException('Ciphertext verification failed.');
    return $plain;
}
function blind(string $scope,string $value): string {return hash_hmac('sha256',$scope."\0".$value,INDEX_KEY);}
function iphash(): string {return blind('ip',$_SERVER['REMOTE_ADDR']??'cli');}
function db(string $sql,array $params=[]): PDOStatement {global $pdo;$q=$pdo->prepare($sql);$q->execute($params);return $q;}
function setting(string $k,string $default=''): string { $v=db('SELECT setting_value FROM settings WHERE setting_key=?',[$k])->fetchColumn();return $v===false?$default:(string)$v;}
function save_setting(string $k,string $v): void {db('INSERT INTO settings VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$k,$v]);}
function audit(string $action,?int $target=null,string $result='ok'): void {db('INSERT INTO audit_logs(admin_id,action,target_id,result,ip_hash) VALUES(?,?,?,?,?)',[$_SESSION['admin_id']??null,$action,$target,$result,iphash()]);}
function throttle(string $scope,int $limit,int $seconds,string $identity=''): bool {
    global $pdo;$key=blind('rate',$scope.'|'.($identity!==''?$identity:($_SERVER['REMOTE_ADDR']??'cli')));$now=time();
    $pdo->beginTransaction();
    try {
        db('INSERT INTO rate_limits VALUES(?,0,?) ON DUPLICATE KEY UPDATE bucket_key=VALUES(bucket_key)',[$key,$now+$seconds]);
        $row=db('SELECT attempts,expires_at FROM rate_limits WHERE bucket_key=? FOR UPDATE',[$key])->fetch();
        $count=(int)$row['attempts'];$expiry=(int)$row['expires_at'];
        if($expiry<=$now){$count=0;$expiry=$now+$seconds;}
        if($count >= $limit){$pdo->commit();return false;}
        db('UPDATE rate_limits SET attempts=?,expires_at=? WHERE bucket_key=?',[$count+1,$expiry,$key]);$pdo->commit();return true;
    }catch(Throwable $x){if($pdo->inTransaction())$pdo->rollBack();throw $x;}
}
function captcha_check(string $purpose): bool {
    $c=$_SESSION['captcha'][$purpose]??null;unset($_SESSION['captcha'][$purpose]);
    return is_array($c)&&$c['expires']>=time()&&hash_equals($c['hash'],blind('captcha',strtoupper(trim(scalar($_POST['captcha']??null)))));
}
function password_make(string $p): string {if(strlen($p)<14||strlen($p)>256)throw new InvalidArgumentException('Password must be 14–256 bytes.');return password_hash($p,PASSWORD_ARGON2ID);}
function require_admin(bool $owner=false): array {
    if(!isset($_SESSION['admin_id'],$_SESSION['version'],$_SESSION['started'],$_SESSION['seen']))redirect('/ewuinn-administrator/');
    $a=db('SELECT * FROM admins WHERE id=? AND active=1',[$_SESSION['admin_id']])->fetch();
    if(!$a||(int)$a['session_version']!==$_SESSION['version']||time()-$_SESSION['seen']>max(5,min(60,(int)setting('idle_minutes','20')))*60||time()-$_SESSION['started']>28800){$_SESSION=[];session_regenerate_id(true);redirect('/ewuinn-administrator/');}
    $_SESSION['seen']=time();if($owner&&$a['role']!=='owner')abort(403,'Owner access required.');return $a;
}
function redirect(string $path): never {header('Location: '.BASE_URL.$path,true,303);exit;}
function registration_open(): bool {
    if(setting('installed')!=='1'||setting('maintenance')==='1'||setting('registration_enabled')!=='1')return false;
    $now=time();$start=setting('opens');$end=setting('closes');
    return ($start===''||strtotime($start)<=$now)&&($end===''||strtotime($end)>$now);
}
