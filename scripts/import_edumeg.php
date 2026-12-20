<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameStore.php';require __DIR__.'/../src/EdumegClient.php';require __DIR__.'/../src/EdumegStore.php';
use BusinessTycoon\{Database,GameStore,EdumegClient,EdumegStore,EdumegPromotion};
try{
    [$db,$driver]=Database::connect();$table=$driver==='mysql'?'bt_classrooms':'classrooms';new GameStore();$client=new EdumegClient();$link=new EdumegStore();$queue=[];
    foreach($client->courses() as $course){$target=EdumegPromotion::destination((string)($course['name']??''));if($target===null)continue;$q=$db->prepare("SELECT id FROM {$table} WHERE name=?");$q->execute([$target]);$id=$q->fetchColumn();if(!$id)throw new RuntimeException('Falta un curso de destino: '.$target);$queue[]=[$id,$target,$client->roster((int)$course['id'])];}
    $counts=[];foreach($queue as [$id,$target,$source]){$counts[$target]=($counts[$target]??0)+$link->import((int)$id,$source);}
    ksort($counts);foreach($counts as $course=>$count)echo "$course: $count alumnos revisados.\n";
    echo "Importación finalizada; las contraseñas se comprueban en EduMeg y no se copiaron.\n";
}catch(Throwable $e){fwrite(STDERR,"No se completó la importación. Los cursos ya revisados se conservaron. Revisá el vínculo y volvé a ejecutar.\n");exit(1);}
