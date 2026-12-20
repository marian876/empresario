<?php
declare(strict_types=1);
require __DIR__.'/../src/MakerWorld.php';require __DIR__.'/../src/PrintLevel.php';
use BusinessTycoon\{MakerWorld,PrintLevel};
function assertMaker($v,$why){if(!$v)throw new RuntimeException($why);}
function rejectMaker(callable $f){try{$f();}catch(DomainException $e){return;}throw new RuntimeException('Se esperaba rechazo');}
assertMaker(MakerWorld::modelId('https://makerworld.com/es/models/12345-ejemplo?profileId=55')==='12345','extrae id');
foreach(['http://makerworld.com/en/models/1','https://makerworld.com.evil.test/en/models/1','https://makerworld.com:443/en/models/1','https://x@makerworld.com/en/models/1','https://makerworld.com/en/models/123x'] as $u)rejectMaker(fn()=>MakerWorld::modelId($u));
assertMaker(MakerWorld::imageUrl('https://makerworld.bblmw.com/makerworld/model/example.jpg'),'CDN permitido');
assertMaker(!MakerWorld::imageUrl('https://makerworld.bblmw.com.evil.test/x'),'CDN falsificado');
$plate=fn($seconds,$weight,$index)=>['index'=>$index,'prediction'=>$seconds,'weight'=>$weight,'filaments'=>[['type'=>'PLA','color'=>'#FF0000','usedG'=>(string)$weight]]];
$data=['id'=>12345,'title'=>'Pieza ejemplo','coverUrl'=>'https://makerworld.bblmw.com/example.jpg','license'=>'BY-NC','instances'=>[['id'=>9,'profileId'=>55,'status'=>1,'title'=>'Perfil original','isDefault'=>true,'prediction'=>120,'weight'=>8,'extention'=>['modelInfo'=>['compatibility'=>['devModelName'=>'N2S','devProductName'=>'A1'],'plates'=>[$plate(120,8,1),$plate(180,12,2)]],'otherCompatibilityModelInfo'=>[['devModelName'=>'N1','profileId'=>77,'modelInfo'=>['compatibility'=>['devProductName'=>'A1 mini'],'plates'=>[$plate(130,9,1)]]]]]]]];
$a=MakerWorld::parse($data,'12345','a1');assertMaker(count($a['profiles'])===2&&$a['profiles'][1]['seconds']===180.0&&$a['profiles'][1]['grams']===12.0,'placas separadas');
$b=MakerWorld::parse($data,'12345','mini');assertMaker(count($b['profiles'])===1&&$b['profiles'][0]['profile_id']===77&&$b['profiles'][0]['grams']===9.0,'perfil alternativo para mini');
$c=MakerWorld::parse($data,'12345','a2l');assertMaker($c['profiles']===[],'sin inventar datos para impresora diferente');
$partial=$data;$partial['instances'][0]['extention']['modelInfo']['plates']=[['index'=>1,'prediction'=>120,'weight'=>null,'filaments'=>[]],['index'=>2,'prediction'=>null,'weight'=>7,'filaments'=>[]],['index'=>3,'prediction'=>null,'weight'=>null,'filaments'=>[['usedG'=>'4.5','type'=>'PLA','color'=>'#FF0000']]]];
$parts=MakerWorld::parse($partial,'12345','a1')['profiles'];assertMaker(count($parts)===3 && $parts[0]['seconds']===120.0 && $parts[0]['grams']===null && $parts[1]['seconds']===null && $parts[1]['grams']===7.0 && $parts[2]['filaments'][0]['grams']===4.5,'conserva tiempo o gramos disponibles sin inventar valores faltantes');
rejectMaker(fn()=>MakerWorld::parse($data,'123456','a1'));
$single=$data;$single['instances'][0]['extention']['modelInfo']['plates']=[['index'=>1,'prediction'=>null,'weight'=>null,'filaments'=>[]]];
$singleProfiles=MakerWorld::parse($single,'12345','a1')['profiles'];assertMaker($singleProfiles[0]['seconds']===120.0 && $singleProfiles[0]['grams']===8.0,'una placa usa el total publicado de su perfil si falta el detalle');
$s=PrintLevel::fresh(1000,6500000);PrintLevel::purchasePrinter($s,'a1');PrintLevel::purchaseFilament($s,'pla_basic','rojo');PrintLevel::purchaseAccessory($s,'rings');
$q=PrintLevel::quote($s,['name'=>'Ejemplo','url'=>'https://makerworld.com/es/models/12345-test','filament'=>'pla_basic:rojo','grams'=>20,'hours'=>.25,'width'=>30,'depth'=>30,'height'=>10,'pieces'=>4,'mode'=>'standard','accessory'=>'rings','price'=>30000,'license'=>'commercial','maker_cover'=>'https://makerworld.bblmw.com/example.jpg']);
assertMaker($q['material']===3400&&$q['labor']===30000&&$q['extra']===4000&&$q['pieces']===4,'costo de placa de cuatro unidades');
$mockModel=['id'=>str_repeat('a',48),'format'=>'3mf','name'=>'Pieza','model_id'=>'12345','profile_id'=>'77','plate'=>1];$s['model3d']=$mockModel;
$input=['name'=>'Ejemplo','url'=>'https://makerworld.com/es/models/12345-test','filament'=>'pla_basic:rojo','grams'=>20,'hours'=>.25,'pieces'=>4,'mode'=>'standard','accessory'=>'rings','price'=>30000,'license'=>'commercial','maker_profile_id'=>'77','maker_plate'=>'1'];
$bound=PrintLevel::quote($s,$input);assertMaker(($bound['model3d']['id']??'')===$mockModel['id'],'el modelo corresponde al perfil y placa');
$other=$input;$other['maker_plate']='2';assertMaker(!isset(PrintLevel::quote($s,$other)['model3d']),'una placa diferente no usa la geometría anterior');
$other=$input;$other['maker_profile_id']='78';assertMaker(!isset(PrintLevel::quote($s,$other)['model3d']),'otro perfil no usa la geometría anterior');
$s['model3d']=null;
PrintLevel::staff($s,true);PrintLevel::begin($s,$q);assertMaker($s['job']['maker_cover']===$q['maker_cover'],'imagen conservada en el trabajo');PrintLevel::advance($s,1008);PrintLevel::solve($s,'clean');PrintLevel::advance($s,1016);
assertMaker(count($s['completed'])===4&&array_sum(array_column($s['completed'],'cost'))===$q['total'],'las unidades conservan costo total y vista previa');
$legacy=PrintLevel::fresh(100,6500000);PrintLevel::purchasePrinter($legacy,'mini');PrintLevel::purchaseFilament($legacy,'pla_basic','rojo');
$legacyInput=['name'=>'Anterior','url'=>'https://makerworld.com/en/models/12345-x','filament'=>'pla_basic:rojo','grams'=>5,'hours'=>1,'width'=>10,'depth'=>10,'height'=>10,'mode'=>'standard','accessory'=>'none','price'=>10000,'license'=>'personal'];
$legacyQuote=PrintLevel::quote($legacy,$legacyInput);foreach(['filament3','grams3','material3','filament4','grams4','material4','pieces','unitCost'] as $key)unset($legacyQuote[$key]);$legacyQuote+=['dim'=>[10.0,10.0,10.0],'width'=>10.0,'depth'=>10.0,'height'=>10.0];PrintLevel::staff($legacy,true);PrintLevel::begin($legacy,$legacyQuote);assertMaker($legacy['job']['pieces']===1,'se conserva una cotización guardada antes de agregar placas');
$four=PrintLevel::fresh(100,6500000);PrintLevel::purchasePrinter($four,'mini');PrintLevel::purchaseAccessory($four,'ams');foreach(['rojo','azul','verde','blanco'] as $color)PrintLevel::purchaseFilament($four,'pla_basic',$color);
$f=['name'=>'Colores','url'=>'https://makerworld.com/en/models/12345-x','filament'=>'pla_basic:rojo','grams'=>2,'filament2'=>'pla_basic:azul','grams2'=>3,'filament3'=>'pla_basic:verde','grams3'=>4,'filament4'=>'pla_basic:blanco','grams4'=>5,'hours'=>1,'width'=>10,'depth'=>10,'height'=>10,'pieces'=>2,'mode'=>'standard','accessory'=>'none','price'=>10000,'license'=>'personal'];
$fq=PrintLevel::quote($four,$f);PrintLevel::staff($four,true);PrintLevel::begin($four,$fq);assertMaker($four['stock']['pla_basic:verde']['grams']===996.0&&$four['stock']['pla_basic:blanco']['grams']===995.0,'descuenta los cuatro colores');
$invalid=$f;$invalid['filament3']='';rejectMaker(fn()=>PrintLevel::quote($four,$invalid));
echo "Pruebas de modelos MakerWorld y costos por placa: correctas\n";
