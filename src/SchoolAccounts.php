<?php
declare(strict_types=1);
namespace BusinessTycoon;
use DomainException;
use PDO;
require_once __DIR__.'/Database.php';

/** Registro escolar local. La autenticación EduMeg se habilita por separado. */
final class SchoolAccounts
{
    private PDO $db; private string $driver; private string $accounts; private string $students; private string $classes; private string $attempts;
    public function __construct(?string $path=null)
    {
        [$this->db,$this->driver]=Database::connect($path);$prefix=$this->driver==='mysql'?'bt_':'';
        $this->accounts=$prefix.'school_accounts';$this->students=$prefix.'students';$this->classes=$prefix.'classrooms';$this->attempts=$prefix.'school_login_attempts';
        if($this->driver==='sqlite')$this->db->exec('CREATE TABLE IF NOT EXISTS school_accounts(student_id INTEGER PRIMARY KEY REFERENCES students(id),email TEXT NOT NULL COLLATE NOCASE UNIQUE,first_name TEXT NOT NULL,last_name TEXT NOT NULL,full_name TEXT NOT NULL); CREATE TABLE IF NOT EXISTS school_login_attempts(attempt_key TEXT PRIMARY KEY,attempts INTEGER NOT NULL,started_at INTEGER NOT NULL)');
        else {$this->db->query('SELECT student_id,email FROM bt_school_accounts LIMIT 0');$this->db->query('SELECT attempt_key FROM bt_school_login_attempts LIMIT 0');}
    }
    private static function courseAllowed(string $name):bool{return (bool)preg_match('/^[23][A-Z]\s+(BATAN|BATIN)$/iD',trim($name));}
    public function courses():array
    {
        $rows=$this->db->query("SELECT id,name FROM {$this->classes} ORDER BY name,id")->fetchAll(PDO::FETCH_ASSOC);
        $out=[];$seen=[];foreach($rows as $row){$key=mb_strtoupper(trim($row['name']),'UTF-8');if(self::courseAllowed($key)&&!isset($seen[$key])){$out[]=$row;$seen[$key]=true;}}
        return $out;
    }
    private static function email(string $email):string{return mb_strtolower(trim($email),'UTF-8');}
    private static function name(string $name):string{return trim(preg_replace('/\s+/u',' ',str_replace(',',' ',$name))??'');}
    public function register(string $first,string $last,string $email,int $course,string $password,string $confirm,array $payload,array $summary):array
    {
        $first=self::name($first);$last=self::name($last);$name=$last.', '.$first;$email=self::email($email);
        if($first===''||$last===''||mb_strlen($name)>191)throw new DomainException('Escribí tus apellidos y nombres.');
        if(strlen($email)>255||!filter_var($email,FILTER_VALIDATE_EMAIL)||!str_ends_with($email,'@alumnos.sil.edu.py'))throw new DomainException('Usá tu correo del colegio (@alumnos.sil.edu.py).');
        if(mb_strlen($password)<6||strlen($password)>200)throw new DomainException('La contraseña debe tener al menos 6 caracteres.');
        if($password!==$confirm)throw new DomainException('Las contraseñas no coinciden.');
        $available=array_column($this->courses(),'id');if(!in_array($course,array_map('intval',$available),true))throw new DomainException('Elegí un curso disponible.');
        $this->db->beginTransaction();
        try{
            $q=$this->db->prepare("SELECT 1 FROM {$this->accounts} WHERE email=?");$q->execute([$email]);if($q->fetchColumn())throw new DomainException('Ya existe una cuenta con ese correo. Iniciá sesión.');
            $q=$this->db->prepare("INSERT INTO {$this->students}(classroom_id,name,password_hash,game,summary) VALUES(?,?,?,?,?)");
            $q->execute([$course,'~school:'.bin2hex(random_bytes(12)),password_hash($password,PASSWORD_DEFAULT),serialize($payload),json_encode($summary,JSON_THROW_ON_ERROR)]);
            $id=(int)$this->db->lastInsertId();$q=$this->db->prepare("INSERT INTO {$this->accounts}(student_id,email,first_name,last_name,full_name) VALUES(?,?,?,?,?)");$q->execute([$id,$email,$first,$last,$name]);
            $this->db->commit();return ['id'=>$id,'classroom_id'=>$course,'name'=>$name];
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();if($e instanceof DomainException)throw $e;if($e instanceof \PDOException&&$e->getCode()==='23000')throw new DomainException('Ya existe una cuenta con ese correo. Iniciá sesión.');throw $e;}
    }
    public function login(string $email,string $password,string $ip):array
    {
        $email=self::email($email);$key=hash('sha256',$email.'|'.$ip);$now=time();
        $sql=$this->driver==='mysql'?"INSERT INTO {$this->attempts}(attempt_key,attempts,started_at) VALUES(?,1,?) ON DUPLICATE KEY UPDATE attempts=IF(started_at<?,1,attempts+1),started_at=IF(started_at<?,VALUES(started_at),started_at)":"INSERT INTO {$this->attempts}(attempt_key,attempts,started_at) VALUES(?,1,?) ON CONFLICT(attempt_key) DO UPDATE SET attempts=CASE WHEN started_at<? THEN 1 ELSE attempts+1 END,started_at=CASE WHEN started_at<? THEN excluded.started_at ELSE started_at END";
        $q=$this->db->prepare($sql);$q->execute([$key,$now,$now-900,$now-900]);$q=$this->db->prepare("SELECT attempts FROM {$this->attempts} WHERE attempt_key=?");$q->execute([$key]);if((int)$q->fetchColumn()>15)throw new DomainException('Demasiados intentos. Esperá 15 minutos y volvé a probar.');
        $q=$this->db->prepare("SELECT s.id,s.classroom_id,s.password_hash,a.full_name FROM {$this->accounts} a JOIN {$this->students} s ON s.id=a.student_id WHERE a.email=?");$q->execute([$email]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row||!password_verify($password,$row['password_hash']))throw new DomainException('Correo o contraseña incorrectos.');
        $this->db->prepare("DELETE FROM {$this->attempts} WHERE attempt_key=?")->execute([$key]);return ['id'=>(int)$row['id'],'classroom_id'=>(int)$row['classroom_id'],'name'=>$row['full_name']];
    }
}
