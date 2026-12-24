<?php
declare(strict_types=1);
require __DIR__.'/../src/GameConfig.php';
require __DIR__.'/../src/MarketRules.php';
require __DIR__.'/../src/WorksheetCalculator.php';
require __DIR__.'/../src/ProductionPlanning.php';
use BusinessTycoon\GameConfig;
use BusinessTycoon\MarketRules;
use BusinessTycoon\WorksheetCalculator;
use BusinessTycoon\ProductionPlanning;

function verify(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
$catalog=MarketRules::catalog();$ovens=GameConfig::ovens();$plan=GameConfig::defaultPlan();
$state=['materials'=>['Ingredientes'=>['quantity'=>12,'value'=>101]]];
$plan['recipe']='legacy';$description=ProductionPlanning::describe($plan,$catalog,$ovens,$state);
verify($description['available']&&$description['costs']===[84,0,0],'costo promedio de ingredientes anteriores');
$formulae=['B5'=>'=SUMA(B2:B4)','B8'=>'=B5+B6+B7+B15+B18','B10'=>'=B8/B9','B13'=>'=B8+B11*B12','B14'=>'=B13/B9','B15'=>'=B16/B17','B18'=>'=SUMA(B19:B26)'];
$sheet=['formulae'=>$formulae,'signature'=>$description['signature'],'validation'=>WorksheetCalculator::validate($formulae,$description['costs'],$description['energy'],10,$description['productionLabor'],$description['salesLabor'],$description['openings'],$description['depreciation'],$description['equipmentAmounts'])];
verify(ProductionPlanning::ready($description,$sheet),'se acepta la planilla anterior validada');
$migrated=ProductionPlanning::migrateWorksheet($sheet,$description);
verify(($migrated['layout']??0)===3 && $migrated['formulae']['B4']==='=B2/B3' && $migrated['formulae']['B13']==='=SUMA(B5:B12)' && $migrated['formulae']['B20']==='=B17+B18+B19+B4+B13','traduce fórmulas y referencias anteriores');
$second=['B5'=>'=SUMA(B2:B4)','B10'=>'=$B$8/B9','B19'=>'=SUMA(B11:B18)','B20'=>'=SUMA(B5:B7)+B10+B19','B22'=>'=B20/B21','B25'=>'=B20+B23*B24','B26'=>'=B25/B21'];
$blocks=['layout'=>2,'formulae'=>$second,'signature'=>$description['signature'],'validation'=>['valid'=>true]];
verify(ProductionPlanning::ready($description,$blocks),'la planilla completa del orden anterior sigue aprobada');
$moved=ProductionPlanning::migrateWorksheet($blocks,$description);
verify($moved['formulae']['B4']==='=$B$2/B3' && $moved['formulae']['B17']==='=SUMA(B14:B16)' && $moved['formulae']['B20']==='=SUMA(B17:B19)+B4+B13' && ProductionPlanning::migrateWorksheet($moved,$description)===$moved,'pasa a los bloques una sola vez');
$blocks['formulae']['B20']='=SUMA(B5:B7)+B10';$wrong=ProductionPlanning::migrateWorksheet($blocks,$description);
verify(isset($wrong['validation']['errors']['B20'])&&!ProductionPlanning::ready($description,$blocks),'un error del orden anterior se marca en su celda nueva');
verify($migrated['legacy_formulae']===$formulae && ProductionPlanning::ready($description,$migrated),'conserva fórmulas originales y aprobación');
$partial=$sheet;$partial['formulae']['B8']='=B5-B6+B7';$partial['validation']['valid']=false;
$converted=ProductionPlanning::migrateWorksheet($partial,$description);
verify(isset($converted['legacy_formulae']) && empty($converted['validation']['valid']) && !ProductionPlanning::ready($description,$converted),'no aprueba fórmulas anteriores incompletas');

$other=$plan;$other['staff']='separate';verify(!ProductionPlanning::ready(ProductionPlanning::describe($other,$catalog,$ovens,$state),$sheet),'cambio de equipo invalida la planilla');
$state['materials']['Ingredientes']=['quantity'=>9,'value'=>76];
verify(!ProductionPlanning::ready(ProductionPlanning::describe($plan,$catalog,$ovens,$state),$sheet),'cambio de existencias invalida la planilla');
$plan['recipe']='standard';$changed=ProductionPlanning::describe($plan,$catalog,$ovens,$state);
verify(!ProductionPlanning::ready($changed,$sheet),'cambio de receta invalida la planilla');
$sheet['signature']=$changed['signature'];$sheet['validation']['valid']=true;$sheet['formulae']['B8']='=B5-B6+B7';
verify(!ProductionPlanning::ready($changed,$sheet),'no se confía en un indicador de validación sin revisar fórmulas');
echo "Pruebas de planificación y recetas anteriores: correctas\n";
