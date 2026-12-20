<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameStore.php';require __DIR__.'/../src/GameProgress.php';require __DIR__.'/../src/MakerWorld.php';
use BusinessTycoon\{GameStore,GameProgress,MakerWorld};
session_start();require __DIR__.'/../src/StudentAccess.php';
try{
 if(isset($_SESSION['student_id'])){
  $store=new GameStore();$payload=$store->load((int)$_SESSION['student_id']);if($payload===null)throw new DomainException('No encontramos tu partida.');GameProgress::restore($_SESSION,$payload);
  $settings=$store->classSettings((int)$_SESSION['student_class_id']);if(!$settings['level2_enabled'])throw new DomainException('El nivel 2 no está habilitado.');
 }
 if(($_SESSION['level']??1)!==2)throw new DomainException('Elegí el nivel 2 para consultar modelos.');
 $printer=(string)($_SESSION['printing']['printer']??'');session_write_close();
 if(isset($_GET['image'])){
  $url=(string)$_GET['image'];if(!MakerWorld::imageUrl($url))throw new DomainException('Imagen no disponible.');
  $bytes=MakerWorld::download($url,8000000)['body'];$info=@getimagesizefromstring($bytes);
  $mime=$info['mime']??'';if(!$info||!in_array($mime,['image/jpeg','image/png','image/webp','image/gif'],true)||$info[0]>8192||$info[1]>8192||$info[0]*$info[1]>40000000)throw new DomainException('La imagen no tiene un formato compatible.');
  header('Content-Type: '.$mime);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, max-age=3600');echo $bytes;exit;
 }
 $url=(string)($_GET['url']??'');$result=MakerWorld::lookup($url,$printer);
 header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode(['ok'=>true,'model'=>$result],JSON_THROW_ON_ERROR);exit;
}catch(Throwable $e){
 http_response_code($e instanceof DomainException?422:503);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
 echo json_encode(['ok'=>false,'error'=>$e instanceof DomainException?$e->getMessage():'No se pudo consultar MakerWorld en este momento.'],JSON_THROW_ON_ERROR);exit;
}
