<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';
require_once __DIR__.'/../src/ShopSimulation.php';
use BusinessTycoon\EconomicEngine;
use BusinessTycoon\ShopSimulation;
function check($condition,$message){if(!$condition)throw new RuntimeException($message);}
function fixture(string $staff):array {
    $game=new EconomicEngine('e','p','r');$game->contribute('capital',200000);$game->purchaseMaterial('material','harina',2,20000);
    $game->produce('lot','galletitas',2,['harina'=>2],10000,null,30000);
    $game->openShop('opening','lot',0,20000,10000);
    $session=['staff'=>$staff,'worker'=>['place'=>'bakery'],'market_history'=>[[]], 'shop_cycle'=>[
        'id'=>'opening','open'=>true,'lot_id'=>'lot','price'=>20000,'capacity'=>8,'potential'=>10,'processed'=>0,'sold'=>0,'unattended'=>0,'no_stock'=>0,'income'=>0,'cost'=>0,'events'=>[],'next'=>104.0,'history_index'=>0,
        'demand'=>['price_perception'=>'aceptable','likes_percent'=>70]]];
    return [$game,$session];
}
[$game,$s]=fixture('shared');
ShopSimulation::advance($s,$game,104);check($s['shop_cycle']['unattended']===1 && $game->snapshot()['income']===0,'sin atención no vende');
ShopSimulation::move($s,'shop',105);check(ShopSimulation::location($s['worker'],126)==='moving' && ShopSimulation::location($s['worker'],127)==='shop','recorrido tarda y llega al destino');
ShopSimulation::advance($s,$game,140);
check($s['shop_cycle']['unattended']===6 && $s['shop_cycle']['sold']===2 && $s['shop_cycle']['no_stock']===2,'personas se van sin atención o sin producto');
check($game->snapshot()['income']===40000 && $game->snapshot()['lots']['lot']['quantity']===0,'solo se venden dos paquetes reales');
check($s['feedback']['attention']['sad']===6 && array_sum($s['feedback']['product'])===2 && $s['feedback']['price']['neutral']===10,'encuestas separan temas y producto probado');
check($s['market_history'][0]['feedback']['attention']['sad']===6 && array_sum($s['market_history'][0]['feedback']['product'])===2 && $s['market_history'][0]['capacity_lost']===0,'cada apertura conserva votos y causas sin duplicarlos');
$before=$game->snapshot();ShopSimulation::advance($s,$game,500);check($before===$game->snapshot(),'avance repetido no duplica ventas');
[$other,$two]=fixture('separate');ShopSimulation::advance($two,$other,140);
check($two['shop_cycle']['unattended']===0 && $two['shop_cycle']['sold']===2 && $two['shop_cycle']['no_stock']===8,'dos personas atienden también mientras una está en cocina');
[$game3,$limited]=fixture('separate');$limited['shop_cycle']['capacity']=1;ShopSimulation::advance($limited,$game3,140);
check($limited['market_history'][0]['capacity_lost']===9 && ($limited['market_history'][0]['feedback']['attention']['neutral']??0)===9,'capacidad insuficiente queda registrada y se distingue de falta de producto');
check(array_sum($limited['market_history'][0]['feedback']['product'])===1,'solo quien compra opina del producto');
$prior=$limited['market_history'][0]['feedback'];ShopSimulation::advance($limited,$game3,200);check($prior===$limited['market_history'][0]['feedback'],'actualizaciones repetidas no duplican opiniones por apertura');
echo "Pruebas de movimiento, clientes y encuestas: correctas\n";
