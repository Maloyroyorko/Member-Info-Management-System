<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
if(setting('installed')==='1')abort(403,'Installation is locked.');
if(!defined('PASSWORD_ARGON2ID')||!extension_loaded('gd')||!extension_loaded('fileinfo'))abort(503,'Required PHP extensions: Argon2id, GD, Fileinfo.');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check();if(!throttle('setup',5,900))abort(429,'Try again later.');
    $secret=scalar($config['setup_token']??null);
    if(strlen($secret)<32||!hash_equals($secret,scalar($_POST['setup_token']??null)))$error='Invalid setup token.';
    else try{
        $u=trim(scalar($_POST['username']??null));if(!preg_match('/^[a-zA-Z0-9_.-]{4,80}$/D',$u))throw new InvalidArgumentException('Invalid username.');
        $hash=password_make(scalar($_POST['password']??null));
        $pdo->beginTransaction();$locked=db("SELECT setting_value FROM settings WHERE setting_key='installed' FOR UPDATE")->fetchColumn();
        if($locked!=='0')throw new InvalidArgumentException('Already installed.');
        db("INSERT INTO admins(username,password_hash,role) VALUES(?,?,'owner')",[$u,$hash]);
        db('INSERT INTO form_versions(definition) VALUES(?)',[json_encode(default_fields(),JSON_THROW_ON_ERROR)]);
        save_setting('installed','1');save_setting('registration_enabled','0');audit('install.completed');$pdo->commit();redirect('/ewuinn-administrator/');
    }catch(InvalidArgumentException $x){if($pdo->inTransaction())$pdo->rollBack();$error=$x->getMessage();}catch(Throwable $x){if($pdo->inTransaction())$pdo->rollBack();throw $x;}
}
head('First installation');echo '<section class="panel narrow"><h1>Create administrator</h1><p>Registration will remain closed.</p>';alert($error);
?><form method="post"><?=token()?><label>Private setup token<input type="password" name="setup_token" required></label><label>Username<input name="username" value="ewuinn" required></label><label>New password<input type="password" name="password" minlength="14" required autocomplete="new-password"></label><button>Initialize system</button></form></section><?php foot();
