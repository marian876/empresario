<?php
declare(strict_types=1);
require __DIR__.'/../src/WorksheetCalculator.php';
use BusinessTycoon\WorksheetCalculator;
function checkSheet(bool $v,string $why):void{if(!$v)throw new RuntimeException($why);}
$good=['B5'=>'=SUMA(B2:B4)','B8'=>'=B5+B6+B7','B10'=>'=B8/B9'];
$v=WorksheetCalculator::validate($good,[30000,18000,35000],20000,10);
checkSheet($v['valid'] && $v['results']['B10']===10300.0,'fórmulas correctas');
$good['B5']='=B2+B3+B4';checkSheet(WorksheetCalculator::validate($good,[30000,18000,35000],20000,10)['valid'],'suma alternativa');
$good['B5']='=SUMA(B2;B3;B4)';checkSheet(WorksheetCalculator::validate($good,[30000,18000,35000],20000,10)['valid'],'SUMA con argumentos');
$good['B5']='=83000';checkSheet(!WorksheetCalculator::validate($good,[30000,18000,35000],20000,10)['valid'],'constante rechazada');
$good['B5']='=SUMA(B2:B4)';$good['B8']='=B5-B6+B7';checkSheet(!WorksheetCalculator::validate($good,[30000,18000,35000],20000,10)['valid'],'operación errónea rechazada');
try{WorksheetCalculator::evaluate('=1/0',[]);throw new RuntimeException('división por cero aceptada');}catch(DomainException $e){}
try{WorksheetCalculator::evaluate('=PHPINFO()',[]);throw new RuntimeException('función no admitida');}catch(DomainException $e){}
try{WorksheetCalculator::evaluate('=B2+[Libro.xlsx]Hoja!A1',['B2'=>1]);throw new RuntimeException('referencia externa aceptada');}catch(DomainException $e){}
try{WorksheetCalculator::evaluate('',[]);throw new RuntimeException('fórmula vacía aceptada');}catch(DomainException $e){}
$plan=['B5'=>'=SUMA(B2:B4)','B8'=>'=B5+B6+B7','B10'=>'=B8/B9','B13'=>'=B8+B11*B12','B14'=>'=B13/B9'];
$v=WorksheetCalculator::validate($plan,[30000,18000,35000],20000,10,30000,10000,2);
checkSheet($v['valid'] && $v['results']['B8']===133000.0 && $v['results']['B14']===15300.0,'plan con mano de obra y dos aperturas');
$plan['B13']='=B8+B11';checkSheet(!WorksheetCalculator::validate($plan,[30000,18000,35000],20000,10,30000,10000,2)['valid'],'no omitir aperturas de atención');
$actual=WorksheetCalculator::migrateActual(['layout'=>2,'formulae'=>['B5'=>'=SUMA(B2:B4)','B10'=>'=suma(B5:B9)','B12'=>'=B10/B11']]);
checkSheet($actual['layout']===3&&$actual['formulae']===['B7'=>'=SUMA(B4:B6)','B10'=>'=suma(B2:B3;B7:B9)','B12'=>'=B10/B11'],'un rango separado por los bloques se parte en dos');
checkSheet(WorksheetCalculator::validateActual($actual['formulae'],[5000,9300,13800],8000,10,44000,522,108)['valid'],'la planilla guardada de la tanda sigue correcta');
$first=WorksheetCalculator::migrateActual(['formulae'=>['B5'=>'=SUMA(B2:B4)','B8'=>'=SUMA(B5:B7)+B15+B18','B10'=>'=B8/B9']]);
checkSheet(WorksheetCalculator::validateActual($first['formulae'],[5000,9300,13800],8000,10,44000,522,108)['valid'],'la primera versión de la planilla también');
echo "Pruebas de planilla: correctas\n";
