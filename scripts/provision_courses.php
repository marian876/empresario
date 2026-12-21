<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/GameStore.php';
use BusinessTycoon\{Database,GameStore};
try{
    [$db,$driver]=Database::connect();$table=$driver==='mysql'?'bt_classrooms':'classrooms';$store=new GameStore();$created=0;
    foreach(['9A','9B','9C','1A','1B','2A','2B','3A','3B','3C','Docente'] as $course){$q=$db->prepare("SELECT id FROM {$table} WHERE UPPER(name)=UPPER(?)");$q->execute([$course]);if(!$q->fetchColumn()){$store->createClass($course,bin2hex(random_bytes(32)));$created++;}}
    echo "Cursos listos. Se crearon {$created}; no se modificaron partidas ni alumnos.\n";
}catch(Throwable $e){fwrite(STDERR,"No se pudieron preparar todos los cursos. Revisá la base de datos.\n");exit(1);}
