<?php
declare(strict_types=1);
namespace BusinessTycoon;

/** Los grupos de educación media existentes son de la modalidad BATAN. */
final class CourseLabels
{
    public static function display(string $name):string
    {
        $name=trim($name);
        return preg_match('/^[123][ABC]$/iD',$name)?strtoupper($name).' BATAN':$name;
    }
}
