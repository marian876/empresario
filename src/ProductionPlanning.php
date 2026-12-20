<?php
declare(strict_types=1);
namespace BusinessTycoon;

use DomainException;
require_once __DIR__.'/OvenDepreciation.php';

/** Datos de la estimación que debe revisarse antes de preparar un lote. */
final class ProductionPlanning
{
    public static function describe(array $plan, array $catalog, array $ovens, array $state): array
    {
        $recipe=$plan['recipe']??'standard';
        $oven=$plan['oven']??'';
        $staff=$plan['staff']??'shared';$staffOptions=GameConfig::staffOptions();
        if(!isset($staffOptions[$staff]))throw new DomainException('Elegí un equipo válido.');
        $method=$plan['method']??'manual';$methods=GameConfig::methods();if(!isset($methods[$method]))throw new DomainException('Elegí un método de preparación válido.');
        $tools=['scale'=>!empty($plan['use_scale']),'spatula'=>!empty($plan['use_spatula']),'mitts'=>!empty($plan['use_mitts'])];
        $minutes=$methods[$method]['minutes']+($tools['spatula']?0:15)+($tools['mitts']?0:20);$productionLabor=$minutes*400;$salesLabor=$staffOptions[$staff]['sales'];
        $openings=(int)ceil(10/$staffOptions[$staff]['capacity']);
        if(!in_array($recipe,['standard','legacy'],true)||!isset($ovens[$oven]))throw new DomainException('Elegí una combinación válida en la planilla.');
        $rows=[];$choices=[];$available=true;
        foreach($catalog as $category=>$group){
            $choice=$plan[$category]??'';
            if(!isset($group['options'][$choice]))throw new DomainException('Elegí una combinación válida en la planilla.');
            $choices[$category]=$choice;
            $item=$group['options'][$choice];$rows[]=['name'=>$item['name'],'cost'=>$item['price']];
        }
        if($recipe==='legacy'){
            $stock=$state['materials']['Ingredientes']??['quantity'=>0,'value'=>0];
            $available=$stock['quantity']>=10;
            // Igual que el motor: proporción entera redondeada para el consumo de 10 unidades.
            $cost=0;
            if($available){$product=$stock['value']*10;$cost=intdiv($product,$stock['quantity']);if(($product%$stock['quantity'])>=intdiv($stock['quantity'],2)+($stock['quantity']%2))$cost++;}
            $rows=[['name'=>'Ingredientes anteriores · 10 unidades','cost'=>$cost],['name'=>'Sin ingrediente adicional','cost'=>0],['name'=>'Sin ingrediente adicional','cost'=>0]];
        }
        $costs=array_column($rows,'cost');$power=$ovens[$oven]['energy']+$methods[$method]['electricity'];$packaging=GameConfig::PACKAGING_PER_BATCH;$cleaning=GameConfig::CLEANING_PER_BATCH;$energy=$power+$packaging+$cleaning;
        $asset=['amount'=>$ovens[$oven]['price']];foreach($state['assets']??[] as $owned)if(($owned['asset']??'')===$ovens[$oven]['name']){$asset=$owned;break;}
        $depreciation=OvenDepreciation::quote($asset);
        // Se proyectan los utensilios necesarios o seleccionados, más todos los ya comprados.
        // El juego reparte la capacidad del equipamiento disponible entre las tandas.
        $equipmentDepreciation=[];$equipmentAssets=[];
        foreach(GameConfig::equipment() as $key=>$item){
            $owned=null;foreach($state['assets']??[] as $candidate)if(($candidate['asset']??'')===$item['name']){$owned=$candidate;break;}
            $included=$owned!==null || $item['required'] || $key===$methods[$method]['equipment'] || !empty($tools[$key]);
            $quote=OvenDepreciation::quote($owned??['amount'=>$item['price']],$item['life_batches']);
            if(!$included)$quote['amount']=0;
            $equipmentDepreciation[$key]=$quote+['name'=>$item['name'],'included'=>$included,'owned'=>$owned!==null];
            if($owned!==null)$equipmentAssets[$item['name']]=$quote['life'];
        }
        $equipmentAmounts=array_column($equipmentDepreciation,'amount');
        $signature=hash('sha256',json_encode([$recipe,$choices,$oven,$costs,$energy,$depreciation['base'],$depreciation['life'],$equipmentAmounts,$staff,$productionLabor,$salesLabor,$openings,$method,$tools],JSON_THROW_ON_ERROR));
        return compact('recipe','oven','choices','rows','costs','energy','power','packaging','cleaning','staff','method','tools','minutes','productionLabor','depreciation','equipmentDepreciation','equipmentAmounts','equipmentAssets','salesLabor','openings','available','signature');
    }

    public static function ready(array $description, ?array $worksheet): bool
    {
        if(!$description['available']||!$worksheet||empty($worksheet['validation']['valid'])||($worksheet['signature']??'')!==$description['signature'])return false;
        return WorksheetCalculator::validate($worksheet['formulae']??[],$description['costs'],$description['energy'],10,$description['productionLabor'],$description['salesLabor'],$description['openings'],$description['depreciation'],$description['equipmentAmounts'])['valid'];
    }
}
