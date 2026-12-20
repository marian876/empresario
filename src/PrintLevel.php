<?php
declare(strict_types=1);
namespace BusinessTycoon;
use DomainException;
require_once __DIR__.'/BusinessFinance.php';

/** Segundo negocio: importes ficticios, tiempo acelerado y costos en guaraníes. */
final class PrintLevel
{
    public static function printers(): array{return [
        'mini'=>['name'=>'Bambu Lab A1 mini','price'=>2000000,'volume'=>[180,180,180]],
        'a1'=>['name'=>'Bambu Lab A1','price'=>3000000,'volume'=>[256,256,256]],
        'a2l'=>['name'=>'Bambu Lab A2L','price'=>4500000,'volume'=>[330,320,325]],
    ];}
    public static function filaments(): array{return [
        'pla_basic'=>['name'=>'Bambu PLA Basic','price'=>170000,'quality'=>'estándar'],
        'pla_matte'=>['name'=>'Bambu PLA Matte','price'=>200000,'quality'=>'acabado mate'],
        'pla_silk'=>['name'=>'Bambu PLA Silk+','price'=>230000,'quality'=>'acabado brillante','colors'=>['blanco','rojo','azul','verde']],
        'petg_hf'=>['name'=>'Bambu PETG HF','price'=>210000,'quality'=>'resistente'],
    ];}
    public static function colors():array{return ['negro'=>'Negro','blanco'=>'Blanco','rojo'=>'Rojo','azul'=>'Azul','verde'=>'Verde','amarillo'=>'Amarillo'];}
    public static function accessories():array{return [
        'rings'=>['name'=>'Argollas de llavero','price'=>25000,'quantity'=>25],
        'magnets'=>['name'=>'Imanes','price'=>30000,'quantity'=>20],
        'ams'=>['name'=>'AMS lite','price'=>1200000,'quantity'=>1],
    ];}
    public static function fresh(float $now, int $cash=0):array{return ['funding_version'=>2,'rent'=>['monthly'=>BusinessFinance::RENT,'next_due'=>480.0+BusinessFinance::MONTH,'arrears'=>0,'accrued'=>0,'paid'=>0],'cash'=>$cash,'printer'=>null,'stock'=>[],'accessories'=>[],'clock'=>480.0,'at'=>$now,'speed'=>60,'job'=>null,'completed'=>[],'sold'=>0,'income'=>0,'profit'=>0,'events'=>[],'seq'=>0,'condition'=>100,'worker_hired'=>false,'quote'=>null];}
    public static function advance(array &$s,float $now):void {
        $elapsed=max(0,$now-$s['at'])*$s['speed']/60;$s['at']=$now;self::advanceMinutes($s,$elapsed);
    }
    /** Recibe tiempo de la ciudad; durante una reparación la impresora no imprime. */
    public static function advanceMinutes(array &$s,float $elapsed,bool $progressPrinting=true):void {
        $elapsed=max(0,$elapsed);$s['clock']+=$elapsed;BusinessFinance::initRent($s);BusinessFinance::settle($s);
        if(!$progressPrinting || empty($s['job']) || $s['job']['status']!=='printing')return;
        $job=&$s['job'];$before=$job['progress'];$after=min($job['minutes'],$before+$elapsed);
        if($job['incident'] && !$job['incident_done'] && $after >= $job['minutes']/2){$job['progress']=$job['minutes']/2;$job['status']='problem';return;}
        $job['progress']=$after;
        if($after >= $job['minutes']){
            $count=$job['pieces']??1;$base=intdiv($job['cost'],$count);$residue=$job['cost']%$count;
            for($i=0;$i<$count;$i++)$s['completed'][]=['name'=>$job['name'],'url'=>$job['url'],'cost'=>$base+($i<$residue?1:0),'price'=>$job['price'],'filament'=>$job['filament'],'mode'=>$job['mode']??'standard','license'=>$job['license'],'maker_cover'=>$job['maker_cover']??'','maker_profile'=>$job['maker_profile']??'','model3d'=>$job['model3d']??null,'sold'=>false];
            $s['condition']=max(0,$s['condition']-(int)ceil($job['minutes']/120));
            $s['events'][]='Impresión terminada: '.$job['name'];$job['status']='done';
        }
    }
    private static function spend(array &$s,int $amount):void {if($amount<0||$s['cash']<$amount)throw new DomainException('No hay dinero suficiente para esta operación.');$s['cash']-=$amount;}
    public static function purchasePrinter(array &$s,string $key):void {
        $options=self::printers();if(!isset($options[$key]))throw new DomainException('Elegí una impresora disponible.');
        if($s['printer'])throw new DomainException('Ya compraste una impresora para este taller.');self::spend($s,$options[$key]['price']);$s['printer']=$key;$s['events'][]='Compra de '.$options[$key]['name'];
    }
    public static function purchaseFilament(array &$s,string $type,string $color):void {
        $options=self::filaments();if(!isset($options[$type],self::colors()[$color])||(isset($options[$type]['colors'])&&!in_array($color,$options[$type]['colors'],true)))throw new DomainException('Elegí un filamento y color válidos.');
        self::spend($s,$options[$type]['price']);$id=$type.':'.$color;$old=$s['stock'][$id]??['grams'=>0,'value'=>0];$old['grams']+=1000;$old['value']+=$options[$type]['price'];$s['stock'][$id]=$old;$s['quote']=null;$s['events'][]='Compra de '.$options[$type]['name'].' '.$color.' (1 kg)';
    }
    public static function purchaseAccessory(array &$s,string $key):void {
        $options=self::accessories();if(!isset($options[$key]))throw new DomainException('Elegí un accesorio válido.');
        if($key==='ams'&&!empty($s['accessories']['ams']['qty']))throw new DomainException('Ya tenés AMS lite.');
        self::spend($s,$options[$key]['price']);$old=$s['accessories'][$key]??['qty'=>0,'value'=>0];$old['qty']+=$options[$key]['quantity'];$old['value']+=$options[$key]['price'];$s['accessories'][$key]=$old;$s['quote']=null;$s['events'][]='Compra de '.$options[$key]['name'];
    }
    private static function num(mixed $x,float $min,float $max,string $label):float {
        if(!is_scalar($x)||!is_numeric($x)||!is_finite((float)$x)||$x<$min||$x>$max)throw new DomainException('Revisá '.$label.'.');return (float)$x;
    }
    public static function quote(array $s,array $data):array {
        if(!$s['printer'])throw new DomainException('Primero comprá una impresora.');
        $name=trim((string)($data['name']??''));if(mb_strlen($name)<2||mb_strlen($name)>80)throw new DomainException('Escribí el nombre del modelo.');
        $url=trim((string)($data['url']??''));$parts=parse_url($url);
        if(!$parts || ($parts['scheme']??'')!=='https' || !in_array(strtolower($parts['host']??''),['makerworld.com','www.makerworld.com'],true) || !preg_match('~^/(?:[a-z]{2}(?:-[a-z]{2})?/)?models/[0-9]+(?:[-/]|$)~i',$parts['path']??'') || isset($parts['user'])||isset($parts['pass']))throw new DomainException('Pegá un enlace HTTPS de una página de modelo de MakerWorld.');
        $filament=(string)($data['filament']??'');$stock=$s['stock'][$filament]??null;
        $grams=self::num($data['grams']??null,.01,20000,'los gramos de filamento');
        if(!$stock||$stock['grams']<$grams)throw new DomainException('No hay suficientes gramos del filamento y color elegidos.');
        $material=(int)round($grams*$stock['value']/$stock['grams']);$used=[$filament];
        $filament2=$filament3=$filament4='';$grams2=$grams3=$grams4=0.0;$material2=$material3=$material4=0;
        for($n=2;$n<=4;$n++){
            ${'filament'.$n}=(string)($data['filament'.$n]??'');$id=${'filament'.$n};
            if($id===''){if(is_numeric($data['grams'.$n]??null)&&(float)$data['grams'.$n]>0)throw new DomainException('Elegí la bobina para el color '.$n.'.');continue;}
            if(empty($s['accessories']['ams']['qty']))throw new DomainException('Para usar varios colores necesitás comprar AMS lite.');
            if(in_array($id,$used,true))throw new DomainException('Elegí una bobina diferente para cada color.');$used[]=$id;
            $stockN=$s['stock'][$id]??null;${'grams'.$n}=self::num($data['grams'.$n]??null,.01,20000,'los gramos del color '.$n);
            if(!$stockN||$stockN['grams']<${'grams'.$n})throw new DomainException('No hay suficientes gramos del color '.$n.'.');
            ${'material'.$n}=(int)round(${'grams'.$n}*$stockN['value']/$stockN['grams']);
        }
        $hours=self::num($data['hours']??null,1/3600,1000,'las horas de impresión');
        $mode=(string)($data['mode']??'');if(!in_array($mode,['standard','personal'],true))throw new DomainException('Elegí si es estándar o personalizado.');
        $accessory=(string)($data['accessory']??'none');if(!in_array($accessory,['none','rings','magnets'],true))throw new DomainException('Elegí un accesorio válido.');
        if($accessory!=='none'&&($s['accessories'][$accessory]['qty']??0)<1)throw new DomainException('Comprá el accesorio antes de calcular.');
        $pieces=(int)self::num($data['pieces']??1,1,100,'la cantidad de piezas de la placa');
        if((float)($data['pieces']??1)!==$pieces*1.0)throw new DomainException('La cantidad de piezas debe ser entera.');
        $price=(int)self::num($data['price']??null,1,10000000,'el precio');
        $license=(string)($data['license']??'');if(!in_array($license,['personal','commercial'],true))throw new DomainException('Indicá lo que permite la licencia del diseño.');
        if($accessory!=='none'&&$s['accessories'][$accessory]['qty']<$pieces)throw new DomainException('No hay suficientes accesorios para todas las piezas.');
        $extra=$accessory==='none'?0:(int)round($pieces*$s['accessories'][$accessory]['value']/$s['accessories'][$accessory]['qty']);
        $electricity=(int)round($hours*.15*600);$labor=($mode==='personal'?22500:7500)*$pieces;$packaging=2000*$pieces;
        $depreciation=(int)round((self::printers()[$s['printer']]['price']+(count($used)>1?self::accessories()['ams']['price']:0))*$hours/3000);
        $total=$material+$material2+$material3+$material4+$extra+$electricity+$labor+$packaging+$depreciation;$fee=(int)round($price*.05);
        $investment=self::printers()[$s['printer']]['price']+(!empty($s['accessories']['ams']['qty'])?self::accessories()['ams']['price']:0);
        $unitCost=(int)ceil($total/$pieces);
        $result=compact('name','url','filament','grams','filament2','grams2','material2','filament3','grams3','material3','filament4','grams4','material4','hours','mode','accessory','price','license','material','extra','electricity','labor','packaging','depreciation','total','fee','investment','pieces','unitCost')+['profit'=>$price-$fee-$unitCost];
        $cover=(string)($data['maker_cover']??'');if($cover!==''){
            if(!class_exists(MakerWorld::class)||!MakerWorld::imageUrl($cover))throw new DomainException('La vista previa del modelo no es válida.');
            $result['maker_cover']=$cover;
            $profile=trim((string)($data['maker_profile']??''));if($profile!=='')$result['maker_profile']=mb_substr($profile,0,220);
        }
        $profileId=(string)($data['maker_profile_id']??'');$plate=$data['maker_plate']??null;
        if($profileId!=='' || $plate!==null && $plate!==''){
            if(!preg_match('/^[1-9][0-9]{0,18}$/D',$profileId)||!is_numeric($plate)||(int)$plate<1||(int)$plate>999||(string)(int)$plate!==(string)$plate)throw new DomainException('Volvé a elegir un perfil válido.');
            $result['maker_profile_id']=$profileId;$result['maker_plate']=(int)$plate;
        }
        $model=$s['model3d']??null;
        if(is_array($model) && class_exists(MakerWorld::class) && ($model['model_id']??'')===MakerWorld::modelId($url)){
            $sameProfile=!isset($model['profile_id']) || (($model['profile_id']??'')===$profileId && ($model['plate']??null)===(int)$plate);
            if($sameProfile)$result['model3d']=$model;
        }
        return $result;
    }
    public static function staff(array &$s,bool $hired):void {
        if(!$hired && in_array($s['job']['status']??'', ['printing','problem'],true))throw new DomainException('Esperá a que termine la impresión antes de cambiar el equipo.');
        $s['worker_hired']=$hired;$s['events'][]=$hired?'Personal contratado para el taller':'Personal del taller retirado';
    }
    public static function begin(array &$s,array $q):void {
        if(!empty($s['job'])&&in_array($s['job']['status'],['printing','problem'],true))throw new DomainException('La impresora está ocupada.');
        if(empty($s['worker_hired']))throw new DomainException('Primero contratá a la persona que prepara la impresión en el taller.');
        $current=self::quote($s,$q);$old=$q;unset($old['dim'],$old['width'],$old['depth'],$old['height']);if(array_intersect_key($current,$old)!=$old)throw new DomainException('Los datos o los costos cambiaron. Calculá nuevamente.');$q=$current;
        $cash=$q['electricity']+$q['labor']+$q['packaging'];if($s['cash']<$cash)throw new DomainException('No hay dinero suficiente para preparar la impresión.');
        $s['cash']-=$cash;$stock=&$s['stock'][$q['filament']];$stock['grams']-=$q['grams'];$stock['value']-=$q['material'];
        for($n=2;$n<=4;$n++)if($q['filament'.$n]!==''){$extraStock=&$s['stock'][$q['filament'.$n]];$extraStock['grams']-=$q['grams'.$n];$extraStock['value']-=$q['material'.$n];unset($extraStock);}
        if($q['accessory']!=='none'){$item=&$s['accessories'][$q['accessory']];$item['qty']-=$q['pieces'];$item['value']-=$q['extra'];}
        $s['seq']++;$incidents=[1=>'adhesion',3=>'clog',5=>'wet'];$incident=$incidents[(($s['seq']-1)%6)+1]??($s['condition']<35?'clog':null);
        $s['job']=['name'=>$q['name'],'url'=>$q['url'],'filament'=>$q['filament'],'license'=>$q['license'],'price'=>$q['price'],'mode'=>$q['mode'],'cost'=>$q['total'],'pieces'=>$q['pieces'],'maker_cover'=>$q['maker_cover']??'', 'maker_profile'=>$q['maker_profile']??'', 'model3d'=>$q['model3d']??null, 'minutes'=>$q['hours']*60,'progress'=>0.0,'status'=>'printing','incident'=>$incident,'incident_done'=>false];
        $s['quote']=null;$s['events'][]='Comenzó la impresión de '.$q['name'];
    }
    public static function incidents():array{return [
        'adhesion'=>['name'=>'La primera capa se despega','question'=>'¿Qué conviene revisar primero?','correct'=>'clean','answers'=>['clean'=>'Limpiar la placa y revisar la primera capa','hot'=>'Tocar la boquilla caliente','ignore'=>'Ignorar el problema'], 'cost'=>4000,'minutes'=>15,'explanation'=>'Una placa limpia y la revisión de la primera capa ayudan a la adhesión. Esperá a que se enfríe antes de manipularla.'],
        'clog'=>['name'=>'El filamento no sale de forma uniforme','question'=>'¿Qué conviene hacer?','correct'=>'pause','answers'=>['pause'=>'Pausar y seguir la guía de obstrucción para el modelo','force'=>'Forzar el mecanismo con la mano','ignore'=>'Seguir imprimiendo sin revisar'], 'cost'=>12000,'minutes'=>30,'explanation'=>'Pausá y consultá el procedimiento del fabricante; las partes calientes requieren cuidado.'],
        'wet'=>['name'=>'El filamento presenta humedad','question'=>'¿Qué puede ayudar?','correct'=>'dry','answers'=>['dry'=>'Secar según la ficha del material y comprobarlo','water'=>'Mojar el filamento','ignore'=>'Ignorar el problema'], 'cost'=>5000,'minutes'=>45,'explanation'=>'La humedad puede afectar el acabado; usá la temperatura y el tiempo indicados para ese material.'],
    ];}
    public static function solve(array &$s,string $choice,bool $advanceClock=true):bool {
        if(($s['job']['status']??'')!=='problem')throw new DomainException('No hay un problema pendiente.');
        $incident=self::incidents()[$s['job']['incident']];
        if(!array_key_exists($choice,$incident['answers']))throw new DomainException('Elegí una respuesta.');
        if($choice!==$incident['correct']){if($advanceClock){$s['clock']+=10;BusinessFinance::settle($s);}$s['events'][]='Intento incorrecto: '.$incident['name'];return false;}
        self::spend($s,$incident['cost']);$s['profit']-=$incident['cost'];if($advanceClock){$s['clock']+=$incident['minutes'];BusinessFinance::settle($s);}$s['job']['incident_done']=true;$s['job']['status']='printing';$s['events'][]='Resolviste: '.$incident['name'];return true;
    }
    public static function maintain(array &$s,bool $advanceClock=true):void {
        if(!$s['printer'])throw new DomainException('Necesitás una impresora.');
        if(in_array($s['job']['status']??'', ['printing','problem'],true))throw new DomainException('Terminá o resolvé la impresión antes del mantenimiento.');
        self::spend($s,15000);$s['profit']-=15000;$s['condition']=min(100,$s['condition']+30);if($advanceClock){$s['clock']+=20;BusinessFinance::settle($s);}$s['events'][]='Mantenimiento preventivo';
    }
    public static function sell(array &$s,int $index,?int $price=null):bool {
        if(!isset($s['completed'][$index])||$s['completed'][$index]['sold'])throw new DomainException('Elegí una pieza terminada disponible.');
        $p=&$s['completed'][$index];if($p['license']!=='commercial')throw new DomainException('La licencia indicada no autoriza vender este diseño. Revisala en MakerWorld.');
        $price=$price??$p['price'];if($price<1||$price>10000000)throw new DomainException('Ingresá un precio válido.');$p['price']=$price;
        $factor=str_starts_with($p['filament'],'pla_silk:')?1.65:(str_starts_with($p['filament'],'petg_hf:')?1.55:(str_starts_with($p['filament'],'pla_matte:')?1.5:1.4));
        $reference=(int)round($p['cost']*$factor)+(($p['mode']??'standard')==='personal'?5000:0);
        if($price>(int)round($reference*1.4)){$s['events'][]='Precio demasiado alto para '.$p['name'].'; sin venta';return false;}
        $fee=(int)round($price*.05);$s['cash']+=$price-$fee;$s['income']+=$price;$s['profit']+=$price-$fee-$p['cost'];$s['sold']++;$p['sold']=true;$s['events'][]='Venta de '.$p['name'];BusinessFinance::settle($s);return true;
    }
}
