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
        if($this->driver==='sqlite')$this->db->exec('CREATE TABLE IF NOT EXISTS school_accounts(student_id INTEGER PRIMARY KEY REFERENCES students(id),email TEXT NOT NULL COLLATE NOCASE UNIQUE,first_name TEXT NOT NULL,last_name TEXT NOT NULL,full_name TEXT NOT NULL); CREATE TABLE IF NOT EXISTS school_login_attempts(attempt_key TEXT PRIMARY KEY,attempts INTEGER NOT NULL,started_at INTEGER NOT NULL); CREATE TABLE IF NOT EXISTS password_resets(student_id INTEGER PRIMARY KEY REFERENCES students(id),requested_at INTEGER NOT NULL,code_hash TEXT,expires_at INTEGER,attempts INTEGER NOT NULL DEFAULT 0)');
        else {$this->db->query('SELECT student_id,email FROM bt_school_accounts LIMIT 0');$this->db->query('SELECT attempt_key FROM bt_school_login_attempts LIMIT 0');}
    }
    private static function courseAllowed(string $name):bool{return in_array(mb_strtoupper(trim($name),'UTF-8'),['9A','9B','9C','1A','1B','2A','2B','3A','3B','3C','DOCENTE'],true);}
    public function courses():array
    {
        $rows=$this->db->query("SELECT id,name FROM {$this->classes} ORDER BY name,id")->fetchAll(PDO::FETCH_ASSOC);
        $out=[];$seen=[];foreach($rows as $row){$key=mb_strtoupper(trim($row['name']),'UTF-8');if(self::courseAllowed($key)&&!isset($seen[$key])){$out[]=$row;$seen[$key]=true;}}
        $order=array_flip(['9A','9B','9C','1A','1B','2A','2B','3A','3B','3C','DOCENTE']);usort($out,fn($a,$b)=>$order[mb_strtoupper(trim($a['name']),'UTF-8')]<=>$order[mb_strtoupper(trim($b['name']),'UTF-8')]);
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
        require_once __DIR__.'/EdumegStore.php';new EdumegStore($this->driver==='sqlite'?(string)$this->db->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC)['file']:null);
        $eduTable=($this->driver==='mysql'?'bt_':'').'edumeg_students';$q=$this->db->prepare("SELECT 1 FROM {$eduTable} WHERE email=?");$q->execute([$email]);
        if($q->fetchColumn())throw new DomainException('Ya existe una cuenta con ese correo. Iniciá sesión o solicitá acceso temporal.');
        // En SQLite se reserva la escritura desde el inicio: si no, dos registros simultáneos chocan y uno falla.
        $mysql=$this->driver==='mysql';if($mysql)$this->db->beginTransaction();else $this->db->exec('BEGIN IMMEDIATE');
        try{
            $q=$this->db->prepare("SELECT 1 FROM {$this->accounts} WHERE email=?");$q->execute([$email]);if($q->fetchColumn())throw new DomainException('Ya existe una cuenta con ese correo. Iniciá sesión.');
            $q=$this->db->prepare("INSERT INTO {$this->students}(classroom_id,name,password_hash,game,summary) VALUES(?,?,?,?,?)");
            $q->execute([$course,'~school:'.bin2hex(random_bytes(12)),password_hash($password,PASSWORD_DEFAULT),serialize($payload),json_encode($summary,JSON_THROW_ON_ERROR)]);
            $id=(int)$this->db->lastInsertId();$q=$this->db->prepare("INSERT INTO {$this->accounts}(student_id,email,first_name,last_name,full_name) VALUES(?,?,?,?,?)");$q->execute([$id,$email,$first,$last,$name]);
            if($mysql)$this->db->commit();else $this->db->exec('COMMIT');return ['id'=>$id,'classroom_id'=>$course,'name'=>$name];
        }catch(\Throwable $e){if(!$mysql)$this->db->exec('ROLLBACK');elseif($this->db->inTransaction())$this->db->rollBack();if($e instanceof DomainException)throw $e;if($e instanceof \PDOException&&$e->getCode()==='23000')throw new DomainException('Ya existe una cuenta con ese correo. Iniciá sesión.');throw $e;}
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
    /** Conserva el acceso de partidas antiguas que no están vinculadas a EduMeg. */
    public function hasLocalAccount(string $email):bool
    {
        $email=self::email($email);$prefix=$this->driver==='mysql'?'bt_':'';require_once __DIR__.'/EdumegStore.php';new EdumegStore($this->driver==='sqlite'?(string)$this->db->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC)['file']:null);
        $q=$this->db->prepare("SELECT 1 FROM {$prefix}edumeg_students WHERE email=? UNION ALL SELECT 1 FROM {$prefix}edumeg_direct_students WHERE email=?");$q->execute([$email,$email]);if($q->fetchColumn())return false;
        $q=$this->db->prepare("SELECT 1 FROM {$this->accounts} WHERE email=?");$q->execute([$email]);return (bool)$q->fetchColumn();
    }
    public function requestReset(string $email):void
    {
        $email=self::email($email);$q=$this->db->prepare("SELECT student_id FROM {$this->accounts} WHERE email=?");$q->execute([$email]);$id=$q->fetchColumn();
        if(!$id){
            // Una cuenta importada puede recibir un acceso local solo después de que
            // el equipo apruebe un código. Nunca se copia la contraseña de EduMeg.
            require_once __DIR__.'/EdumegStore.php';$link=new EdumegStore($this->driver==='sqlite'?(string)$this->db->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC)['file']:null);
            $prefix=$this->driver==='mysql'?'bt_':'';$roster=$prefix.'edumeg_students';$q=$this->db->prepare("SELECT student_id,full_name FROM {$prefix}edumeg_direct_students WHERE email=?");$q->execute([$email]);$r=$q->fetch(PDO::FETCH_ASSOC);
            if($r)$id=$r['student_id'];else{
                $q=$this->db->prepare("SELECT edumeg_student_id,edumeg_course_id,email,full_name FROM {$roster} WHERE email=?");$q->execute([$email]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
                if(count($rows)!==1)return;$r=$rows[0];$student=$link->enter(['id'=>(int)$r['edumeg_student_id'],'courseId'=>(int)$r['edumeg_course_id'],'email'=>$email]);$id=$student['id'];
            }
            $parts=explode(',',(string)$r['full_name'],2);$last=trim($parts[0]);$first=trim($parts[1]??$parts[0]);
            try{$this->db->prepare("INSERT INTO {$this->accounts}(student_id,email,first_name,last_name,full_name) VALUES(?,?,?,?,?)")->execute([$id,$email,$first,$last,$r['full_name']]);}
            catch(\PDOException $e){if($e->getCode()!=='23000')throw $e;$q=$this->db->prepare("SELECT student_id FROM {$this->accounts} WHERE email=?");$q->execute([$email]);$id=$q->fetchColumn();if(!$id)return;}
        }
        $table=($this->driver==='mysql'?'bt_':'').'password_resets';$sql=$this->driver==='mysql'?"INSERT INTO {$table}(student_id,requested_at) VALUES(?,?) ON DUPLICATE KEY UPDATE requested_at=VALUES(requested_at)":"INSERT INTO {$table}(student_id,requested_at) VALUES(?,?) ON CONFLICT(student_id) DO UPDATE SET requested_at=excluded.requested_at";
        $this->db->prepare($sql)->execute([$id,time()]);
    }
    public function resetPassword(string $email,string $code,string $password,string $confirm):array
    {
        if(!preg_match('/^[0-9]{6}$/D',$code)||mb_strlen($password)<6||strlen($password)>200||$password!==$confirm)throw new DomainException('Revisá el código de 6 cifras y las contraseñas (mínimo 6 caracteres).');
        $table=($this->driver==='mysql'?'bt_':'').'password_resets';$this->db->beginTransaction();
        try{
            $lock=$this->driver==='mysql'?' FOR UPDATE':'';$q=$this->db->prepare("SELECT s.id,s.classroom_id,a.full_name,r.code_hash,r.expires_at,r.attempts FROM {$this->accounts} a JOIN {$this->students} s ON s.id=a.student_id JOIN {$table} r ON r.student_id=s.id WHERE a.email=?".$lock);$q->execute([self::email($email)]);$r=$q->fetch(PDO::FETCH_ASSOC);
            if(!$r||empty($r['code_hash'])||(int)$r['expires_at']<time()||(int)$r['attempts']>=5)throw new DomainException('El código es incorrecto o venció. Pedí un nuevo acceso temporal.');
            if(!password_verify($code,$r['code_hash'])){$this->db->prepare("UPDATE {$table} SET attempts=attempts+1 WHERE student_id=?")->execute([$r['id']]);$this->db->commit();throw new DomainException('El código es incorrecto o venció. Pedí un nuevo acceso temporal.');}
            $prefix=$this->driver==='mysql'?'bt_':'';$q=$this->db->prepare("SELECT edumeg_student_id,email FROM {$prefix}edumeg_students WHERE student_id=? UNION ALL SELECT edumeg_student_id,email FROM {$prefix}edumeg_direct_students WHERE student_id=?");$q->execute([$r['id'],$r['id']]);$external=$q->fetch(PDO::FETCH_ASSOC);
            if($external){require_once __DIR__.'/EdumegClient.php';(new EdumegClient())->finishStudentReset((int)$external['edumeg_student_id'],(string)$external['email'],$code,$password);}
            else $this->db->prepare("UPDATE {$this->students} SET password_hash=? WHERE id=?")->execute([password_hash($password,PASSWORD_DEFAULT),$r['id']]);
            $this->db->prepare("DELETE FROM {$table} WHERE student_id=?")->execute([$r['id']]);$this->db->commit();return ['id'=>(int)$r['id'],'classroom_id'=>(int)$r['classroom_id'],'name'=>$r['full_name']];
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
