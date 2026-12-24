<?php
declare(strict_types=1);
require __DIR__.'/../src/MarketRules.php';
use BusinessTycoon\MarketRules;
function check($a,$b){if($a!==$b)throw new RuntimeException(var_export([$a,$b],true));}
check(1,MarketRules::quality(['harina_basica'=>[], 'azucar_basica'=>[], 'manteca_basica'=>[]]));
check(2,MarketRules::quality(['harina_selecta'=>[], 'azucar_basica'=>[], 'manteca_basica'=>[]]));
check(3,MarketRules::quality(['harina_selecta'=>[], 'azucar_selecta'=>[], 'manteca_selecta'=>[]]));
check(2,MarketRules::quality(['Ingredientes'=>[]]));
// Buscan precio: miran solo el importe.
check(12,MarketRules::demand(14000,1)['customers']);
check(4,MarketRules::demand(18000,1)['customers']);
check(MarketRules::demand(17000,1)['price_seekers'],MarketRules::demand(17000,3)['price_seekers']);
// Buscan calidad: comparan con la referencia.
check(9,MarketRules::demand(18000,3)['customers']);
check(5,MarketRules::demand(22000,3)['customers']);
check(3,MarketRules::demand(26400,3)['customers']);
check(1,MarketRules::demand(32999,3)['customers']);
// Con cualquier calidad y con balanza, nadie compra desde una vez y media la referencia.
foreach(MarketRules::REFERENCE as $quality=>$reference){
    $previous=15;
    for($price=1000;$price<=60000;$price+=500){$now=MarketRules::demand($price,$quality,true)['customers'];if($now>$previous)throw new RuntimeException('Subir el precio no puede atraer más clientes.');$previous=$now;}
    foreach([intdiv($reference*3,2),100000,1000000] as $price)check(0,MarketRules::demand($price,$quality,true)['customers']);
}
check('bueno',MarketRules::demand(22000,3)['price_perception']);
check('caro',MarketRules::demand(22000,1)['price_perception']);
check(90,MarketRules::demand(18000,3)['likes_percent']);
echo "Pruebas de calidad y demanda: correctas\n";
