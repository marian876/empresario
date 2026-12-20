<?php
declare(strict_types=1);
namespace BusinessTycoon;
require_once __DIR__.'/BakeryClock.php';

/** Gestiona la panadería del nivel 2 con la receta, personal y precio del alumno. */
final class BakeryManager
{
    public static function advance(array &$session,EconomicEngine $game,array $catalog,float $now):void
    {
        $manager=$session['manager']??null;
        if(empty($manager['enabled'])||$now<($manager['next']??0)||isset($session['bakery_paused_at']))return;
        $session['manager']['next']=$now+8;
        $plan=$session['cost_plan']??GameConfig::defaultPlan();
        if(($plan['recipe']??'standard')!=='standard'){$session['manager']['last']='La receta anterior requiere gestión manual.';return;}
        $state=$game->snapshot();$missing=[];$cost=0;
        foreach($catalog as $category=>$group){$key=$plan[$category]??'';if(!isset($group['options'][$key]))return;
            if(($state['materials'][$key]['quantity']??0)<1){$item=$group['options'][$key];$missing[$key]=$item;$cost+=$item['price'];}}
        if($missing){
            $fee=10000;$budget=(int)($manager['budget']??0);
            if($cost+$fee<=$budget&&$state['cash']>=$cost+$fee){
            $prefix='manager-'.bin2hex(random_bytes(10));
            foreach($missing as $key=>$item)$game->purchaseMaterial($prefix.'-'.$key,$key,1,$item['price']);
            $game->expense($prefix.'-fee','Gestión de compras',$fee);$session['manager']['budget']-=$cost+$fee;
            $session['manager']['last']='Repuso '.count($missing).' ingredientes y cobró G. 10.000 por la gestión.';return;
            }
        }
        if(!empty($session['bakery_job'])){$session['manager']['last']='La tanda sigue en preparación.';return;}
        if(!empty($session['shop_cycle']['open'])){$session['manager']['last']='El puesto está abierto; espera a que termine la atención.';return;}
        $staffKey=$session['staff']??'';$options=GameConfig::staffOptions();
        if(!isset($options[$staffKey])){$session['manager']['last']='Falta contratar personal para preparar y atender.';return;}
        $where=$staffKey==='shared'?ShopSimulation::location($session['worker']??null,$now):'separate';
        if($where==='moving'){$session['manager']['last']='La persona está caminando entre los locales.';return;}
        $lotId=null;foreach($state['lots'] as $id=>$lot)if($lot['quantity']>0){$lotId=$id;break;}
        if($lotId===null){
            if($missing){$session['manager']['last']='No hay saldo o presupuesto suficiente para reponer y pagar la gestión.';return;}
            if(empty($session['oven'])){$session['manager']['last']='Falta comprar un horno.';return;}
            $ovens=GameConfig::ovens();$ovenKey=$session['oven']??'basic';$oven=$ovens[$ovenKey]??$ovens['basic'];
            $description=ProductionPlanning::describe($plan,$catalog,$ovens,$state);
            if(!ProductionPlanning::ready($description,$session['plan_worksheet']??null)||$description['staff']!==$staffKey||$description['oven']!==$ovenKey){$session['manager']['last']='Revisá la planilla para la receta, el horno y el equipo contratados.';return;}
            $missingEquipment=GameConfig::missingEquipment($session['equipment']??[],$description['method'],$description['tools']);if($missingEquipment){$session['manager']['last']='Falta equipamiento: '.implode(', ',$missingEquipment).'.';return;}
            if($where==='shop'){ShopSimulation::move($session,'bakery',$now);$session['manager']['last']='Envió al trabajador a la cocina.';return;}
            if($state['cash']<$description['energy']+$description['productionLabor']){$session['manager']['last']='Falta dinero para la elaboración.';return;}
            $materials=[];foreach($description['choices'] as $choice)$materials[$choice]=1;
            $lotId='manager-'.bin2hex(random_bytes(10));BakeryClock::init($session,$now);
            $game->produce($lotId,'Galletitas',10,$materials,$description['energy'],null,$description['productionLabor'],true,['measured'=>$description['tools']['scale'],'method'=>$description['method'],'minutes'=>$description['minutes']],$oven['name'],$description['equipmentAssets']);BakeryClock::start($session,$lotId,$description['method'],$description['minutes']);
            $session['manager']['last']='Inició una tanda; estará disponible cuando termine la preparación.';return;
        }
        if($where==='bakery'){ShopSimulation::move($session,'shop',$now);$session['manager']['last']='Envió al trabajador al puesto.';return;}
        $production=null;foreach($state['events'] as $event)if($event['type']==='production'&&$event['request_id']===$lotId)$production=$event['result'];
        if(!$production){$session['manager']['last']='No se encontró la receta del lote.';return;}
        $price=(int)($manager['price']??18000);$quality=MarketRules::quality($production['consumed']);$demand=MarketRules::demand($price,$quality,(bool)($production['preparation']['measured']??false));
        if(!$demand['customers']){$session['manager']['last']='El precio no atrajo clientes; cambiá el precio del gerente.';return;}
        if($state['cash']<$options[$staffKey]['sales']){$session['manager']['last']='No hay dinero para abrir el puesto.';return;}
        $id='manager-'.bin2hex(random_bytes(10));$result=$game->openShop($id,$lotId,0,$price,$options[$staffKey]['sales']);
        $demand['potential_customers']=$demand['customers'];$demand['capacity']=$options[$staffKey]['capacity'];
        $session['market_history'][]=['lot_id'=>$lotId,'quality'=>$quality,'price'=>$price,'sold'=>0,'income'=>0,'cost'=>0,'labor'=>$result['labor_cost'],'demand'=>$demand,'processed'=>0,'unattended'=>0,'no_stock'=>0,'capacity_lost'=>0,'feedback'=>[]];
        $session['shop_cycle']=['id'=>$id,'open'=>true,'lot_id'=>$lotId,'price'=>$price,'quality'=>$quality,'demand'=>$demand,'capacity'=>$options[$staffKey]['capacity'],'potential'=>$demand['customers'],'processed'=>0,'sold'=>0,'unattended'=>0,'no_stock'=>0,'income'=>0,'cost'=>0,'events'=>[], 'next'=>$now+ShopSimulation::CUSTOMER_INTERVAL,'history_index'=>count($session['market_history'])-1];
        $session['manager']['last']='Abrió el puesto con el precio indicado.';
    }
}
