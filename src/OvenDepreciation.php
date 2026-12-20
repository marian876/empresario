<?php
declare(strict_types=1);
namespace BusinessTycoon;

/** Modelo educativo por tandas, con valor residual cero y redondeo en guaraníes. */
final class OvenDepreciation
{
    public const LIFE_BATCHES = 1000;
    public static function quote(array $asset, int $life=self::LIFE_BATCHES): array
    {
        $price=(int)$asset['amount'];$life=(int)($asset['depreciation']['life']??$life);
        if($price<0 || $life<=0)throw new \DomainException('Datos de vida útil inválidos.');
        $used=max(0,(int)($asset['depreciation']['batches']??0));
        $accumulated=min($price,max(0,(int)($asset['depreciation']['accumulated']??0)));
        $remaining=$price-$accumulated;
        $rate=intdiv($price+intdiv($life,2),$life);
        $amount=$used>=$life?0:($used===$life-1?$remaining:min($remaining,$rate));
        // La base se ajusta para expresar exactamente el importe entero de esta tanda.
        return ['price'=>$price,'life'=>$life,'used'=>$used,'accumulated'=>$accumulated,'book_value'=>$remaining,'amount'=>$amount,'base'=>$amount*$life];
    }
}
