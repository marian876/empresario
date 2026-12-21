<?php
declare(strict_types=1);
namespace BusinessTycoon;
use DomainException;
use PDO;
require_once __DIR__.'/Database.php';

/** Administración escolar con roles, alcance por curso y solicitud de recuperación. */
final class AdminStore
{
    private PDO $db;private string $driver;private string $p;
    public function __construct(?string $path=null)
    {
        [$this->db,$this->driver]=Database::connect($path);$this->p=$this->driver==='mysql'?'bt_':'';
        if($this->driver==='sqlite')$this->db->exec("CREATE TABLE IF NOT EXISTS staff_users(id INTEGER PRIMARY KEY,email TEXT UNIQUE COLLATE NOCASE,name TEXT NOT NULL,role TEXT NOT NULL,password_hash TEXT NOT NULL,active INTEGER NOT NULL DEFAULT 1,created_at TEXT DEFAULT CURRENT_TIMESTAMP);CREATE TABLE IF NOT EXISTS staff_courses(staff_id INTEGER NOT NULL REFERENCES staff_users(id),classroom_id INTEGER NOT NULL REFERENCES classrooms(id),PRIMARY KEY(staff_id,classroom_id));CREATE TABLE IF NOT EXISTS password_resets(student_id INTEGER PRIMARY KEY REFERENCES students(id),requested_at INTEGER NOT NULL,code_hash TEXT,expires_at INTEGER,attempts INTEGER NOT NULL DEFAULT 0)");
        else {$this->db->query('SELECT id FROM bt_staff_users LIMIT 0');$this->db->query('SELECT student_id FROM bt_password_resets LIMIT 0');}
    }
    private function t(string $name):string{return $this->p.$name;}
    public function staffCount():int{return (int)$this->db->query('SELECT COUNT(*) FROM '.$this->t('staff_users'))->fetchColumn();}
    public function createStaff(string $email,string $name,string $role,string $password):int
    {
        $email=mb_strtolower(trim($email),'UTF-8');$name=trim($name);
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>255||$name===''||mb_strlen($name)>191||!in_array($role,['administrador','docente'],true)||mb_strlen($password)<10||strlen($password)>200)throw new DomainException('Revisá nombre, correo, rol y contraseña (mínimo 10 caracteres).');
        try{$q=$this->db->prepare('INSERT INTO '.$this->t('staff_users').'(email,name,role,password_hash) VALUES(?,?,?,?)');$q->execute([$email,$name,$role,password_hash($password,PASSWORD_DEFAULT)]);return (int)$this->db->lastInsertId();}
        catch(\PDOException $e){if($e->getCode()==='23000')throw new DomainException('Ya existe un usuario administrativo con ese correo.');throw $e;}
    }
    public function staff(int $id):?array
    {
        $q=$this->db->prepare('SELECT id,email,name,role,active FROM '.$this->t('staff_users').' WHERE id=?');$q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);return $row&&(int)$row['active']===1?$row:null;
    }
    public function login(string $email,string $password,string $ip):array
    {
        $email=mb_strtolower(trim($email),'UTF-8');$key=hash('sha256','staff|'.$email.'|'.$ip);$now=time();$table=$this->t('school_login_attempts');
        $sql=$this->driver==='mysql'?"INSERT INTO {$table}(attempt_key,attempts,started_at) VALUES(?,1,?) ON DUPLICATE KEY UPDATE attempts=IF(started_at<?,1,attempts+1),started_at=IF(started_at<?,VALUES(started_at),started_at)":"INSERT INTO {$table}(attempt_key,attempts,started_at) VALUES(?,1,?) ON CONFLICT(attempt_key) DO UPDATE SET attempts=CASE WHEN started_at<? THEN 1 ELSE attempts+1 END,started_at=CASE WHEN started_at<? THEN excluded.started_at ELSE started_at END";
        $this->db->prepare($sql)->execute([$key,$now,$now-900,$now-900]);$q=$this->db->prepare("SELECT attempts FROM {$table} WHERE attempt_key=?");$q->execute([$key]);if((int)$q->fetchColumn()>15)throw new DomainException('Demasiados intentos. Esperá 15 minutos.');
        $q=$this->db->prepare('SELECT id,password_hash,active FROM '.$this->t('staff_users').' WHERE email=?');$q->execute([$email]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row||!(int)$row['active']||!password_verify($password,$row['password_hash']))throw new DomainException('Correo o contraseña incorrectos.');
        $this->db->prepare("DELETE FROM {$table} WHERE attempt_key=?")->execute([$key]);return $this->staff((int)$row['id']);
    }
    public function users():array{return $this->db->query('SELECT id,email,name,role,active FROM '.$this->t('staff_users').' ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);}
    public function courses(array $staff):array
    {
        if($staff['role']==='administrador')return $this->db->query('SELECT id,name FROM '.$this->t('classrooms').' ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
        $q=$this->db->prepare('SELECT c.id,c.name FROM '.$this->t('classrooms').' c JOIN '.$this->t('staff_courses').' sc ON sc.classroom_id=c.id WHERE sc.staff_id=? ORDER BY c.name');$q->execute([$staff['id']]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function students(array $staff):array
    {
        $sql='SELECT s.id,s.classroom_id,c.name AS course,a.email,a.full_name,s.summary,r.requested_at,r.expires_at FROM '.$this->t('students').' s JOIN '.$this->t('school_accounts').' a ON a.student_id=s.id JOIN '.$this->t('classrooms').' c ON c.id=s.classroom_id LEFT JOIN '.$this->t('password_resets').' r ON r.student_id=s.id';
        if($staff['role']!=='administrador'){$sql.=' JOIN '.$this->t('staff_courses').' sc ON sc.classroom_id=s.classroom_id AND sc.staff_id=?';$q=$this->db->prepare($sql.' ORDER BY c.name,a.full_name');$q->execute([$staff['id']]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);}else $rows=$this->db->query($sql.' ORDER BY c.name,a.full_name')->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as &$row)$row['source']='local';unset($row);
        $edu='SELECT e.student_id AS id,e.classroom_id,c.name AS course,e.email,e.full_name,s.summary,NULL AS requested_at,NULL AS expires_at FROM '.$this->t('edumeg_students').' e JOIN '.$this->t('classrooms').' c ON c.id=e.classroom_id LEFT JOIN '.$this->t('students').' s ON s.id=e.student_id LEFT JOIN '.$this->t('school_accounts').' a ON a.student_id=e.student_id';
        if($staff['role']!=='administrador'){$edu.=' JOIN '.$this->t('staff_courses').' sc ON sc.classroom_id=e.classroom_id AND sc.staff_id=?';$q=$this->db->prepare($edu.' WHERE a.student_id IS NULL');$q->execute([$staff['id']]);$external=$q->fetchAll(PDO::FETCH_ASSOC);}else $external=$this->db->query($edu.' WHERE a.student_id IS NULL')->fetchAll(PDO::FETCH_ASSOC);
        foreach($external as &$row)$row['source']='edumeg';unset($row);
        $direct='SELECT e.student_id AS id,e.classroom_id,c.name AS course,e.email,e.full_name,s.summary,NULL AS requested_at,NULL AS expires_at FROM '.$this->t('edumeg_direct_students').' e JOIN '.$this->t('classrooms').' c ON c.id=e.classroom_id JOIN '.$this->t('students').' s ON s.id=e.student_id LEFT JOIN '.$this->t('school_accounts').' a ON a.student_id=e.student_id';
        if($staff['role']!=='administrador'){$direct.=' JOIN '.$this->t('staff_courses').' sc ON sc.classroom_id=e.classroom_id AND sc.staff_id=?';$q=$this->db->prepare($direct.' WHERE a.student_id IS NULL');$q->execute([$staff['id']]);$new=$q->fetchAll(PDO::FETCH_ASSOC);}else $new=$this->db->query($direct.' WHERE a.student_id IS NULL')->fetchAll(PDO::FETCH_ASSOC);
        foreach($new as &$row)$row['source']='edumeg';unset($row);return array_merge($rows,$external,$new);
    }
    public function setRole(int $id,string $role,bool $active):void
    {
        if(!in_array($role,['administrador','docente'],true))throw new DomainException('Elegí un rol válido.');
        $this->db->beginTransaction();try{$suffix=$this->driver==='mysql'?' FOR UPDATE':'';$rows=$this->db->query('SELECT id,role,active FROM '.$this->t('staff_users').$suffix)->fetchAll(PDO::FETCH_ASSOC);$target=null;$admins=0;foreach($rows as $r){if((int)$r['id']===$id)$target=$r;if($r['role']==='administrador'&&(int)$r['active'])$admins++;}
        if(!$target)throw new DomainException('Usuario no encontrado.');if($target['role']==='administrador'&&(int)$target['active']&&($role!=='administrador'||!$active)&&$admins<=1)throw new DomainException('Debe quedar al menos una persona administradora activa.');
        $q=$this->db->prepare('UPDATE '.$this->t('staff_users').' SET role=?,active=? WHERE id=?');$q->execute([$role,(int)$active,$id]);$this->db->commit();}catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    public function assign(int $staffId,int $course,bool $enabled):void
    {
        if(!$this->staff($staffId))throw new DomainException('Usuario no encontrado.');
        if($enabled){$sql=$this->driver==='mysql'?'INSERT IGNORE':'INSERT OR IGNORE';$q=$this->db->prepare($sql.' INTO '.$this->t('staff_courses').'(staff_id,classroom_id) VALUES(?,?)');$q->execute([$staffId,$course]);}
        else{$q=$this->db->prepare('DELETE FROM '.$this->t('staff_courses').' WHERE staff_id=? AND classroom_id=?');$q->execute([$staffId,$course]);}
    }
    public function assigned(int $staffId):array{$q=$this->db->prepare('SELECT classroom_id FROM '.$this->t('staff_courses').' WHERE staff_id=?');$q->execute([$staffId]);return array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));}
    public function grantReset(array $staff,int $studentId):string
    {
        $allowed=false;foreach($this->students($staff) as $s)if($s['source']==='local'&&(int)$s['id']===$studentId&&!empty($s['requested_at'])){$allowed=true;break;}if(!$allowed)throw new DomainException('No hay una solicitud disponible para este alumno.');
        $q=$this->db->prepare('SELECT edumeg_student_id,email FROM '.$this->t('edumeg_students').' WHERE student_id=? UNION ALL SELECT edumeg_student_id,email FROM '.$this->t('edumeg_direct_students').' WHERE student_id=?');$q->execute([$studentId,$studentId]);$external=$q->fetch(PDO::FETCH_ASSOC);
        if($external){require_once __DIR__.'/EdumegClient.php';$code=(new EdumegClient())->grantStudentReset((int)$external['edumeg_student_id'],(string)$external['email']);}
        else $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);
        $q=$this->db->prepare('UPDATE '.$this->t('password_resets').' SET code_hash=?,expires_at=?,attempts=0 WHERE student_id=?');$q->execute([password_hash($code,PASSWORD_DEFAULT),time()+900,$studentId]);return $code;
    }
}
