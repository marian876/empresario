<?php
declare(strict_types=1);
namespace BusinessTycoon;

/** Modelo educativo por tandas, con valor residual cero y redondeo en guaraníes. */
final class OvenDepreciation
{
    public const LIFE_BATCHES = 1000;
    public static function quote(array $asset): array
    {
        $price=(int)$asset['amount'];
        $used=max(0,(int)($asset['depreciation']['batches']??0));
        $accumulated=min($price,max(0,(int)($asset['depreciation']['accumulated']??0)));
        $remaining=$price-$accumulated;
        $rate=intdiv($price+intdiv(self::LIFE_BATCHES,2),self::LIFE_BATCHES);
        $amount=$used>=self::LIFE_BATCHES?0:($used===self::LIFE_BATCHES-1?$remaining:min($remaining,$rate));
        // La base se ajusta para expresar exactamente el importe entero de esta tanda.
        return ['price'=>$price,'life'=>self::LIFE_BATCHES,'used'=>$used,'accumulated'=>$accumulated,'book_value'=>$remaining,'amount'=>$amount,'base'=>$amount*self::LIFE_BATCHES];
    }
}
