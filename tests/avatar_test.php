<?php
declare(strict_types=1);
// El avatar se guarda con la partida, sobrevive a los guardados del juego y solo admite opciones de la lista.
require __DIR__.'/../src/Avatar.php';require __DIR__.'/../src/GameProgress.php';
use BusinessTycoon\{Avatar,GameProgress,GameStore};
$dir=sys_get_temp_dir().'/avatar-'.bin2hex(random_bytes(4));mkdir($dir);$path=$dir.'/juego.sqlite';
$check=static function(bool $ok,string $what):void{if(!$ok){fwrite(STDERR,"FALLA: $what\n");exit(1);}};
$store=new GameStore($path);$class=$store->createClass('Curso A','docente123');$other=$store->createClass('Curso B','docente123');
$summary=['cash'=>5,'income'=>0,'sold'=>0];
$ana=$store->registerStudent($class['code'],'Ana','alumno123',['level'=>1],$summary);$beto=$store->registerStudent($class['code'],'Beto','alumno123',['level'=>1],$summary);
$caro=$store->registerStudent($other['code'],'Caro','alumno123',['level'=>1],$summary);
$choice=array_map(static fn(array $group):string=>(string)array_key_last($group['options']),Avatar::options());
$check(Avatar::save($ana['id'],$choice+['extraño'=>'x'],$path)===$choice,'devuelve solo lo elegido');
$check(Avatar::ofClass($class['id'],$path)===[$ana['id']=>$choice],'el curso ve a quien eligió');
$check(Avatar::ofClass($other['id'],$path)===[],'otro curso no lo recibe');
$payload=$store->load($ana['id']);$check($payload['level']===1&&$payload['avatar']===$choice,'no toca el resto de la partida');
$session=[];GameProgress::restore($session,$payload);$saved=GameProgress::extract($session);
$store->save($ana['id'],$saved,GameProgress::summarize($saved,[],[]));
$check(Avatar::ofClass($class['id'],$path)[$ana['id']]===$choice,'sigue después de un guardado del juego');
foreach([['hair'=>'<script>']+$choice,array_slice($choice,1),['hair'=>['bob']]+$choice] as $bad){
    try{Avatar::save($beto['id'],$bad,$path);$check(false,'debía rechazar una opción inventada');}catch(DomainException){}
}
$check(!isset($store->load($beto['id'])['avatar']),'un pedido inválido no guarda nada');
array_map('unlink',glob($dir.'/*'));rmdir($dir);
echo "Avatar del alumno: correcto\n";
