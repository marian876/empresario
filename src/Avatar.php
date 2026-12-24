<?php
declare(strict_types=1);
namespace BusinessTycoon;

use DomainException;
use PDO;
require_once __DIR__.'/Database.php';
require_once __DIR__.'/EconomicEngine.php';
require_once __DIR__.'/GameStore.php';

/**
 * Aspecto del personaje de cada alumno. Se guarda dentro de su partida, así que no hace falta
 * modificar la base de datos, y se copia al resumen para mostrárselo al resto del curso.
 */
final class Avatar
{
    /** @return array<string,array{label:string,options:array<string,array<string,string>>}> */
    public static function options(): array
    {
        static $options=null;
        return $options??=json_decode((string)file_get_contents(__DIR__.'/../public/avatar-options.json'),true,8,JSON_THROW_ON_ERROR);
    }

    /** Acepta solo combinaciones completas de la lista predeterminada. */
    public static function clean(mixed $input): ?array
    {
        if(!is_array($input))return null;
        $avatar=[];
        foreach(self::options() as $part=>$group){
            $value=$input[$part]??null;
            if(!is_string($value)||!isset($group['options'][$value]))return null;
            $avatar[$part]=$value;
        }
        return $avatar;
    }

    public static function save(int $student,array $input,?string $path=null): array
    {
        $avatar=self::clean($input)??throw new DomainException('Elegí una opción de cada lista.');
        [$db,$driver]=Database::connect($path);$table=$driver==='mysql'?'bt_students':'students';
        $store=new GameStore($path);$store->begin();
        try{
            $payload=$store->load($student);
            if($payload===null)throw new DomainException('No encontramos tu partida.');
            $q=$db->prepare("SELECT summary FROM {$table} WHERE id=?");$q->execute([$student]);
            $summary=json_decode((string)$q->fetchColumn(),true,512,JSON_THROW_ON_ERROR);$q->closeCursor();
            $store->save($student,['avatar'=>$avatar]+$payload,['avatar'=>$avatar]+$summary);
            $store->commit();
        }catch(\Throwable $e){$store->rollback();throw $e;}
        return $avatar;
    }

    /** Avatares elegidos en el curso, por número de alumno. Quien no eligió no figura. */
    public static function ofClass(int $class,?string $path=null): array
    {
        [$db,$driver]=Database::connect($path);$table=$driver==='mysql'?'bt_students':'students';
        $q=$db->prepare("SELECT id,summary FROM {$table} WHERE classroom_id=?");$q->execute([$class]);
        $avatars=[];
        while($row=$q->fetch(PDO::FETCH_ASSOC)){
            $avatar=self::clean((json_decode((string)$row['summary'],true)?:[])['avatar']??null);
            if($avatar)$avatars[(int)$row['id']]=$avatar;
        }
        return $avatars;
    }
}
