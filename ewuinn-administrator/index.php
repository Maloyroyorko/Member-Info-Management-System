<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
if(setting('installed')!=='1')redirect('/install.php');
$page=scalar($_GET['page']??'dashboard');
$error='';$post=$_SERVER['REQUEST_METHOD']==='POST';
if(empty($_SESSION['admin_id'])){
    if($post){
        csrf_check();$username=trim(scalar($_POST['username']??null));$password=scalar($_POST['password']??null);
        $limit=max(3,min(20,(int)setting('login_limit','5')));$window=max(60,min(3600,(int)setting('login_window','900')));
        if(!throttle('login-ip',$limit,$window)||!throttle('login-account',$limit*3,$window,strtolower($username))){audit('login.blocked',null,'denied');abort(429,'Temporarily locked. Try again later.');}
        $verified=captcha_check('login');$a=db('SELECT * FROM admins WHERE username=? AND active=1',[$username])->fetch();
        if($verified&&$a&&strlen($password)<=256&&password_verify($password,$a['password_hash'])){
            session_regenerate_id(true);$_SESSION=['admin_id'=>(int)$a['id'],'version'=>(int)$a['session_version'],'started'=>time(),'seen'=>time()];audit('login.success');redirect('/ewuinn-administrator/');
        }
        audit('login.failed',null,'denied');$error='Invalid credentials or verification.';
    }
    head('Administrator login');echo '<section class="panel narrow"><h1>Administrator login</h1>';alert($error);
    ?><form method="post"><?=token()?><label>Username<input name="username" required autocomplete="username"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><?php captcha_widget('login');?><button>Sign in</button></form></section><?php foot();exit;
}
$admin=require_admin();$owner=$admin['role']==='owner';
if($post)csrf_check();
if($page==='logout'){if(!$post)abort(405,'POST required.');audit('logout');$_SESSION=[];session_destroy();redirect('/ewuinn-administrator/');}
$ownerPages=['settings','fields','accounts','security','audit','exports','export','delete'];
if(in_array($page,$ownerPages,true)&&!$owner)abort(403,'Owner access required.');
if($page==='file'){
    $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);if(!$id)abort(404,'Not found.');
    $f=db('SELECT * FROM private_files WHERE id=?',[$id])->fetch();if(!$f)abort(404,'Not found.');
    if(!$owner)abort(403,'Document access requires owner role.');
    $data=unseal($f['ciphertext'],'file:'.$f['registration_id'].':'.$f['field_key']);audit('file.viewed',(int)$f['registration_id']);
    header('Content-Type: image/jpeg');header('Content-Disposition: inline; filename="document.jpg"');echo $data;exit;
}
if($page==='export'){require dirname(__DIR__).'/app/exports.php';exit;}
try{
    if($post&&$page==='settings'){
        $action=scalar($_POST['action']??null);
        if($action==='save'){
            $keys=['organization_name','site_title','tagline','closed_message','privacy_notice','credit','credit_url','registration_slug','opens','closes','background','surface','text','accent','button_text','border','font','retention_days'];
            $values=[];foreach($keys as $k)$values[$k]=trim(scalar($_POST[$k]??null));
            if($values['organization_name']===''||$values['privacy_notice']===''||!preg_match('/^[a-z0-9][a-z0-9-]{1,59}$/D',$values['registration_slug'])||in_array($values['registration_slug'],['admin','ewuinn-administrator','assets','app','config','database','docs','tests','bin','vendor','storage'],true))throw new InvalidArgumentException('Invalid organization, notice or registration slug.');
            if(filter_var($values['credit_url'],FILTER_VALIDATE_URL)===false||parse_url($values['credit_url'],PHP_URL_SCHEME)!=='https')throw new InvalidArgumentException('Developer link must be HTTPS.');
            foreach(['background','surface','text','accent','button_text','border'] as $k)if(!preg_match('/^#[0-9a-fA-F]{6}$/D',$values[$k]))throw new InvalidArgumentException('Invalid color.');
            foreach(['opens','closes'] as $k)if($values[$k]!==''&&strtotime($values[$k])===false)throw new InvalidArgumentException('Invalid schedule.');
            if($values['opens']!==''&&$values['closes']!==''&&strtotime($values['opens'])>=strtotime($values['closes']))throw new InvalidArgumentException('Closing time must follow opening time.');
            if(!in_array($values['font'],['system','serif'],true))throw new InvalidArgumentException('Invalid font.');
            $values['retention_days']=(string)max(1,min(3650,(int)$values['retention_days']));
            $values['nid_allowed']=isset($_POST['nid_allowed'])?'1':'0';$values['maintenance']=isset($_POST['maintenance'])?'1':'0';
            $values['registration_enabled']=isset($_POST['registration_enabled'])?'1':'0';
            if(isset($_FILES['logo'])&&$_FILES['logo']['error']!==UPLOAD_ERR_NO_FILE){[, $img]=image_upload($_FILES['logo']);if(strlen($img)>400000)throw new InvalidArgumentException('Logo must be smaller than 400 KB after processing.');$values['logo']=base64_encode($img);}
            if(isset($_POST['remove_logo']))$values['logo']='';
            foreach($values as $k=>$v)if($k!=='logo'&&strlen($v)>4000)throw new InvalidArgumentException('Setting too long.');
            // Logo uses MEDIUMTEXT migration in schema.
            $pdo->beginTransaction();foreach($values as $k=>$v)save_setting($k,$v);audit('settings.updated');$pdo->commit();redirect('/ewuinn-administrator/?page=settings');
        }
    }
    if($post&&$page==='fields'){
        $raw=is_array($_POST['rows']??null)?array_values($_POST['rows']):[];$rows=[];
        foreach($raw as $f){if(!is_array($f)||isset($f['remove'])||trim(scalar($f['key']??null))==='')continue;$f['options']=preg_split('/\r?\n/',scalar($f['options']??null));$f['order']=(int)($f['order']??0);$rows[]=$f;}
        usort($rows,fn($a,$b)=>$a['order']<=>$b['order']);$fields=normalize_fields($rows);
        db('INSERT INTO form_versions(definition) VALUES(?)',[json_encode($fields,JSON_THROW_ON_ERROR)]);audit('form.published');redirect('/ewuinn-administrator/?page=fields');
    }
    if($post&&$page==='accounts'){
        $action=scalar($_POST['action']??null);
        if(!password_verify(scalar($_POST['current_password']??null),$admin['password_hash']))throw new InvalidArgumentException('Confirm your current password.');
        if($action==='add'){
            $u=trim(scalar($_POST['username']??null));$role=scalar($_POST['role']??null);if(!preg_match('/^[a-zA-Z0-9_.-]{4,80}$/D',$u)||!in_array($role,['owner','reviewer'],true))throw new InvalidArgumentException('Invalid username or role.');
            db('INSERT INTO admins(username,password_hash,role) VALUES(?,?,?)',[$u,password_make(scalar($_POST['password']??null)),$role]);audit('admin.created',(int)$pdo->lastInsertId());
        }elseif($action==='delete'){
            $id=(int)($_POST['id']??0);if($id===(int)$admin['id'])throw new InvalidArgumentException('Cannot delete your own account.');
            $pdo->beginTransaction();$owners=db("SELECT id FROM admins WHERE role='owner' AND active=1 ORDER BY id FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);if(!in_array((int)$admin['id'],array_map('intval',$owners),true))throw new InvalidArgumentException('Owner access changed.');db('DELETE FROM admins WHERE id=?',[$id]);audit('admin.deleted',$id);$pdo->commit();
        }elseif($action==='password'){
            $u=trim(scalar($_POST['username']??null));if(!preg_match('/^[a-zA-Z0-9_.-]{4,80}$/D',$u))throw new InvalidArgumentException('Invalid username.');
            db('UPDATE admins SET username=?,password_hash=?,session_version=session_version+1 WHERE id=?',[$u,password_make(scalar($_POST['password']??null)),$admin['id']]);audit('admin.password.changed',(int)$admin['id']);$_SESSION=[];session_regenerate_id(true);redirect('/ewuinn-administrator/');
        }
        redirect('/ewuinn-administrator/?page=accounts');
    }
    if($post&&$page==='password'){
        if(!password_verify(scalar($_POST['current_password']??null),$admin['password_hash']))throw new InvalidArgumentException('Incorrect current password.');
        db('UPDATE admins SET password_hash=?,session_version=session_version+1 WHERE id=?',[password_make(scalar($_POST['password']??null)),$admin['id']]);audit('admin.password.changed',(int)$admin['id']);$_SESSION=[];session_regenerate_id(true);redirect('/ewuinn-administrator/');
    }
    if($post&&$page==='security'){
        if(isset($_POST['unblock'])){$key=scalar($_POST['unblock']);if(preg_match('/^[0-9a-f]{64}$/D',$key)){db('DELETE FROM rate_limits WHERE bucket_key=?',[$key]);audit('rate.unblocked');}}
        else{foreach(['login_limit'=>[3,20],'login_window'=>[60,3600],'submit_limit'=>[1,30],'idle_minutes'=>[5,60]] as $k=>[$min,$max])save_setting($k,(string)max($min,min($max,(int)($_POST[$k]??$min))));audit('security.updated');}
        redirect('/ewuinn-administrator/?page=security');
    }
    if($post&&$page==='delete'){
        $id=(int)($_POST['id']??0);if(!password_verify(scalar($_POST['current_password']??null),$admin['password_hash']))throw new InvalidArgumentException('Confirm your password.');
        $pdo->beginTransaction();db('DELETE FROM registrations WHERE id=?',[$id]);audit('record.deleted',$id);$pdo->commit();redirect('/ewuinn-administrator/?page=members');
    }
    if($post&&$page==='profile'){
        $id=(int)($_GET['id']??0);$r=db('SELECT * FROM registrations WHERE id=?',[$id])->fetch();if(!$r)abort(404,'Record not found.');
        $status=scalar($_POST['status']??null);if(!in_array($status,['new','reviewed','approved','rejected','archived'],true))throw new InvalidArgumentException('Invalid status.');
        $pdo->beginTransaction();db('UPDATE registrations SET status=? WHERE id=?',[$status,$id]);
        if($owner&&isset($_POST['edit'])){ $old=record_values($r);$form=record_fields($r);$valid=array_values(array_filter($form,fn($f)=>array_key_exists($f['key'],$old)||in_array($f['type'],['image','file'],true)&&$f['enabled']));
            $existing=array_fill_keys(db('SELECT field_key FROM private_files WHERE registration_id=?',[$id])->fetchAll(PDO::FETCH_COLUMN),true);
            [$vals,$files]=read_submission($valid,is_array($_POST['fields']??null)?$_POST['fields']:[],form_uploads($valid),$existing);
            $vals=array_replace($old,$vals);db('UPDATE registrations SET payload=?,email_index=? WHERE id=?',[seal(json_encode($vals,JSON_THROW_ON_ERROR),'record:'.$id),blind('email',$vals['email']),$id]);store_images($id,$files);
        }
        audit('record.updated',$id);$pdo->commit();redirect('/ewuinn-administrator/?page=profile&id='.$id);
    }
}catch(InvalidArgumentException $x){if($pdo->inTransaction())$pdo->rollBack();$error=$x->getMessage();}catch(PDOException $x){if($pdo->inTransaction())$pdo->rollBack();$error='Operation failed. Check for a duplicate or invalid value.';}
head(ucfirst($page),true);alert($error);
if($page==='dashboard'){
    echo '<h1>Overview</h1><div class="grid">';
    foreach(['Total members'=>(int)db('SELECT COUNT(*) FROM registrations')->fetchColumn(),'Pending review'=>(int)db("SELECT COUNT(*) FROM registrations WHERE status='new'")->fetchColumn(),'Registration'=>registration_open()?'OPEN':'CLOSED'] as $k=>$v)echo '<article class="card"><span class="muted">'.e($k).'</span><span class="stat">'.e($v).'</span></article>';
    echo '</div><div class="panel"><h2>Data protection</h2><p>All member values and images use authenticated encryption. The public form is closed until an owner enables it.</p><a href="'.admin_url('password').'">Change my password</a></div>';
}elseif($page==='members'){
    $q=trim(scalar($_GET['q']??null));$status=scalar($_GET['status']??null);$offset=max(0,min(100000,(int)($_GET['offset']??0)));
    $where=[];$args=[];if(in_array($status,['new','reviewed','approved','rejected','archived'],true)){$where[]='status=?';$args[]=$status;}
    if(filter_var($q,FILTER_VALIDATE_EMAIL)){$where[]='email_index=?';$args[]=blind('email',strtolower($q));}
    elseif($q!==''&&ctype_digit($q)){$where[]='id=?';$args[]=(int)$q;}
    $rows=db('SELECT * FROM registrations'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY id DESC LIMIT 100 OFFSET '.$offset,$args)->fetchAll();
    echo '<h1>Member directory</h1><form class="panel" method="get"><input type="hidden" name="page" value="members"><div class="field-grid"><label>Search email, name or ID<input name="q" value="'.e($q).'"></label><label>Status<select name="status"><option value="">All</option>';foreach(['new','reviewed','approved','rejected','archived'] as $s)echo '<option'.($s===$status?' selected':'').'>'.$s.'</option>';echo '</select></label></div><button>Search</button><small>Name and other text searches apply to the current 100-record page.</small></form><div class="grid">';
    $found=0;foreach($rows as $r){$v=record_values($r);if($q!==''&&!filter_var($q,FILTER_VALIDATE_EMAIL)&&!ctype_digit($q)&&stripos(implode(' ',array_intersect_key($v,array_flip($owner?['full_name','bangla_name','university','department','batch','student_id','phone','event']:['full_name','bangla_name','university','department','batch','event']))),$q)===false)continue;$found++;echo '<article class="card"><div class="row">';
        if($owner){$pic=db("SELECT id FROM private_files WHERE registration_id=? AND field_key='photo'",[$r['id']])->fetchColumn();if($pic)echo '<img class="avatar" alt="Member photo" src="'.admin_url('file').'&amp;id='.$pic.'">';}
        echo '<div><h3>'.e($v['full_name']??'Member').'</h3><span class="meta">'.e($v['university']??'').'</span></div></div><p>'.e($v['email']??'').'</p><p class="status">'.e($r['status']).'</p><a class="button outline" href="'.admin_url('profile').'&amp;id='.$r['id'].'">Open profile</a></article>';
    }echo '</div>';if(!$found)alert('No matching records on this page.');echo '<div class="pagebar">';if($offset>0)echo '<a href="'.admin_url('members').'&amp;offset='.max(0,$offset-100).'&amp;q='.rawurlencode($q).'&amp;status='.rawurlencode($status).'">Previous</a>';if(count($rows)===100)echo '<a href="'.admin_url('members').'&amp;offset='.($offset+100).'&amp;q='.rawurlencode($q).'&amp;status='.rawurlencode($status).'">Next</a>';echo '</div>';audit('directory.viewed');
}elseif($page==='profile'){
    $id=(int)($_GET['id']??0);$r=db('SELECT * FROM registrations WHERE id=?',[$id])->fetch();if(!$r)abort(404,'Record not found.');$v=record_values($r);$fields=record_fields($r);audit('record.viewed',$id);
    echo '<a href="'.admin_url('members').'">← Members</a><h1>'.e($v['full_name']??'Member').'</h1><p>Record #'.$id.' · '.e($r['created_at']).'</p><form method="post" enctype="multipart/form-data">'.token().'<div class="panel"><label>Review status<select name="status">';foreach(['new','reviewed','approved','rejected','archived'] as $s)echo '<option'.($s===$r['status']?' selected':'').'>'.$s.'</option>';echo '</select></label>';
    if($owner){echo '<input type="hidden" name="edit" value="1"><div class="field-grid">';foreach($fields as $f)if(array_key_exists($f['key'],$v)||($f['enabled']&&in_array($f['type'],['image','file'],true)))control($f,$v[$f['key']]??'',true);echo '</div>';}else{foreach($fields as $f)if(!$f['restricted']&&array_key_exists($f['key'],$v))echo '<p><b>'.e($f['label']).'</b><br>'.e($v[$f['key']]).'</p>';}
    echo '<button>Save changes</button></div></form>';
    if($owner){echo '<div class="panel"><h2>Private documents</h2>';foreach(db('SELECT id,field_key FROM private_files WHERE registration_id=?',[$id])->fetchAll() as $f)echo '<p><a href="'.admin_url('file').'&amp;id='.$f['id'].'">'.e($f['field_key']).' — view / save image</a></p>';echo '</div><form class="panel" action="'.admin_url('delete').'" method="post">'.token().'<h2>Delete record</h2><p>Permanently deletes this record and its documents from the live database. Backups follow the backup retention policy.</p><input type="hidden" name="id" value="'.$id.'"><label>Confirm current password<input type="password" name="current_password" required></label><button class="outline">Permanently delete</button></form>';}
}elseif($page==='delete'){echo '<p><a href="'.admin_url('members').'">Return to members</a></p>';}elseif($page==='fields'){
    [, $fields]=current_form();$fields[]=['key'=>'','label'=>'','type'=>'text','section'=>'Other','required'=>false,'enabled'=>true,'restricted'=>true,'options'=>[],'help'=>''];
    echo '<h1>Form builder</h1><p>Publish a new version; historical records keep their original field definitions. NID fields need a separate activation in Settings.</p><form method="post">'.token();
    foreach($fields as $i=>$f){$p='rows['.$i.']';echo '<fieldset><legend>'.e($f['label']?:'Add field').'</legend><div class="field-grid">';foreach(['key'=>'Internal key','label'=>'Label','section'=>'Section','help'=>'Help text'] as $k=>$l)echo '<label>'.$l.'<input name="'.$p.'['.$k.']" value="'.e($f[$k]).'"></label>';echo '<label>Order<input type="number" name="'.$p.'[order]" value="'.($i*10).'"></label><label>Type<select name="'.$p.'[type]">';foreach(field_types() as $t)echo '<option'.($t===$f['type']?' selected':'').'>'.$t.'</option>';echo '</select></label><label>Options (one per line)<textarea name="'.$p.'[options]">'.e(implode("\n",$f['options'])).'</textarea></label></div>';foreach(['enabled'=>'Enabled','required'=>'Required','restricted'=>'Exclude from routine export','remove'=>'Remove in next version'] as $k=>$l)echo '<label><input type="checkbox" name="'.$p.'['.$k.']"'.(!empty($f[$k])?' checked':'').'>'.$l.'</label>';echo '</fieldset>';}echo '<button>Publish form</button></form>';
}elseif($page==='settings'){
    echo '<h1>Branding & registration</h1><form method="post" enctype="multipart/form-data">'.token().'<input type="hidden" name="action" value="save"><div class="panel field-grid">';
    foreach(['organization_name'=>'Organization','site_title'=>'Site title','tagline'=>'Tagline','closed_message'=>'Closed message','privacy_notice'=>'Privacy notice / purpose','credit'=>'Developer credit','credit_url'=>'Developer link','registration_slug'=>'Registration URL slug','retention_days'=>'Retention days'] as $k=>$l)echo '<label>'.$l.'<input name="'.$k.'" value="'.e(setting($k)).'"></label>';
    foreach(['opens'=>'Open from','closes'=>'Close at'] as $k=>$l)echo '<label>'.$l.' (optional)<input type="datetime-local" name="'.$k.'" value="'.e(setting($k)).'"></label>';
    echo '<label>Logo (optional)<input type="file" name="logo" accept="image/jpeg,image/png"></label><label><input type="checkbox" name="remove_logo"> Remove logo</label>';
    foreach(['background','surface','text','accent','button_text','border'] as $k)echo '<label>'.e(ucwords(str_replace('_',' ',$k))).'<input type="color" name="'.$k.'" value="'.e(setting($k)).'"></label>';
    echo '<label>Font<select name="font"><option value="system">System sans</option><option value="serif"'.(setting('font')==='serif'?' selected':'').'>Serif</option></select></label></div><div class="panel">';
    foreach(['registration_enabled'=>'Enable public registration','maintenance'=>'Maintenance (closes submissions)','nid_allowed'=>'Allow NID fields only for a documented government-event purpose'] as $k=>$l)echo '<label><input type="checkbox" name="'.$k.'"'.(setting($k)==='1'?' checked':'').'>'.e($l).'</label>';echo '<button>Save settings</button></div></form>';
}elseif($page==='accounts'||$page==='password'){
    echo '<h1>Administrator accounts</h1><form method="post" class="panel">'.token().'<input type="hidden" name="action" value="password"><h2>My credentials</h2>';if($owner&&$page==='accounts')echo '<label>Username<input name="username" value="'.e($admin['username']).'" required></label>';echo '<label>Current password<input type="password" name="current_password" required></label><label>New password<input type="password" name="password" minlength="14" required></label><button>Change credentials</button></form>';
    if($owner&&$page==='accounts'){echo '<form method="post" class="panel">'.token().'<input type="hidden" name="action" value="add"><h2>Create administrator</h2><label>Username<input name="username" required></label><label>Role<select name="role"><option>reviewer</option><option>owner</option></select></label><label>Password<input type="password" name="password" minlength="14" required></label><label>Confirm your password<input type="password" name="current_password" required></label><button>Create administrator</button></form>';foreach(db('SELECT id,username,role FROM admins ORDER BY id')->fetchAll() as $a){echo '<div class="panel"><b>'.e($a['username']).'</b> · '.e($a['role']);if((int)$a['id']!==(int)$admin['id'])echo '<form method="post">'.token().'<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'.$a['id'].'"><label>Confirm your password<input type="password" name="current_password" required></label><button class="outline">Delete administrator</button></form>';echo '</div>';}}
}elseif($page==='security'){
    echo '<h1>Security controls</h1><form method="post" class="panel">'.token();foreach(['login_limit'=>'Login attempts per IP','login_window'=>'Cooldown seconds','submit_limit'=>'Submissions per 15 minutes','idle_minutes'=>'Idle session timeout (minutes)'] as $k=>$l)echo '<label>'.$l.'<input type="number" name="'.$k.'" value="'.e(setting($k)).'"></label>';echo '<button>Save security settings</button></form><h2>Active rate-limit buckets</h2>';
    foreach(db('SELECT * FROM rate_limits WHERE expires_at>? ORDER BY expires_at DESC LIMIT 100',[time()])->fetchAll() as $r)echo '<form method="post" class="panel">'.token().'<p>'.e(substr($r['bucket_key'],0,16)).'… · '.e($r['attempts']).' attempts · expires '.e(date(DATE_ATOM,(int)$r['expires_at'])).'</p><button name="unblock" value="'.e($r['bucket_key']).'">Clear bucket</button></form>';
}elseif($page==='audit'){
    echo '<h1>Audit log</h1><div class="table"><table><tr><th>Time</th><th>Actor ID</th><th>Action</th><th>Target</th><th>Result</th></tr>';foreach(db('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 300')->fetchAll() as $r)echo '<tr><td>'.e($r['created_at']).'</td><td>'.e($r['admin_id']??'Public').'</td><td>'.e($r['action']).'</td><td>'.e($r['target_id']).'</td><td>'.e($r['result']).'</td></tr>';echo '</table></div>';
}elseif($page==='exports'){require dirname(__DIR__).'/app/export_ui.php';}
else alert('Page unavailable.');
foot();
