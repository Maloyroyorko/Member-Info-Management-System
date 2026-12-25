<?php
declare(strict_types=1);require __DIR__.'/app/bootstrap.php';$logo=setting('logo');if($logo==='')abort(404,'No logo.');header('Content-Type: image/jpeg');echo base64_decode($logo,true);
