<?php
declare(strict_types=1);require __DIR__.'/app/bootstrap.php';
$purpose=scalar($_GET['purpose']??null);if(!in_array($purpose,['login','register'],true))abort(400,'Invalid challenge.');
if(!throttle('captcha',50,600))abort(429,'Try again later.');
$alphabet='ABCDEFGHJKLMNPQRSTUVWXYZ23456789';$code='';for($i=0;$i<6;$i++)$code.=$alphabet[random_int(0,strlen($alphabet)-1)];
$_SESSION['captcha'][$purpose]=['hash'=>blind('captcha',$code),'expires'=>time()+180];
$im=imagecreatetruecolor(200,70);$white=imagecolorallocate($im,255,255,255);$black=imagecolorallocate($im,0,0,0);$gray=imagecolorallocate($im,170,170,170);imagefill($im,0,0,$white);
for($i=0;$i<12;$i++)imageline($im,random_int(0,199),random_int(0,69),random_int(0,199),random_int(0,69),$gray);
$tmp=imagecreatetruecolor(100,32);imagefill($tmp,0,0,$white);for($i=0;$i<6;$i++)imagestring($tmp,5,5+$i*15,random_int(5,15),$code[$i],$black);imagecopyresampled($im,$tmp,0,0,0,0,200,64,100,32);header('Content-Type: image/png');imagepng($im);imagedestroy($tmp);imagedestroy($im);
