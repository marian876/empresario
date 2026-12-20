<?php
declare(strict_types=1);
namespace BusinessTycoon;

/** Promoción para los cursos de Educación Media usados en EduMeg. */
final class EdumegPromotion
{
    public static function destination(string $name): ?string
    {
        $name=trim($name);
        if(!preg_match('/^([12])([A-Z])\s+(BATAN|BATIN)$/iu', $name, $m))return null;
        return ((int)$m[1]+1).strtoupper($m[2]).' '.strtoupper($m[3]);
    }
}
