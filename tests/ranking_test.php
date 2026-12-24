<?php
declare(strict_types=1);
require __DIR__.'/../src/GameStore.php';
use BusinessTycoon\GameStore;
$rows=[
    ['name'=>'Sin ventas','sold'=>0,'profit'=>0],
    ['name'=>'Vende mucho','sold'=>20,'profit'=>58540],
    ['name'=>'Con pérdida','sold'=>1,'profit'=>-9000],
    ['name'=>'Gana más','sold'=>8,'profit'=>90000],
];
usort($rows,[GameStore::class,'compareResults']);
if(array_column($rows,'name')!==['Gana más','Vende mucho','Con pérdida','Sin ventas'])throw new RuntimeException('El ranking debe ordenar por ganancia.');
echo "Ranking por ganancia: correcto\n";
