<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/GameStore.php';
require __DIR__.'/../src/EdumegStore.php';
use BusinessTycoon\{GameStore,EdumegStore};
use BusinessTycoon\EdumegPromotion;
function checkLink(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
$file=tempnam(sys_get_temp_dir(),'tycoon-edumeg-');
try{
 $game=new GameStore($file);$class=$game->createClass('2A','docente123');try{$game->registerStudent($class['code'],'~edumeg:11','alumno123',[],[]);throw new RuntimeException('permitió nombre reservado');}catch(DomainException $e){}$class2=$game->createClass('2B','docente123');$link=new EdumegStore($file);
 $source=['course'=>['id'=>4,'name'=>'1A BATAN'],'students'=>[['id'=>11,'email'=>'ANA@example.test','name'=>'Pérez, Ana','courseId'=>4],['id'=>12,'email'=>'luis@example.test','name'=>'Pérez, Ana','courseId'=>4]]];
 checkLink(EdumegPromotion::destination('1A BATAN')==='2A' && EdumegPromotion::destination('1A BATIN')===null && EdumegPromotion::destination('2C BATAN')==='3C','promueve solo BATAN conservando sección');
 foreach(['3A','Pruebas','Taller','1A PRIMARIA','2C EXTRA','1A BATIN'] as $excluded){
  checkLink(EdumegPromotion::destination($excluded)===null,'excluye '.$excluded);
  $denied=$source;$denied['course']['name']=$excluded;
  try{$link->import($class['id'],$denied);throw new RuntimeException('permitió importar '.$excluded);}catch(DomainException $e){}
 }
 checkLink(count($link->rosterFor($class['id']))===0,'ningún curso excluido modifica la lista');
 checkLink($link->import($class['id'],$source)===2&&count($link->rosterFor($class['id']))===2,'importa sin confundir homónimos');
 $a=$link->enter(['id'=>11,'courseId'=>4,'email'=>'ana@example.test']);$b=$link->enter(['id'=>12,'courseId'=>4,'email'=>'luis@example.test']);checkLink($a['id']!==$b['id']&&$a['name']==='Pérez, Ana','cada identidad obtiene una partida distinta');
 $game->save($a['id'],['cash'=>456],['sold'=>1]);$source['students'][0]['name']='Pérez, Ana María';$link->import($class['id'],$source);$again=$link->enter(['id'=>11,'courseId'=>4,'email'=>'ana@example.test']);
 checkLink($again['id']===$a['id']&&$again['name']==='Pérez, Ana María'&&$game->load($again['id'])['cash']===456,'reimportar conserva la partida y actualiza nombre');
 try{$link->enter(['id'=>11,'courseId'=>4,'email'=>'otra@example.test']);throw new RuntimeException('permitió identidad distinta');}catch(DomainException $e){}
 try{$link->enter(['id'=>11,'courseId'=>5,'email'=>'ana@example.test']);throw new RuntimeException('permitió otro curso');}catch(DomainException $e){}
 try{$link->import($class2['id'],$source);throw new RuntimeException('permitió duplicar vínculo');}catch(DomainException $e){}
 $bad=$source;$bad['students'][1]['email']='ana@example.test';try{$link->import($class['id'],$bad);throw new RuntimeException('permitió correos duplicados');}catch(DomainException $e){}
 checkLink($game->load($a['id'])['cash']===456&&count($link->rosterFor($class['id']))===2,'errores no alteran partidas ni roster');
 $third=$link->enter(['id'=>13,'courseId'=>10,'courseName'=>'2A BATAN','name'=>'Otra, Alumna','email'=>'otra@example.test']);checkLink($third['classroom_id']===$class['id']&&count($link->rosterFor($class['id']))===3&&$game->load($a['id'])['cash']===456,'cuenta compartida individual sin reimportar');
 $teachers=$game->createClass('Docente','docente123');$teacher=$link->enter(['id'=>14,'courseId'=>11,'courseName'=>'Docente','name'=>'Prueba, Docente','email'=>'docente@example.test']);checkLink($teacher['classroom_id']===$teachers['id'],'permite la cuenta escolar del curso Docente');
 echo "Importación EduMeg y vínculo estable de partidas: correctos\n";
}finally{foreach([$file,$file.'-wal',$file.'-shm'] as $path)@unlink($path);}
