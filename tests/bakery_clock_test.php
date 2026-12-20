<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameConfig.php';require __DIR__.'/../src/BakeryClock.php';
use BusinessTycoon\{EconomicEngine,GameConfig,BakeryClock};
function okClock($v,$m){if(!$v)throw new RuntimeException($m);}
function rejectsClock(callable $f){try{$f();}catch(DomainException $e){return;}throw new RuntimeException('Se esperaba un rechazo');}
$manual=GameConfig::methods()['manual'];$mixer=GameConfig::methods()['mixer'];
okClock($manual['minutes']===75&&$mixer['minutes']===45&&$manual['labor']*60/$manual['minutes']===$mixer['labor']*60/$mixer['minutes'],'misma tarifa por hora y distinto tiempo');
$owned=['bowl'=>true,'tray'=>true,'spatula'=>true,'mitts'=>true,'scale'=>true,'whisk'=>true];
okClock(GameConfig::missingEquipment($owned,'manual')===[],'equipo manual completo');
okClock(GameConfig::missingEquipment($owned,'mixer')===['Batidora eléctrica'],'la batidora se compra por separado');
$g=new EconomicEngine('empresa','partida','ronda');$g->contribute('capital',1000000);$g->purchaseMaterial('harina','harina_basica',1,5000);
$s=[];BakeryClock::advance($s,$g,1000);$g->produce('lote','Galletitas',10,['harina_basica'=>1],2000,null,30000,true);BakeryClock::start($s,'lote','manual',75);
okClock(count($g->snapshot()['lots'])===0&&$g->snapshot()['materials']['harina_basica']['quantity']===0,'reserva ingredientes pero no habilita venta');
rejectsClock(fn()=>$g->sell('venta','lote',1,14000));
BakeryClock::advance($s,$g,1003);okClock(!empty($s['bakery_job'])&&count($g->snapshot()['lots'])===0,'no termina antes del tiempo');
BakeryClock::speed($s,0);BakeryClock::advance($s,$g,2000);okClock(!empty($s['bakery_job']),'pausar detiene la preparación');
BakeryClock::speed($s,600);BakeryClock::advance($s,$g,2004);okClock(!empty($s['bakery_job']),'aún faltan minutos');
BakeryClock::advance($s,$g,2005);okClock(empty($s['bakery_job'])&&$g->snapshot()['lots']['lote']['quantity']===10,'el lote aparece al terminar');
$g->sell('venta2','lote',1,14000);okClock($g->snapshot()['lots']['lote']['quantity']===9,'la venta descuenta existencias');
BakeryClock::advance($s,$g,3000);okClock($g->snapshot()['lots']['lote']['quantity']===9,'no se duplica la producción');
$s['bakery_paused_at']=3000.0;$before=$s['bakery_clock']['minutes'];BakeryClock::advance($s,$g,4000);okClock($s['bakery_clock']['minutes']===$before,'el docente puede pausar la panadería en el otro nivel');
$asset=new EconomicEngine('a','b','c');$asset->contribute('capital',1000000);$asset->purchaseAsset('buy','Horno sencillo',200000);$sale=$asset->sellAsset('sell','Horno sencillo');
okClock($sale['proceeds']===160000&&$asset->snapshot()['cash']===960000&&$asset->snapshot()['profit']===-40000&&$asset->snapshot()['income']===0,'vender usado devuelve caja y registra pérdida sin inflar ventas');
$asset->sellAsset('sell','Horno sencillo');okClock($asset->snapshot()['cash']===960000,'la venta de equipo no se duplica');
echo "Reloj, reserva y tiempos de preparación: correctos\n";
