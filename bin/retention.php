<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
$days=max(1,min(3650,(int)setting('retention_days','90')));$cutoff=date('Y-m-d H:i:s',time()-$days*86400);
$count=(int)db('SELECT COUNT(*) FROM registrations WHERE created_at<?',[$cutoff])->fetchColumn();
if(!in_array('--apply',$argv,true)){echo "Records past retention: $count. Run with --apply only after approval and backup policy review.\n";exit;}
$pdo->beginTransaction();$deleted=db('DELETE FROM registrations WHERE created_at<?',[$cutoff])->rowCount();db('DELETE FROM rate_limits WHERE expires_at<?',[time()]);audit('retention.purged',null,'ok');$pdo->commit();echo "Deleted $deleted expired records and their images.\n";
