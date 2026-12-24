<?php
declare(strict_types=1);
namespace BusinessTycoon;

use DomainException;
use PDO;
require_once __DIR__.'/Database.php';

/** Almacenamiento compartido por el servidor; cada alumno tiene una partida propia. */
final class GameStore
{
    private PDO $db;
    private string $driver;
    private string $classes;
    private string $students;
    private bool $locked=false;
    public function __construct(?string $path=null)
    {
        [$this->db,$this->driver]=Database::connect($path);
        $this->classes=$this->driver==='mysql'?'bt_classrooms':'classrooms';
        $this->students=$this->driver==='mysql'?'bt_students':'students';
        if($this->driver==='sqlite'){
            $this->db->exec('CREATE TABLE IF NOT EXISTS classrooms(id INTEGER PRIMARY KEY, code TEXT NOT NULL UNIQUE, name TEXT NOT NULL, password_hash TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
              CREATE TABLE IF NOT EXISTS students(id INTEGER PRIMARY KEY, classroom_id INTEGER NOT NULL REFERENCES classrooms(id), name TEXT NOT NULL COLLATE NOCASE, password_hash TEXT NOT NULL, game BLOB NOT NULL, summary TEXT NOT NULL, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE(classroom_id,name));
              CREATE TABLE IF NOT EXISTS school_accounts(student_id INTEGER PRIMARY KEY REFERENCES students(id),email TEXT NOT NULL COLLATE NOCASE UNIQUE,first_name TEXT NOT NULL,last_name TEXT NOT NULL,full_name TEXT NOT NULL);
              CREATE TABLE IF NOT EXISTS class_settings(classroom_id INTEGER PRIMARY KEY REFERENCES classrooms(id), level2_enabled INTEGER NOT NULL DEFAULT 0, bakery_running INTEGER NOT NULL DEFAULT 0, reset_enabled INTEGER NOT NULL DEFAULT 1, shared_city INTEGER NOT NULL DEFAULT 1)');
            $columns=array_column($this->db->query('PRAGMA table_info(class_settings)')->fetchAll(PDO::FETCH_ASSOC),'name');
            foreach(['reset_enabled','shared_city'] as $column)if(!in_array($column,$columns,true))$this->db->exec("ALTER TABLE class_settings ADD COLUMN {$column} INTEGER NOT NULL DEFAULT 1");
        }else{
            $version=$this->db->query('SELECT version FROM bt_schema_version WHERE version=1')->fetchColumn();
            if(!$version)throw new DomainException('Falta instalar el esquema de la base de datos.');
            $this->db->query('SELECT id,code,name,password_hash,created_at FROM bt_classrooms LIMIT 0');
            $this->db->query('SELECT id,classroom_id,name,password_hash,game,summary,updated_at FROM bt_students LIMIT 0');
        }
    }
    public function begin(): void {if($this->driver==='mysql')$this->db->beginTransaction();else $this->db->exec('BEGIN IMMEDIATE');$this->locked=true;}
    public function commit(): void {if($this->driver==='mysql')$this->db->commit();else $this->db->exec('COMMIT');$this->locked=false;}
    public function rollback(): void {if($this->driver==='mysql')$this->db->rollBack();else $this->db->exec('ROLLBACK');$this->locked=false;}
    public static function validName(string $name): bool {return mb_strlen(trim($name))>=2&&mb_strlen(trim($name))<=40;}
    public static function validPassword(string $pass): bool {return mb_strlen($pass)>=8&&strlen($pass)<=200;}
    public function createClass(string $name,string $pass): array
    {
        if(!self::validName($name)||!self::validPassword($pass))throw new DomainException('Indicá un nombre de grupo de 2 a 40 caracteres y una contraseña de al menos 8 caracteres.');
        if(in_array(mb_strtoupper(trim($name),'UTF-8'),['9A','9B','9C','1A','1B','2A','2B','3A','3B','3C','DOCENTE'],true)){$q=$this->db->prepare("SELECT id FROM {$this->classes} WHERE UPPER(name)=UPPER(?)");$q->execute([trim($name)]);if($q->fetchColumn())throw new DomainException('Ese curso ya existe.');}
        $code=strtoupper(bin2hex(random_bytes(4)));
        $q=$this->db->prepare("INSERT INTO {$this->classes}(code,name,password_hash) VALUES(?,?,?)");$q->execute([$code,trim($name),password_hash($pass,PASSWORD_DEFAULT)]);
        return ['id'=>(int)$this->db->lastInsertId(),'code'=>$code,'name'=>trim($name)];
    }
    public function teacherLogin(string $code,string $pass): array
    {
        $q=$this->db->prepare("SELECT * FROM {$this->classes} WHERE code=?");$q->execute([strtoupper(trim($code))]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row||!password_verify($pass,$row['password_hash']))throw new DomainException('Código de grupo o contraseña docente incorrectos.');
        unset($row['password_hash']);return $row;
    }
    public function classroom(int $id): ?array
    {
        $q=$this->db->prepare("SELECT id,code,name FROM {$this->classes} WHERE id=?");$q->execute([$id]);return $q->fetch(PDO::FETCH_ASSOC)?:null;
    }
    public function classSettings(int $classId): array
    {
        $table=$this->driver==='mysql'?'bt_class_settings':'class_settings';
        $q=$this->db->prepare("SELECT * FROM {$table} WHERE classroom_id=?");$q->execute([$classId]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        return ['level2_enabled'=>(bool)($row['level2_enabled']??false),'bakery_running'=>(bool)($row['bakery_running']??false),
            // Sin la migración 008 se conserva el comportamiento anterior: se puede reiniciar.
            'reset_enabled'=>(bool)($row['reset_enabled']??true),'shared_city'=>(bool)($row['shared_city']??true)];
    }
    public function saveClassSettings(int $classId,bool $level2,bool $bakery,bool $reset=true,bool $shared=true):void
    {
        $table=$this->driver==='mysql'?'bt_class_settings':'class_settings';
        $sql=$this->driver==='mysql'?"INSERT INTO {$table}(classroom_id,level2_enabled,bakery_running) VALUES(?,?,?) ON DUPLICATE KEY UPDATE level2_enabled=VALUES(level2_enabled),bakery_running=VALUES(bakery_running)":"INSERT INTO {$table}(classroom_id,level2_enabled,bakery_running) VALUES(?,?,?) ON CONFLICT(classroom_id) DO UPDATE SET level2_enabled=excluded.level2_enabled,bakery_running=excluded.bakery_running";
        $q=$this->db->prepare($sql);$q->execute([$classId,(int)$level2,(int)$bakery]);
        try{$q=$this->db->prepare("UPDATE {$table} SET reset_enabled=? WHERE classroom_id=?");$q->execute([(int)$reset,$classId]);}
        catch(\PDOException $e){if(!$reset)throw new DomainException('Para desactivar «Reiniciar panadería» falta importar database/008_reiniciar_panaderia.sql.');}
        try{$q=$this->db->prepare("UPDATE {$table} SET shared_city=? WHERE classroom_id=?");$q->execute([(int)$shared,$classId]);}
        catch(\PDOException $e){if(!$shared)throw new DomainException('Para elegir si el curso comparte la ciudad falta importar database/009_ciudad_compartida.sql.');}
    }
    public function registerStudent(string $code,string $name,string $pass,array $payload,array $summary): array
    {
        if(!self::validName($name)||!self::validPassword($pass))throw new DomainException('Indicá un nombre de 2 a 40 caracteres y una contraseña de al menos 8 caracteres.');
        if(str_starts_with(mb_strtolower(trim($name),'UTF-8'),'~edumeg:'))throw new DomainException('Elegí otro nombre de alumno.');
        $q=$this->db->prepare("SELECT id FROM {$this->classes} WHERE code=?");$q->execute([strtoupper(trim($code))]);$class=$q->fetchColumn();
        if(!$class)throw new DomainException('No encontramos ese código de grupo.');
        $q=$this->db->prepare("SELECT 1 FROM {$this->students} WHERE classroom_id=? AND name=?");$q->execute([$class,trim($name)]);
        if($q->fetchColumn())throw new DomainException('Ese nombre ya existe en el grupo. Iniciá sesión con su contraseña o elegí otro.');
        $q=$this->db->prepare("INSERT INTO {$this->students}(classroom_id,name,password_hash,game,summary) VALUES(?,?,?,?,?)");
        try{$q->execute([$class,trim($name),password_hash($pass,PASSWORD_DEFAULT),serialize($payload),json_encode($summary,JSON_THROW_ON_ERROR)]);}catch(\PDOException $e){if($e->getCode()==='23000')throw new DomainException('Ese nombre ya existe en el grupo.');throw $e;}
        return ['id'=>(int)$this->db->lastInsertId(),'classroom_id'=>(int)$class,'name'=>trim($name)];
    }
    public function studentLogin(string $code,string $name,string $pass): array
    {
        $q=$this->db->prepare("SELECT s.* FROM {$this->students} s JOIN {$this->classes} c ON c.id=s.classroom_id WHERE c.code=? AND s.name=?");$q->execute([strtoupper(trim($code)),trim($name)]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row||!password_verify($pass,$row['password_hash']))throw new DomainException('Código, nombre o contraseña de alumno incorrectos.');
        return ['id'=>(int)$row['id'],'classroom_id'=>(int)$row['classroom_id'],'name'=>$row['name']];
    }
    public function load(int $id): ?array
    {
        $lock=$this->locked&&$this->driver==='mysql'?' FOR UPDATE':'';
        $q=$this->db->prepare("SELECT game FROM {$this->students} WHERE id=?".$lock);$q->execute([$id]);$data=$q->fetchColumn();
        if($data===false)return null;
        $payload=unserialize($data,['allowed_classes'=>[EconomicEngine::class]]);
        if(!is_array($payload))throw new DomainException('No se pudo leer la partida guardada.');return $payload;
    }
    public function save(int $id,array $payload,array $summary): void
    {
        $q=$this->db->prepare("UPDATE {$this->students} SET game=?,summary=?,updated_at=CURRENT_TIMESTAMP WHERE id=?");
        $q->execute([serialize($payload),json_encode($summary,JSON_THROW_ON_ERROR),$id]);
        if($q->rowCount()===0){$exists=$this->db->prepare("SELECT 1 FROM {$this->students} WHERE id=?");$exists->execute([$id]);if(!$exists->fetchColumn())throw new DomainException('No se encontró la partida del alumno.');}
    }
    /** Primero quienes ya vendieron, por ganancia; después, por cantidad vendida y nombre. */
    public static function compareResults(array $a,array $b): int
    {
        return (($b['sold']??0)>0)<=>(($a['sold']??0)>0) ?: ($b['profit']??0)<=>($a['profit']??0) ?: ($b['sold']??0)<=>($a['sold']??0) ?: strcasecmp($a['name'],$b['name']);
    }

    public function leaderboard(int $classId): array
    {
        $accounts=$this->driver==='mysql'?'bt_school_accounts':'school_accounts';
        $q=$this->db->prepare("SELECT s.id,COALESCE(a.full_name,s.name) AS name,s.summary,s.updated_at FROM {$this->students} s LEFT JOIN {$accounts} a ON a.student_id=s.id WHERE s.classroom_id=?");$q->execute([$classId]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as &$row)$row['summary']=json_decode($row['summary'],true,512,JSON_THROW_ON_ERROR);unset($row);
        usort($rows,fn($a,$b)=>self::compareResults($a['summary']+['name'=>$a['name']],$b['summary']+['name'=>$b['name']]));
        return $rows;
    }
}
