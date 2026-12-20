<?php
declare(strict_types=1);
require __DIR__.'/../src/PrintLevel.php';use BusinessTycoon\PrintLevel;
function ok($v,$why){if(!$v)throw new RuntimeException($why);}
function reject(callable $f){try{$f();}catch(DomainException $e){return;}throw new RuntimeException('Se esperaba un rechazo');}
$s=PrintLevel::fresh(1000,6500000);PrintLevel::purchasePrinter($s,'mini');PrintLevel::purchaseFilament($s,'pla_basic','rojo');PrintLevel::purchaseAccessory($s,'rings');
$data=['name'=>'Llaverito','url'=>'https://makerworld.com/en/models/123456-name','filament'=>'pla_basic:rojo','grams'=>20,'hours'=>2,'width'=>80,'depth'=>50,'height'=>12,'mode'=>'personal','accessory'=>'rings','price'=>50000,'license'=>'commercial'];
$q=PrintLevel::quote($s,$data);ok($q['material']===3400 && $q['extra']===1000 && $q['labor']===22500 && $q['electricity']===180 && $q['investment']===2000000,'costos calculados');
$withoutDimensions=$data;unset($withoutDimensions['width'],$withoutDimensions['depth'],$withoutDimensions['height']);ok(PrintLevel::quote($s,$withoutDimensions)['total']===$q['total'],'se calcula sin pedir dimensiones');$bad=$data;$bad['url']='https://makerworld.com.evil.test/models/123';reject(fn()=>PrintLevel::quote($s,$bad));
$bad=$data;$bad['filament2']='pla_basic:blanco';$bad['grams2']=10;reject(fn()=>PrintLevel::quote($s,$bad));
reject(fn()=>PrintLevel::begin($s,$q));PrintLevel::staff($s,true);PrintLevel::begin($s,$q);reject(fn()=>PrintLevel::staff($s,false));ok($s['stock']['pla_basic:rojo']['grams']===980.0,'se descuenta material');
PrintLevel::advance($s,1061);ok($s['job']['status']==='problem' && $s['job']['progress']===60.0,'problema detiene la impresión');
$before=$s['cash'];ok(!PrintLevel::solve($s,'hot')&&$s['job']['status']==='problem'&&$s['cash']===$before,'respuesta incorrecta no resuelve');
ok(PrintLevel::solve($s,'clean')&&$s['job']['status']==='printing'&&$s['cash']===$before-4000,'resolver cuesta dinero');
PrintLevel::advance($s,1122);ok($s['job']['status']==='done'&&count($s['completed'])===1,'termina tras resolver');
PrintLevel::sell($s,0);ok($s['sold']===1 && $s['income']===50000 && $s['profit']===50000-(int)round(50000*.05)-$q['total']-4000,'ganancia y reparación');
reject(fn()=>PrintLevel::sell($s,0));
$personal=$data;$personal['license']='personal';$q=PrintLevel::quote($s,$personal);PrintLevel::begin($s,$q);PrintLevel::advance($s,1300);reject(fn()=>PrintLevel::sell($s,1));

$multi=PrintLevel::fresh(2000,6500000);PrintLevel::purchasePrinter($multi,'a1');PrintLevel::purchaseFilament($multi,'pla_basic','rojo');PrintLevel::purchaseFilament($multi,'petg_hf','azul');PrintLevel::purchaseAccessory($multi,'ams');
$m=$data;$m['filament2']='petg_hf:azul';$m['grams2']=10;$m['accessory']='none';$mq=PrintLevel::quote($multi,$m);
ok($mq['material2']===2100 && $mq['investment']===4200000 && $mq['depreciation']===2800,'dos colores incluyen segundo material y desgaste del AMS');
PrintLevel::staff($multi,true);PrintLevel::begin($multi,$mq);ok($multi['stock']['pla_basic:rojo']['grams']===980.0 && $multi['stock']['petg_hf:azul']['grams']===990.0,'descuenta ambas bobinas');
$high=PrintLevel::fresh(1,6500000);PrintLevel::purchasePrinter($high,'mini');PrintLevel::purchaseFilament($high,'pla_basic','rojo');$d=$data;$d['accessory']='none';$hq=PrintLevel::quote($high,$d);PrintLevel::staff($high,true);PrintLevel::begin($high,$hq);PrintLevel::advance($high,61);PrintLevel::solve($high,'clean');PrintLevel::advance($high,122);$cash=$high['cash'];ok(!PrintLevel::sell($high,0,10000000)&&$high['cash']===$cash&&!$high['completed'][0]['sold'],'precio excesivo no genera venta');
echo "Pruebas de impresión 3D: correctas\n";
