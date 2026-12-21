<?php
declare(strict_types=1);
require __DIR__.'/../src/EdumegClient.php';
use BusinessTycoon\EdumegClient;
$secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https';
session_set_cookie_params(['path'=>'/','httponly'=>true,'secure'=>$secure,'samesite'=>'Lax']);
ini_set('session.use_strict_mode','1');session_start();
try{$link=new EdumegClient();$state=bin2hex(random_bytes(32));$_SESSION['edumeg_state']=['value'=>$state,'expires'=>time()+300];header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
    if(isset($_GET['identified'])&&!empty($_SESSION['login_email'])){
        $url=htmlspecialchars($link->startUrl($state),ENT_QUOTES,'UTF-8');$email=htmlspecialchars((string)$_SESSION['login_email'],ENT_QUOTES,'UTF-8');unset($_SESSION['login_email']);
        echo '<!doctype html><meta charset="utf-8"><title>Continuar ingreso</title><form id="continuar" method="post" action="'.$url.'"><input type="hidden" name="intent" value="identify"><input type="hidden" name="state" value="'.$state.'"><input type="hidden" name="email" value="'.$email.'"><button>Continuar con mi cuenta</button></form><script>document.getElementById("continuar").submit()</script>';exit;
    }
    header('Location: '.$link->startUrl($state).(isset($_GET['register'])?'&mode=register':''),true,303);exit;}
catch(Throwable $e){http_response_code(503);exit('La conexión con EduMeg todavía no está configurada. Pedile ayuda a tu docente.');}
