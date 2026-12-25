<?php
declare(strict_types=1);
if(!defined('BASE_URL')){require __DIR__.'/app/bootstrap.php';abort(404,'Use the configured registration URL.');}
if(!registration_open())abort(403,'Registration is closed.');
[$version,$definition]=current_form();$fields=active_fields($definition);$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check();if(!throttle('submit',max(1,min(30,(int)setting('submit_limit','5'))),900))abort(429,'Please wait before trying again.');
    if(!captcha_check('register'))$error='Verification expired or incorrect.';
    elseif(($_POST['consent']??'')!=='yes')$error='Privacy notice acknowledgement is required.';
    elseif((string)$version!==scalar($_POST['version']??null))$error='The form has changed. Please reload.';
    else try{
        [$values,$files]=read_submission($fields,is_array($_POST['fields']??null)?$_POST['fields']:[],form_uploads($fields));
        $pdo->beginTransaction();db("SELECT setting_value FROM settings WHERE setting_key='registration_enabled' FOR UPDATE");
        if(!registration_open())throw new InvalidArgumentException('Registration is closed.');
        db('INSERT INTO registrations(form_version,email_index,payload) VALUES(?,?,?)',[$version,blind('email',$values['email']),'']);$id=(int)$pdo->lastInsertId();
        db('UPDATE registrations SET payload=? WHERE id=?',[seal(json_encode($values,JSON_THROW_ON_ERROR),'record:'.$id),$id]);store_images($id,$files);audit('registration.created',$id);$pdo->commit();
        $_SESSION['submitted']=true;redirect('/'.setting('registration_slug'));
    }catch(InvalidArgumentException $x){if($pdo->inTransaction())$pdo->rollBack();$error=$x->getMessage();}catch(PDOException $x){if($pdo->inTransaction())$pdo->rollBack();$error=$x->getCode()==='23000'?'Unable to submit this email. Contact the administrator.':'Submission failed. Try again later.';}catch(Throwable $x){if($pdo->inTransaction())$pdo->rollBack();throw $x;}
}
head('Registration');echo '<div class="form"><h1>Member registration</h1>';
if(!empty($_SESSION['submitted'])){unset($_SESSION['submitted']);alert('Registration submitted successfully.');}else{alert($error);echo '<form method="post" enctype="multipart/form-data">'.token().'<input type="hidden" name="version" value="'.$version.'">';
foreach(array_unique(array_column($fields,'section')) as $section){echo '<fieldset><legend>'.e($section).'</legend><div class="field-grid">';foreach($fields as $f)if($f['section']===$section)control($f);echo '</div></fieldset>';}
echo '<div class="panel"><p>'.e(setting('privacy_notice')).'</p><label><input type="checkbox" name="consent" value="yes" required> I have read the privacy notice and agree to submit the stated information.</label>';captcha_widget('register');echo '<button>Submit registration</button></div></form>';}echo '</div>';foot();
