<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/GameStore.php';
require __DIR__.'/../src/EdumegStore.php';
use BusinessTycoon\{GameStore,EdumegStore};
if(getenv('BUSINESS_TYCOON_DB_DRIVER')!=='mysql')throw new RuntimeException('Usá una base MySQL temporal.');
$store=new GameStore();$class=$store->createClass('Prueba EduMeg','docente123');$link=new EdumegStore();
$source=['course'=>['id'=>42,'name'=>'Curso 42'],'students'=>[['id'=>10,'courseId'=>42,'name'=>'Alumno Prueba','email'=>'alumno@example.test']]];
if($link->import($class['id'],$source)!==1)throw new RuntimeException('Falló la importación MySQL.');
$student=$link->enter(['id'=>10,'courseId'=>42,'email'=>'alumno@example.test']);$store->save($student['id'],['value'=>55],['sold'=>2]);
$link->import($class['id'],$source);$again=$link->enter(['id'=>10,'courseId'=>42,'email'=>'alumno@example.test']);
if($student['id']!==$again['id']||$store->load($again['id'])['value']!==55)throw new RuntimeException('No se conservó la partida.');
echo "Vínculo EduMeg en MySQL: correcto\n";
