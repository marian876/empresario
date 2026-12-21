<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/GameStore.php';
require __DIR__.'/../src/GameProgress.php';
require __DIR__.'/../src/GameConfig.php';
require __DIR__.'/../src/MarketRules.php';
require __DIR__.'/../src/WorksheetCalculator.php';
require __DIR__.'/../src/ProductionPlanning.php';
require __DIR__.'/../src/EdumegClient.php';
require __DIR__.'/../src/EdumegStore.php';
use BusinessTycoon\{EdumegClient,EdumegStore,GameStore,GameProgress,GameConfig,MarketRules};
$secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https';
session_set_cookie_params(['path'=>'/','httponly'=>true,'secure'=>$secure,'samesite'=>'Lax']);
ini_set('session.use_strict_mode','1');session_start();header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
try{
    $expected=$_SESSION['edumeg_state']??null;unset($_SESSION['edumeg_state']);$state=(string)($_GET['state']??'');$code=(string)($_GET['code']??'');
    if(($_SERVER['REQUEST_METHOD']??'')!=='GET'||!is_array($expected)||($expected['expires']??0)<time()||!hash_equals((string)$expected['value'],$state)||!preg_match('/^[a-f0-9]{64}$/D',$code))throw new DomainException('El acceso venció. Volvé a iniciar desde el juego.');
    $identity=(new EdumegClient())->redeem($code,$state);
    // El acceso exige cuenta: nunca heredamos el estado residual de otra sesión.
    $initial=[];
    $student=(new EdumegStore())->enter($identity,$initial,GameProgress::summarize($initial,MarketRules::catalog(),GameConfig::ovens()));
    $payload=(new GameStore())->load($student['id']);if($payload===null)throw new DomainException('No se pudo recuperar tu partida.');
    session_regenerate_id(true);unset($_SESSION['teacher_class_id'],$_SESSION['edumeg_admin'],$_SESSION['staff_teacher_id'],$_SESSION['staff_id'],$_SESSION['edumeg_staff_id'],$_SESSION['login_email']);$_SESSION['edumeg_identity']=true;$_SESSION['student_id']=$student['id'];$_SESSION['student_class_id']=$student['classroom_id'];$_SESSION['student_name']=$student['name'];
    GameProgress::restore($_SESSION,$payload);$_SESSION['group_message']='Ingresaste con EduMeg. Tu partida está guardada.';
    header('Location: world.php',true,303);exit;
}catch(DomainException $e){$message=$e->getMessage();}
catch(Throwable $e){$message='No se pudo completar el acceso con EduMeg. Pedile ayuda a tu docente.';}
http_response_code(400);$message=htmlspecialchars($message,ENT_QUOTES,'UTF-8');echo '<!doctype html><meta charset="utf-8"><title>Acceso con EduMeg</title><p>'.$message.'</p><p><a href="group.php">Volver al grupo</a></p>';
