<?php
declare(strict_types=1);
namespace BusinessTycoon;

use DomainException;

/** Pequeño evaluador de fórmulas aritméticas, sin ejecutar código del usuario. */
final class WorksheetCalculator
{
    private array $tokens=[];
    private int $position=0;
    private array $references=[];
    private int $depth=0;
    private function __construct(private array $cells) {}

    public static function evaluate(string $formula, array $cells): array
    {
        $formula=mb_strtoupper(trim($formula),'UTF-8');
        if (strlen($formula)>150 || !str_starts_with($formula,'=')) throw new DomainException('Comenzá la fórmula con =.');
        $expression=substr($formula,1);$tokens=[];$offset=0;
        while ($offset<strlen($expression)) {
            if (!preg_match('/\G\s*(\$?[A-Z]+\$?[0-9]+|SUMA|SUM|[0-9]+(?:\.[0-9]+)?|[()+*\/:;\-])\s*/A', $expression, $match, 0, $offset)) throw new DomainException('La fórmula contiene un símbolo o función que todavía no se admite.');
            $tokens[]=str_replace('$','',$match[1]);$offset+=strlen($match[0]);
            if(count($tokens)>80) throw new DomainException('La fórmula es demasiado larga.');
        }
        $parser=new self($cells);$parser->tokens=$tokens;$value=$parser->expression();
        if($parser->position!==count($tokens) || !is_finite($value)) throw new DomainException('Revisá la estructura de la fórmula.');
        $refs=array_keys($parser->references);sort($refs);
        return ['value'=>$value,'references'=>$refs];
    }
    private function peek(): ?string { return $this->tokens[$this->position]??null; }
    private function take(string $token): bool { if($this->peek()!==$token)return false;$this->position++;return true; }
    private function expression(): float
    {
        $value=$this->term();while(in_array($this->peek(),['+','-'],true)){$op=$this->tokens[$this->position++];$rhs=$this->term();$value=$op==='+'?$value+$rhs:$value-$rhs;}return $value;
    }
    private function term(): float
    {
        $value=$this->factor();while(in_array($this->peek(),['*','/'],true)){$op=$this->tokens[$this->position++];$rhs=$this->factor();if($op==='/'&&$rhs==0.0)throw new DomainException('No se puede dividir entre cero.');$value=$op==='*'?$value*$rhs:$value/$rhs;}return $value;
    }
    private function factor(): float
    {
        if(++$this->depth>20)throw new DomainException('La fórmula tiene demasiados paréntesis.');
        try {
            if($this->take('-'))return -$this->factor();
            if($this->take('+'))return $this->factor();
            if($this->take('(')){$v=$this->expression();if(!$this->take(')'))throw new DomainException('Falta cerrar un paréntesis.');return $v;}
            $token=$this->tokens[$this->position++]??null;
            if($token===null)throw new DomainException('La fórmula está incompleta.');
            if(is_numeric($token))return (float)$token;
            if(in_array($token,['SUMA','SUM'],true))return $this->sum();
            if(preg_match('/^B(?:[2-9]|1[0-9]|2[0-6])$/',$token))return $this->cell($token);
            throw new DomainException('Usá las celdas de la columna B que aparecen en la planilla.');
        } finally {$this->depth--;}
    }
    private function cell(string $address): float
    {
        if(!array_key_exists($address,$this->cells))throw new DomainException('La celda '.$address.' todavía no tiene un resultado válido.');
        $this->references[$address]=true;return (float)$this->cells[$address];
    }
    private function sum(): float
    {
        if(!$this->take('('))throw new DomainException('Escribí un paréntesis después de SUMA.');
        $sum=0.0;
        do {
            $start=$this->peek();
            if($start!==null && preg_match('/^B(?:[2-9]|1[0-9]|2[0-6])$/',$start) && ($this->tokens[$this->position+1]??null)===':'){
                $this->position+=2;$end=$this->tokens[$this->position++]??'';
                if(!preg_match('/^B(?:[2-9]|1[0-9]|2[0-6])$/',$end) || (int)substr($end,1)<(int)substr($start,1))throw new DomainException('Revisá el rango de celdas de SUMA.');
                for($row=(int)substr($start,1);$row<=(int)substr($end,1);$row++)$sum+=$this->cell('B'.$row);
            }else $sum+=$this->expression();
        }while($this->take(';'));
        if(!$this->take(')'))throw new DomainException('Revisá el cierre de SUMA.');
        return $sum;
    }
    public static function validate(array $formulae, array $costs, int $indirect, int $units, int $productionLabor=0, ?int $salesLabor=null, int $openings=1, ?array $depreciation=null, ?array $equipmentAmounts=null): array
    {
        if(count($costs)!==3 || $units<=0 || $productionLabor<0 || ($salesLabor!==null && ($salesLabor<0 || $openings<=0)))throw new DomainException('Los datos del lote no están completos.');
        $cells=['B2'=>$costs[0],'B3'=>$costs[1],'B4'=>$costs[2],'B6'=>$indirect,'B7'=>$productionLabor,'B9'=>$units];
        $equipmentTotal=$equipmentAmounts===null?0:(array_is_list($equipmentAmounts)?array_sum($equipmentAmounts):(int)$equipmentAmounts['total']);
        $total=array_sum($costs)+$indirect+$productionLabor+(int)($depreciation['amount']??0)+$equipmentTotal;
        $targets=['B5'=>['B2','B3','B4'],'B8'=>['B5','B6','B7'],'B10'=>['B8','B9']];
        $expected=['B5'=>array_sum($costs),'B8'=>$total,'B10'=>$total/$units];
        if($depreciation!==null){
            if(isset($depreciation['base'],$depreciation['life'])){
                $cells['B16']=$depreciation['base'];$cells['B17']=$depreciation['life'];
                // Evaluar la fórmula de depreciación antes de la fórmula del costo.
                $targets=['B5'=>$targets['B5'],'B15'=>['B16','B17'],'B8'=>['B5','B6','B7','B15'],'B10'=>$targets['B10']];
                $expected['B15']=$depreciation['amount'];
            } else {$cells['B15']=$depreciation['amount'];$targets['B8'][]='B15';}
        }
        if($equipmentAmounts!==null){
            if(array_is_list($equipmentAmounts)){
                if(count($equipmentAmounts)!==8)throw new DomainException('Los datos de equipos no están completos.');
                $refs=[];foreach($equipmentAmounts as $i=>$amount){$cell='B'.(19+$i);$cells[$cell]=$amount;$refs[]=$cell;}
                $targets=array_slice($targets,0,2,true)+['B18'=>$refs]+array_slice($targets,2,null,true);
                $expected['B18']=$equipmentTotal;
            }else $cells['B18']=$equipmentTotal;
            $targets['B8'][]='B18';
        }
        if($salesLabor!==null){
            $cells['B11']=$salesLabor;$cells['B12']=$openings;
            $targets['B13']=['B8','B11','B12'];$targets['B14']=['B13','B9'];
            $expected['B13']=$total+$salesLabor*$openings;$expected['B14']=$expected['B13']/$units;
        }
        $results=[];$errors=[];
        foreach($targets as $cell=>$refs){
            try {
                $value=self::evaluate((string)($formulae[$cell]??''),$cells);sort($refs);
                if($value['references']!==$refs)throw new DomainException('Revisá qué celdas utilizaste.');
                if(abs($value['value']-$expected[$cell])>0.000001)throw new DomainException('El resultado no coincide; revisá la operación.');
                $cells[$cell]=$value['value'];$results[$cell]=$value['value'];
            }catch(DomainException $e){$errors[$cell]=$e->getMessage();}
        }
        return ['valid'=>!$errors,'errors'=>$errors,'results'=>$results];
    }
    /** Planilla de estimación en bloques: depreciaciones (2 a 13), ingredientes y adicionales (14 a 18), mano de obra (19), costo de la tanda (20 a 22) y venta (23 a 26). */
    public static function validatePlan(array $formulae, array $description): array
    {
        $d=$description['depreciation'];$amounts=$description['equipmentAmounts'];
        if(count($amounts)!==8)throw new DomainException('Los datos de equipos no están completos.');
        $cells=['B2'=>$d['base'],'B3'=>$d['life'],'B14'=>$description['costs'][0],'B15'=>$description['costs'][1],'B16'=>$description['costs'][2],
            'B18'=>$description['energy'],'B19'=>$description['productionLabor'],
            'B21'=>10,'B23'=>$description['salesLabor'],'B24'=>$description['openings']];
        $equipmentRefs=[];foreach(array_values($amounts) as $i=>$amount){$ref='B'.(5+$i);$cells[$ref]=$amount;$equipmentRefs[]=$ref;}
        $total=array_sum($description['costs'])+$description['energy']+$description['productionLabor']+$d['amount']+array_sum($amounts);
        $targets=[
            'B4'=>[['B2','B3'],$d['amount']],
            'B13'=>[$equipmentRefs,array_sum($amounts)],
            'B17'=>[['B14','B15','B16'],array_sum($description['costs'])],
            'B20'=>[['B4','B13','B17','B18','B19'],$total],
            'B22'=>[['B20','B21'],$total/10],
            'B25'=>[['B20','B23','B24'],$total+$description['salesLabor']*$description['openings']],
            'B26'=>[['B25','B21'],($total+$description['salesLabor']*$description['openings'])/10],
        ];
        $results=[];$errors=[];
        foreach($targets as $cell=>[$refs,$expected]){
            try{
                $value=self::evaluate((string)($formulae[$cell]??''),$cells);sort($refs);
                if($value['references']!==$refs)throw new DomainException('Revisá qué celdas utilizaste.');
                if(abs($value['value']-$expected)>0.000001)throw new DomainException('El resultado no coincide; revisá la operación.');
                $cells[$cell]=$value['value'];$results[$cell]=$value['value'];
            }catch(DomainException $e){$errors[$cell]=$e->getMessage();}
        }
        return ['valid'=>!$errors,'errors'=>$errors,'results'=>$results];
    }

