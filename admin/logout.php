<?php
declare(strict_types=1);require dirname(__DIR__).'/app/bootstrap.php';if(!empty($_SESSION['admin_id']))audit($pdo,'admin.logout');$_SESSION=[];session_destroy();header('Location: login.php');exit;
