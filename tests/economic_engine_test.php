<?php
declare(strict_types=1);
require __DIR__ . '/../src/EconomicEngine.php';
use BusinessTycoon\EconomicEngine;

function same(mixed $expected, mixed $actual, string $message): void {
    if ($expected !== $actual) throw new RuntimeException($message . ': ' . var_export($actual, true));
}
function rejects(callable $fn): void {
    try { $fn(); } catch (DomainException $e) { return; }
    throw new RuntimeException('Se esperaba un rechazo');
}
$e = new EconomicEngine('empresa-1', 'partida-1', 'ronda-1');
$e->contribute('capital', 1000000, 'actividad-1');
$e->purchaseAsset('horno', 'horno', 200000);
$e->purchaseMaterial('harina-1', 'harina', 10, 100000);
$e->purchaseMaterial('harina-2', 'harina', 10, 200000);
$lot = $e->produce('lote-1', 'galletitas', 10, ['harina' => 10], 20000, 'actividad-1');
same(150000, $lot['direct_cost'], 'Promedio ponderado');
same(170000, $lot['total_cost'], 'Costo lote');
same(17000, $lot['unit_cost_rounded'], 'Costo unitario');
$sale = $e->sell('venta-1', 'lote-1', 6, 25000);
same(102000, $sale['cost'], 'Costo vendidos');
same($sale, $e->sell('venta-1', 'lote-1', 6, 25000), 'Idempotencia');
rejects(fn() => $e->sell('venta-1', 'lote-1', 1, 25000));
rejects(fn() => $e->sell('venta-2', 'lote-1', 5, 25000));
rejects(fn() => $e->produce('fallo', 'pan', 2, ['harina' => 1, 'huevo' => 1], 0));
$e->expense('gasto', 'publicidad', 10000);
$s = $e->snapshot();
same(620000, $s['cash'], 'Caja');
same(38000, $s['profit'], 'Ganancia');
same(10, $s['materials']['harina']['quantity'], 'Rollback de producción');
same(4, $s['lots']['lote-1']['quantity'], 'Inventario restante');
same('actividad-1', $s['events'][0]['activity_id'], 'Identidad Excel');
$r = new EconomicEngine('e', 'p', 'r');
$r->contribute('c', 100); $r->purchaseMaterial('m', 'x', 3, 10);
$r->produce('l', 'x', 3, ['x' => 3], 0);
$a = $r->sell('v1', 'l', 1, 1); $b = $r->sell('v2', 'l', 2, 1);
same(10, $a['cost'] + $b['cost'], 'Conservación de residuo');
rejects(fn() => $r->expense('bad', 'x', 1000));
echo "Pruebas del motor económico: correctas\n";
// Mano de obra: se capitaliza elaboración y se gasta atención solo al abrir.
$w = new EconomicEngine('e','p','r');
$w->contribute('capital',200000);$w->purchaseMaterial('ingrediente','harina',10,80000);
$made=$w->produce('tanda','galletitas',10,['harina'=>10],20000,null,30000);
same(130000,$made['total_cost'],'Elaboración incluida en lote');
same(70000,$w->snapshot()['cash'],'Elaboración pagada en producción');
$empty=$w->openShop('apertura-vacia','tanda',0,1000000,10000);
same(0,$empty['income'],'Apertura sin clientes');same(60000,$empty['cash'],'Atención pagada sin ventas');
same($empty,$w->openShop('apertura-vacia','tanda',0,1000000,10000),'Apertura idempotente');
$partial=$w->openShop('apertura','tanda',4,20000,10000);
same(52000,$partial['cost'],'Costo proporcional incluye elaboración');
$ss=$w->snapshot();same(20000,$ss['expenses'],'Atención registrada una vez por apertura');same(8000,$ss['profit'],'Ganancia sin duplicar elaboración');
$before=$ss;rejects(fn()=>$w->openShop('sin-fondos','tanda',1,1,999999));same($before,$w->snapshot(),'Venta sin saldo es atómica');
$low=new EconomicEngine('e','p','r');$low->contribute('c',100);$low->purchaseMaterial('m','x',1,60);$before=$low->snapshot();
rejects(fn()=>$low->produce('p','x',1,['x'=>1],20,null,30));same($before,$low->snapshot(),'Producción sin salario es atómica');
echo "Pruebas de mano de obra: correctas\n";