    /** Lleva fórmulas guardadas a otro orden de filas. Un rango que queda separado se parte en varios, unidos con punto y coma. */
    public static function reorder(array $formulae, array $rows): array
    {
        $new=[];
        foreach($formulae as $cell=>$formula){
            if(!is_string($formula))continue;
            $row=(int)substr((string)$cell,1);
            $new['B'.($rows[$row]??$row)]=preg_replace_callback('/(?<![A-Za-z0-9_])(\$?[Bb]\$?)([0-9]+)(?:(\s*:\s*)(\$?[Bb]\$?)([0-9]+))?(?![0-9])/u',static function(array $m)use($rows):string{
                $at=static fn(string $row):int=>$rows[(int)$row]??(int)$row;
                if(!isset($m[5]))return $m[1].$at($m[2]);
                if((int)$m[2]>(int)$m[5]||(int)$m[5]>26)return $m[0];
                $targets=array_map(static fn(int $row):int=>$rows[$row]??$row,range((int)$m[2],(int)$m[5]));sort($targets);
                $runs=[];foreach($targets as $row){$last=array_key_last($runs);if($last!==null&&$runs[$last][1]===$row-1)$runs[$last][1]=$row;else $runs[]=[$row,$row];}
                return implode(';',array_map(static fn(array $run):string=>$run[0]===$run[1]?'B'.$run[0]:'B'.$run[0].':B'.$run[1],$runs));
            },$formula);
        }
        return $new;
    }

