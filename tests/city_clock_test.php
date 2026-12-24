<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/CityClock.php';require_once __DIR__.'/../src/ShopSimulation.php';require __DIR__.'/../src/BakeryPause.php';
use BusinessTycoon\{EconomicEngine,CityClock,PrintLevel,BusinessFinance,ShopSimulation,BakeryPause};
function checkCity($v,$message){if(!$v)throw new RuntimeException($message);}
function closeCity($a,$b){return abs($a-$b)<0.000001;}
$g=new EconomicEngine('a','b','c');$g->contribute('gift',1000000);$g->purchaseMaterial('m','harina',1,1000);$g->produce('lot','Galletitas',10,['harina'=>1],0,null,0,true);
$s=['level'=>1];CityClock::advance($s,$g,1000);$s['bakery_job']=['id'=>'lot','method'=>'manual','start_at'=>480.0,'finish_at'=>555.0,'minutes'=>75];
$s['printing']=PrintLevel::fresh(1000,1000000);CityClock::attachPrinting($s,1000);
$s['printing']['job']=['status'=>'printing','progress'=>0.0,'minutes'=>1000,'incident'=>null,'incident_done'=>false];
CityClock::speed($s,600);CityClock::advance($s,$g,1003);checkCity(closeCity($s['city_clock']['minutes'],510)&&closeCity($s['printing']['clock'],510)&&closeCity($s['bakery_clock']['minutes'],510),'ambos negocios usan el mismo reloj');
checkCity(closeCity($s['printing']['job']['progress'],30)&&isset($s['bakery_job']),'ambos trabajos avanzan a la misma velocidad');
CityClock::speed($s,0);CityClock::advance($s,$g,2000);checkCity(closeCity($s['city_clock']['minutes'],510)&&closeCity($s['printing']['job']['progress'],30),'la pausa congela ambos negocios');
CityClock::speed($s,600);$s['bakery_paused_at']=2000.0;CityClock::advance($s,$g,2005);
checkCity(closeCity($s['city_clock']['minutes'],560)&&closeCity($s['bakery_job']['finish_at']-$s['city_clock']['minutes'],45)&&closeCity($s['printing']['job']['progress'],80),'pausar solo panadería conserva su tiempo sin congelar la ciudad');
unset($s['bakery_paused_at']);CityClock::advanceTask($s,$g,20);checkCity(closeCity($s['printing']['job']['progress'],80)&&closeCity($s['city_clock']['minutes'],580),'reparar avanza la ciudad, sin imprimir durante la reparación');
CityClock::advance($s,$g,2008);checkCity(empty($s['bakery_job'])&&($g->snapshot()['lots']['lot']['quantity']??0)===10,'la tanda termina cuando corresponda');
$late=['level'=>1];CityClock::advance($late,$g,0);CityClock::speed($late,600);CityClock::advance($late,$g,1000);$late['printing']=PrintLevel::fresh(1000);CityClock::attachPrinting($late,1000);
checkCity(closeCity($late['printing']['clock'],$late['city_clock']['minutes'])&&closeCity($late['printing']['rent']['next_due']-$late['city_clock']['minutes'],BusinessFinance::MONTH),'un taller nuevo comienza en la hora actual y el alquiler vence un mes después');
// Las partidas anteriores pueden tener relojes muy distintos y pagos ya registrados.
$old=new EconomicEngine('d','e','f');$old->contribute('gift',1000000);$old->purchaseMaterial('m','harina',1,1000);$old->produce('oldlot','Galletitas',10,['harina'=>1],0,null,0,true);
$p=PrintLevel::fresh(100,5000000);$p['clock']=10000.0;$p['rent']['next_due']=10500.0;BusinessFinance::borrow($p,str_repeat('a',32),1000000);$p['loans'][str_repeat('a',32)]['installments'][0]['due_at']=10400.0;$loanBefore=$p['loans'][str_repeat('a',32)]['installments'][0]['due_at']-$p['clock'];
$legacy=['level'=>2,'printing'=>$p,'bakery_clock'=>['minutes'=>800.0,'at'=>100.0,'speed'=>600],'bakery_job'=>['id'=>'oldlot','method'=>'manual','start_at'=>780.0,'finish_at'=>840.0,'minutes'=>60],'bakery_paused_at'=>100.0];
CityClock::advance($legacy,$old,100);checkCity(closeCity($legacy['city_clock']['minutes'],10000)&&closeCity($legacy['bakery_job']['finish_at']-$legacy['city_clock']['minutes'],40),'migrar preserva la duración restante de una tanda pausada');
checkCity(closeCity($legacy['printing']['rent']['next_due']-$legacy['city_clock']['minutes'],500)&&closeCity($legacy['printing']['loans'][str_repeat('a',32)]['installments'][0]['due_at']-$legacy['city_clock']['minutes'],$loanBefore),'migrar conserva los vencimientos relativos');
$legacy['level']=1;CityClock::advance($legacy,$old,101);checkCity(closeCity($legacy['city_clock']['minutes'],$legacy['printing']['clock'])&&closeCity($legacy['city_clock']['minutes'],$legacy['bakery_clock']['minutes']),'cambiar de nivel conserva la hora');
CityClock::advance($legacy,$old,101);checkCity(count($legacy['printing']['loans'])===1,'un segundo tick no duplica la deuda');
$beforeCash=$legacy['printing']['cash'];CityClock::speed($legacy,600);CityClock::advance($legacy,$old,151);$afterCash=$legacy['printing']['cash'];
checkCity($beforeCash-$afterCash===213334&&$legacy['printing']['profit']===-130000,'al cruzar ambos vencimientos se descuentan una sola vez alquiler y cuota');CityClock::advance($legacy,$old,151);checkCity($legacy['printing']['cash']===$afterCash,'repetir el mismo tick no cobra de nuevo');
$movingGame=new EconomicEngine('g','h','i');$movingGame->contribute('capital',1000000);$moving=['staff'=>'shared','worker'=>['place'=>'bakery']];CityClock::advance($moving,$movingGame,10);$t=CityClock::simulationTime($moving,10);ShopSimulation::move($moving,'shop',$t);
CityClock::speed($moving,0);CityClock::advance($moving,$movingGame,100);checkCity(ShopSimulation::location($moving['worker'],CityClock::simulationTime($moving,100))==='moving','el trabajador no camina con la ciudad pausada');
CityClock::speed($moving,3600);CityClock::advance($moving,$movingGame,102);checkCity(ShopSimulation::location($moving['worker'],CityClock::simulationTime($moving,102))==='moving','el traslado aún no terminó');
CityClock::advance($moving,$movingGame,104);checkCity(ShopSimulation::location($moving['worker'],CityClock::simulationTime($moving,104))==='shop','el trabajador viaja con la velocidad de la ciudad');
$oldWorker=['level'=>1,'bakery_clock'=>['minutes'=>800.0,'at'=>100.0,'speed'=>600],'worker'=>['from'=>'bakery','to'=>'shop','start'=>90.0,'end'=>112.0],'shop_cycle'=>['next'=>104.0,'events'=>[['at'=>99.0]]]];CityClock::advance($oldWorker,$movingGame,100);
$oldNow=CityClock::simulationTime($oldWorker,100);checkCity(closeCity($oldWorker['worker']['end']-$oldNow,12)&&closeCity($oldWorker['shop_cycle']['next']-$oldNow,4),'migrar recorridos conserva tiempos restantes');
$cook=new EconomicEngine('j','k','l');$cook->contribute('capital',1000000);$cook->purchaseMaterial('m','harina',3,3000);$cook->produce('triple','Galletitas',30,['harina'=>3],0,null,0,true,[],null,[],3);
$solo=['staff'=>'shared','worker'=>['place'=>'bakery']];CityClock::advance($solo,$cook,10);$solo['bakery_job']=['id'=>'triple','method'=>'manual','start_at'=>480.0,'finish_at'=>500.0,'minutes'=>20];
CityClock::speed($solo,600);CityClock::advance($solo,$cook,12.5);checkCity(empty($solo['bakery_job'])&&ShopSimulation::location($solo['worker'],CityClock::simulationTime($solo,12.5))==='moving','al terminar la tanda, la persona camina al mostrador');
CityClock::advance($solo,$cook,40);checkCity(ShopSimulation::location($solo['worker'],CityClock::simulationTime($solo,40))==='shop','queda atendiendo en el mostrador');
echo "Reloj compartido, migración, pausas y vencimientos: correctos\n";
