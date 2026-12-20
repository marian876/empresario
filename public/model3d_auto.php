<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameStore.php';require __DIR__.'/../src/GameProgress.php';require __DIR__.'/../src/GameConfig.php';require __DIR__.'/../src/MarketRules.php';require __DIR__.'/../src/ProductionPlanning.php';require __DIR__.'/../src/WorksheetCalculator.php';require __DIR__.'/../src/MakerWorld.php';require __DIR__.'/../src/MakerWorldAuto.php';
use BusinessTycoon\{GameStore,GameProgress,GameConfig,MarketRules,MakerWorld,MakerWorldAuto};
session_start();require __DIR__.'/../src/StudentAccess.php';$store=null;$tx=false;$created=null;$moved=null;$attached=false;
try{
 if($_SERVER['REQUEST_METHOD']!=='POST')throw new DomainException('Operación no disponible.');
 $action=(string)($_POST['action']??'');if(!in_array($action,['download','attach'],true))throw new DomainException('Operación no disponible.');
 if(isset($_SESSION['student_id'])){
  $store=new GameStore();if($action==='attach'){$store->begin();$tx=true;}
  $payload=$store->load((int)$_SESSION['student_id']);if($payload===null)throw new DomainException('No encontramos tu partida.');GameProgress::restore($_SESSION,$payload);
  if(!$store->classSettings((int)$_SESSION['student_class_id'])['level2_enabled'])throw new DomainException('El nivel 2 no está habilitado.');
 }
 if(($_SESSION['level']??1)!==2)throw new DomainException('Elegí el nivel 2 para usar modelos 3D.');
 $link=trim((string)($_POST['url']??''));$modelId=MakerWorld::modelId($link);$profile=(string)($_POST['profile_id']??'');$plate=filter_var($_POST['plate']??null,FILTER_VALIDATE_INT);
 if(!preg_match('/^[1-9][0-9]{0,18}$/D',$profile)||$plate===false||$plate<1||$plate>999)throw new DomainException('Elegí un perfil de impresión válido.');
 $s=&$_SESSION['printing'];$printer=(string)($s['printer']??'');$dir=getenv('BUSINESS_TYCOON_MODEL_DIR')?:__DIR__.'/../var/print_models';
 if($action==='download'){
  // Las solicitudes externas no bloquean la sesión ni la partida del alumno.
  $owner=(int)($_SESSION['student_id']??0);session_write_close();
  $result=MakerWorldAuto::fetch($link,$printer,$profile,(int)$plate,MakerWorldAuto::token());
  $pendingDir=$dir.'/pending';if(!is_dir($pendingDir)&&!@mkdir($pendingDir,0700,true)&&!is_dir($pendingDir))throw new RuntimeException('No se puede crear el almacenamiento.');
  foreach(glob($pendingDir.'/*.3mf')?:[] as $expired){$modified=@filemtime($expired);if($modified!==false&&$modified<time()-86400)@unlink($expired);}
  $id=bin2hex(random_bytes(24));$created=$pendingDir.'/'.$id.'.3mf';
  if(file_put_contents($created,$result['body'],LOCK_EX)!==strlen($result['body']))throw new RuntimeException('No se pudo guardar el modelo.');chmod($created,0600);
  MakerWorldAuto::validate3mf($created);session_start();
  if((int)($_SESSION['student_id']??0)!==$owner||($_SESSION['level']??1)!==2)throw new DomainException('La sesión cambió; volvé a elegir el perfil.');
  $pending=['id'=>$id,'format'=>'3mf','name'=>mb_substr($result['name'],0,120),'model_id'=>$modelId,'profile_id'=>$profile,'plate'=>(int)$plate,'printer'=>$printer,'created_at'=>time()];
  $_SESSION['auto3d_pending'][$id]=$pending;
  foreach($_SESSION['auto3d_pending'] as $oldId=>$old)if(($old['created_at']??0)<time()-3600&&preg_match('/^[a-f0-9]{48}$/',$oldId)){unset($_SESSION['auto3d_pending'][$oldId]);$oldPath=$pendingDir.'/'.$oldId.'.3mf';if(is_file($oldPath))@unlink($oldPath);}
  if(count($_SESSION['auto3d_pending'])>10){
   uasort($_SESSION['auto3d_pending'],fn($a,$b)=>($a['created_at']??0)<=>($b['created_at']??0));
   while(count($_SESSION['auto3d_pending'])>10){$oldId=array_key_first($_SESSION['auto3d_pending']);if($oldId===$id)break;unset($_SESSION['auto3d_pending'][$oldId]);if(preg_match('/^[a-f0-9]{48}$/',$oldId)){$oldPath=$pendingDir.'/'.$oldId.'.3mf';if(is_file($oldPath))@unlink($oldPath);}}
  }
  $created=null;header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode(['ok'=>true,'model'=>$pending],JSON_THROW_ON_ERROR);exit;
 }
 $id=(string)($_POST['id']??'');$pending=$_SESSION['auto3d_pending'][$id]??null;
 if(!preg_match('/^[a-f0-9]{48}$/D',$id)||!is_array($pending)||($pending['model_id']??'')!==$modelId||($pending['profile_id']??'')!==$profile||(int)($pending['plate']??0)!==$plate||($pending['printer']??'')!==$printer||!is_file($dir.'/pending/'.$id.'.3mf'))throw new DomainException('La selección cambió; consultá el modelo otra vez.');
 $pendingPath=$dir.'/pending/'.$id.'.3mf';$finalPath=$dir.'/'.$id.'.3mf';if(!@rename($pendingPath,$finalPath))throw new RuntimeException('No se pudo guardar el modelo.');$moved=[$pendingPath,$finalPath];
 unset($pending['printer'],$pending['created_at']);$s['model3d']=$pending;$s['quote']=null;
 if($store){$payload=GameProgress::extract($_SESSION);$store->save((int)$_SESSION['student_id'],$payload,GameProgress::summarize($payload,MarketRules::catalog(),GameConfig::ovens()));$store->commit();$tx=false;}
 $attached=true;unset($_SESSION['auto3d_pending'][$id]);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode(['ok'=>true,'model'=>$pending],JSON_THROW_ON_ERROR);
}catch(Throwable $e){if($tx&&$store)try{$store->rollback();}catch(Throwable $ignored){}if($created&&is_file($created))@unlink($created);if($moved&&!$attached&&is_file($moved[1]))@rename($moved[1],$moved[0]);http_response_code($e instanceof DomainException?422:503);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode(['ok'=>false,'error'=>$e instanceof DomainException?$e->getMessage():'No se pudo cargar el modelo 3D.'],JSON_THROW_ON_ERROR);}
