<?php
declare(strict_types=1);
if(!$post)abort(405,'POST required.');
$format=scalar($_POST['format']??'txt');if(!in_array($format,['txt','pdf'],true))abort(400,'Invalid report format.');
$keys=array_values(array_filter((array)($_POST['keys']??[]),fn($k)=>is_string($k)&&preg_match('/^[a-z][a-z0-9_]{1,63}$/D',$k)));
$restricted=($_POST['restricted']??'')==='yes';if($restricted&&!password_verify(scalar($_POST['current_password']??null),$admin['password_hash']))abort(403,'Password confirmation required.');
$where=[];$args=[];$status=scalar($_POST['status']??null);
if(in_array($status,['new','reviewed','approved','rejected','archived'],true)){$where[]='status=?';$args[]=$status;}
foreach(['from'=>'>=','to'=>'<='] as $k=>$op){$v=scalar($_POST[$k]??null);if($v!==''){if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))abort(400,'Invalid date.');$where[]='DATE(created_at) '.$op.' ?';$args[]=$v;}}
if((int)($_POST['id']??0)>0){$where[]='id=?';$args[]=(int)$_POST['id'];}
$rows=db('SELECT * FROM registrations'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY id DESC LIMIT 501',$args)->fetchAll();
if(count($rows)>500)abort(400,'Report exceeds 500 records. Narrow the date range or status.');
$event=trim(scalar($_POST['event']??null));$org=setting('organization_name');$generated=date(DATE_ATOM);$text=$org."\nMember report\nGenerated: ".$generated."\n\n";$html='<h1>'.e($org).'</h1><h2>Member information report</h2><p>Generated: '.e($generated).'</p>';$count=0;
foreach($rows as $r){$v=record_values($r);if($event!==''&&($v['event']??'')!==$event)continue;$count++;$text.='Record #'.$r['id'].' | '.$r['status'].' | '.$r['created_at']."\n";$html.='<h3>Record #'.e($r['id']).' · '.e($r['status']).'</h3><p>'.e($r['created_at']).'</p><table style="width:100%;border-collapse:collapse">';
    foreach(record_fields($r) as $f){$k=$f['key'];if(!array_key_exists($k,$v)||!in_array($k,$keys,true)||($f['restricted']&&!$restricted))continue;$line=$v[$k];$text.=$f['label'].': '.$line."\n";$html.='<tr><td style="border:1px solid #ccc;padding:6px;width:35%">'.e($f['label']).'</td><td style="border:1px solid #ccc;padding:6px">'.e($line).'</td></tr>';}
    $text.="\n";$html.='</table>';
}
audit('export.'.$format,null,$restricted?'restricted':'routine');
if($format==='txt'){header('Content-Type: text/plain; charset=utf-8');header('Content-Disposition: attachment; filename="member-report.txt"');echo $text;exit;}
$autoload=dirname(__DIR__).'/vendor/autoload.php';if(!is_file($autoload))abort(503,'PDF dependency not installed. See installation guide.');
require $autoload;
$fontDir=$config['pdf_font_dir']??'';$options=['mode'=>'utf-8','format'=>'A4','tempDir'=>dirname($real).'/pdf-cache','autoScriptToLang'=>true,'autoLangToFont'=>true];
if($fontDir!==''&&is_file($fontDir.'/NotoSansBengali-Regular.ttf')){$baseConfig=(new \Mpdf\Config\ConfigVariables())->getDefaults();$fontConfig=(new \Mpdf\Config\FontVariables())->getDefaults();$options['fontDir']=array_merge($baseConfig['fontDir'],[$fontDir]);$options['fontdata']=$fontConfig['fontdata']+['notobengali'=>['R'=>'NotoSansBengali-Regular.ttf','useOTL'=>0xFF]];$options['default_font']='notobengali';$options['autoLangToFont']=false;}
if(!is_dir($options['tempDir'])&&!mkdir($options['tempDir'],0700,true))abort(503,'PDF temporary directory unavailable.');$pdf=new \Mpdf\Mpdf($options);$pdf->SetTitle('Member information report');$pdf->SetFooter('{PAGENO} / {nbpg}');$pdf->WriteHTML('<style>body{color:#111;background:#fff;font-size:10pt}h1{font-size:22pt}h2{font-size:16pt}h3{font-size:12pt;margin-top:20pt}table{page-break-inside:auto}</style>'.$html.'<p>Records: '.$count.'</p>');$pdf->Output('member-report.pdf','D');
