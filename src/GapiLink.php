<?php
declare(strict_types=1);
namespace BusinessTycoon;
use PDO;
require_once __DIR__.'/AdminStore.php';
require_once __DIR__.'/CourseLabels.php';
require_once __DIR__.'/PrintLessons.php';

/** Puntajes para GAPI (planilla de notas): solo lectura, con una clave creada en el panel. */
final class GapiLink
{
    private PDO $db;private string $driver;private string $table;
    public function __construct(private AdminStore $admin,?string $path=null)
    {
        [$this->db,$this->driver]=Database::connect($path);$this->table=($this->driver==='mysql'?'bt_':'').'settings';
    }
    /** Clave vigente, o vacío si todavía no se creó (la tabla nace con la primera clave). */
    public function key():string
    {
        try{return (string)($this->db->query("SELECT value FROM {$this->table} WHERE name='gapi_key'")->fetchColumn()?:'');}catch(\PDOException $e){return '';}
    }
    /** Crea una clave nueva; la anterior deja de funcionar de inmediato. */
    public function regenerate():void
    {
        $this->db->exec("CREATE TABLE IF NOT EXISTS {$this->table} (name VARCHAR(60) NOT NULL PRIMARY KEY,value VARCHAR(255) NOT NULL)".($this->driver==='mysql'?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci':''));
        $this->db->prepare("REPLACE INTO {$this->table}(name,value) VALUES('gapi_key',?)")->execute([bin2hex(random_bytes(24))]);
    }
    public function verify(string $given):bool{$key=$this->key();return $key!==''&&hash_equals($key,$given);}
    /** @return list<array{id:int,name:string}> */
    public function courses():array
    {
        return array_map(static fn(array $c):array=>['id'=>(int)$c['id'],'name'=>CourseLabels::display($c['name'])],$this->admin->courses(['role'=>'administrador']));
    }
    /** @return list<array{id:string,name:string,module:string,detail:string,maximum:int}> */
    public static function indicators():array
    {
        return [
            ['id'=>'panaderia','name'=>'Panadería: avance','module'=>'Nivel 1 · Panadería','detail'=>'1 punto por cada logro: completar la planilla de costos, producir una tanda, vender y tener ganancia','maximum'=>4],
            ['id'=>'lecciones-3d','name'=>'Taller 3D: lecciones','module'=>'Nivel 2 · Taller 3D','detail'=>'1 punto por cada lección respondida correctamente','maximum'=>count(PrintLessons::all())],
            ['id'=>'taller','name'=>'Taller 3D: avance','module'=>'Nivel 2 · Taller 3D','detail'=>'1 punto por cada logro: comprar la impresora, terminar una pieza, vender y tener ganancia','maximum'=>4],
        ];
    }
    /** Puntos según el resumen de la partida; null si el alumno todavía no empezó esa parte. */
    public static function scores(?array $summary):array
    {
        $s=$summary??[];$p=is_array($s['printing']??null)?$s['printing']:[];$lessons=$p['lessons']??[];
        $produced=(int)($s['batches']??0)>0;$sheet=$produced||($s['worksheet']??'pendiente')==='completa';
        $bakery=$sheet||($s['worksheet']??'pendiente')!=='pendiente';
        return [
            'panaderia'=>$bakery?(int)$sheet+(int)$produced+(int)((int)($s['sold']??0)>0)+(int)((int)($s['profit']??0)>0):null,
            'lecciones-3d'=>!empty($lessons['attempts'])||!empty($lessons['completed'])?count(array_intersect_key(array_filter($lessons['completed']??[]),PrintLessons::all())):null,
            'taller'=>!empty($p['printer'])?1+(int)!empty($p['completed'])+(int)((int)($p['sold']??0)>0)+(int)((int)($p['profit']??0)>0):null,
        ];
    }
    public function grades(int $courseId):?array
    {
        $course=null;foreach($this->courses() as $c)if($c['id']===$courseId)$course=$c;
        if(!$course)return null;
        $students=[];
        foreach($this->admin->students(['role'=>'administrador']) as $row){
            if((int)$row['classroom_id']!==$courseId)continue;
            $email=mb_strtolower(trim((string)$row['email']),'UTF-8');
            // Un alumno importado de EduMeg que además se registró solo aparece dos veces: vale la fila con partida.
            if(isset($students[$email])&&$row['summary']===null)continue;
            $summary=json_decode((string)($row['summary']??''),true);
            $students[$email]=['email'=>$email,'name'=>(string)$row['full_name'],'scores'=>self::scores(is_array($summary)?$summary:null)];
        }
        return ['course'=>$course,'indicators'=>self::indicators(),'students'=>array_values($students)];
    }
}
