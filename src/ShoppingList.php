<?php
declare(strict_types=1);
namespace BusinessTycoon;

/** Compras pendientes para la combinación aprobada en la planilla de costos. */
final class ShoppingList
{
    /**
     * Última combinación guardada correctamente. Cambiar la simulación o comprar un equipo extra obliga
     * a guardar la planilla otra vez, pero no borra las compras que quedaron pendientes.
     */
    public static function savedPlan(array $session): ?array
    {
        if(isset($session['shopping_plan']))return $session['shopping_plan'];
        return !empty($session['plan_worksheet']['validation']['valid'])?($session['cost_plan']??GameConfig::defaultPlan()):null;
    }
    /** Devuelve null mientras la planilla no esté revisada: la lista sale de ella. */
    public static function build(array $session,array $description,bool $sheetReady,array $catalog,array $ovens,array $materials): ?array
    {
        if(!$sheetReady||$description['recipe']!=='standard')return null;
        $inCart=[];
        foreach($session['shopping_cart']['bakery']??[] as $line)$inCart[$line['type'].':'.$line['id']]=true;
        $items=[];
        $add=static function(string $type,string $id,string $name,int $price,string $place,bool $owned)use(&$items,$inCart):void{
            $status=$owned?'done':(isset($inCart[$type.':'.$id])?'cart':'pending');
            $items[]=compact('id','name','price','place','status');
        };
        $oven=$description['oven'];
        $add('oven',$oven,$ovens[$oven]['name'],$ovens[$oven]['price'],'equipment',($session['oven']??null)===$oven);
        $tool=GameConfig::methods()[$description['method']]['equipment'];
        foreach(GameConfig::equipment() as $key=>$item)
            if($item['required']||$key===$tool||!empty($description['tools'][$key]))
                $add('equipment',$key,$item['name'],$item['price'],'equipment',!empty($session['equipment'][$key]));
        foreach($description['choices'] as $category=>$key){
            $item=$catalog[$category]['options'][$key];
            $add('material',$key,$item['name'],$item['price'],'market',($materials[$key]['quantity']??0)>0);
        }
        $missing=array_filter($items,static fn($item)=>$item['status']!=='done');
        $owned=$session['oven']??null;
        return ['items'=>$items,'missing'=>count($missing),'total'=>array_sum(array_column($missing,'price')),
            'other_oven'=>$owned!==null&&$owned!==$oven?($ovens[$owned]['name']??null):null];
    }
}
