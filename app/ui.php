<?php
declare(strict_types=1);
function url(string $p): string {return e(BASE_URL.$p);}
function admin_url(string $page=''): string {return url('/ewuinn-administrator/'.($page!==''?'?page='.rawurlencode($page):''));}
function token(): string {return '<input type="hidden" name="_csrf" value="'.e(csrf_token()).'">';}
function hcolor(string $k,string $fallback): string {$v=setting($k,$fallback);return preg_match('/^#[0-9a-fA-F]{6}$/D',$v)?$v:$fallback;}
function head(string $title,bool $admin=false): void {
    $org=setting('organization_name','EWU Innovators');$font=setting('font')==='serif'?'Georgia,serif':'system-ui,sans-serif';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'.e($title).' &middot; '.e($org).'</title><link rel="stylesheet" href="'.url('/assets/app.css').'"><style>:root{--bg:'.hcolor('background','#000000').';--surface:'.hcolor('surface','#111111').';--text:'.hcolor('text','#ffffff').';--accent:'.hcolor('accent','#ffffff').';--button:'.hcolor('button_text','#000000').';--border:'.hcolor('border','#333333').';--font:'.$font.'}</style></head><body><header><a class="brand" href="'.url('/').'">';
    if(setting('logo')!=='')echo '<img class="logo" src="'.url('/logo.php').'" alt="">';
    echo '<span>'.e($org).'</span></a><span class="meta">'.e($admin?'Administration':setting('site_title')).'</span></header><main>';
    if($admin){echo '<nav>';foreach(['dashboard'=>'Overview','members'=>'Members','fields'=>'Form builder','settings'=>'Settings','exports'=>'Exports','security'=>'Security','accounts'=>'Accounts','audit'=>'Audit'] as $k=>$v)echo '<a href="'.admin_url($k).'">'.e($v).'</a>';echo '<form method="post" action="'.admin_url('logout').'">'.token().'<button class="outline">Sign out</button></form></nav>';}
}
function foot(): void {echo '</main><footer>Developed by <a href="'.e(setting('credit_url','https://www.linkedin.com/in/maloyroyorko/')).'" rel="noopener noreferrer">'.e(setting('credit','Maloy Roy Orko')).'</a> &middot; '.e(setting('organization_name')).' &middot; v1.1.0</footer></body></html>';}
function alert(string $s): void {if($s!=='')echo '<p class="notice" role="alert">'.e($s).'</p>';}
function control(array $f,string $value='',bool $editing=false): void {
    $key=e($f['key']);$label=e($f['label']);$required=$f['required']?' required':'';$name='fields['.$key.']';
    echo '<label>'.$label.($f['required']?' *':'');
    if(in_array($f['type'],['image','file'],true))echo '<input type="file" name="upload_'.$key.'" accept="image/jpeg,image/png"'.($editing?'':$required).'><small>JPG, JPEG or PNG &middot; 10 MB maximum &middot; 16 megapixels maximum</small>';
    elseif($f['type']==='textarea')echo '<textarea name="'.$name.'" maxlength="3000"'.$required.'>'.e($value).'</textarea>';
    elseif(in_array($f['type'],['select','radio'],true)){echo '<select name="'.$name.'"'.$required.'><option value="">Select</option>';foreach($f['options'] as $o)echo '<option value="'.e($o).'"'.($value===$o?' selected':'').'>'.e($o).'</option>';echo '</select>';}
    elseif($f['type']==='checkbox')echo '<input type="checkbox" name="'.$name.'" value="yes"'.($value==='yes'?' checked':'').$required.'>';
    else echo '<input type="'.e($f['type']).'" name="'.$name.'" value="'.e($value).'" maxlength="3000"'.$required.'>';
    if($f['help']!=='')echo '<small>'.e($f['help']).'</small>';echo '</label>';
}
function captcha_widget(string $purpose): void {echo '<label>Security verification<img class="captcha" src="'.url('/captcha.php?purpose='.$purpose.'&v='.bin2hex(random_bytes(5))).'" alt="CAPTCHA security code"><small>Refresh the page for a new image.</small><input name="captcha" required maxlength="6" autocomplete="off"></label>';}
function form_uploads(array $fields): array {$uploads=[];foreach($fields as $f)if(isset($_FILES['upload_'.$f['key']]))$uploads[$f['key']]=$_FILES['upload_'.$f['key']];return $uploads;}
