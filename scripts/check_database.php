<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/GameStore.php';
use BusinessTycoon\Database;
use BusinessTycoon\GameStore;
try{
    [, $driver]=Database::connect();
    if($driver!=='mysql')throw new RuntimeException('La configuración activa no selecciona MySQL.');
    $store=new GameStore();$store->classSettings(0);
    echo "Conexión MySQL y esquema y configuración de niveles: correctos.\n";
}catch(Throwable $e){
    fwrite(STDERR,"No se pudo verificar MySQL. Revisá la configuración, permisos y que hayas importado database/hostinger_mysql.sql y, en instalaciones anteriores, database/002_level_settings.sql.\n");
    exit(1);
}
