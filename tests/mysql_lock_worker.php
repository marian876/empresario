<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/GameStore.php';
use BusinessTycoon\GameStore;
$store=new GameStore();$store->begin();
echo "waiting\n";flush();
$payload=$store->load((int)$argv[1]);
if(($payload['first']??null)!=='saved')throw new RuntimeException('La segunda sesión leyó antes de que terminara la primera.');
$payload['second']='saved';$store->save((int)$argv[1],$payload,['sold'=>0]);$store->commit();
echo "done\n";
