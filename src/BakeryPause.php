<?php
declare(strict_types=1);
namespace BusinessTycoon;

/** Congela las fechas de la panadería mientras el docente la tenga pausada. */
final class BakeryPause
{
    public static function sync(array &$session, EconomicEngine $game,bool $pause,float $now):void
    {
        $paused=$session['bakery_paused_at']??null;
        if($pause && $paused===null){ShopSimulation::advance($session,$game,$now);$session['bakery_paused_at']=$now;return;}
        if(!$pause && $paused!==null){
            $delta=max(0,$now-$paused);
            if(isset($session['shop_cycle']['next']))$session['shop_cycle']['next']+=$delta;
            if(isset($session['worker']['start'],$session['worker']['end'])){$session['worker']['start']+=$delta;$session['worker']['end']+=$delta;}
            if(isset($session['manager']['next']))$session['manager']['next']+=$delta;
            unset($session['bakery_paused_at']);
        }
        if(!$pause)ShopSimulation::advance($session,$game,$now);
    }
}
