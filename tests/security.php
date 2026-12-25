<?php
declare(strict_types=1);
define('APP_KEY',random_bytes(32));define('INDEX_KEY',random_bytes(32));require __DIR__.'/../app/security.php';require __DIR__.'/../app/forms.php';
function check(bool $value,string $name): void {if(!$value)throw new RuntimeException('Failed: '.$name);echo "PASS $name\n";}
$a=seal('synthetic member','record:1');$b=seal('synthetic member','record:1');check($a!==$b,'unique nonce');check(unseal($a,'record:1')==='synthetic member','encryption round trip');check(unseal(seal('','record:1'),'record:1')==='','empty plaintext');
try{unseal($a,'record:2');throw new LogicException('context accepted');}catch(RuntimeException $x){check(true,'context binding');}
$a[35]=chr(ord($a[35])^1);try{unseal($a,'record:1');throw new LogicException('tampering accepted');}catch(RuntimeException $x){check(true,'tamper rejection');}
check(blind('email','demo@example.test')===blind('email','demo@example.test'),'exact index');check(blind('email','demo')!==blind('ip','demo'),'index domain separation');
check(e('<script>')==='&lt;script&gt;','HTML escape');
$fields=normalize_fields(default_fields());check(count($fields)===20,'default field schema');
$email=array_values(array_filter($fields,fn($f)=>$f['key']==='email'))[0];check(validate_value($email,'Demo@Example.test')==='demo@example.test','email normalization');
try{validate_value($email,'invalid');throw new LogicException('invalid email accepted');}catch(InvalidArgumentException $x){check(true,'email validation');}
$_SESSION=['captcha'=>['login'=>['hash'=>blind('captcha','ABC123'),'expires'=>time()+30]]];$_POST=['captcha'=>'ABC123'];check(captcha_check('login'),'captcha valid');check(!captcha_check('login'),'captcha single use');
if(defined('PASSWORD_ARGON2ID'))check(password_verify('synthetic-password-123',password_make('synthetic-password-123')),'password hashing');
