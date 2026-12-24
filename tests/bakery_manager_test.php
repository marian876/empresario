<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameConfig.php';require __DIR__.'/../src/MarketRules.php';require_once __DIR__.'/../src/ShopSimulation.php';require __DIR__.'/../src/WorksheetCalculator.php';require __DIR__.'/../src/ProductionPlanning.php';require __DIR__.'/../src/BakeryPause.php';require __DIR__.'/../src/BakeryManager.php';
use BusinessTycoon\{EconomicEngine,GameConfig,MarketRules,BakeryPause,BakeryManager,ProductionPlanning,WorksheetCalculator,ShopSimulation,BakeryClock};
function checkManager($v,$message){if(!$v)throw new RuntimeException($message);}
$game=new EconomicEngine('e','p','r');$game->contribute('c',300000);
$s=['manager'=>['enabled'=>true,'budget'=>100000,'next'=>0],'cost_plan'=>GameConfig::defaultPlan()];
BakeryManager::advance($s,$game,MarketRules::catalog(),1000);
checkManager($game->snapshot()['cash']===261900&&$s['manager']['budget']===61900,'compra ingredientes y paga gestión');
BakeryManager::advance($s,$game,MarketRules::catalog(),1035);checkManager($game->snapshot()['cash']===261900,'no compra nuevamente si hay inventario');
$before=$game->snapshot();$s['manager']['budget']=0;BakeryManager::advance($s,$game,MarketRules::catalog(),1100);checkManager($game->snapshot()===$before,'respeta presupuesto');
$s['shop_cycle']=['open'=>true,'next'=>1005,'potential'=>1,'processed'=>0,'history_index'=>0];$s['worker']=['from'=>'bakery','to'=>'shop','start'=>1000,'end'=>1022];
BakeryPause::sync($s,$game,true,1001);checkManager($s['bakery_paused_at']===1001.0,'pausa al cambiar de nivel');
BakeryPause::sync($s,$game,false,1021);checkManager($s['shop_cycle']['next']===1025.0&&$s['worker']['end']===1042.0,'congela reloj de clientes y trabajador');
$managed=new EconomicEngine('e','p','r');$managed->contribute('c',1000000);$managed->purchaseAsset('h','Horno sencillo',200000);
foreach(['bowl','tray','spatula','mitts','scale','whisk'] as $key){$item=GameConfig::equipment()[$key];$managed->purchaseAsset('equip-'.$key,$item['name'],$item['price']);}
foreach(MarketRules::catalog() as $category=>$group){$id=GameConfig::defaultPlan()[$category];$managed->purchaseMaterial('m-'.$id,$id,1,$group['options'][$id]['price']);}
$plan=GameConfig::defaultPlan();$plan['use_scale']=$plan['use_spatula']=$plan['use_mitts']=true;$description=ProductionPlanning::describe($plan,MarketRules::catalog(),GameConfig::ovens(),$managed->snapshot());
$formulas=['B5'=>'=SUMA(B2:B4)','B8'=>'=B5+B6+B7+B15+B18','B10'=>'=B8/B9','B13'=>'=B8+B11*B12','B14'=>'=B13/B9','B15'=>'=B16/B17','B18'=>'=SUMA(B19:B26)'];
$sheet=['formulae'=>$formulas,'signature'=>$description['signature'],'validation'=>WorksheetCalculator::validate($formulas,$description['costs'],$description['energy'],10,$description['productionLabor'],$description['salesLabor'],$description['openings'],$description['depreciation'],$description['equipmentAmounts'])];
$m=['manager'=>['enabled'=>true,'budget'=>0,'price'=>14000,'next'=>0],'cost_plan'=>$plan,'plan_worksheet'=>$sheet,'staff'=>'shared','worker'=>['place'=>'bakery'],'oven'=>'basic','equipment'=>['bowl'=>true,'tray'=>true,'spatula'=>true,'mitts'=>true,'scale'=>true,'whisk'=>true]];
BakeryManager::advance($m,$managed,MarketRules::catalog(),2000);checkManager(count($managed->snapshot()['lots'])===0&&!empty($m['bakery_job']),'el gerente inicia una tanda sin venderla antes de terminar');
BakeryClock::advance($m,$managed,2008);checkManager(count($managed->snapshot()['lots'])===1,'la tanda termina al pasar el tiempo');
BakeryManager::advance($m,$managed,MarketRules::catalog(),2009);checkManager(($m['worker']['to']??'')==='shop','gerente envía al trabajador al puesto');
BakeryManager::advance($m,$managed,MarketRules::catalog(),2032);checkManager(!empty($m['shop_cycle']['open']),'gerente abre con el precio indicado');
ShopSimulation::advance($m,$managed,2037);checkManager($managed->snapshot()['income']===14000,'se vende cuando llega un cliente');
echo "Pruebas de gerente y pausa de panadería: correctas\n";
