<?php
declare(strict_types=1);
// Compañeros visibles y turnos de la fila. Con BUSINESS_TYCOON_DB_DRIVER=mysql usa una base temporal ya instalada.
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/GameStore.php';
require __DIR__.'/../src/Presence.php';
use BusinessTycoon\GameStore;
use BusinessTycoon\Presence;
function check(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$path=null;
if(getenv('BUSINESS_TYCOON_DB_DRIVER')!=='mysql'){$path=sys_get_temp_dir().'/presencia-'.bin2hex(random_bytes(5)).'.sqlite';register_shutdown_function(static function()use($path):void{foreach(glob(substr($path,0,-7).'*')?:[] as $f)unlink($f);});}
$games=new GameStore($path);
$class=(int)$games->createClass('Ciudad '.bin2hex(random_bytes(3)),'temporal123')['id'];$other=(int)$games->createClass('Otro '.bin2hex(random_bytes(3)),'temporal123')['id'];
$codes=[$class=>$games->classroom($class)['code'],$other=>$games->classroom($other)['code']];
$ids=[];for($i=0;$i<14;$i++)$ids[]=(int)$games->registerStudent($codes[$class],'Alumno '.$i,'temporal123',[],[])['id'];
$stranger=(int)$games->registerStudent($codes[$other],'Ajeno','temporal123',[],[])['id'];
$p=new Presence($path);$t=1000000.0;
$go=static fn(int $i,float $now,string $queue='',array $more=[]):array=>$p->update($ids[$i],$class,'Pérez, Ana '.$i,['place'=>$queue?:'street','queue'=>$queue]+$more,$now);

check(Presence::shortName('Benítez Ñu, Sofía Belén')==='Sofía B.'&&Presence::shortName('Ana')==='Ana','El nombre corto no muestra el apellido completo.');
check($go(0,$t)['classmates']===[],'Solo, no hay compañeros.');
$p->update($stranger,$other,'Ajeno, X',['place'=>'street'],$t);
$seen=$go(1,$t+1,'',['x'=>'999','z'=>'nan'])['classmates'];
check(count($seen)===1&&$seen[0]['id']===$ids[0]&&$seen[0]['name']==='Ana P.','Ve a su compañero y no a otro curso.');
check($go(0,$t+1)['classmates'][0]['x']===30.0,'La posición recibida se limita al barrio.');
check($go(0,$t+20)['classmates']===[],'Quien se desconectó deja de verse.');

$t+=100;
check($go(0,$t,'market')['queue']['status']==='turn','Sin gente se atiende enseguida.');
check($go(1,$t+1,'market')['queue']===['status'=>'waiting','ahead'=>1,'position'=>0],'El segundo espera.');
check($go(2,$t+2,'market')['queue']['position']===1,'El tercero queda detrás.');
check($go(3,$t+2,'equipment')['queue']['status']==='turn','Cada tienda tiene su propia fila.');
check($go(0,$t+3,'market')['queue']['seconds']===57,'Con gente esperando corre el tiempo del turno.');
$go(0,$t+4);
check($go(2,$t+5,'market')['queue']['status']==='waiting','No se adelanta al que llegó antes.');
check($go(1,$t+5,'market')['queue']['status']==='turn','Al irse el primero pasa el segundo.');
check($go(2,$t+6,'market')['queue']['position']===0,'La fila avanza.');
for($k=8;$k<64;$k+=8){$go(1,$t+$k,'market');$go(2,$t+$k,'market');}
check($go(2,$t+64,'market')['queue']['status']==='waiting','Conserva su lugar.');
check($go(1,$t+66,'market')['queue']['status']==='finished','El turno termina si hay gente esperando.');
check($go(2,$t+67,'market')['queue']['status']==='turn','Entonces pasa el siguiente.');
check($go(1,$t+68,'market')['queue']['status']==='waiting','Quien volvió va al final.');
check($go(1,$t+90,'market')['queue']['status']==='turn','Si el atendido se desconecta, la fila no se traba.');

$t+=1000;for($i=0;$i<14;$i++)$go($i,$t);
$turns=0;for($i=0;$i<14;$i++)$turns+=$go($i,$t+1+$i/100,'equipment')['queue']['status']==='turn'?1:0;
check($turns===3,'Con 14 alumnos conectados atienden 3 cajas.');
foreach([['place'=>'banco'],['place'=>'street','queue'=>'bakery']] as $bad)try{$p->update($ids[0],$class,'A',$bad,$t);check(false,'Aceptó un lugar inválido.');}catch(DomainException $e){}
check($p->shared($class),'Un curso sin configurar comparte la ciudad.');
$games->saveClassSettings($class,false,false,true,false);check(!$p->shared($class)&&$p->shared($other),'El docente la apaga solo para su curso.');
check($games->classSettings($class)['reset_enabled']&&!$games->classSettings($class)['shared_city'],'Las opciones del curso son independientes.');
$games->saveClassSettings($class,false,false,true,true);check($p->shared($class),'Y la puede volver a encender.');
$go(2,$t+3,'',['gesture'=>'wave']);$go(3,$t+3,'',['gesture'=>'<b>']);
$acts=array_column(array_filter($go(1,$t+4)['classmates'],static fn(array $c):bool=>isset($c['gesture'])),'gesture','id');
check(array_keys($acts)===[$ids[2]]&&$acts[$ids[2]]['name']==='wave','Los compañeros ven un saludo y no una acción inventada.');
check(!array_filter($go(1,$t+8)['classmates'],static fn(array $c):bool=>isset($c['gesture'])),'La acción dura un momento.');
$p->leave($ids[0]);check(count($go(1,$t+3)['classmates'])===12,'Al salir desaparece.');
echo "Compañeros en la ciudad y fila en las tiendas: correcto\n";
