<?php
declare(strict_types=1);
require __DIR__.'/../src/EdumegClient.php';
use BusinessTycoon\EdumegClient;
$secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https';
session_set_cookie_params(['path'=>'/','httponly'=>true,'secure'=>$secure,'samesite'=>'Lax']);ini_set('session.use_strict_mode','1');session_start();
try{$client=new EdumegClient();$state=bin2hex(random_bytes(32));$_SESSION['edumeg_staff_state']=['value'=>$state,'expires'=>time()+300];header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('Location: '.$client->staffStartUrl($state),true,303);exit;}
catch(Throwable $e){http_response_code(503);exit('No se pudo conectar con EduMeg.');}
