<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/GameStore.php';
use BusinessTycoon\GameStore;
if(getenv('BUSINESS_TYCOON_DB_DRIVER')!=='mysql')throw new RuntimeException('Esta prueba requiere una base MySQL temporal configurada.');
$a=new GameStore();$class=$a->createClass('Prueba de bloqueo','temporal123');
$student=$a->registerStudent($class['code'],'Estudiante','temporal123',[],['sold'=>0]);
$a->begin();$payload=$a->load($student['id']);$payload['first']='saved';$a->save($student['id'],$payload,['sold'=>0]);
$process=proc_open([PHP_BINARY,__DIR__.'/mysql_lock_worker.php',(string)$student['id']],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
if(!is_resource($process))throw new RuntimeException('No se pudo iniciar la segunda sesión.');
try{
    if(trim((string)fgets($pipes[1]))!=='waiting')throw new RuntimeException('No se inició la segunda transacción.');
    $read=[$pipes[1]];$write=null;$except=null;
    if(stream_select($read,$write,$except,0,300000)!==0)throw new RuntimeException('La segunda transacción no esperó el bloqueo.');
    $a->commit();
    if(trim((string)fgets($pipes[1]))!=='done')throw new RuntimeException('La segunda transacción no terminó.');
    $check=$a->load($student['id']);
    if(($check['first']??null)!=='saved'||($check['second']??null)!=='saved')throw new RuntimeException('Se perdió una actualización.');
    echo "Prueba de concurrencia MySQL: correcta\n";
}finally{foreach($pipes as $pipe)fclose($pipe);proc_close($process);}
