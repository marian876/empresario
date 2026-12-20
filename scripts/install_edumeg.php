<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Database.php';
use BusinessTycoon\Database;
try{
    [$db,$driver]=Database::connect();
    if($driver!=='mysql')throw new RuntimeException('La instalación requiere MySQL.');
    $sql=file_get_contents(__DIR__.'/../database/003_edumeg_link.sql');
    if($sql===false)throw new RuntimeException('No se encuentra la migración.');
    $sql=preg_replace('/^\s*--[^\r\n]*/m','',$sql);
    foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')$db->exec($statement);
    $db->query('SELECT edumeg_course_id FROM bt_edumeg_courses LIMIT 0');
    $db->query('SELECT edumeg_student_id FROM bt_edumeg_students LIMIT 0');
    echo "Tablas de EduMeg instaladas; las partidas anteriores se conservan.\n";
}catch(Throwable $e){fwrite(STDERR,"No se pudo instalar el vínculo. Revisá la conexión, los permisos y la migración.\n");exit(1);}
