<?php
declare(strict_types=1);
namespace BusinessTycoon;

/** Promoción para los cursos de Educación Media usados en EduMeg. */
final class EdumegPromotion
{
    public static function destination(string $name): ?string
    {
        $name=trim($name);
        if(!preg_match('/^([12])([ABC])(?:\s+(?:BATAN|BATIN))?$/iu', $name, $m))return null;
        $destination=((int)$m[1]+1).strtoupper($m[2]);
        return in_array($destination,['2A','2B','3A','3B','3C'],true)?$destination:null;
    }
}
