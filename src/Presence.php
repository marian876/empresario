<?php
declare(strict_types=1);
namespace BusinessTycoon;

use DomainException;
use PDO;
require_once __DIR__.'/Database.php';

/**
 * Quién está ahora en la ciudad y quién espera su turno en cada tienda.
 * Son datos de paso: no forman parte de la partida y se borran solos.
 */
final class Presence
{
    /** Sin señales durante este tiempo, el alumno deja de verse y pierde su lugar. */
    public const ONLINE_SECONDS=12;
    /** Duración del turno cuando hay alguien esperando. */
    public const TURN_SECONDS=60;
    /** Cajas abiertas: al menos una, y otra más cada seis alumnos conectados. */
    public const STUDENTS_PER_TILL=6;
    public const QUEUES=['equipment','market','printers','filaments','accessories'];
    public const PLACES=['street','equipment','market','bakery','shop','printers','filaments','workshop','accessories'];
    /** Acciones que se muestran a los compañeros; duran un momento. */
    public const GESTURES=['wave','clap','cheer','dance'];
    public const GESTURE_SECONDS=4;
    private PDO $db;
    private PDO $games;
    private string $settings;
    private string $table;
    private string $gestures;

    public function __construct(?string $path=null)
    {
        [$this->db,$driver]=Database::connect($path);
        $this->games=$this->db;$this->settings=$driver==='mysql'?'bt_class_settings':'class_settings';
        $this->table=$driver==='mysql'?'bt_presence':'presence';$this->gestures=$driver==='mysql'?'bt_gestures':'gestures';
        if($driver==='sqlite'){
            // Archivo propio: las posiciones cambian todo el tiempo y no deben frenar el guardado de partidas.
            $main=(string)$this->db->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC)['file'];
            [$this->db]=Database::connect(preg_replace('/\.sqlite$/','',$main).'-presencia.sqlite');
            $this->db->exec('PRAGMA synchronous=OFF');
            $this->db->exec('CREATE TABLE IF NOT EXISTS presence(student_id INTEGER PRIMARY KEY,classroom_id INTEGER NOT NULL,name TEXT NOT NULL,place TEXT NOT NULL,x REAL NOT NULL,z REAL NOT NULL,yaw REAL NOT NULL,seen_at REAL NOT NULL,queue_place TEXT,queue_at REAL,turn_at REAL);
                CREATE TABLE IF NOT EXISTS gestures(student_id INTEGER PRIMARY KEY,classroom_id INTEGER NOT NULL,name TEXT NOT NULL,made_at REAL NOT NULL)');
        }
    }

    /** El docente decide si su curso comparte la ciudad; mientras no elija, la comparte. */
    public function shared(int $class): bool
    {
        $q=$this->games->prepare("SELECT shared_city FROM {$this->settings} WHERE classroom_id=?");$q->execute([$class]);
        $value=$q->fetchColumn();return $value===false||(bool)$value;
    }

    /** «Benítez, Sofía Belén» se muestra como «Sofía B.» sobre el personaje. */
    public static function shortName(string $name): string
    {
        $parts=array_map('trim',explode(',',$name,2));
        [$first,$last]=isset($parts[1])&&$parts[1]!==''?[$parts[1],$parts[0]]:[$parts[0],''];
        $first=mb_substr((string)(preg_split('/\s+/u',$first)[0]??''),0,18);
        return $last===''?$first:$first.' '.mb_strtoupper(mb_substr($last,0,1)).'.';
    }

