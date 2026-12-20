<?php
declare(strict_types=1);
namespace BusinessTycoon;

final class GameConfig
{
    public const INITIAL_GIFT = 1000000;
    public static function ovens(): array
    {
        return [
            'basic'=>['name'=>'Horno sencillo','price'=>522000,'energy'=>2000,'icon'=>'🔥'],
            'efficient'=>['name'=>'Horno eficiente','price'=>837000,'energy'=>1800,'icon'=>'✨'],
        ];
    }
    /** Valores redondeados de referencias comerciales en Paraguay; no son cotizaciones. */
    public static function equipment(): array
    {
        return [
            'bowl'=>['name'=>'Bol para mezclar','price'=>30000,'life_batches'=>2000,'required'=>true],
            'tray'=>['name'=>'Bandeja para horno','price'=>38000,'life_batches'=>500,'required'=>true],
            'spatula'=>['name'=>'Espátula de repostería','price'=>26000,'life_batches'=>1000,'required'=>false],
            'mitts'=>['name'=>'Guantes para horno','price'=>15000,'life_batches'=>500,'required'=>false],
            'scale'=>['name'=>'Balanza de cocina','price'=>57000,'life_batches'=>1500,'required'=>false],
            'whisk'=>['name'=>'Batidor manual','price'=>17000,'life_batches'=>1000,'required'=>false],
            'mixer'=>['name'=>'Batidora eléctrica','price'=>143000,'life_batches'=>1500,'required'=>false],
            'pot'=>['name'=>'Olla para preparaciones adicionales','price'=>65000,'life_batches'=>1500,'required'=>false],
        ];
    }
    public const PACKAGING_PER_BATCH = 5000;
    public const CLEANING_PER_BATCH = 1000;
    public static function methods(): array
    {
        return [
            'manual'=>['name'=>'Mezclar a mano','minutes'=>75,'labor'=>30000,'electricity'=>0,'equipment'=>'whisk'],
            'mixer'=>['name'=>'Usar batidora eléctrica','minutes'=>45,'labor'=>18000,'electricity'=>500,'equipment'=>'mixer'],
        ];
    }
    public static function missingEquipment(array $owned,string $method,array $tools=[]): array
    {
        $methods=self::methods();if(!isset($methods[$method]))throw new \DomainException('Elegí un método de preparación válido.');
        $missing=[];foreach(self::equipment() as $key=>$item)if(($item['required']||$key===$methods[$method]['equipment']||!empty($tools[$key]))&&empty($owned[$key]))$missing[]=$item['name'];
        return $missing;
    }
    /** Importes y capacidades ficticios para comparar decisiones dentro del juego. */
    public static function staffOptions(): array
    {
        return [
            'shared'=>['name'=>'Una persona prepara y atiende','production'=>30000,'sales'=>10000,'capacity'=>8],
            'separate'=>['name'=>'Una persona prepara y otra atiende','production'=>30000,'sales'=>20000,'capacity'=>15],
        ];
    }
    public static function defaultPlan(): array
    {
        return ['recipe'=>'standard','harina'=>'harina_basica','azucar'=>'azucar_basica','manteca'=>'manteca_basica','oven'=>'basic','staff'=>'shared','method'=>'manual','use_scale'=>false,'use_spatula'=>false,'use_mitts'=>false];
    }
}
