<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/GameConfig.php';
require __DIR__.'/../src/MarketRules.php';
require __DIR__.'/../src/WorksheetCalculator.php';
require __DIR__.'/../src/ProductionPlanning.php';
use BusinessTycoon\{EconomicEngine,OvenDepreciation,GameConfig,MarketRules,WorksheetCalculator,ProductionPlanning};
function eq($a,$b,$why){if($a!==$b)throw new RuntimeException($why.': '.var_export([$a,$b],true));}
$e=new EconomicEngine('e','p','r');$e->contribute('capital',1000000);$e->purchaseAsset('oven','Horno sencillo',522000);$e->purchaseMaterial('flour','harina',10,10000);
$initial=$e->snapshot();$lot=$e->produce('lot','galletitas',10,['harina'=>10],2000,null,3000,false,[],'Horno sencillo');
eq($lot['depreciation_cost'],522,'depreciación por tanda');eq($lot['total_cost'],15522,'costo del inventario');eq($lot['cash'],$initial['cash']-5000,'la depreciación no reduce la caja');eq($e->snapshot()['profit'],0,'la producción no causa una venta');
eq($e->produce('lot','galletitas',10,['harina'=>10],2000,null,3000,false,[],'Horno sencillo'),$lot,'reintento idempotente');
$s=$e->snapshot();eq($s['assets'][0]['depreciation']['accumulated'],522,'no se duplica la depreciación');
$sale=$e->sell('sell','lot',5,2000);eq($sale['cost'],7761,'el costo vendido incluye depreciación proporcional');eq($e->snapshot()['profit'],2239,'resultado por venta');
$assetSale=$e->sellAsset('sell-oven','Horno sencillo');eq($assetSale['proceeds'],417600,'efectivo de reventa');eq($assetSale['book_value'],521478,'valor neto contable');eq($assetSale['asset_result'],-103878,'resultado de la venta de equipo');
$u=new EconomicEngine('e','p','r');$u->contribute('c',100000);$u->purchaseAsset('o','horno',1001);$u->purchaseMaterial('m','harina',1001,1001);
for($i=0;$i<1001;$i++){$v=$u->produce('p'.$i,'g',1,['harina'=>1],0,null,0,false,[],'horno');if($i===999)eq($v['depreciation_cost'],2,'ajuste de última tanda');if($i===1000)eq($v['depreciation_cost'],0,'sin depreciación adicional al finalizar vida útil');}
eq($u->snapshot()['assets'][0]['depreciation']['accumulated'],1001,'límite del valor comprado');
$d=OvenDepreciation::quote(['amount'=>522000]);eq($d['amount'],522,'activos antiguos comienzan sin gasto retroactivo');
$plan=GameConfig::defaultPlan();$desc=ProductionPlanning::describe($plan,MarketRules::catalog(),GameConfig::ovens(),['materials'=>[],'assets'=>[]]);
$f=['B5'=>'=SUMA(B2:B4)','B15'=>'=B16/B17','B18'=>'=SUMA(B19:B26)','B8'=>'=SUMA(B5:B7)+B15+B18','B10'=>'=B8/B9','B13'=>'=B8+B11*B12','B14'=>'=B13/B9'];
$check=fn($form)=>WorksheetCalculator::validate($form,$desc['costs'],$desc['energy'],10,$desc['productionLabor'],$desc['salesLabor'],$desc['openings'],$desc['depreciation'],$desc['equipmentAmounts']);
eq($check($f)['valid'],true,'planilla incluye fórmula de depreciación');$f['B8']='=SUMA(B5:B7)';eq($check($f)['valid'],false,'no omitir depreciación en lote');
echo "Depreciación, caja, inventario, ventas y vida útil: correctos\n";