    public static function migrateActual(?array $worksheet): ?array
    {
        if(!$worksheet || ($worksheet['layout']??1)===3)return $worksheet;
        if(($worksheet['layout']??1)===2){
            $worksheet['formulae']=self::reorder($worksheet['formulae']??[],[2=>4,3=>5,4=>6,5=>7,6=>8,7=>9,8=>2,9=>3]);
            $worksheet['layout']=3;unset($worksheet['validation']);return $worksheet;
        }
        $map=['B5'=>'B5','B8'=>'B10','B9'=>'B11','B10'=>'B12','B15'=>'B8','B18'=>'B9'];$new=[];
        foreach(($worksheet['formulae']??[]) as $cell=>$formula){
            if(!isset($map[$cell])||!is_string($formula))continue;
            $new[$map[$cell]]=preg_replace_callback('/(?<![A-Za-z0-9_])(\$?[Bb]\$?)([0-9]+)(?![0-9])/u',static function($m)use($map){$key='B'.$m[2];return isset($map[$key])?$m[1].substr($map[$key],1):$m[0];},$formula);
        }
        $worksheet['legacy_formulae']=$worksheet['formulae']??[];$worksheet['formulae']=$new;$worksheet['layout']=2;
        return self::migrateActual($worksheet);
    }

    public static function validateActual(array $formulae, array $costs, int $indirect, int $units, int $labor, int $ovenDepreciation, int $equipmentDepreciation): array
    {
        if(count($costs)!==3||$units<=0)throw new DomainException('Los datos del lote no están completos.');
        $cells=['B2'=>$ovenDepreciation,'B3'=>$equipmentDepreciation,'B4'=>$costs[0],'B5'=>$costs[1],'B6'=>$costs[2],'B8'=>$indirect,'B9'=>$labor,'B11'=>$units];
        $total=array_sum($costs)+$indirect+$labor+$ovenDepreciation+$equipmentDepreciation;
        $targets=['B7'=>[['B4','B5','B6'],array_sum($costs)],'B10'=>[['B2','B3','B7','B8','B9'],$total],'B12'=>[['B10','B11'],$total/$units]];
        $results=[];$errors=[];foreach($targets as $cell=>[$refs,$expected]){
            try{$value=self::evaluate((string)($formulae[$cell]??''),$cells);sort($refs);
                if($value['references']!==$refs)throw new DomainException('Revisá qué celdas utilizaste.');
                if(abs($value['value']-$expected)>0.000001)throw new DomainException('El resultado no coincide; revisá la operación.');
                $cells[$cell]=$value['value'];$results[$cell]=$value['value'];
            }catch(DomainException $e){$errors[$cell]=$e->getMessage();}
        }return ['valid'=>!$errors,'errors'=>$errors,'results'=>$results];
    }

}
