<?php
declare(strict_types=1);
namespace BusinessTycoon;

/** Campos de la partida que se comparten entre dispositivos del mismo alumno. */
final class GameProgress
{
    private const KEYS=['avatar','onboarding','game','oven','level','printing','bakery_paused_at','city_clock','bakery_clock','bakery_job','equipment','shopping_cart','cart_receipts','manager','staff','worker','shop_cycle','feedback','market_history','worksheet_practice','cost_plan','plan_worksheet','shopping_plan','concept_quiz'];
    public static function extract(array $session): array
    {
        return array_intersect_key($session,array_flip(self::KEYS));
    }
    public static function restore(array &$session,array $payload): void
    {
        foreach(self::KEYS as $key){unset($session[$key]);if(array_key_exists($key,$payload))$session[$key]=$payload[$key];}
    }
    public static function summarize(array $payload,array $catalog,array $ovens): array
    {
        // El avatar viaja en el resumen: así los compañeros lo ven sin leer toda la partida.
        return self::business($payload,$catalog,$ovens)+(isset($payload['avatar'])?['avatar'=>$payload['avatar']]:[]);
    }
    private static function business(array $payload,array $catalog,array $ovens): array
    {
        $game=$payload['game']??null;
        if(!$game instanceof EconomicEngine)return ['cash'=>1000000,'income'=>0,'profit'=>0,'sold'=>0,'units'=>0,'batches'=>0,'worksheet'=>'pendiente','sales'=>[],'lots'=>[]];
        $state=$game->snapshot();$sold=0;$sales=[];$lots=[];
        foreach($state['events'] as $event){
            if($event['type']==='production'&&isset($state['lots'][$event['request_id']]))$lots[]=['id'=>$event['request_id'],'quantity'=>$event['result']['quantity'],'total_cost'=>$event['result']['total_cost'],'labor'=>$event['result']['labor_cost']??0,'preparation'=>$event['result']['preparation']??null,'materials'=>array_keys($event['result']['consumed'])];
            if($event['type']==='sale'){$sold+=$event['inputs']['quantity'];$sales[]=['lot'=>$event['inputs']['lotId'],'quantity'=>$event['inputs']['quantity'],'price'=>$event['inputs']['unitPrice'],'income'=>$event['result']['income'],'labor'=>$event['result']['labor_cost']??0];}
        }
        $default=GameConfig::defaultPlan();
        $description=ProductionPlanning::describe($payload['cost_plan']??$default,$catalog,$ovens,$state);
        $sheet=$payload['plan_worksheet']??null;
        $worksheet=ProductionPlanning::ready($description,$sheet)?'completa':($sheet?'por revisar':'pendiente');
        return ['cash'=>$state['cash'],'income'=>$state['income'],'profit'=>$state['profit'],'sold'=>$sold,'units'=>array_sum(array_column($state['lots'],'quantity')),'batches'=>count($lots),'bakery_job'=>$payload['bakery_job']??null,'worksheet'=>$worksheet,'level'=>$payload['level']??1,'printing'=>$payload['printing']??null,'manager'=>$payload['manager']??null,'staff'=>$payload['staff']??null,'feedback'=>$payload['feedback']??[],
            'unattended'=>array_sum(array_column($payload['market_history']??[],'unattended')),'no_stock'=>array_sum(array_column($payload['market_history']??[],'no_stock')),'sales'=>$sales,'lots'=>$lots];
    }
}
