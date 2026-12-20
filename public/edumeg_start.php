<?php
declare(strict_types=1);
require __DIR__.'/../src/EdumegClient.php';
use BusinessTycoon\EdumegClient;
$secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https';
session_set_cookie_params(['path'=>'/','httponly'=>true,'secure'=>$secure,'samesite'=>'Lax']);
ini_set('session.use_strict_mode','1');session_start();
try{$link=new EdumegClient();$state=bin2hex(random_bytes(32));$_SESSION['edumeg_state']=['value'=>$state,'expires'=>time()+300];header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('Location: '.$link->startUrl($state),true,303);exit;}
catch(Throwable $e){http_response_code(503);exit('La conexión con EduMeg todavía no está configurada. Pedile ayuda a tu docente.');}
