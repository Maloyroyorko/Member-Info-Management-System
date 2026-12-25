<?php
declare(strict_types=1);
require_once __DIR__.'/security.php';
ini_set('display_errors','0');
set_exception_handler(function(Throwable $x){error_log('MIMS request failed ('.get_class($x).')');abort(500,'An unexpected error occurred. Contact the administrator.');});
$root=realpath(dirname(__DIR__));$webroot=realpath($_SERVER['DOCUMENT_ROOT']??$root)?:$root;
$path=getenv('MIMS_CONFIG')?:dirname($webroot).'/mims-private/config.php';
$real=realpath($path);
if(!$real||!is_file($real)||str_starts_with($real,$webroot.DIRECTORY_SEPARATOR)||str_starts_with($real,$root.DIRECTORY_SEPARATOR))abort(503,'Configure the private application configuration.');
$config=require $real;
foreach(['app_key'=>'APP_KEY','index_key'=>'INDEX_KEY'] as $k=>$const){$key=base64_decode($config[$k]??'',true);if($key===false||strlen($key)!==32)abort(503,'Invalid private key configuration.');define($const,$key);}
if(hash_equals(APP_KEY,INDEX_KEY))abort(503,'Use independent keys.');
date_default_timezone_set($config['timezone']??'Asia/Dhaka');
$base=rtrim($config['base_url']??'','/');$dev=PHP_SAPI==='cli-server'&&!empty($config['dev_http'])&&in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true);
if(!preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]+)?(?:/[a-zA-Z0-9_-]+)*$~D',$base)&&!($dev&&preg_match('~^http://127\.0\.0\.1:[0-9]+$~D',$base)))abort(503,'Set an HTTPS base URL.');
define('BASE_URL',$base);
if(PHP_SAPI!=='cli'){
    if(!$dev&&(empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off'))abort(403,'HTTPS is required.');
    header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
    session_name('MIMSSESSID');session_set_cookie_params(['path'=>'/','secure'=>!$dev,'httponly'=>true,'samesite'=>'Strict']);session_start();
}
$d=$config['db'];$pdo=new PDO("mysql:host={$d['host']};dbname={$d['name']};charset=utf8mb4",$d['user'],$d['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
require_once __DIR__.'/forms.php';require_once __DIR__.'/ui.php';
