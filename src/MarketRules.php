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

    /** Precio de referencia por calidad: hasta ahí se considera bueno. */
    public const REFERENCE=[1=>14000,2=>18000,3=>22000];

    /**
     * Dos tipos de clientes. Los que buscan precio miran solo el importe: son 12 hasta
     * G. 14.000 y se va uno por cada G. 500 más. Los que buscan calidad comparan el precio
     * con la referencia: vienen todos si es bueno, la mitad si es aceptable, uno si es caro
     * y ninguno desde una vez y media la referencia.
     */
    public static function demand(int $price, int $quality, bool $measured=false): array
    {
        if ($price<=0 || !in_array($quality,[1,2,3],true)) throw new DomainException('Precio o calidad inválidos.');
        $reference=self::REFERENCE[$quality];
        $perception=$price<=$reference?'bueno':($price*5<=$reference*6?'aceptable':'caro');
        $priceSeekers=max(0,12-intdiv(max(0,$price-14000)+499,500));
        $interested=[1=>0,2=>2,3=>5][$quality]+($measured?1:0);
        $qualitySeekers=match(true){
            $perception==='bueno'=>$interested,
            $perception==='aceptable'=>intdiv($interested+1,2),
            $price*2<$reference*3=>min(1,$interested),
            default=>0,
        };
        $priceSeekers=min($priceSeekers,15-$qualitySeekers);
        return ['price_seekers'=>$priceSeekers, 'quality_seekers'=>$qualitySeekers,
            'customers'=>$priceSeekers+$qualitySeekers, 'measured'=>$measured,
            'likes_percent'=>[1=>50,2=>70,3=>90][$quality]+($measured?10:0), 'reference_price'=>$reference, 'price_perception'=>$perception];
    }
}
