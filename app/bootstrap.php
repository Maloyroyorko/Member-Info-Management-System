<?php
declare(strict_types=1);
$configFile=dirname(__DIR__).'/config/config.php';
if(!is_file($configFile)){http_response_code(503);exit('Configure config/config.php first.');}
$config=require $configFile;date_default_timezone_set($config['timezone']??'UTC');
$key=base64_decode((string)($config['app_key']??''),true);
if($key===false||strlen($key)!==32){http_response_code(503);exit('APP_KEY must be base64 for exactly 32 random bytes.');}
if(empty($config['private_storage'])||!is_dir($config['private_storage'])){http_response_code(503);exit('Create private storage outside the web root.');}
define('APP_KEY',$key);define('PRIVATE_STORAGE',rtrim($config['private_storage'],'/'));define('APP_NAME',(string)$config['app_name']);define('BASE_URL',rtrim((string)$config['base_url'],'/'));
$secure=!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off';session_name($config['session_name']??'MIMSSESSID');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Strict']);if(session_status()!==PHP_SESSION_ACTIVE)session_start();
$dsn="mysql:host={$config['db']['host']};dbname={$config['db']['name']};charset=utf8mb4";
try{$pdo=new PDO($dsn,$config['db']['user'],$config['db']['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}catch(Throwable $e){error_log($e->getMessage());http_response_code(503);exit('Database unavailable.');}
require_once __DIR__.'/security.php';
