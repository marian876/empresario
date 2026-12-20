<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/PrintLevel.php';
use BusinessTycoon\{EconomicEngine,PrintLevel,BusinessFinance};
function check($ok,$why){if(!$ok)throw new RuntimeException($why);}
function rejectFinance(callable $f){try{$f();}catch(DomainException $e){return;}throw new RuntimeException('Se esperaba rechazo');}
function id($i){return str_pad(dechex($i),32,'0',STR_PAD_LEFT);}
$g=new EconomicEngine('a','b','c');$g->contribute('gift',1000000);$s=PrintLevel::fresh(0);
check($s['cash']===0,'el taller no recibe capital nuevo');
BusinessFinance::transfer($g,$s,id(1),'to_workshop',600000);
check($g->snapshot()['cash']===400000 && $s['cash']===600000 && $g->snapshot()['profit']===0 && $g->snapshot()['income']===0,'traslado no es venta o ganancia');
BusinessFinance::transfer($g,$s,id(1),'to_workshop',600000);check($s['cash']===600000,'repetir transferencia es seguro');
rejectFinance(fn()=>BusinessFinance::transfer($g,$s,id(1),'to_workshop',500000));
rejectFinance(fn()=>BusinessFinance::transfer($g,$s,id(2),'to_workshop',400001));
BusinessFinance::transfer($g,$s,id(3),'to_bakery',100000);check($g->snapshot()['cash']===500000&&$s['cash']===500000,'se puede devolver al negocio');
BusinessFinance::borrow($s,id(4),1000000);BusinessFinance::borrow($s,id(4),1000000);
check($s['cash']===1500000&&$s['profit']===0,'préstamo suma caja sin ganancia, una sola vez');
rejectFinance(fn()=>BusinessFinance::borrow($s,id(5),1000000));
$loan=$s['loans'][id(4)];check(array_sum(array_column($loan['installments'],'principal'))===1000000&&array_sum(array_column($loan['installments'],'interest'))===120000,'cuotas conservan importes exactos');
$s['speed']=0;PrintLevel::advance($s,1000);check($s['cash']===1500000,'reloj pausado no cobra');
$s['speed']=60;PrintLevel::advance($s,1000+BusinessFinance::MONTH-1);check($s['cash']===1500000,'antes del mes no se cobra');
PrintLevel::advance($s,1000+BusinessFinance::MONTH);check($s['cash']===1500000-120000-93334 && $s['profit']===-130000,'alquiler y primera cuota, solo interés y alquiler afectan resultado');
PrintLevel::advance($s,1000+BusinessFinance::MONTH);check($s['cash']===1500000-120000-93334,'tick repetido no duplica cobro');
$s['cash']=0;PrintLevel::advance($s,1000+3*BusinessFinance::MONTH);$report=BusinessFinance::report($s);
check($s['profit']===-390000 && $report['rentArrears']===240000 && $report['overdue']===186668,'se acumulan dos meses sin fondos sin ocultar deudas');
BusinessFinance::transfer($g,$s,id(6),'to_workshop',300000);$report=BusinessFinance::report($s);
check($s['cash']===0 && $report['rentArrears']===0 && $report['overdue']===126668,'al ingresar dinero se paga alquiler y una cuota parcial');
PrintLevel::advance($s,1000+12*BusinessFinance::MONTH);check($s['profit']===-1560000,'doce meses de alquiler e interés, sin duplicar');
$legacy=PrintLevel::fresh(0,6500000);unset($legacy['funding_version'],$legacy['rent']);PrintLevel::advance($legacy,100000);check($legacy['cash']===6500000 && $legacy['rent']['next_due']>$legacy['clock'],'partida anterior conserva activos y caja, alquiler no retroactivo');
echo "Finanzas, transferencias, préstamo y alquiler: correctos\n";
