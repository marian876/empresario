<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameStore.php';require __DIR__.'/../src/SchoolAccounts.php';require __DIR__.'/../src/EdumegStore.php';require __DIR__.'/../src/GapiLink.php';
use BusinessTycoon\{GameStore,SchoolAccounts,EdumegStore,AdminStore,GapiLink};
function checkGapi(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
$file=tempnam(sys_get_temp_dir(),'tycoon-gapi-');
try{
 $game=new GameStore($file);$class=$game->createClass('2A','docente123');$other=$game->createClass('2B','docente123');$school=new SchoolAccounts($file);$edu=new EdumegStore($file);$link=new GapiLink(new AdminStore($file),$file);
 checkGapi($link->key()===''&&!$link->verify(''),'sin clave no hay acceso');
 $link->regenerate();$first=$link->key();checkGapi(strlen($first)===48&&$link->verify($first)&&!$link->verify('otra'),'clave válida');
 $link->regenerate();checkGapi(!$link->verify($first),'la clave anterior deja de servir');
 $full=['worksheet'=>'completa','batches'=>2,'sold'=>5,'profit'=>-10,'printing'=>['printer'=>'a1','completed'=>[['sold'=>false]],'sold'=>0,'profit'=>-1,'lessons'=>['attempts'=>['concept'=>2,'parts'=>1],'completed'=>['concept'=>true]]]];
 $school->register('Ana','Prueba','ana@alumnos.sil.edu.py',$class['id'],'secreto1','secreto1',[],$full);
 $school->register('Luis','Nuevo','luis@alumnos.sil.edu.py',$class['id'],'secreto1','secreto1',[],['worksheet'=>'pendiente','batches'=>0,'sold'=>0,'profit'=>0]);
 $school->register('Otra','Clase','otra@alumnos.sil.edu.py',$other['id'],'secreto1','secreto1',[],$full);
 // Importada de EduMeg con el mismo correo de una cuenta escolar: no debe salir dos veces.
 $edu->import($class['id'],['course'=>['id'=>4,'name'=>'1A BATAN'],'students'=>[['id'=>1,'courseId'=>4,'name'=>'Prueba, Ana','email'=>'ANA@alumnos.sil.edu.py'],['id'=>2,'courseId'=>4,'name'=>'Sol','email'=>'sol@alumnos.sil.edu.py']]]);
 $grades=$link->grades($class['id']);$by=array_column($grades['students'],'scores','email');
 checkGapi(count($grades['students'])===3&&!isset($by['otra@alumnos.sil.edu.py']),'solo los alumnos del curso, sin repetir');
 checkGapi($by['ana@alumnos.sil.edu.py']===['panaderia'=>3,'lecciones-3d'=>1,'taller'=>2],'puntos según lo logrado');
 checkGapi(array_filter($by['luis@alumnos.sil.edu.py'],fn($v)=>$v!==null)===[]&&array_filter($by['sol@alumnos.sil.edu.py'],fn($v)=>$v!==null)===[],'quien no empezó va sin puntaje, no con cero');
 checkGapi($link->grades(999)===null&&count($link->courses())===2,'cursos');
 echo "Puntajes para GAPI: correctos\n";
}finally{foreach(['','-wal','-shm'] as $x)@unlink($file.$x);}
