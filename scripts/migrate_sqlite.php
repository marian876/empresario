<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/GameStore.php';
use BusinessTycoon\Database;
use BusinessTycoon\GameStore;

// Modo de lectura por defecto. Solo --confirmar escribe; nunca sobrescribe grupos.
$path=$argv[1]??'';$confirm=in_array('--confirmar',$argv,true);
if($path===''||!is_file($path)){fwrite(STDERR,"Uso: php scripts/migrate_sqlite.php /ruta/partidas.sqlite [--confirmar]\n");exit(1);}
try{
    $source=new PDO('sqlite:'.$path,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $source->exec('PRAGMA query_only=ON');
    [$target,$driver]=Database::connect();if($driver!=='mysql')throw new RuntimeException('El destino debe ser MySQL.');
    new GameStore();
    $classes=$source->query('SELECT id,code,name,password_hash,created_at FROM classrooms ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $students=$source->query('SELECT classroom_id,name,password_hash,game,summary,updated_at FROM students ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $settingsExist=(bool)$source->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='class_settings'")->fetchColumn();
    $settings=$settingsExist?$source->query('SELECT classroom_id,level2_enabled,bakery_running FROM class_settings')->fetchAll(PDO::FETCH_ASSOC):[];
    $checkSettings=$target->query('SELECT classroom_id,level2_enabled,bakery_running FROM bt_class_settings LIMIT 0');
    echo count($classes).' grupos y '.count($students)." alumnos en la base local.\n";
    if(!$confirm){echo "Vista previa: no se modificó el destino. Agregá --confirmar para copiar.\n";exit;}
    $target->beginTransaction();$ids=[];
    $exists=$target->prepare('SELECT 1 FROM bt_classrooms WHERE code=?');
    foreach($classes as $class){$exists->execute([$class['code']]);if($exists->fetchColumn())throw new RuntimeException('El destino ya contiene al menos un código de grupo. No se copiaron datos.');}
    $insertClass=$target->prepare('INSERT INTO bt_classrooms(code,name,password_hash,created_at) VALUES(?,?,?,?)');
    foreach($classes as $class){$insertClass->execute([$class['code'],$class['name'],$class['password_hash'],$class['created_at']]);$ids[$class['id']]=$target->lastInsertId();}
    $insertStudent=$target->prepare('INSERT INTO bt_students(classroom_id,name,password_hash,game,summary,updated_at) VALUES(?,?,?,?,?,?)');
    $insertSettings=$target->prepare('INSERT INTO bt_class_settings(classroom_id,level2_enabled,bakery_running) VALUES(?,?,?)');
    foreach($settings as $setting){if(!isset($ids[$setting['classroom_id']]))throw new RuntimeException('Hay una configuración sin grupo asociado.');$insertSettings->execute([$ids[$setting['classroom_id']],$setting['level2_enabled'],$setting['bakery_running']]);}
    foreach($students as $student){if(!isset($ids[$student['classroom_id']]))throw new RuntimeException('Hay un alumno sin grupo asociado.');$insertStudent->execute([$ids[$student['classroom_id']],$student['name'],$student['password_hash'],$student['game'],$student['summary'],$student['updated_at']]);}
    $target->commit();echo "Copia completada sin modificar la base local.\n";
}catch(Throwable $e){
    if(isset($target)&&$target->inTransaction())$target->rollBack();
    fwrite(STDERR,"No se realizó la copia: ".($e instanceof RuntimeException?$e->getMessage():'revisá las bases de origen y destino.')."\n");exit(1);
}
