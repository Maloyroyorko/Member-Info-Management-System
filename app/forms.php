<?php
declare(strict_types=1);
function default_fields(): array {
    $items=[
      ['full_name','Full name (English)','text','Personal',1,1],['bangla_name','Full name (Bangla)','text','Personal',1,1],['email','Permanent email','email','Personal',1,1],['phone','Phone number','tel','Personal',1,1],['whatsapp','WhatsApp number','tel','Personal',0,1],['birth','Date of birth','date','Personal',0,1],
      ['university','University','text','University',1,1],['department','Department','text','University',0,1],['student_id','Student ID','text','University',0,1],['batch','Batch','text','University',0,1],['student_card','Student ID card photo','image','University',0,0],['photo','Profile / event registration photo','image','Event',0,1],['event','Event name','text','Event',0,1],['shirt','T-shirt size','select','Event',0,1],
      ['facebook','Facebook URL','url','Social profiles',0,1],['linkedin','LinkedIn URL','url','Social profiles',0,1],['github','GitHub URL','url','Social profiles',0,1],['nid','NID number','text','Government events',0,0],['nid_front','NID front','image','Government events',0,0],['nid_back','NID back','image','Government events',0,0]];
    $out=[];foreach($items as [$key,$label,$type,$section,$required,$enabled])$out[]=['key'=>$key,'label'=>$label,'type'=>$type,'section'=>$section,'required'=>(bool)$required,'enabled'=>(bool)$enabled,'restricted'=>in_array($key,['nid','nid_front','nid_back','student_card','birth','phone','whatsapp','student_id','photo'],true),'options'=>$key==='shirt'?['XS','S','M','L','XL','XXL','XXXL']:[],'help'=>''];return $out;
}
function field_types(): array {return ['text','textarea','email','tel','date','number','url','select','radio','checkbox','image','file'];}
function normalize_fields(array $fields): array {
    if(count($fields)<1||count($fields)>60)throw new InvalidArgumentException('Use 1–60 fields.');
    $keys=[];$out=[];$email=false;
    foreach($fields as $f){
        if(!is_array($f))throw new InvalidArgumentException('Invalid field.');
        $key=scalar($f['key']??null);$type=scalar($f['type']??null);$label=trim(scalar($f['label']??null));$section=trim(scalar($f['section']??null));
        if(!preg_match('/^[a-z][a-z0-9_]{1,63}$/D',$key)||isset($keys[$key])||!in_array($type,field_types(),true)||$label===''||strlen($label)>180||strlen($section)>100)throw new InvalidArgumentException('Invalid or duplicate field definition.');
        $keys[$key]=true;$options=array_values(array_filter(array_map('scalar',is_array($f['options']??null)?$f['options']:[]),fn($v)=>$v!==''&&strlen($v)<=100));
        if(in_array($type,['select','radio'],true)&&(!$options||count($options)>30))throw new InvalidArgumentException('Choice fields need 1–30 options.');
        if($key==='email'){if($type!=='email'||empty($f['required'])||empty($f['enabled']))throw new InvalidArgumentException('Permanent email must remain enabled and required.');$email=true;}
        $out[]=['key'=>$key,'label'=>$label,'section'=>$section?:'Other','type'=>$type,'required'=>!empty($f['required']),'enabled'=>!empty($f['enabled']),'restricted'=>!empty($f['restricted'])||in_array($key,['nid','nid_front','nid_back','student_id','student_card','birth','phone','whatsapp','photo'],true)||in_array($type,['image','file'],true),'options'=>$options,'help'=>substr(scalar($f['help']??null),0,300)];
    }
    if(!$email)throw new InvalidArgumentException('Permanent email field is required.');return $out;
}
function current_form(): array {$r=db('SELECT id,definition FROM form_versions ORDER BY id DESC LIMIT 1')->fetch();if(!$r)throw new RuntimeException('No form configured.');return [(int)$r['id'],json_decode($r['definition'],true,512,JSON_THROW_ON_ERROR)];}
function active_fields(array $fields): array {return array_values(array_filter($fields,fn($f)=>$f['enabled']&&(!in_array($f['key'],['nid','nid_front','nid_back'],true)||setting('nid_allowed')==='1')));}
function validate_value(array $f,mixed $raw): string {
    $v=trim(scalar($raw));if($v===''&&!$f['required'])return '';if($v===''||strlen($v)>3000||!preg_match('//u',$v))throw new InvalidArgumentException('Invalid or missing '.$f['label'].'.');
    $ok=match($f['type']){'email'=>filter_var($v,FILTER_VALIDATE_EMAIL)!==false&&strlen($v)<=254,'url'=>filter_var($v,FILTER_VALIDATE_URL)!==false&&in_array(parse_url($v,PHP_URL_SCHEME),['http','https'],true),'tel'=>preg_match('/^[+0-9 ()-]{7,24}$/D',$v)===1,'date'=>preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)&&checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4)),'number'=>is_numeric($v)&&is_finite((float)$v),'select','radio'=>in_array($v,$f['options'],true),'checkbox'=>$v==='yes',default=>true};
    if(!$ok)throw new InvalidArgumentException('Invalid '.$f['label'].'.');return $f['type']==='email'?strtolower($v):$v;
}
function image_process_bytes(string $raw): array {
    $size = strlen($raw);
    if ($size < 1 || $size > 10 * 1024 * 1024) {
        throw new InvalidArgumentException('Upload must be a JPG or PNG up to 10 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($raw);
    if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
        throw new InvalidArgumentException('Unsupported image format. Use JPG or PNG.');
    }
    $info = @getimagesizefromstring($raw);
    if (!$info || !isset($info[0], $info[1], $info[2])) {
        throw new InvalidArgumentException('Invalid or corrupted image.');
    }
    $width = (int)$info[0];
    $height = (int)$info[1];
    if ($width < 1 || $height < 1 || $width > 6000 || $height > 6000 || $width * $height > 16000000) {
        throw new InvalidArgumentException('Image must be at most 6000 x 6000 pixels and 16 megapixels.');
    }
    if (($mime === 'image/jpeg' && $info[2] !== IMAGETYPE_JPEG) ||
        ($mime === 'image/png' && $info[2] !== IMAGETYPE_PNG)) {
        throw new InvalidArgumentException('Image content and type do not match.');
    }
    $image = @imagecreatefromstring($raw);
    if ($image === false) {
        throw new InvalidArgumentException('Unable to decode image.');
    }
    unset($raw);
    ob_start();
    try {
        $ok = imagejpeg($image, null, 88);
        $clean = ob_get_contents();
    } finally {
        ob_end_clean();
        imagedestroy($image);
    }
    if (!$ok || !is_string($clean) || $clean === '') {
        throw new InvalidArgumentException('Unable to process image.');
    }
    if (strlen($clean) > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Processed image exceeds 5 MB. Please resize or compress it.');
    }
    return ['image/jpeg', $clean];
}
function image_upload(array $file): array {
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new InvalidArgumentException('Image exceeds the server upload limit.');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Image upload failed.');
    }
    $tmp = $file['tmp_name'] ?? null;
    if (!is_string($tmp) || !is_uploaded_file($tmp)) {
        throw new InvalidArgumentException('Invalid upload source.');
    }
    $bytes = filesize($tmp);
    if ($bytes === false || $bytes < 1 || $bytes > 10 * 1024 * 1024) {
        throw new InvalidArgumentException('Upload must be a JPG or PNG up to 10 MB.');
    }
    $raw = file_get_contents($tmp);
    if ($raw === false) {
        throw new InvalidArgumentException('Unable to read uploaded image.');
    }
    return image_process_bytes($raw);
}
function read_submission(array $fields, array $input, array $uploads, array $existing=[]): array {
    $values = [];
    $files = [];
    $total = 0;
    foreach ($fields as $field) {
        $key = $field['key'];
        if (in_array($field['type'], ['image','file'], true)) {
            if (isset($uploads[$key]) && ($uploads[$key]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    $processed = image_upload($uploads[$key]);
                } catch (InvalidArgumentException $e) {
                    throw new InvalidArgumentException($field['label'].': '.$e->getMessage(), 0, $e);
                }
                $total += strlen($processed[1]);
                if ($total > 25 * 1024 * 1024) {
                    throw new InvalidArgumentException('Combined processed images exceed 25 MB.');
                }
                $files[$key] = $processed;
            } elseif ($field['required'] && !isset($existing[$key])) {
                throw new InvalidArgumentException('Missing '.$field['label'].'.');
            }
        } else {
            $values[$key] = validate_value($field, $input[$key] ?? null);
        }
    }
    return [$values, $files];
}
function record_values(array $row): array {return json_decode(unseal($row['payload'],'record:'.$row['id']),true,512,JSON_THROW_ON_ERROR);}
function record_fields(array $row): array {return json_decode(db('SELECT definition FROM form_versions WHERE id=?',[$row['form_version']])->fetchColumn(),true,512,JSON_THROW_ON_ERROR);}
function store_images(int $id,array $files): void {foreach($files as $key=>[$mime,$data])db('INSERT INTO private_files(registration_id,field_key,mime_type,ciphertext) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE mime_type=VALUES(mime_type),ciphertext=VALUES(ciphertext)',[$id,$key,$mime,seal($data,'file:'.$id.':'.$key)]);}
