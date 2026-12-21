<?php
declare(strict_types=1);
require __DIR__.'/../src/EdumegClient.php';require __DIR__.'/../src/StaffSession.php';
use BusinessTycoon\{EdumegClient,StaffSession};
$secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https';
session_set_cookie_params(['path'=>'/','httponly'=>true,'secure'=>$secure,'samesite'=>'Lax']);ini_set('session.use_strict_mode','1');session_start();header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
try{$expected=$_SESSION['edumeg_staff_state']??null;unset($_SESSION['edumeg_staff_state']);$state=(string)($_GET['state']??'');$code=(string)($_GET['code']??'');
    if(($_SERVER['REQUEST_METHOD']??'')!=='GET'||!is_array($expected)||($expected['expires']??0)<time()||!hash_equals((string)$expected['value'],$state)||!preg_match('/^[a-f0-9]{64}$/D',$code))throw new DomainException('El acceso venció. Volvé a iniciar.');
    $identity=(new EdumegClient())->redeemStaff($code,$state);if(!StaffSession::validExternal($identity))throw new DomainException('La cuenta no está autorizada para administrar.');
    session_regenerate_id(true);unset($_SESSION['staff_id'],$_SESSION['teacher_class_id'],$_SESSION['staff_teacher_id'],$_SESSION['edumeg_admin'],$_SESSION['student_id'],$_SESSION['student_class_id'],$_SESSION['student_name'],$_SESSION['edumeg_identity']);$_SESSION['edumeg_staff_id']=(int)$identity['id'];
    header('Location: admin.php',true,303);exit;
}catch(Throwable $e){http_response_code(400);echo '<!doctype html><meta charset="utf-8"><p>No se pudo completar el acceso. Intentá nuevamente.</p><a href="admin.php">Volver al panel</a>';}
