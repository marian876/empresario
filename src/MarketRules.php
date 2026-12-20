<?php
declare(strict_types=1);
namespace BusinessTycoon;

use DomainException;

/** Modelo pedagógico determinista de clientes por apertura. */
final class MarketRules
{
    public static function catalog(): array
    {
        return [
            'harina' => ['name'=>'Harina', 'options'=>[
                'harina_basica'=>['name'=>'Harina básica','quality'=>1,'price'=>5000],
                'harina_selecta'=>['name'=>'Harina seleccionada','quality'=>3,'price'=>8000]]],
            'azucar' => ['name'=>'Azúcar', 'options'=>[
                'azucar_basica'=>['name'=>'Azúcar básica','quality'=>1,'price'=>9300],
                'azucar_selecta'=>['name'=>'Azúcar seleccionada','quality'=>3,'price'=>13000]]],
            'manteca' => ['name'=>'Manteca', 'options'=>[
                'manteca_basica'=>['name'=>'Manteca básica','quality'=>1,'price'=>13800],
                'manteca_selecta'=>['name'=>'Manteca seleccionada','quality'=>3,'price'=>23000]]],
        ];
    }

    public static function quality(array $consumed): int
    {
        $scores=[];
        foreach (self::catalog() as $group) foreach ($group['options'] as $key=>$option)
            if (isset($consumed[$key])) $scores[]=$option['quality'];
        // Lotes anteriores a la receta detallada conservan calidad media.
        if (count($scores)!==3) return 2;
        return (int) round(array_sum($scores)/count($scores), 0, PHP_ROUND_HALF_UP);
    }

    public static function demand(int $price, int $quality, bool $measured=false): array
    {
        if ($price<=0 || !in_array($quality,[1,2,3],true)) throw new DomainException('Precio o calidad inválidos.');
        $base = $price<=15000 ? 12 : ($price<=18000 ? 10 : ($price<=22000 ? 7 : ($price<=30000 ? 4 : 1)));
        $adjustment = [1=>-4, 2=>0, 3=>3][$quality];
        $reference=[1=>14000,2=>18000,3=>22000][$quality];
        $perception=$price<=$reference?'bueno':($price*5<=$reference*6?'aceptable':'caro');
        $priceAdjustment=['bueno'=>1,'aceptable'=>0,'caro'=>-2][$perception];
        return ['base'=>$base, 'quality_adjustment'=>$adjustment, 'perception_adjustment'=>$priceAdjustment,
            'customers'=>max(0,min(15,$base+$adjustment+$priceAdjustment+($measured?1:0))), 'precision_adjustment'=>$measured?1:0, 'measured'=>$measured,
            'likes_percent'=>[1=>50,2=>70,3=>90][$quality]+($measured?10:0), 'reference_price'=>$reference, 'price_perception'=>$perception];
    }
}
