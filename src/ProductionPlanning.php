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
        // La depreciación se mide por uso: solo se cargan los equipos con los que se prepara esta tanda.
        // Los comprados que no se usan conservan su valor y no encarecen las galletitas.
        $equipmentDepreciation=[];$equipmentAssets=[];
        foreach(GameConfig::equipment() as $key=>$item){
            $owned=null;foreach($state['assets']??[] as $candidate)if(($candidate['asset']??'')===$item['name']){$owned=$candidate;break;}
            $included=$item['required'] || $key===$methods[$method]['equipment'] || !empty($tools[$key]);
            $quote=OvenDepreciation::quote($owned??['amount'=>$item['price']],$item['life_batches']);
            if(!$included)$quote['amount']=0;
            $equipmentDepreciation[$key]=$quote+['name'=>$item['name'],'included'=>$included,'owned'=>$owned!==null];
            if($included&&$owned!==null)$equipmentAssets[$item['name']]=$quote['life'];
        }
        $equipmentAmounts=array_column($equipmentDepreciation,'amount');
        $signature=hash('sha256',json_encode([$recipe,$choices,$oven,$costs,$energy,$depreciation['base'],$depreciation['life'],$equipmentAmounts,$staff,$productionLabor,$salesLabor,$openings,$method,$tools],JSON_THROW_ON_ERROR));
        return compact('recipe','oven','choices','rows','costs','energy','power','packaging','cleaning','staff','method','tools','minutes','productionLabor','depreciation','equipmentDepreciation','equipmentAmounts','equipmentAssets','salesLabor','openings','available','signature');
    }

    /** Conserva fórmulas anteriores y traduce sus referencias al nuevo orden. */
    public static function migrateWorksheet(?array $worksheet, array $description): ?array
    {
        if(!$worksheet || ($worksheet['layout']??1)===3)return $worksheet;
        if(($worksheet['layout']??1)===2){
            $worksheet['formulae']=WorksheetCalculator::reorder($worksheet['formulae']??[],[2=>14,3=>15,4=>16,5=>17,6=>18,7=>19,8=>2,9=>3,10=>4,11=>5,12=>6,13=>7,14=>8,15=>9,16=>10,17=>11,18=>12,19=>13]);
            $worksheet['layout']=3;
            if(isset($worksheet['validation']))$worksheet['validation']=WorksheetCalculator::validatePlan($worksheet['formulae'],$description);
            return $worksheet;
        }
        $old=$worksheet['formulae']??[];
        $mapping=['B5'=>'B5','B8'=>'B20','B9'=>'B21','B10'=>'B22','B11'=>'B23','B12'=>'B24','B13'=>'B25','B14'=>'B26',
            'B15'=>'B10','B16'=>'B8','B17'=>'B9','B18'=>'B19','B19'=>'B11','B20'=>'B12','B21'=>'B13','B22'=>'B14','B23'=>'B15','B24'=>'B16','B25'=>'B17','B26'=>'B18'];
        $converted=[];
        foreach($old as $cell=>$formula){
            if(!isset($mapping[$cell])||!is_string($formula))continue;
            $converted[$mapping[$cell]]=preg_replace_callback('/(?<![A-Za-z0-9_])(\$?[Bb]\$?)([0-9]+)(?![0-9])/u',static function($m)use($mapping){
                $ref='B'.$m[2];if(!isset($mapping[$ref]))return $m[0];
                return $m[1].substr($mapping[$ref],1);
            },$formula);
        }
        $previousValid=!empty($worksheet['validation']['valid']) && WorksheetCalculator::validate($old,$description['costs'],$description['energy'],10,$description['productionLabor'],$description['salesLabor'],$description['openings'],$description['depreciation'],$description['equipmentAmounts'])['valid'];
        $worksheet['legacy_formulae']=$old;$worksheet['formulae']=$converted;$worksheet['layout']=2;
        unset($worksheet['validation']);
        if($previousValid)$worksheet['validation']=['valid'=>true];
        return self::migrateWorksheet($worksheet,$description);
    }

    public static function ready(array $description, ?array $worksheet): bool
    {
        $worksheet=self::migrateWorksheet($worksheet,$description);
        if(!$description['available']||!$worksheet||empty($worksheet['validation']['valid'])||($worksheet['signature']??'')!==$description['signature'])return false;
        return WorksheetCalculator::validatePlan($worksheet['formulae']??[],$description)['valid'];
    }
}
