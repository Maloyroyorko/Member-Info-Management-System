<?php
declare(strict_types=1);
define('APP_KEY',random_bytes(32));define('INDEX_KEY',random_bytes(32));require __DIR__.'/../app/security.php';require __DIR__.'/../app/forms.php';
$pdo=new PDO('mysql:host=127.0.0.1;dbname=mims;charset=utf8mb4','mims','testpass',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
function check(bool $result,string $name):void{if(!$result)throw new RuntimeException('Failed: '.$name);echo "PASS $name\n";}
check(!registration_open(),'fresh registration closed');
check(throttle('test',2,60,'synthetic'),'first attempt');check(throttle('test',2,60,'synthetic'),'second attempt');check(!throttle('test',2,60,'synthetic'),'lockout');
db('UPDATE rate_limits SET expires_at=0');check(throttle('test',2,60,'synthetic'),'lockout expiry');
db('INSERT INTO form_versions(definition) VALUES(?)',[json_encode(default_fields())]);$version=(int)$pdo->lastInsertId();
db('INSERT INTO registrations(form_version,email_index,payload) VALUES(?,?,?)',[$version,blind('email','synthetic@example.test'),'']);$id=(int)$pdo->lastInsertId();
db('UPDATE registrations SET payload=? WHERE id=?',[seal(json_encode(['email'=>'synthetic@example.test']),'record:'.$id),$id]);
$row=db('SELECT * FROM registrations WHERE id=?',[$id])->fetch();check(record_values($row)['email']==='synthetic@example.test','encrypted DB round trip');
store_images($id,['photo'=>['image/jpeg','synthetic bytes']]);$f=db('SELECT * FROM private_files WHERE registration_id=?',[$id])->fetch();check(unseal($f['ciphertext'],'file:'.$id.':photo')==='synthetic bytes','encrypted image storage');
db('DELETE FROM registrations WHERE id=?',[$id]);check((int)db('SELECT COUNT(*) FROM private_files WHERE registration_id=?',[$id])->fetchColumn()===0,'cascade document deletion');
