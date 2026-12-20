<?php
declare(strict_types=1);
namespace BusinessTycoon;

use DomainException;
use PDO;

final class Database
{
    /** Retorna conexión y tipo. MySQL nunca recae en SQLite si falla. */
    public static function connect(?string $sqlitePath=null): array
    {
        $file=dirname(__DIR__).'/config/database.local.php';
        $config=is_file($file)?require $file:[];
        if(!is_array($config))throw new DomainException('La configuración de base de datos no es válida.');
        $driver=$sqlitePath!==null?'sqlite':(getenv('BUSINESS_TYCOON_DB_DRIVER')?:((getenv('BUSINESS_TYCOON_DB')!==false)?'sqlite':($config['driver']??'sqlite')));
        if($driver==='sqlite'){
            $path=$sqlitePath??(getenv('BUSINESS_TYCOON_DB')?:dirname(__DIR__).'/var/partidas.sqlite');
            $dir=dirname($path);
            if(!is_dir($dir)&&!@mkdir($dir,0770,true)&&!is_dir($dir))throw new DomainException('No se pudo crear el almacenamiento de partidas.');
            $db=new PDO('sqlite:'.$path,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
            $db->exec('PRAGMA busy_timeout=5000; PRAGMA foreign_keys=ON; PRAGMA journal_mode=WAL');
            return [$db,'sqlite'];
        }
        if($driver!=='mysql')throw new DomainException('Tipo de base de datos no admitido.');
        $read=static function(string $key,string $env,mixed $default='')use($config):mixed{
            $value=getenv($env);return $value===false?($config[$key]??$default):$value;
        };
        $host=(string)$read('host','BUSINESS_TYCOON_MYSQL_HOST','localhost');
        $port=(string)$read('port','BUSINESS_TYCOON_MYSQL_PORT','3306');
        $name=(string)$read('database','BUSINESS_TYCOON_MYSQL_DATABASE');
        $user=(string)$read('username','BUSINESS_TYCOON_MYSQL_USERNAME');
        $pass=(string)$read('password','BUSINESS_TYCOON_MYSQL_PASSWORD');
        $socket=(string)$read('socket','BUSINESS_TYCOON_MYSQL_SOCKET');
        if($host===''||$name===''||$user===''||!ctype_digit($port)||(int)$port<1||(int)$port>65535||strpbrk($host.$name.$socket,";\0")!==false)throw new DomainException('Completá la configuración de MySQL antes de conectar.');
        $address=$socket!==''?'unix_socket='.$socket:'host='.$host.';port='.$port;
        $db=new PDO('mysql:'.$address.';dbname='.$name.';charset=utf8mb4',$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);
        return [$db,'mysql'];
    }
}
