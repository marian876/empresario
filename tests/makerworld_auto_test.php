<?php
declare(strict_types=1);
require __DIR__.'/../src/MakerWorld.php';require __DIR__.'/../src/MakerWorldAuto.php';
use BusinessTycoon\MakerWorldAuto;
function checkAuto(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function rejectAuto(callable $fn,string $word):void{try{$fn();}catch(DomainException $e){checkAuto(str_contains($e->getMessage(),$word),'mensaje de error');return;}throw new RuntimeException('Faltó rechazar: '.$word);}
$design=['id'=>123,'modelId'=>'USmodel123','title'=>'Pieza','instances'=>[['id'=>45,'profileId'=>777,'status'=>1,'title'=>'Perfil','prediction'=>3600,'weight'=>20,'extention'=>['modelInfo'=>['compatibility'=>['devModelName'=>'N1','devProductName'=>'A1 mini'],'plates'=>[['index'=>1,'prediction'=>3600,'weight'=>20]]]]]]];
$tmp=tempnam(sys_get_temp_dir(),'tycoon3mf');$zip=new ZipArchive();$zip->open($tmp,ZipArchive::CREATE|ZipArchive::OVERWRITE);$zip->addFromString('3D/3dmodel.model','<model/>');$zip->close();$bytes=file_get_contents($tmp);MakerWorldAuto::validate3mf($tmp);unlink($tmp);
$calls=[];$transport=function($url,$token,$limit)use(&$calls,$design,$bytes){$calls[]=[$url,$token];if(str_contains($url,'/design/123'))return ['status'=>200,'body'=>json_encode($design)];if(str_contains($url,'/user/profile/777'))return ['status'=>200,'body'=>json_encode(['url'=>'https://s3.us-west-2.amazonaws.com/bucket/a?signature=123'])];return ['status'=>200,'body'=>$bytes];};
$result=MakerWorldAuto::fetch('https://makerworld.com/en/models/123-example','mini','777',1,'test-token',$transport);
checkAuto($result['body']===$bytes&&$result['profile_id']==='777','devuelve el archivo del perfil solicitado');checkAuto($calls[0][1]===null&&$calls[1][1]==='test-token'&&$calls[2][1]===null,'la credencial solo va a Bambu, nunca al CDN');
checkAuto(MakerWorldAuto::signedUrl('https://s3.us-west-2.amazonaws.com/bucket/a?signature=1'),'CDN firmado permitido');
foreach(['https://evil.example/a?x=1','http://s3.us-west-2.amazonaws.com/a?x=1','https://s3.us-west-2.amazonaws.com.evil.example/a?x=1','https://x@s3.us-west-2.amazonaws.com/a?x=1','https://s3.us-west-2.amazonaws.com/a'] as $url)checkAuto(!MakerWorldAuto::signedUrl($url),'rechaza URL de CDN insegura');
rejectAuto(fn()=>MakerWorldAuto::fetch('https://makerworld.com/en/models/123-example','mini','778',1,'test-token',$transport),'perfil');
$multi=$design;$multi['instances'][0]['extention']['modelInfo']['plates'][]=['index'=>2,'prediction'=>20,'weight'=>2];
$multiTransport=fn($url,$token,$limit)=>['status'=>200,'body'=>json_encode($multi)];
rejectAuto(fn()=>MakerWorldAuto::fetch('https://makerworld.com/en/models/123-example','mini','777',1,'test-token',$multiTransport),'varias placas');
$fallbackCalls=[];$fallback=function($url,$token,$limit)use(&$fallbackCalls,$design,$bytes){$fallbackCalls[]=[$url,$token];if(str_contains($url,'/design/123'))return ['status'=>200,'body'=>json_encode($design)];if(str_contains($url,'/user/profile/777'))return ['status'=>200,'body'=>'{"url":""}'];return ['status'=>200,'body'=>$bytes];};
$fallbackResult=MakerWorldAuto::fetch('https://makerworld.com/en/models/123-example','mini','777',1,'test-token',$fallback);checkAuto($fallbackResult['body']===$bytes && str_contains($fallbackCalls[2][0],'/instance/45/f3mf'),'usa el archivo de la instancia original si el perfil no devuelve URL');
$denied=fn($url,$token,$limit)=>str_contains($url,'/design/123')?['status'=>200,'body'=>json_encode($design)]:['status'=>401,'body'=>'{}'];
rejectAuto(fn()=>MakerWorldAuto::fetch('https://makerworld.com/en/models/123-example','mini','777',1,'test-token',$denied),'venció');
$evil=fn($url,$token,$limit)=>str_contains($url,'/design/123')?['status'=>200,'body'=>json_encode($design)]:['status'=>200,'body'=>json_encode(['url'=>'https://evil.example/a?x=1'])];
rejectAuto(fn()=>MakerWorldAuto::fetch('https://makerworld.com/en/models/123-example','mini','777',1,'test-token',$evil),'válida');
echo "Pruebas de importación automática MakerWorld: correctas\n";
