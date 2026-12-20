<?php
declare(strict_types=1);
require __DIR__.'/../src/MarketRules.php';
use BusinessTycoon\MarketRules;
function check($a,$b){if($a!==$b)throw new RuntimeException(var_export([$a,$b],true));}
check(1,MarketRules::quality(['harina_basica'=>[], 'azucar_basica'=>[], 'manteca_basica'=>[]]));
check(2,MarketRules::quality(['harina_selecta'=>[], 'azucar_basica'=>[], 'manteca_basica'=>[]]));
check(3,MarketRules::quality(['harina_selecta'=>[], 'azucar_selecta'=>[], 'manteca_selecta'=>[]]));
check(2,MarketRules::quality(['Ingredientes'=>[]]));
check(4,MarketRules::demand(18000,1)['customers']);
check(14,MarketRules::demand(18000,3)['customers']);
check(0,MarketRules::demand(40000,1)['customers']);
check(2,MarketRules::demand(40000,3)['customers']);
check(0,MarketRules::demand(30000,1)['customers']);
check('bueno',MarketRules::demand(22000,3)['price_perception']);
check('caro',MarketRules::demand(22000,1)['price_perception']);
check(90,MarketRules::demand(18000,3)['likes_percent']);
echo "Pruebas de calidad y demanda: correctas\n";
