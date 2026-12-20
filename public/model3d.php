<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameStore.php';require __DIR__.'/../src/GameProgress.php';require __DIR__.'/../src/GameConfig.php';require __DIR__.'/../src/MarketRules.php';require __DIR__.'/../src/ProductionPlanning.php';require __DIR__.'/../src/WorksheetCalculator.php';require __DIR__.'/../src/PrintLevel.php';require __DIR__.'/../src/MakerWorld.php';
use BusinessTycoon\{GameStore,GameProgress,GameConfig,MarketRules,MakerWorld};
session_start();require __DIR__.'/../src/StudentAccess.php';$store=null;$tx=false;$created=null;
try {
 if(isset($_SESSION['student_id'])){
  $store=new GameStore();if($_SERVER['REQUEST_METHOD']==='POST'){$store->begin();$tx=true;}
  $payload=$store->load((int)$_SESSION['student_id']);if($payload===null)throw new DomainException('No encontramos tu partida.');GameProgress::restore($_SESSION,$payload);
  if(!$store->classSettings((int)$_SESSION['student_class_id'])['level2_enabled'])throw new DomainException('El nivel 2 no está habilitado.');
 }
 if(($_SESSION['level']??1)!==2)throw new DomainException('Elegí el nivel 2 para usar modelos 3D.');
 $s=&$_SESSION['printing'];$dir=getenv('BUSINESS_TYCOON_MODEL_DIR') ?: __DIR__.'/../var/print_models';
 if($_SERVER['REQUEST_METHOD']==='GET'){
  $id=(string)($_GET['id']??'');$model=null;
  $allowed=[$s['model3d']??null,$s['quote']['model3d']??null,$s['job']['model3d']??null,$_SESSION['auto3d_pending'][$id]??null];
  foreach(($s['completed']??[]) as $product)if(empty($product['sold']))$allowed[]=$product['model3d']??null;
  foreach($allowed as $candidate)if(is_array($candidate)&&hash_equals((string)($candidate['id']??''),$id)){$model=$candidate;break;}
  if(!$model||!preg_match('/^[a-f0-9]{48}$/',$id)||!in_array($model['format']??'', ['stl','3mf'],true))throw new DomainException('Modelo 3D no disponible en esta partida.');
  $pendingPath=$dir.'/pending/'.$id.'.'.$model['format'];$path=isset($_SESSION['auto3d_pending'][$id])&&is_file($pendingPath)?$pendingPath:$dir.'/'.$id.'.'.$model['format'];if(!is_file($path))throw new DomainException('No se encontró el archivo 3D. Volvé a cargarlo.');
  header('Content-Type: application/octet-stream');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');header('Content-Length: '.filesize($path));session_write_close();readfile($path);exit;
 }
 if($_SERVER['REQUEST_METHOD']!=='POST')throw new DomainException('Operación no disponible.');
 $modelId=MakerWorld::modelId((string)($_POST['url']??''));$file=$_FILES['model']??null;
 if(!is_array($file)||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new DomainException('No se pudo recibir el archivo. Revisá el límite de carga del servidor y elegí un STL o 3MF.');
 $size=(int)$file['size'];if($size<20||$size>8*1024*1024||!is_uploaded_file($file['tmp_name']))throw new DomainException('El archivo debe tener hasta 8 MB.');
 $format=strtolower(pathinfo((string)$file['name'],PATHINFO_EXTENSION));if(!in_array($format,['stl','3mf'],true))throw new DomainException('Elegí un archivo STL o 3MF.');
 if($format==='3mf'){
  if(!class_exists(ZipArchive::class))throw new DomainException('El servidor necesita la extensión PHP ZIP para abrir archivos 3MF.');
  $zip=new ZipArchive();if($zip->open($file['tmp_name'])!==true)throw new DomainException('El archivo 3MF no es válido.');$total=0;$found=false;
  if($zip->numFiles>500){$zip->close();throw new DomainException('El archivo 3MF contiene demasiados elementos.');}
  for($i=0;$i<$zip->numFiles;$i++){$stat=$zip->statIndex($i);$total+=(int)$stat['size'];if(preg_match('~^3D/.+\.model$~i',$stat['name']))$found=true;}
  $zip->close();if(!$found||$total>48*1024*1024)throw new DomainException('El archivo 3MF no tiene un modelo compatible o es demasiado grande al descomprimirse.');
 }else{
  $prefix=file_get_contents($file['tmp_name'],false,null,0,min($size,84));$binary=$size>=84&&unpack('V',substr($prefix,80,4))[1]*50+84===$size;
  if(!$binary&&!preg_match('/^\s*solid\b/i',$prefix))throw new DomainException('El archivo STL no parece válido.');
 }
 if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))throw new RuntimeException('No se puede crear la carpeta de modelos.');
 $id=bin2hex(random_bytes(24));$created=$dir.'/'.$id.'.'.$format;if(!move_uploaded_file($file['tmp_name'],$created))throw new RuntimeException('No se pudo guardar el modelo.');chmod($created,0600);
 $s['model3d']=['id'=>$id,'format'=>$format,'name'=>mb_substr(basename((string)$file['name']),0,120),'model_id'=>$modelId];$s['quote']=null;
 if($store){$payload=GameProgress::extract($_SESSION);$store->save((int)$_SESSION['student_id'],$payload,GameProgress::summarize($payload,MarketRules::catalog(),GameConfig::ovens()));$store->commit();$tx=false;}
 header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode(['ok'=>true,'model'=>$s['model3d']],JSON_THROW_ON_ERROR);
}catch(Throwable $e){if($tx&&$store)$store->rollback();if($created&&is_file($created))unlink($created);http_response_code($e instanceof DomainException?422:503);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode(['ok'=>false,'error'=>$e instanceof DomainException?$e->getMessage():'No se pudo guardar o leer el modelo 3D.'],JSON_THROW_ON_ERROR);}
