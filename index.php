<?php
declare(strict_types=1);require __DIR__.'/app/bootstrap.php';
if(setting('installed')!=='1')redirect('/install.php');
$prefix=parse_url(BASE_URL,PHP_URL_PATH)??'';$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)??'/';
if($prefix!==''&&str_starts_with($path,$prefix.'/'))$path=substr($path,strlen($prefix));
if(trim($path,'/')===setting('registration_slug','join')){require __DIR__.'/register.php';exit;}
if($path!=='/'&&$path!=='/index.php')abort(404,'Not found.');
head(setting('site_title'));echo '<section class="hero"><p class="meta">'.e(setting('site_title')).'</p><h1>'.e(setting('organization_name')).'</h1><p>'.e(setting('tagline')).'</p>';
if(registration_open())echo '<a class="button" href="'.url('/'.setting('registration_slug')).'">Open registration</a>';else alert(setting('closed_message'));echo '</section>';foot();
