<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameConfig.php';require __DIR__.'/../src/MarketRules.php';require __DIR__.'/../src/WorksheetCalculator.php';require __DIR__.'/../src/ProductionPlanning.php';
use BusinessTycoon\{EconomicEngine,GameConfig,MarketRules,ProductionPlanning,WorksheetCalculator,OvenDepreciation};
function sameEquipment($a,$b,$why){if($a!==$b)throw new RuntimeException($why.': '.var_export([$a,$b],true));}
$plan=GameConfig::defaultPlan();$catalog=MarketRules::catalog();$ovens=GameConfig::ovens();
$estimate=ProductionPlanning::describe($plan,$catalog,$ovens,['assets'=>[],'materials'=>[]]);
sameEquipment($estimate['equipmentAmounts'],[15,76,0,0,0,17,0,0],'proyección manual de utensilios obligatorios');
$mixerPlan=$plan;$mixerPlan['method']='mixer';$mixer=ProductionPlanning::describe($mixerPlan,$catalog,$ovens,['assets'=>[],'materials'=>[]]);
sameEquipment($mixer['equipmentAmounts'],[15,76,0,0,0,0,95,0],'proyección de batidora y no batidor manual');
$g=new EconomicEngine('e','p','r');$g->contribute('capital',1000000);$g->purchaseAsset('oven','Horno sencillo',522000);
foreach(['bowl','tray','whisk','mixer','pot'] as $key){$e=GameConfig::equipment()[$key];$g->purchaseAsset('buy-'.$key,$e['name'],$e['price']);}
$g->purchaseMaterial('flour','harina',10,10000);$before=$g->snapshot();
$d=ProductionPlanning::describe($plan,$catalog,$ovens,$before);sameEquipment($d['equipmentAmounts'],[15,76,0,0,0,17,0,0],'el equipo comprado que no se usa no encarece la tanda');
sameEquipment(array_keys($d['equipmentAssets']),array_map(fn($k)=>GameConfig::equipment()[$k]['name'],['bowl','tray','whisk']),'solo se deprecian los equipos usados');
$mixerPlan['method']='mixer';$d=ProductionPlanning::describe($mixerPlan,$catalog,$ovens,$before);sameEquipment($d['equipmentAmounts'],[15,76,0,0,0,0,95,0],'con batidora no se carga el batidor manual');
// El motor deprecia exactamente los equipos que recibe.
$d['equipmentAssets']=[];foreach(['bowl','tray','whisk','mixer','pot'] as $key){$e=GameConfig::equipment()[$key];$d['equipmentAssets'][$e['name']]=$e['life_batches'];}
$d['equipmentAmounts']=[15,76,0,0,0,17,95,43];$form=['B5'=>'=SUMA(B2:B4)','B15'=>'=B16/B17','B18'=>'=SUMA(B19:B26)','B8'=>'=SUMA(B5:B7)+B15+B18','B10'=>'=B8/B9','B13'=>'=B8+B11*B12','B14'=>'=B13/B9'];
$validate=fn($f)=>WorksheetCalculator::validate($f,$d['costs'],$d['energy'],10,$d['productionLabor'],$d['salesLabor'],$d['openings'],$d['depreciation'],$d['equipmentAmounts']);
sameEquipment($validate($form)['valid'],true,'la planilla suma todos los equipos');$bad=$form;$bad['B18']='=SUMA(B19:B25)';sameEquipment($validate($bad)['valid'],false,'rechaza omitir equipo');$bad=$form;$bad['B8']='=SUMA(B5:B7)+B15';sameEquipment($validate($bad)['valid'],false,'rechaza omitir el subtotal');
$result=$g->produce('tanda','galletas',10,['harina'=>10],2000,null,3000,false,[],'Horno sencillo',$d['equipmentAssets']);
sameEquipment($result['equipment_depreciation_cost'],246,'depreciación de todos los activos');sameEquipment($result['depreciation_cost'],522,'depreciación del horno por separado');sameEquipment($result['total_cost'],15768,'costo incluye todos los equipos');sameEquipment($result['cash'],$before['cash']-5000,'sin duplicar pagos');sameEquipment($g->snapshot()['profit'],0,'no hay ganancia sin venta');
sameEquipment($g->produce('tanda','galletas',10,['harina'=>10],2000,null,3000,false,[],'Horno sencillo',$d['equipmentAssets']),$result,'reintento idempotente');
$after=$g->snapshot();foreach($after['assets'] as $asset)if(isset($d['equipmentAssets'][$asset['asset']]))sameEquipment($asset['depreciation']['batches'],1,'cada equipo se contabiliza una vez');
$sale=$g->sellAsset('sell-mixer','Batidora eléctrica');sameEquipment($sale['book_value'],142905,'valor de batidora después de una tanda');sameEquipment($sale['asset_result'],114400-142905,'resultado sobre valor pendiente');
$failed=$g->snapshot();try{$g->produce('bad','g',1,['harina'=>1],0,null,0,false,[],'Horno sencillo',[]);throw new RuntimeException('faltó rechazo');}catch(DomainException $e){}sameEquipment($g->snapshot(),$failed,'producción fallida no altera depreciación');
$q=OvenDepreciation::quote(['amount'=>143000,'depreciation'=>['life'=>1500,'batches'=>1500,'accumulated'=>143000]],1500);sameEquipment($q['amount'],0,'equipo depreciado no acumula más');
$one=new EconomicEngine('x','y','z');$one->contribute('c',1000000);$one->purchaseAsset('o','Horno sencillo',522000);$one->purchaseMaterial('h','harina',4,4000);$many=clone $one;
$first=$one->produce('a','g',10,['harina'=>2],1000,null,500,false,[],'Horno sencillo');$second=$one->produce('b','g',10,['harina'=>2],1000,null,500,false,[],'Horno sencillo');
$both=$many->produce('ab','g',20,['harina'=>4],2000,null,1000,false,[],'Horno sencillo',[],2);
sameEquipment($both['total_cost'],$first['total_cost']+$second['total_cost'],'dos tandas juntas cuestan lo mismo que por separado');sameEquipment($many->snapshot()['assets'],$one->snapshot()['assets'],'y gastan lo mismo los equipos');
echo "Depreciación de utensilios y batidora, planilla y reventa: correctas\n";
