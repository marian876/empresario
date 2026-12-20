<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameConfig.php';require __DIR__.'/../src/MarketRules.php';require __DIR__.'/../src/ShoppingCart.php';
use BusinessTycoon\{EconomicEngine,ShoppingCart,PrintLevel};
function okCart($v,$why){if(!$v)throw new RuntimeException($why);}
function rejectCart(callable $f){try{$f();}catch(DomainException $e){return;}throw new RuntimeException('Se esperaba un rechazo');}
$g=new EconomicEngine('a','b','c');$g->contribute('gift',600000);$s=['game'=>$g];
ShoppingCart::add($s,'bakery','oven','basic');ShoppingCart::add($s,'bakery','material','harina_basica');ShoppingCart::add($s,'bakery','material','harina_basica');
okCart($g->snapshot()['cash']===600000&&$g->snapshot()['assets']===[]&&ShoppingCart::count($s,'bakery')===3,'agregar no compra');
rejectCart(fn()=>ShoppingCart::add($s,'bakery','oven','efficient'));$rows=ShoppingCart::rows($s,'bakery');$flour=array_values(array_filter($rows,fn($r)=>$r['type']==='material'))[0];ShoppingCart::set($s,'bakery',$flour['key'],3);
ShoppingCart::add($s,'bakery','equipment','mixer');$before=$g->snapshot();rejectCart(fn()=>ShoppingCart::checkout($s,$g,'bakery',str_repeat('a',32)));
okCart($g->snapshot()===$before&&empty($s['oven'])&&ShoppingCart::count($s,'bakery')===5,'saldo insuficiente no compra nada ni vacía el carrito');
$mixer=array_values(array_filter(ShoppingCart::rows($s,'bakery'),fn($r)=>$r['id']==='mixer'))[0];ShoppingCart::set($s,'bakery',$mixer['key'],0);
$receipt=ShoppingCart::checkout($s,$g,'bakery',str_repeat('b',32));$g=$s['game'];okCart($receipt['total']===537000&&$g->snapshot()['cash']===63000&&$g->snapshot()['materials']['harina_basica']['quantity']===3&&$s['oven']==='basic','pago completo y cantidades correctas');
ShoppingCart::checkout($s,$g,'bakery',str_repeat('b',32));okCart($g->snapshot()['cash']===63000&&ShoppingCart::count($s,'bakery')===0,'pago repetido es idempotente');
$s['printing']=PrintLevel::fresh(0,2300000);ShoppingCart::add($s,'printing','printer','mini');ShoppingCart::add($s,'printing','filament','pla_basic','rojo');
okCart($s['printing']['cash']===2300000&&$s['printing']['printer']===null,'carrito 3D no modifica inventario');
ShoppingCart::checkout($s,$g,'printing',str_repeat('c',32));okCart($s['printing']['cash']===130000&&$s['printing']['printer']==='mini'&&$s['printing']['stock']['pla_basic:rojo']['grams']===1000,'el taller paga con su propio dinero');
rejectCart(fn()=>ShoppingCart::add($s,'printing','printer','a1'));
echo "Carritos, cantidades y pagos atómicos: correctos\n";