    /**
     * Guarda la posición propia y devuelve los compañeros conectados y el estado de la fila.
     * Cada pedido escribe solo la fila del propio alumno, así un curso entero no se bloquea entre sí.
     */
    public function update(int $student,int $class,string $name,array $input,?float $now=null): array
    {
        $now??=microtime(true);
        $place=(string)($input['place']??'street');
        if(!in_array($place,self::PLACES,true))throw new DomainException('Lugar desconocido.');
        $want=(string)($input['queue']??'');
        if($want!==''&&!in_array($want,self::QUEUES,true))throw new DomainException('Esa tienda no tiene fila.');
        $number=static function(string $key,float $min,float $max)use($input):float{
            $value=filter_var($input[$key]??0,FILTER_VALIDATE_FLOAT);
            return $value===false?0.0:max($min,min($max,(float)$value));
        };
        $x=$number('x',-30,30);$z=$number('z',-45,110);$yaw=$number('yaw',-1000,1000);

        $q=$this->db->prepare("SELECT seen_at,queue_place,queue_at,turn_at FROM {$this->table} WHERE student_id=? AND classroom_id=?");
        $q->execute([$student,$class]);$mine=$q->fetch(PDO::FETCH_ASSOC)?:null;
        $keeps=$mine&&$want!==''&&$mine['queue_place']===$want&&$now-(float)$mine['seen_at']<=self::ONLINE_SECONDS;
        $queueAt=$want===''?null:($keeps?(float)$mine['queue_at']:$now);
        $turnAt=$keeps&&$mine['turn_at']!==null?(float)$mine['turn_at']:null;

        $q=$this->db->prepare("SELECT student_id,name,place,x,z,yaw,queue_place,queue_at,turn_at FROM {$this->table} WHERE classroom_id=? AND seen_at>=? AND student_id<>?");
        $q->execute([$class,$now-self::ONLINE_SECONDS,$student]);$others=$q->fetchAll(PDO::FETCH_ASSOC);

        $queue=null;
        if($want!==''){
            $tills=1+intdiv(count($others)+1,self::STUDENTS_PER_TILL);
            $line=array_filter($others,static fn(array $row):bool=>$row['queue_place']===$want);
            $serving=count(array_filter($line,static fn(array $row):bool=>$row['turn_at']!==null));
            $waiting=array_filter($line,static fn(array $row):bool=>$row['turn_at']===null);
            if($turnAt===null){
                $ahead=count(array_filter($waiting,static fn(array $row):bool=>[(float)$row['queue_at'],(int)$row['student_id']]<[$queueAt,$student]));
                if($serving+$ahead<$tills)$turnAt=$now;
                else $queue=['status'=>'waiting','ahead'=>$serving+$ahead-$tills+1,'position'=>$ahead];
            }
            if($turnAt!==null){
                $left=$waiting?(int)ceil($turnAt+self::TURN_SECONDS-$now):null;
                if($left!==null&&$left<=0){$queue=['status'=>'finished'];$want='';$queueAt=$turnAt=null;}
                else $queue=['status'=>'turn','seconds'=>$left];
            }
        }

        $row=[$class,$name,$place,$x,$z,$yaw,$now,$want===''?null:$want,$queueAt,$turnAt,$student];
        // La fila propia se crea una sola vez; dos pestañas del mismo alumno comparten personaje.
        $exists=$this->db->prepare("SELECT 1 FROM {$this->table} WHERE student_id=?");$exists->execute([$student]);
        $update="UPDATE {$this->table} SET classroom_id=?,name=?,place=?,x=?,z=?,yaw=?,seen_at=?,queue_place=?,queue_at=?,turn_at=? WHERE student_id=?";
        if($exists->fetchColumn())$this->db->prepare($update)->execute($row);
        else try{$this->db->prepare("INSERT INTO {$this->table}(classroom_id,name,place,x,z,yaw,seen_at,queue_place,queue_at,turn_at,student_id) VALUES(?,?,?,?,?,?,?,?,?,?,?)")->execute($row);}
        catch(\PDOException $e){if($e->getCode()!=='23000')throw $e;$this->db->prepare($update)->execute($row);}

        $gestures=$this->shareGesture($student,$class,(string)($input['gesture']??''),$now);
        return ['queue'=>$queue,'classmates'=>array_values(array_map(static fn(array $o):array=>[
            'id'=>(int)$o['student_id'],'name'=>self::shortName((string)$o['name']),'place'=>$o['place'],
            'x'=>(float)$o['x'],'z'=>(float)$o['z'],'yaw'=>(float)$o['yaw'],
        ]+(isset($gestures[(int)$o['student_id']])?['gesture'=>$gestures[(int)$o['student_id']]]:[]),$others))];
    }

    /** Anota la acción propia y devuelve las recientes del curso. Sin la migración 010 no se comparten. */
    private function shareGesture(int $student,int $class,string $name,float $now): array
    {
        try{
            if(in_array($name,self::GESTURES,true)){
                $this->db->prepare("DELETE FROM {$this->gestures} WHERE student_id=?")->execute([$student]);
                $this->db->prepare("INSERT INTO {$this->gestures}(student_id,classroom_id,name,made_at) VALUES(?,?,?,?)")->execute([$student,$class,$name,$now]);
            }
            $q=$this->db->prepare("SELECT student_id,name,made_at FROM {$this->gestures} WHERE classroom_id=? AND made_at>? AND student_id<>?");
            $q->execute([$class,$now-self::GESTURE_SECONDS,$student]);
            $recent=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row)$recent[(int)$row['student_id']]=['name'=>$row['name'],'at'=>(float)$row['made_at']];
            return $recent;
        }catch(\PDOException $e){return [];}
    }

    public function leave(int $student): void
    {
        $this->db->prepare("DELETE FROM {$this->table} WHERE student_id=?")->execute([$student]);
    }
}
