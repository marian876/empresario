<?php
declare(strict_types=1);
namespace BusinessTycoon;
use DomainException;
require_once __DIR__.'/BakeryClock.php';
require_once __DIR__.'/PrintLevel.php';
require_once __DIR__.'/ShopSimulation.php';

/** Un único reloj para la ciudad; las operaciones se sincronizan bajo el bloqueo de partida. */
final class CityClock
{
    /** Traslada fechas absolutas preservando exactamente el tiempo restante. */
    private static function rebasePrint(array &$s,float $delta):void {
        $s['clock']+=$delta;
        if(isset($s['rent']['next_due']))$s['rent']['next_due']+=$delta;
        foreach($s['loans']??[] as $id=>$unused){
            if(isset($s['loans'][$id]['start']))$s['loans'][$id]['start']+=$delta;
            foreach($s['loans'][$id]['installments'] as &$part)$part['due_at']+=$delta;
            unset($part);
        }
        foreach($s['transfers']??[] as $id=>$unused)if(isset($s['transfers'][$id]['clock']))$s['transfers'][$id]['clock']+=$delta;
    }
    /** Una sola migración: liquida el tiempo anterior y conserva plazos y trabajos pendientes. */
    private static function migrate(array &$session,EconomicEngine $game,float $now):void {
        $hadBakery=isset($session['bakery_clock']);$hadPrint=isset($session['printing']);
        if($hadBakery)BakeryClock::advance($session,$game,$now);
        if($hadPrint)PrintLevel::advance($session['printing'],$now);
        $selected=(($session['level']??1)===2&&$hadPrint)?'printing':($hadBakery?'bakery':($hadPrint?'printing':'new'));
        $minutes=$selected==='printing'?(float)$session['printing']['clock']:($selected==='bakery'?(float)$session['bakery_clock']['minutes']:480.0);
        $speed=$selected==='printing'?(int)$session['printing']['speed']:($selected==='bakery'?(int)$session['bakery_clock']['speed']:600);
        if(!in_array($speed,[0,1,60,600,3600],true))$speed=600;
        if($hadBakery && isset($session['bakery_job'])){
            $shift=$minutes-$session['bakery_clock']['minutes'];$session['bakery_job']['start_at']+=$shift;$session['bakery_job']['finish_at']+=$shift;
        }
        if($hadPrint)self::rebasePrint($session['printing'],$minutes-$session['printing']['clock']);
        $session['city_clock']=['minutes'=>$minutes,'at'=>$now,'speed'=>$speed];self::normalizeTimeline($session,$now);self::mirror($session);
    }
    /** Los recorridos anteriores usaban segundos reales; conservamos su tiempo pendiente. */
    private static function normalizeTimeline(array &$session,float $now):void {
        $logical=$session['city_clock']['minutes']/10.0;
        $anchor=(float)($session['bakery_paused_at']??$now);$shift=$logical-$anchor;
        foreach(['start','end'] as $key)if(isset($session['worker'][$key]))$session['worker'][$key]+=$shift;
        if(isset($session['shop_cycle']['next']))$session['shop_cycle']['next']+=$shift;
        foreach($session['shop_cycle']['events']??[] as $i=>$event)if(isset($event['at']))$session['shop_cycle']['events'][$i]['at']+=$shift;
        if(isset($session['manager']['next']))$session['manager']['next']+=$shift;
        if(isset($session['bakery_paused_at']))$session['bakery_paused_at']=$logical;
        $session['city_clock']['timeline_version']=2;
    }
    public static function onboarding(array $session): bool { return ($session['onboarding']['status']??'completed')==='pending'; }
    /** Un segundo de actividad representa diez minutos de la ciudad. */
    public static function simulationTime(array $session,float $now):float {
        if(!isset($session['city_clock']))return $now;
        $c=$session['city_clock'];return ((float)$c['minutes']+max(0,$now-(float)$c['at'])*(self::onboarding($session)?0:$c['speed'])/60)/10;
    }
    private static function mirror(array &$session):void {
        $c=$session['city_clock'];$session['bakery_clock']=['minutes'=>$c['minutes'],'at'=>$c['at'],'speed'=>$c['speed']];
        if(isset($session['printing'])){$session['printing']['clock']=$c['minutes'];$session['printing']['at']=$c['at'];$session['printing']['speed']=$c['speed'];}
    }
    /** Llamar una vez al crear el taller, después de inicializar el reloj de ciudad. */
    public static function attachPrinting(array &$session,float $now):void {
        if(!isset($session['city_clock'],$session['printing']))throw new DomainException('Falta el reloj de la ciudad.');
        self::rebasePrint($session['printing'],$session['city_clock']['minutes']-$session['printing']['clock']);self::mirror($session);
    }
    public static function advance(array &$session,EconomicEngine $game,float $now):void {
        if(!isset($session['city_clock'])){self::migrate($session,$game,$now);return;}
        $c=&$session['city_clock'];$now=max($now,(float)$c['at']);$delta=($now-$c['at'])*(self::onboarding($session)?0:$c['speed'])/60;$c['at']=$now;unset($c);
        self::apply($session,$game,$delta,true);if(($session['city_clock']['timeline_version']??0)!==2)self::normalizeTimeline($session,$now);
    }
    /** Avanza por una tarea explícita; los trabajos 3D no imprimen durante su reparación. */
    public static function advanceTask(array &$session,EconomicEngine $game,float $minutes):void {
        if(!isset($session['city_clock']))throw new DomainException('Falta el reloj de la ciudad.');
        if(self::onboarding($session))throw new DomainException('Primero comenzá la partida.');
        if($minutes<0)throw new DomainException('Tiempo inválido.');self::apply($session,$game,$minutes,false);
    }
    /** Quien prepara y atiende vuelve solo al mostrador cuando la tanda está lista. */
    private static function returnToCounter(array &$session,float $at):void {
        if(($session['city_clock']['timeline_version']??0)!==2||($session['staff']??null)!=='shared')return;
        if(ShopSimulation::location($session['worker']??null,$at)==='bakery')ShopSimulation::move($session,'shop',$at);
    }
    private static function apply(array &$session,EconomicEngine $game,float $delta,bool $progressPrinting):void {
        $session['city_clock']['minutes']+=$delta;
        if(isset($session['printing']))PrintLevel::advanceMinutes($session['printing'],$delta,$progressPrinting);
        if(!empty($session['bakery_job'])){
            if(isset($session['bakery_paused_at'])){$session['bakery_job']['start_at']+=$delta;$session['bakery_job']['finish_at']+=$delta;}
            elseif($session['city_clock']['minutes'] >= $session['bakery_job']['finish_at']){
                $job=$session['bakery_job'];$game->finishProduction('finish-'.$job['id'],$job['id']);$session['bakery_last_job']=$job;unset($session['bakery_job']);
                self::returnToCounter($session,(float)$job['finish_at']/10);
            }
        }
        self::mirror($session);
    }
    public static function speed(array &$session,int $speed):void {
        if(!in_array($speed,[0,1,60,600,3600],true))throw new DomainException('Elegí una velocidad válida.');
        if(!isset($session['city_clock']))throw new DomainException('Falta el reloj de la ciudad.');$session['city_clock']['speed']=$speed;self::mirror($session);
    }
}
