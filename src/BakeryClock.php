<?php
declare(strict_types=1);
namespace BusinessTycoon;
use DomainException;

/** Tiempo acelerado para la panadería; al terminar se libera el lote reservado. */
final class BakeryClock
{
    public static function init(array &$session,float $now): void {
        if(!isset($session['bakery_clock']))$session['bakery_clock']=['minutes'=>480.0,'at'=>$now,'speed'=>600];
    }
    public static function advance(array &$session,EconomicEngine $game,float $now): void {
        self::init($session,$now);$clock=&$session['bakery_clock'];
        if(!isset($session['bakery_paused_at']))$clock['minutes']+=max(0,$now-$clock['at'])*$clock['speed']/60;
        $clock['at']=$now;
        $job=$session['bakery_job']??null;
        if($job && $clock['minutes'] >= $job['finish_at']){
            $game->finishProduction('finish-'.$job['id'],$job['id']);
            $session['bakery_last_job']=$job;unset($session['bakery_job']);
        }
    }
    public static function start(array &$session,string $lotId,string $method,int $minutes): void {
        if(!empty($session['bakery_job']))throw new DomainException('Ya hay una tanda en preparación.');
        $session['bakery_job']=['id'=>$lotId,'method'=>$method,'minutes'=>$minutes,'start_at'=>$session['bakery_clock']['minutes'],'finish_at'=>$session['bakery_clock']['minutes']+$minutes];
    }
    public static function speed(array &$session,int $speed):void {
        if(!in_array($speed,[0,600,3600],true))throw new DomainException('Elegí una velocidad válida.');$session['bakery_clock']['speed']=$speed;
    }
}
