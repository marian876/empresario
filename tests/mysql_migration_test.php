<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/GameStore.php';
use BusinessTycoon\EconomicEngine;
use BusinessTycoon\GameStore;
if(getenv('BUSINESS_TYCOON_DB_DRIVER')!=='mysql')throw new RuntimeException('Esta prueba requiere MySQL temporal.');
$file=tempnam(sys_get_temp_dir(),'tycoon-source-');
try{
    $local=new GameStore($file);$class=$local->createClass('Migración','temporal123');
    $game=new EconomicEngine('e','p','r');$game->contribute('capital',1000000);
    $local->registerStudent($class['code'],'Estudiante','temporal123',['game'=>$game],['sold'=>0]);
    $run=static function(array $args):array{
        $process=proc_open(array_merge([PHP_BINARY,__DIR__.'/../scripts/migrate_sqlite.php'],$args),[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);foreach($pipes as $p)fclose($p);$status=proc_close($process);return [$status,$out,$err];
    };
    [$status,$out]=$run([$file]);if($status!==0||!str_contains($out,'Vista previa'))throw new RuntimeException('La vista previa falló.');
    $remote=new GameStore();try{$remote->teacherLogin($class['code'],'temporal123');throw new RuntimeException('La vista previa modificó el destino.');}catch(DomainException $expected){}
    [$status,$out,$err]=$run([$file,'--confirmar']);if($status!==0)throw new RuntimeException('Falló la copia: '.$err);
    $remote->teacherLogin($class['code'],'temporal123');$student=$remote->studentLogin($class['code'],'Estudiante','temporal123');
    if($remote->load($student['id'])['game']->snapshot()['cash']!==1000000)throw new RuntimeException('La partida no se recuperó.');
    [$status]=$run([$file,'--confirmar']);if($status===0)throw new RuntimeException('Se aceptó sobrescribir un grupo existente.');
    if(count($remote->leaderboard((int)$student['classroom_id']))!==1)throw new RuntimeException('Se duplicaron alumnos.');
    echo "Prueba de migración SQLite a MySQL: correcta\n";
}finally{foreach([$file,$file.'-wal',$file.'-shm'] as $item)if(is_file($item))unlink($item);}
