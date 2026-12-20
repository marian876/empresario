<?php
declare(strict_types=1);
namespace BusinessTycoon;
use DomainException;
use PDO;
require_once __DIR__.'/Database.php';
require_once __DIR__.'/EdumegPromotion.php';

/** Relaciona identidades estables de EduMeg con partidas sin mezclar cuentas anteriores. */
final class EdumegStore
{
    private PDO $db;private string $driver;private string $classes;private string $students;private string $courses;private string $roster;
    public function __construct(?string $path=null)
    {
        [$this->db,$this->driver]=Database::connect($path);$prefix=$this->driver==='mysql'?'bt_':'';
        $this->classes=$prefix.'classrooms';$this->students=$prefix.'students';$this->courses=$prefix.'edumeg_courses';$this->roster=$prefix.'edumeg_students';
        if($this->driver==='sqlite')$this->db->exec('CREATE TABLE IF NOT EXISTS edumeg_courses (edumeg_course_id INTEGER PRIMARY KEY,classroom_id INTEGER NOT NULL UNIQUE REFERENCES classrooms(id),course_name TEXT NOT NULL);
          CREATE TABLE IF NOT EXISTS edumeg_students (edumeg_student_id INTEGER PRIMARY KEY,edumeg_course_id INTEGER NOT NULL REFERENCES edumeg_courses(edumeg_course_id),classroom_id INTEGER NOT NULL REFERENCES classrooms(id),email TEXT NOT NULL COLLATE NOCASE,full_name TEXT NOT NULL,student_id INTEGER UNIQUE REFERENCES students(id),UNIQUE(edumeg_course_id,email))');
        else try{$this->db->query('SELECT edumeg_student_id FROM bt_edumeg_students LIMIT 0');$this->db->query('SELECT edumeg_course_id FROM bt_edumeg_courses LIMIT 0');}
        catch(\Throwable $e){throw new DomainException('Falta actualizar la base de datos para EduMeg.');}
    }
    /** Importa un curso completo en una transacción; nunca borra ni sustituye partidas. */
    public function import(int $classId,array $source):int
    {
        $course=$source['course']??null;$rows=$source['students']??null;
        $cid=filter_var($course['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$title=trim((string)($course['name']??''));
        if($classId<=0||!$cid||$title===''||mb_strlen($title)>191||!is_array($rows)||count($rows)>5000)throw new DomainException('Los datos del curso de EduMeg no son válidos.');
        if(EdumegPromotion::destination($title)===null)throw new DomainException('Solo se pueden importar cursos de primero y segundo de Educación Media; los demás quedan excluidos.');
        $valid=[];$emails=[];foreach($rows as $item){
            if(!is_array($item))throw new DomainException('EduMeg devolvió un alumno inválido.');
            $id=filter_var($item['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $which=filter_var($item['courseId']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $email=mb_strtolower(trim((string)($item['email']??'')),'UTF-8');$name=trim((string)($item['name']??''));
            if(!$id||$which!==$cid||filter_var($email,FILTER_VALIDATE_EMAIL)===false||strlen($email)>255||$name===''||mb_strlen($name)>191||isset($valid[$id])||isset($emails[$email]))throw new DomainException('Revisá los alumnos de EduMeg: hay datos incompletos o repetidos. No se importó nada.');
            $valid[$id]=[$email,$name];$emails[$email]=true;
        }
        $this->db->beginTransaction();
        try{
            $q=$this->db->prepare("SELECT name FROM {$this->classes} WHERE id=?");$q->execute([$classId]);$className=$q->fetchColumn();if($className===false)throw new DomainException('El grupo no existe.');
            if(mb_strtoupper(trim((string)$className),'UTF-8')!==EdumegPromotion::destination($title))throw new DomainException('El grupo de destino debe ser '.EdumegPromotion::destination($title).' para importar '.$title.'. No se importó ningún alumno.');
            $q=$this->db->prepare("SELECT edumeg_course_id,classroom_id FROM {$this->courses} WHERE edumeg_course_id=? OR classroom_id=?");$q->execute([$cid,$classId]);
            foreach($q->fetchAll(PDO::FETCH_ASSOC) as $link)if((int)$link['edumeg_course_id']!==$cid||(int)$link['classroom_id']!==$classId)throw new DomainException('El curso o el grupo ya están vinculados a otro grupo.');
            $q=$this->db->prepare("SELECT edumeg_course_id,classroom_id FROM {$this->roster} WHERE edumeg_student_id=?");
            foreach($valid as $id=>$unused){$q->execute([$id]);$old=$q->fetch(PDO::FETCH_ASSOC);if($old&&((int)$old['edumeg_course_id']!==$cid||(int)$old['classroom_id']!==$classId))throw new DomainException('Un alumno ya está vinculado a otro curso. Revisá el cambio antes de importar; no se modificaron partidas.');}
            $check=$this->db->prepare("SELECT 1 FROM {$this->courses} WHERE edumeg_course_id=?");$check->execute([$cid]);
            if($check->fetchColumn())$this->db->prepare("UPDATE {$this->courses} SET course_name=? WHERE edumeg_course_id=?")->execute([$title,$cid]);
            else $this->db->prepare("INSERT INTO {$this->courses}(edumeg_course_id,classroom_id,course_name) VALUES(?,?,?)")->execute([$cid,$classId,$title]);
            $select=$this->db->prepare("SELECT 1 FROM {$this->roster} WHERE edumeg_student_id=?");
            $insert=$this->db->prepare("INSERT INTO {$this->roster}(edumeg_student_id,edumeg_course_id,classroom_id,email,full_name) VALUES(?,?,?,?,?)");
            $update=$this->db->prepare("UPDATE {$this->roster} SET email=?,full_name=? WHERE edumeg_student_id=?");
            foreach($valid as $id=>[$email,$name]){$select->execute([$id]);if($select->fetchColumn())$update->execute([$email,$name,$id]);else $insert->execute([$id,$cid,$classId,$email,$name]);}
            $this->db->commit();return count($valid);
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();if($e instanceof DomainException)throw $e;throw new DomainException('No se pudo importar el curso; no se modificaron partidas.');}
    }
    /** Crea la partida únicamente después de verificar la identidad con EduMeg. */
    public function enter(array $identity,array $initialPayload=[],array $initialSummary=[]):array
    {
        $id=filter_var($identity['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$course=filter_var($identity['courseId']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $email=mb_strtolower(trim((string)($identity['email']??'')),'UTF-8');
        if(!$id||!$course||filter_var($email,FILTER_VALIDATE_EMAIL)===false)throw new DomainException('EduMeg no devolvió una identidad válida.');
        $this->db->beginTransaction();
        try{
            $sql="SELECT * FROM {$this->roster} WHERE edumeg_student_id=?".($this->driver==='mysql'?' FOR UPDATE':'');
            $q=$this->db->prepare($sql);$q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
            if(!$row||(int)$row['edumeg_course_id']!==$course||mb_strtolower((string)$row['email'],'UTF-8')!==$email)throw new DomainException('Tu docente debe actualizar la importación del curso de EduMeg antes de que puedas ingresar.');
            $studentId=$row['student_id']===null?null:(int)$row['student_id'];
            if($studentId===null){
                $name='~edumeg:'.$id;$randomPassword=bin2hex(random_bytes(32));
                $q=$this->db->prepare("INSERT INTO {$this->students}(classroom_id,name,password_hash,game,summary) VALUES(?,?,?,?,?)");
                $q->execute([(int)$row['classroom_id'],$name,password_hash($randomPassword,PASSWORD_DEFAULT),serialize($initialPayload),json_encode($initialSummary?:['cash'=>1000000,'income'=>0,'profit'=>0,'sold'=>0,'units'=>0,'batches'=>0,'worksheet'=>'pendiente','sales'=>[],'lots'=>[]],JSON_THROW_ON_ERROR)]);
                $studentId=(int)$this->db->lastInsertId();$this->db->prepare("UPDATE {$this->roster} SET student_id=? WHERE edumeg_student_id=?")->execute([$studentId,$id]);
            }
            $this->db->commit();return ['id'=>$studentId,'classroom_id'=>(int)$row['classroom_id'],'name'=>$row['full_name']];
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();if($e instanceof DomainException)throw $e;throw new DomainException('No se pudo abrir la partida de EduMeg.');}
    }
    public function rosterFor(int $classId):array
    {
        $q=$this->db->prepare("SELECT edumeg_student_id,full_name,email,student_id FROM {$this->roster} WHERE classroom_id=? ORDER BY full_name");$q->execute([$classId]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function courseFor(int $classId):?array
    {
        $q=$this->db->prepare("SELECT edumeg_course_id,course_name FROM {$this->courses} WHERE classroom_id=?");$q->execute([$classId]);
        $row=$q->fetch(PDO::FETCH_ASSOC);return $row?:null;
    }
}
