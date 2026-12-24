<?php
declare(strict_types=1);
require __DIR__ . '/../src/EconomicEngine.php';
require __DIR__ . '/../src/MarketRules.php';
require __DIR__ . '/../src/WorksheetCalculator.php';
require __DIR__ . '/../src/ProductionPlanning.php';
require __DIR__ . '/../src/GameStore.php';
require __DIR__ . '/../src/GameProgress.php';
require __DIR__ . '/../src/GameConfig.php';
require __DIR__ . '/../src/ShopSimulation.php';
require __DIR__ . '/../src/BakeryPause.php';
require __DIR__ . '/../src/BakeryManager.php';
require_once __DIR__ . '/../src/PrintLevel.php';
require_once __DIR__ . '/../src/BakeryClock.php';
require_once __DIR__ . '/../src/CityClock.php';
require_once __DIR__ . '/../src/ShoppingCart.php';
require_once __DIR__ . '/../src/ShoppingList.php';
use BusinessTycoon\EconomicEngine;
use BusinessTycoon\MarketRules;
use BusinessTycoon\WorksheetCalculator;
use BusinessTycoon\ProductionPlanning;
use BusinessTycoon\GameStore;
use BusinessTycoon\GameProgress;
use BusinessTycoon\GameConfig;
use BusinessTycoon\ShopSimulation;
use BusinessTycoon\BakeryPause;
use BusinessTycoon\BakeryManager;
use BusinessTycoon\PrintLevel;
use BusinessTycoon\BakeryClock;
use BusinessTycoon\CityClock;
use BusinessTycoon\ShoppingCart;
use BusinessTycoon\ShoppingList;
session_start();require __DIR__.'/../src/StudentAccess.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['place']) && !isset($_GET['state'])) {
    header('Location: world.php', true, 302); exit;
}
require __DIR__.'/cart_control.php';
$ovens = GameConfig::ovens();
$staffOptions = GameConfig::staffOptions();
$catalog = MarketRules::catalog();
$store=null;$storeTransaction=false;
if(isset($_SESSION['student_id'])){
    try{
        $store=new GameStore();
        if($_SERVER['REQUEST_METHOD']==='POST'){$store->begin();$storeTransaction=true;}
        $saved=$store->load((int)$_SESSION['student_id']);
        if($saved===null)throw new DomainException('No encontramos tu partida guardada.');
        GameProgress::restore($_SESSION,$saved);
    }catch(Throwable $e){
        if($storeTransaction)try{$store->rollback();}catch(Throwable $ignored){}
        http_response_code(503);exit('No se pudo acceder a tu partida guardada. Revisá la conexión con el servidor y volvé a intentar.');
    }
}
try{$settings=$store?$store->classSettings((int)$_SESSION['student_class_id']):['level2_enabled'=>true,'bakery_running'=>true,'reset_enabled'=>true];}catch(Throwable $e){http_response_code(503);exit('Falta actualizar la base de datos: importá database/002_level_settings.sql.');}
$ingredients=[];foreach($catalog as $group) foreach($group['options'] as $key=>$item) $ingredients[$key]=$item;
$qualityLabels=[1=>'Básica',2=>'Media',3=>'Alta'];
$places = ['map' => 'Mi barrio', 'equipment' => 'Tienda de equipos', 'market' => 'Mercado', 'bakery' => 'Mi cocina', 'shop' => 'Mi puesto', 'costs'=>'Mi planilla', 'feedback'=>'Opiniones de clientes','cart'=>'Mi carrito'];
$defaultPlan=GameConfig::defaultPlan();
$plan=$_SESSION['cost_plan']??$defaultPlan;
$returnPlace=(string)($_GET['return']??'');if(!in_array($returnPlace,['equipment','market','bakery','shop'],true))$returnPlace='';
if (!isset($_SESSION['game'])) {
    $game = new EconomicEngine('demo', 'partida-demo', 'ronda-1');
    $game->contribute('capital', GameConfig::INITIAL_GIFT);
    $_SESSION['game'] = $game;
    $_SESSION['onboarding'] = ['status'=>'pending'];
}
$game = $_SESSION['game'];
// Recupera partidas antiguas que guardaron el horno como activo pero no su clave.
if(empty($_SESSION['oven']))foreach($game->snapshot()['assets'] as $asset)foreach($ovens as $key=>$option)if(($asset['asset']??'')===$option['name'])$_SESSION['oven']=$key;
function worldState(EconomicEngine $game): array {
    $snapshot=$game->snapshot();
    $description=ProductionPlanning::describe($_SESSION['cost_plan']??GameConfig::defaultPlan(),$GLOBALS['catalog'],$GLOBALS['ovens'],$snapshot);
    $sheetReady=ProductionPlanning::ready($description,$_SESSION['plan_worksheet']??null);
    return ['onboarding'=>$_SESSION['onboarding']??['status'=>'completed'],'worksheet_ready'=>$sheetReady,'shopping_list'=>ShoppingList::build($_SESSION,$description,$sheetReady,$GLOBALS['catalog'],$GLOBALS['ovens'],$snapshot['materials']),'cash'=>$snapshot['cash'],'units'=>array_sum(array_column($snapshot['lots'],'quantity')),'profit'=>$snapshot['profit'],
        'materials'=>array_map(static fn($item)=>(int)$item['quantity'],$snapshot['materials']), 'oven'=>$_SESSION['oven']??null, 'equipment'=>$_SESSION['equipment']??[], 'city_clock'=>$_SESSION['city_clock']??null, 'bakery_clock'=>$_SESSION['bakery_clock']??null, 'bakery_job'=>$_SESSION['bakery_job']??null, 'cart_count'=>ShoppingCart::count($_SESSION,($_SESSION['level']??1)===2?'printing':'bakery'),
        'level'=>$_SESSION['level']??1,'bakery_paused_at'=>$_SESSION['bakery_paused_at']??null,'level2_enabled'=>$GLOBALS['settings']['level2_enabled'],'bakery_running'=>$GLOBALS['settings']['bakery_running'],'reset_enabled'=>$GLOBALS['settings']['reset_enabled'],'printing'=>$_SESSION['printing']??null,
        'staff'=>$_SESSION['staff']??null,'worker'=>$_SESSION['worker']??['place'=>'bakery'],
        'cycle'=>$_SESSION['shop_cycle']??null,'feedback'=>$_SESSION['feedback']??[], 'simulation_time'=>CityClock::simulationTime($_SESSION,microtime(true)), 'server_time'=>microtime(true)];
}
if (isset($_GET['state']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
    echo json_encode(worldState($game), JSON_THROW_ON_ERROR);exit;
}
if($_SERVER['REQUEST_METHOD']==='GET'&&($_SESSION['level']??1)===2){http_response_code(403);exit('Este local pertenece al nivel 1. Cambiá de nivel para visitarlo.');}
$place = (string) ($_GET['place'] ?? 'map');
if (!isset($places[$place])) $place = 'map';
$message = null;if($_SERVER['REQUEST_METHOD']==='GET'){$message=$_SESSION['message']??null;unset($_SESSION['message']);}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $destination = (string) ($_POST['place'] ?? 'map');
    if (!isset($places[$destination])) $destination = 'map';
    try {
        $action = $_POST['action'] ?? '';
        $id = bin2hex(random_bytes(12));
        $wallNow=microtime(true);$beforeCity=isset($_SESSION['city_clock']);$beforeTimeline=$_SESSION['city_clock']['timeline_version']??0;$beforeBakeryJob=$_SESSION['bakery_job']??null;
        $beforePrint=isset($_SESSION['printing'])?serialize([$_SESSION['printing']['cash'],$_SESSION['printing']['profit'],$_SESSION['printing']['loans']??[],$_SESSION['printing']['rent']??null,$_SESSION['printing']['job']['status']??null]):null;
        CityClock::advance($_SESSION,$game,$wallNow);$now=CityClock::simulationTime($_SESSION,$wallNow);$previousProcessed=$_SESSION['shop_cycle']['processed']??0;$beforeManager=$_SESSION['manager']??null;$beforePause=$_SESSION['bakery_paused_at']??null;
        $shouldPause=($_SESSION['level']??1)===2&&!$settings['bakery_running'];
        BakeryPause::sync($_SESSION,$game,$shouldPause,$now);
        if(!$shouldPause && ($_SESSION['level']??1)===2 && !CityClock::onboarding($_SESSION) && ($_SESSION['city_clock']['speed']??0)>0)BakeryManager::advance($_SESSION,$game,$catalog,$now);
        $state = $game->snapshot();
        if (($_SESSION['level']??1)===2 && !in_array($action,['tick','guide_open','start_game'],true))throw new DomainException('Este local pertenece al nivel 1. Cambiá de nivel para tomar decisiones.');
        if ($shouldPause && !in_array($action,['tick','reset','guide_open','start_game'],true))throw new DomainException('La panadería está pausada por la configuración del docente.');
        if (CityClock::onboarding($_SESSION) && !in_array($action,['tick','plan_update','practice_plan','guide_open','start_game','reset'],true))throw new DomainException('Primero revisá las indicaciones y comenzá la partida.');
        if ($action === 'guide_open') {
            $_SESSION['onboarding']=['status'=>'pending','resume'=>true];
        } elseif ($action === 'start_game') {
            $_SESSION['onboarding']=['status'=>'completed'];
        } elseif ($action === 'reset') {
            if(!$settings['reset_enabled'])throw new DomainException('Tu docente desactivó la opción de reiniciar la panadería.');
            if(isset($_SESSION['printing']))throw new DomainException('La panadería está vinculada al taller. No se puede reiniciar por separado después de comenzar el nivel 2.');
            unset($_SESSION['onboarding'], $_SESSION['game'], $_SESSION['oven'], $_SESSION['staff'], $_SESSION['manager'], $_SESSION['worker'], $_SESSION['shop_cycle'], $_SESSION['feedback'], $_SESSION['market_history'], $_SESSION['worksheet_practice'], $_SESSION['cost_plan'], $_SESSION['plan_worksheet'], $_SESSION['sale_animation'], $_SESSION['equipment'], $_SESSION['city_clock'], $_SESSION['bakery_clock'], $_SESSION['bakery_job'], $_SESSION['shopping_cart'], $_SESSION['cart_receipts']);
            $_SESSION['message'] = 'Tu nueva panadería está lista para empezar.'; $destination = 'map';
        } elseif ($action === 'tick') {
            // El avance ya se procesó bajo el bloqueo de la partida.
        } elseif (in_array($action,['oven','equipment','materials'],true)) {
            $type=['oven'=>'oven','equipment'=>'equipment','materials'=>'material'][$action];
            $name=ShoppingCart::add($_SESSION,'bakery',$type,(string)($_POST['choice']??''));
            $_SESSION['message']='Agregaste '.$name.' al carrito. Todavía no se descontó dinero.';
        } elseif ($action === 'cart_set' || $action === 'cart_remove') {
            $quantity=$action==='cart_remove'?0:filter_input(INPUT_POST,'quantity',FILTER_VALIDATE_INT);
            if($quantity===false||$quantity===null)throw new DomainException('Ingresá una cantidad entera válida.');
            ShoppingCart::set($_SESSION,'bakery',(string)($_POST['line']??''),$quantity);$_SESSION['message']='Carrito actualizado.';
        } elseif ($action === 'cart_checkout') {
            $receipt=ShoppingCart::checkout($_SESSION,$game,'bakery',(string)($_POST['nonce']??''));$game=$_SESSION['game'];
            $_SESSION['message']='Compra confirmada: '.number_format($receipt['total'],0,',','.').' G. Tus productos ya están disponibles.';
        } elseif ($action === 'clock_speed') {
            $speed=filter_input(INPUT_POST,'speed',FILTER_VALIDATE_INT);if($speed===false||$speed===null)throw new DomainException('Elegí una velocidad válida.');
            CityClock::speed($_SESSION,$speed);if(isset($_GET['inside']))$_SESSION['city_clock_notice']=true;$_SESSION['message']=$speed?'Reloj de la ciudad en marcha.':'Reloj de la ciudad pausado.';
        } elseif ($action === 'sell_equipment') {
            if(!empty($_SESSION['bakery_job']))throw new DomainException('Esperá a que termine la tanda antes de vender equipos.');
            $key=(string)($_POST['choice']??'');
            if($key==='oven'){$owned=$_SESSION['oven']??null;if(!isset($ovens[$owned]))throw new DomainException('No tenés un horno para vender.');$name=$ovens[$owned]['name'];}
            else {$equipment=GameConfig::equipment();if(!isset($equipment[$key])||empty($_SESSION['equipment'][$key]))throw new DomainException('No tenés ese equipo.');$name=$equipment[$key]['name'];}
            $sale=$game->sellAsset($id,$name);if($key==='oven')unset($_SESSION['oven']);else unset($_SESSION['equipment'][$key]);
            $_SESSION['message']='Vendiste '.$name.' usado por '.number_format($sale['proceeds'],0,',','.').' G. Su valor pendiente era '.number_format($sale['book_value'],0,',','.').' G; el resultado de la venta fue '.number_format($sale['asset_result'],0,',','.').' G.';
        } elseif ($action === 'staff_update') {
            if(!empty($_SESSION['bakery_job'])&&(string)($_POST['staff']??'')!==($_SESSION['staff']??''))throw new DomainException('Esperá a que termine la tanda antes de cambiar el equipo.');
            $key=(string)($_POST['staff']??'');
            if(!isset($staffOptions[$key]))throw new DomainException('Elegí un equipo válido.');
            if(!empty($_SESSION['shop_cycle']['open'])&&$key!==($_SESSION['staff']??null))throw new DomainException('Esperá a que termine la apertura o cerrá el puesto antes de cambiar el equipo.');
            if($key==='shared'&&($_SESSION['staff']??null)!=='shared')$_SESSION['worker']=['place'=>$destination==='shop'?'shop':'bakery'];
            $_SESSION['staff']=$key;
            $_SESSION['message']='Equipo contratado: '.$staffOptions[$key]['name'].'. Los pagos se realizan al preparar y al abrir el puesto.';
        } elseif ($action === 'manager_update') {
            if(!empty($_POST['enabled'])){
                $budget=filter_input(INPUT_POST,'budget',FILTER_VALIDATE_INT);
                if($budget===false||$budget===null||$budget<10000||$budget>10000000)throw new DomainException('Ingresá un presupuesto entre G. 10.000 y G. 10.000.000.');
                $price=filter_input(INPUT_POST,'manager_price',FILTER_VALIDATE_INT);if($price===false||$price===null||$price<1||$price>1000000)throw new DomainException('Ingresá un precio de venta entre G. 1 y G. 1.000.000.');
                $_SESSION['manager']=['enabled'=>true,'budget'=>$budget,'price'=>$price,'next'=>$now,'last'=>'Listo para gestionar la panadería al jugar el nivel 2.'];
                $_SESSION['message']='Gerente contratado para reponer, coordinar la preparación y abrir el puesto al jugar el nivel 2.';
            }else{$_SESSION['manager']=['enabled'=>false];$_SESSION['message']='Desactivaste la reposición del gerente.';}
        } elseif ($action === 'staff_move') {
            if(!empty($_SESSION['bakery_job']))throw new DomainException('Esperá a que termine la tanda antes de trasladar a la persona.');
            ShopSimulation::move($_SESSION,(string)($_POST['target']??''),$now);
            $_SESSION['message']='La persona está caminando al otro local. Los clientes necesitan encontrar a alguien en el puesto.';
            if(isset($_GET['inside']))$_SESSION['world_notice']='staff-move';
        } elseif ($action === 'close_shop') {
            if(empty($_SESSION['shop_cycle']['open']))throw new DomainException('El puesto ya está cerrado.');
            $_SESSION['shop_cycle']['open']=false;
            $_SESSION['message']='Cerraste el puesto. Podés abrirlo de nuevo con otro precio o lote.';
        } elseif ($action === 'produce') {
            if (empty($_SESSION['oven'])) throw new DomainException('Necesitás comprar un horno antes de producir.');
            if(!empty($_SESSION['bakery_job']))throw new DomainException('Ya hay una tanda en preparación. Esperá a que termine.');
            if(!isset($staffOptions[$_SESSION['staff']??'']))throw new DomainException('Primero contratá al equipo que prepara y atiende.');
            if($_SESSION['staff']==='shared' && ShopSimulation::location($_SESSION['worker']??null,$now)!=='bakery')throw new DomainException('La persona debe estar en la cocina para preparar. Enviala a la cocina y esperá a que llegue.');
            $oven = $ovens[$_SESSION['oven'] ?? 'basic'] ?? $ovens['basic'];
            $description=ProductionPlanning::describe($plan,$catalog,$ovens,$state);
            if(!ProductionPlanning::ready($description,$_SESSION['plan_worksheet']??null))throw new DomainException('Antes de cocinar, completá y revisá correctamente la planilla de costos para esta combinación.');
            $missing=GameConfig::missingEquipment($_SESSION['equipment']??[],$description['method'],$description['tools']);if($missing)throw new DomainException('Falta equipamiento: '.implode(', ',$missing).'. Visitá la tienda de equipos.');
            if($description['staff']!==$_SESSION['staff'])throw new DomainException('El equipo contratado debe coincidir con el de la planilla. Actualizá y revisá la combinación.');
            if($description['oven']!==($_SESSION['oven']??'basic'))throw new DomainException('El horno de la planilla no coincide con tu horno. Actualizá la combinación y revisá las fórmulas.');
            $materials=[];
            if (($_POST['recipe'] ?? '') === 'legacy') {
                if($description['recipe']!=='legacy')throw new DomainException('Elegí los ingredientes anteriores en la planilla y revisá sus fórmulas antes de cocinar.');
                $materials=['Ingredientes'=>10];
            } else foreach ($catalog as $category=>$group) {
                $selected=(string)($_POST[$category] ?? '');
                if (!isset($group['options'][$selected])) throw new DomainException('Elegí una opción de '.$group['name'].'.');
                if($description['recipe']!=='standard'||$description['choices'][$category]!==$selected)throw new DomainException('Los ingredientes deben coincidir con la combinación revisada en la planilla.');
                $materials[$selected]=1;
            }
            $result = $game->produce($id, 'Galletitas', 10, $materials, $description['energy'], null, $description['productionLabor'], true,['measured'=>$description['tools']['scale'],'method'=>$description['method'],'minutes'=>$description['minutes']],$ovens[$description['oven']]['name'],$description['equipmentAssets']);
            BakeryClock::start($_SESSION,$id,$description['method'],$description['minutes']);
            $quality=MarketRules::quality($result['consumed']);
            $_SESSION['message'] = 'Tanda iniciada: en '.$description['minutes'].' minutos del reloj estarán listos 10 paquetes con ingredientes de calidad '.mb_strtolower($qualityLabels[$quality]).($description['tools']['scale']?' y medición con balanza':' sin medición con balanza').'. El inventario aparecerá al terminar.';
        } elseif ($action === 'plan_update') {
            $recipe=(string)($_POST['recipe']??'standard');if(!in_array($recipe,['standard','legacy'],true))throw new DomainException('Elegí una receta válida.');
            $next=['recipe'=>$recipe];foreach($catalog as $category=>$group){$key=(string)($_POST[$category]??'');if(!isset($group['options'][$key]))throw new DomainException('Elegí una opción válida de '.$group['name'].'.');$next[$category]=$key;}
            $key=(string)($_POST['oven']??'');if(!isset($ovens[$key]))throw new DomainException('Elegí un horno para la simulación.');$next['oven']=$key;
            $method=(string)($_POST['method']??($plan['method']??'manual'));if(!isset(GameConfig::methods()[$method]))throw new DomainException('Elegí un método válido.');$next['method']=$method;foreach(['scale','spatula','mitts'] as $tool)$next['use_'.$tool]=isset($_POST['use_'.$tool]);
            $key=(string)($_POST['staff']??($plan['staff']??'shared'));if(!isset($staffOptions[$key]))throw new DomainException('Elegí un equipo para la simulación.');$next['staff']=$key;
            $oldDescription=ProductionPlanning::describe($plan,$catalog,$ovens,$state);$nextDescription=ProductionPlanning::describe($next,$catalog,$ovens,$state);
            if(!$nextDescription['available'])throw new DomainException('Necesitás 10 ingredientes anteriores en el almacén para planificar esa receta.');
            $_SESSION['cost_plan']=$next;
            if($oldDescription['signature']!==$nextDescription['signature']&&isset($_SESSION['plan_worksheet']['validation']))unset($_SESSION['plan_worksheet']['validation']);
            $_SESSION['message']='Actualizaste la simulación. No se compró ningún producto ni se modificó tu dinero.';
        } elseif ($action === 'practice_plan') {
            $description=ProductionPlanning::describe($plan,$catalog,$ovens,$state);
            if(!$description['available'])throw new DomainException('Ya no tenés los ingredientes anteriores necesarios; elegí otra combinación.');
            $legacyPost=array_key_exists('B15',$_POST) && array_key_exists('B18',$_POST) && !array_key_exists('B20',$_POST);
            $fields=$legacyPost?['B5','B8','B10','B13','B14','B15','B18']:['B5','B10','B19','B20','B22','B25','B26'];
            $formulae=[];foreach($fields as $cell)$formulae[$cell]=is_string($_POST[$cell]??null)?mb_substr($_POST[$cell],0,150):'';
            if($legacyPost){
                $oldValidation=WorksheetCalculator::validate($formulae,$description['costs'],$description['energy'],10,$description['productionLabor'],$description['salesLabor'],$description['openings'],$description['depreciation'],$description['equipmentAmounts']);
                $sheet=ProductionPlanning::migrateWorksheet(['formulae'=>$formulae,'validation'=>$oldValidation,'signature'=>$description['signature']],$description);
                $formulae=$sheet['formulae'];
            }
            $validation=WorksheetCalculator::validatePlan($formulae,$description);
            $_SESSION['plan_worksheet']=['layout'=>2,'formulae'=>$formulae,'validation'=>$validation,'signature'=>$description['signature']];
            if($legacyPost)$_SESSION['plan_worksheet']['legacy_formulae']=$sheet['legacy_formulae'];
            $_SESSION['message']=$validation['valid']?'¡Correcto! Las fórmulas corresponden a esta simulación.':'Revisá las celdas señaladas y volvé a intentar.';
        } elseif ($action === 'practice_cost') {
            $lotId = (string) ($_POST['lot'] ?? '');
            $production = null;
            foreach ($state['events'] as $event) if ($event['type'] === 'production' && $event['request_id'] === $lotId) $production = $event['result'];
            if (!$production) throw new DomainException('No encontramos ese lote. Volvé a intentarlo.');
            $legacyPost=array_key_exists('B8',$_POST) && !array_key_exists('B12',$_POST);
            $fields=$legacyPost?['B5','B8','B10']:['B5','B10','B12'];
            $formulae=[];foreach($fields as $cell){$formulae[$cell]=is_string($_POST[$cell]??null)?mb_substr($_POST[$cell],0,150):'';}
            if($legacyPost){$sheet=WorksheetCalculator::migrateActual(['formulae'=>$formulae]);$formulae=$sheet['formulae'];}
            $costs=[];foreach($production['consumed'] as $data)$costs[]=$data['cost'];while(count($costs)<3)$costs[]=0;
            $validation=WorksheetCalculator::validateActual($formulae,$costs,$production['indirect_cost'],$production['quantity'],$production['labor_cost']??0,(int)($production['depreciation_cost']??0),(int)($production['equipment_depreciation_cost']??0));
            $_SESSION['worksheet_practice'][$lotId]=['layout'=>2,'formulae'=>$formulae,'validation'=>$validation];
            if($legacyPost)$_SESSION['worksheet_practice'][$lotId]['legacy_formulae']=$sheet['legacy_formulae'];
            $_SESSION['message']=$validation['valid']?'¡Correcto! Tus fórmulas calculan los costos de este lote.':'Revisá las celdas marcadas: la planilla conserva tus fórmulas para que puedas corregirlas.';
        } elseif ($action === 'sell') {
            if(!isset($staffOptions[$_SESSION['staff']??'']))throw new DomainException('Primero contratá al equipo que atiende el puesto.');
            $staff=$staffOptions[$_SESSION['staff']];
            $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_INT);
            if ($price === false || $price === null || $price <= 0 || $price > 1000000) throw new DomainException('Ingresá un precio entre G. 1 y G. 1.000.000.');
            $lotId = (string) ($_POST['lot'] ?? ''); $lot = $state['lots'][$lotId] ?? null;
            $production=null;foreach($state['events'] as $event) if($event['type']==='production' && $event['request_id']===$lotId)$production=$event['result'];
            if($lotId==='none'){
                $description=ProductionPlanning::describe($plan,$catalog,$ovens,$state);$picked=[];
                foreach($description['choices'] as $choice)$picked[$choice]=['quantity'=>1];
                $quality=$description['recipe']==='legacy'?2:MarketRules::quality($picked);$measured=$description['tools']['scale'];
            }else{
                if(!$lot || !$production)throw new DomainException('Elegí un lote o la opción sin productos.');
                $quality=MarketRules::quality($production['consumed']);$measured=(bool)($production['preparation']['measured']??false);
            }
            $demand=MarketRules::demand($price,$quality,$measured);
            if(!empty($_SESSION['shop_cycle']['open']))throw new DomainException('El puesto ya está abierto. Esperá a que termine o cerralo antes de abrir otra vez.');
            $demand['potential_customers']=$demand['customers'];$demand['capacity']=$staff['capacity'];
            if($lotId==='none'){$game->expense($id,'Mano de obra de atención',$staff['sales']);$result=['labor_cost'=>$staff['sales']];}
            else $result=$game->openShop($id,$lotId,0,$price,$staff['sales']);
            $_SESSION['market_history'][]=['lot_id'=>$lotId,'quality'=>$quality,'price'=>$price,'sold'=>0,'income'=>0,'cost'=>0,'labor'=>$result['labor_cost'],'demand'=>$demand,'processed'=>0,'unattended'=>0,'no_stock'=>0,'capacity_lost'=>0,'feedback'=>[]];
            $_SESSION['shop_cycle']=['id'=>$id,'open'=>$demand['customers']>0,'lot_id'=>$lotId,'price'=>$price,'quality'=>$quality,'demand'=>$demand,
                'capacity'=>$staff['capacity'],'potential'=>$demand['customers'],'processed'=>0,'sold'=>0,'unattended'=>0,'no_stock'=>0,'income'=>0,'cost'=>0,'events'=>[],
                'next'=>$now+ShopSimulation::CUSTOMER_INTERVAL,'history_index'=>count($_SESSION['market_history'])-1];
            $_SESSION['message']=$demand['customers']>0?'El puesto está abierto. Los clientes llegarán de a uno; necesitan atención y productos para comprar.':'No hubo interesados con esta combinación. Se pagó la atención de la apertura.';
            if(isset($_GET['inside']))$_SESSION['world_notice']='shop-open';
        } else throw new DomainException('Acción desconocida.');
        if ($action !== 'reset') $_SESSION['game'] = $game;
    } catch (DomainException $e) { $_SESSION['message'] = $e->getMessage(); }
    if($storeTransaction){
        try{if($action!=='tick'||!$beforeCity||$beforeTimeline!==2||$beforeBakeryJob!==($_SESSION['bakery_job']??null)||$previousProcessed!==($_SESSION['shop_cycle']['processed']??0)||$beforeManager!==($_SESSION['manager']??null)||$beforePause!==($_SESSION['bakery_paused_at']??null)||($beforePrint!==null&&$beforePrint!==serialize([$_SESSION['printing']['cash'],$_SESSION['printing']['profit'],$_SESSION['printing']['loans']??[],$_SESSION['printing']['rent']??null,$_SESSION['printing']['job']['status']??null]))){$payload=GameProgress::extract($_SESSION);$store->save((int)$_SESSION['student_id'],$payload,GameProgress::summarize($payload,$catalog,$ovens));}$store->commit();}
        catch(Throwable $e){try{$store->rollback();}catch(Throwable $ignored){}http_response_code(503);exit('No se pudo guardar la partida. Volvé a intentar.');}
    }
    if ($action === 'tick' || (isset($_POST['json']) && in_array($action,['guide_open','start_game'],true))) {header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode(worldState($game),JSON_THROW_ON_ERROR);exit;}
    if ($action === 'reset' && isset($_POST['world'])) { header('Location: world.php', true, 303); exit; }
    header('Location: ?place=' . rawurlencode($destination) . (isset($_GET['inside']) ? '&inside=1' : '') . ($returnPlace!==''?'&return='.rawurlencode($returnPlace):'') . (in_array($action,['practice_cost','practice_plan'],true)?'#planilla':''), true, 303); exit;
}
$state = $game->snapshot();
$planDescription=ProductionPlanning::describe($plan,$catalog,$ovens,$state);
$planReady=ProductionPlanning::ready($planDescription,$_SESSION['plan_worksheet']??null);
function money(int $value): string { return 'G. ' . number_format($value, 0, ',', '.'); }
function sheetMoney(int $value): string { return 'Gs. ' . number_format($value, 0, ',', '.'); }
function esc(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
$inCart=ShoppingCart::rows($_SESSION,'bakery');
$units = array_sum(array_column($state['lots'], 'quantity'));
$paidAssets=array_column($state['assets'],'amount','asset');
function resaleValue(int $paid): int { return intdiv($paid,5)*4+intdiv(($paid%5)*4,5); }
$oven = !empty($_SESSION['oven']) ? ($ovens[$_SESSION['oven']] ?? $ovens['basic']) : null;
$missingEquipment=GameConfig::missingEquipment($_SESSION['equipment']??[],$planDescription['method'],$planDescription['tools']);
$matchingOven=$oven && $planDescription['oven']===($_SESSION['oven']??'basic');
$matchingStaff=isset($staffOptions[$_SESSION['staff']??'']) && $planDescription['staff']===$_SESSION['staff'];
$workerAtBakery=($_SESSION['staff']??null)!=='shared'||ShopSimulation::location($_SESSION['worker']??null,CityClock::simulationTime($_SESSION,microtime(true)))==='bakery';
$canCookStandard=empty($missingEquipment) && empty($_SESSION['bakery_job']) && $planReady && $matchingOven && $matchingStaff && $workerAtBakery && $planDescription['recipe']==='standard';
$canCookLegacy=empty($missingEquipment) && empty($_SESSION['bakery_job']) && $planReady && $matchingOven && $matchingStaff && $workerAtBakery && $planDescription['recipe']==='legacy';
$productions = [];
foreach ($state['events'] as $event) if ($event['type'] === 'production') $productions[$event['request_id']] = $event['result'];
$latestProduction=null;foreach($productions as $productionId=>$production)if(isset($state['lots'][$productionId]))$latestProduction=$production;
$worldNotice=$_SESSION['world_notice']??null;unset($_SESSION['world_notice']);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Empresario SIL · Mi panadería</title><link rel="icon" type="image/x-icon" href="favicon.ico?v=1"><link rel="stylesheet" href="style.css"><?php if (isset($_GET['inside'])): ?><link rel="stylesheet" href="interior.css"><link rel="stylesheet" href="inside-fixes.css"><link rel="stylesheet" href="visual-refresh.css"><?php endif; ?><link rel="stylesheet" href="learning.css?v=20261219-carrito-contraste"><link rel="stylesheet" href="worksheet.css?v=20261224-corto"><link rel="stylesheet" href="informacion.css?v=1"><link rel="stylesheet" href="barrio-theme.css?v=20261221-barrio"><link rel="stylesheet" href="cart-control.css?v=1"></head>
<body class="<?= isset($_GET['inside']) ? 'inside' : '' ?>"><div class="game"><header class="top"><a class="brand" href="?place=map"><span>◈</span><div>EMPRESARIO SIL<small>Mi primera empresa</small></div></a><div class="top-stats"><div><small>MI DINERO</small><b><?= money($state['cash']) ?></b></div><div><small>GALLETITAS</small><b><?= $units ?> paquetes</b></div><div><small>GANANCIA</small><b><?= money($state['profit']) ?></b></div></div><?php if(!isset($_SESSION['printing'])&&$settings['reset_enabled']): ?><form method="post"><input type="hidden" name="place" value="map"><button class="reset" name="action" value="reset" onclick="return confirm('¿Empezar una nueva partida?')">Reiniciar</button></form><?php endif; ?></header>
<div class="layout"><nav class="nav" aria-label="Lugares"><span class="nav-label">EXPLORAR</span><?php foreach (['map'=>'🗺️','equipment'=>'🛠️','market'=>'🧺','bakery'=>'🍪','shop'=>'🏪','cart'=>'🛒'] as $key => $icon): ?><a class="<?= $place === $key ? 'active' : '' ?>" href="?place=<?= $key ?>"><span><?= $icon ?></span><?= $places[$key] ?></a><?php endforeach; ?><div class="nav-help">💡 <b>Tu misión</b><p>Prepará tu negocio y descubrí cuánto ganás con tus decisiones.</p></div></nav>
<main><div class="intro"><div><span class="overline">MI PRIMER EMPRENDIMIENTO</span><h1><?= esc($places[$place]) ?></h1></div><span class="tag">🥐 Panadería</span></div>
<?php if(in_array($place,['equipment','market'],true)): ?><div class="sheet-link"><a href="?place=cart">🛒 Ver carrito (<?= ShoppingCart::count($_SESSION,'bakery') ?>)</a></div><?php endif; ?>
<?php if(in_array($place,['equipment','market','bakery','shop'],true)): ?><div class="sheet-link"><a href="?place=costs&amp;return=<?= esc($place) ?>">▦ Abrir mi planilla de costos</a></div><?php elseif($place==='costs' && $returnPlace!==''): ?><div class="sheet-link"><a href="?place=<?= esc($returnPlace) ?>">← Volver a <?= esc($places[$returnPlace]) ?></a></div><?php endif; ?>
<?php if ($message): ?><div class="notice" role="status"><?= esc($message) ?></div><?php endif; ?>
<?php if (in_array($place, ['equipment', 'market', 'bakery', 'shop'], true)): ?>
<section class="learning" aria-label="Guía de costos">
<span class="learning-label">✦ APRENDÉ MIENTRAS JUGÁS</span>
<?php if ($place === 'equipment'): ?>
<h2>Primero: prepará tu negocio</h2><p>Se paga una vez y sirve para muchas tandas. ¿Te conviene gastar menos hoy o ahorrar electricidad siempre?</p><details class="why"><summary>¿Por qué?</summary><p>El horno es una <strong>inversión</strong>: lo pagás una vez y lo usás en muchas tandas. Repartimos su valor en una vida útil supuesta de 1.000 tandas: esa parte es la <strong>depreciación</strong> de cada tanda y no se paga otra vez.</p><p><strong>Tu decisión:</strong> compará cuánto cuesta cada horno y cuánto pagará de electricidad al producir. El más caro ahorra electricidad por lote, pero deja menos dinero para comprar ingredientes.</p></details>
<?php elseif ($place === 'market'): ?>
<h2>¿Qué se consume al producir?</h2><p>Un paquete de cada ingrediente alcanza para una tanda. ¿Ahorrás o apostás a la calidad?</p><details class="why"><summary>¿Por qué?</summary><p>La harina, el azúcar y la manteca son <strong>costos directos</strong> en esta receta: se identifican con las galletitas. La electricidad asignada a la producción es un <strong>costo indirecto</strong> del lote en este juego.</p><p><strong>Tu decisión:</strong> elegí un paquete de cada ingrediente. Cada paquete alcanza para un lote. Las opciones seleccionadas cuestan más, pero mejoran la calidad del producto.</p></details>
<?php elseif ($place === 'bakery'): ?>
<h2>Calculá cuánto cuesta producir</h2><p>Cada tanda rinde <strong>10 paquetes</strong>.</p><details class="why"><summary>¿Por qué?</summary><p>Un <strong>lote</strong> es el grupo de 10 paquetes que preparás juntos. Sumá ingredientes, electricidad, envases, limpieza, mano de obra de elaboración y depreciación del horno y demás equipos asignada al lote. Después dividí el resultado entre los 10 paquetes.</p><div class="learning-formula">Costo del lote = ingredientes + costos adicionales + mano de obra + depreciación de equipos<br>Costo por paquete = costo del lote ÷ paquetes producidos</div><p>Si compraste ingredientes a distintos precios, el juego utiliza el costo promedio ponderado de las existencias. El horno y los demás equipos son inversiones; una parte de su depreciación se asigna a cada tanda.</p></details>
<?php else: ?>
<h2>Lográ un producto que guste a buen precio</h2><p>Ganás cuando el precio cubre tus costos y al cliente le sigue pareciendo bueno.</p><details class="why"><summary>¿Por qué?</summary><p>Compará el costo con el precio elegido. La calidad indica a qué porcentaje estimado de clientes potenciales les gusta el producto; el mercado también compara el precio con un valor de referencia para esa calidad. Son datos simulados, no encuestas reales.</p><div class="learning-formula">Ingresos = paquetes vendidos × precio<br>Ganancia = ingresos − costo de lo vendido − gastos del período</div><p>La atención del puesto es un gasto por apertura. Solo las unidades vendidas se reconocen como costo de lo vendido. Las que quedan siguen en inventario; la depreciación de los equipos incluida en las unidades vendidas integra su costo, sin volver a pagar las inversiones.</p></details>
<?php endif; ?>
</section><?php endif; ?>
<?php if ($place === 'map'): ?>
<div class="welcome"><div><span class="overline">¡HOLA, EMPRENDEDOR/A!</span><h2>Tu panadería empieza acá</h2><p>Recorré el barrio, elegí tus compras y prepará galletitas para vender. Cada decisión cambia tu dinero y tus costos.</p><a class="button light" href="?place=equipment">Empezar a explorar →</a></div><div class="welcome-art" aria-hidden="true">🥖<span>🍪</span></div></div>
<div class="heading"><h2>¿A dónde querés ir?</h2><p>Elegí un lugar para continuar tu aventura.</p></div><div class="map-grid"><a class="place-card equipment" href="?place=equipment"><span class="place-icon">🛠️</span><div><small>1 · EQUIPÁ TU NEGOCIO</small><h3>Tienda de equipos</h3><p>Compará hornos y elegí tu inversión.</p><b>Visitar tienda →</b></div></a><a class="place-card market" href="?place=market"><span class="place-icon">🧺</span><div><small>2 · COMPRÁ INSUMOS</small><h3>Mercado</h3><p>Comprá ingredientes para cocinar.</p><b>Ir al mercado →</b></div></a><a class="place-card bakery" href="?place=bakery"><span class="place-icon">🍪</span><div><small>3 · MANOS A LA OBRA</small><h3>Mi cocina</h3><p>Prepará un lote de galletitas.</p><b>Entrar a la cocina →</b></div></a><a class="place-card shop" href="?place=shop"><span class="place-icon">🏪</span><div><small>4 · ABRÍ TU NEGOCIO</small><h3>Mi puesto</h3><p>Poné un precio y recibí clientes.</p><b>Abrir mi puesto →</b></div></a></div>
<?php elseif ($place === 'cart'): ?>
<?php $cartBusiness='bakery';$cartRows=ShoppingCart::rows($_SESSION,$cartBusiness);$cartBalance=$state['cash'];require __DIR__.'/shopping_cart.php'; ?>
<?php elseif ($place === 'feedback'): ?>
<?php require __DIR__.'/customer_feedback.php'; ?>
<?php elseif ($place === 'costs'): ?>
<?php require __DIR__.'/planning.php'; ?>
<?php elseif ($place === 'equipment'): ?>
<div class="scene equipment-scene"><span>🛠️</span><div><h2>La tienda de equipos</h2><p>Un horno es una inversión reutilizable. El eficiente cuesta más al principio, pero usa menos electricidad por lote.</p></div></div><div class="heading"><h2>Elegí tu horno</h2><p>Podés comprar uno para esta partida. Compará antes de decidir.</p></div><div class="choice-grid"><?php foreach ($ovens as $key => $item): ?><article class="choice"><div class="product-icon"><?= $item['icon'] ?></div><h3><?= esc($item['name']) ?></h3><p class="price"><?= money($item['price']) ?></p><p>Electricidad por lote: <b><?= money($item['energy']) ?></b></p><p>Vida útil estimada: <b>1.000 tandas</b> · depreciación por tanda: <b><?= money(intdiv($item['price'],1000)) ?></b></p><?= cartControl($inCart,'equipment','oven','oven',$key,(bool)$oven,'Ya tenés un horno') ?></article><?php endforeach; ?></div><?php if ($oven): ?><form method="post"><input type="hidden" name="place" value="equipment"><input type="hidden" name="choice" value="oven"><button class="secondary" name="action" value="sell_equipment">Vender horno usado por <?= money(resaleValue((int)($paidAssets[$oven['name']]??0))) ?></button></form><p class="tip">Tu equipo: <b><?= esc($oven['name']) ?></b>. <a href="?place=market">Ahora visitá el mercado →</a></p><?php endif; ?>
<div class="heading"><h2>Utensilios y equipos</h2><p>Son inversiones reutilizables, no se suman completos a cada tanda. Necesitás bol, bandeja y un batidor manual o eléctrico. La balanza mejora la precisión; la espátula y los guantes ahorran tiempo. Sin guantes hay que esperar a que la bandeja se enfríe. La olla es opcional para otras recetas.</p></div><div class="choice-grid"><?php foreach(GameConfig::equipment() as $key=>$item): ?><article class="choice"><h3><?= esc($item['name']) ?></h3><p class="price"><?= money($item['price']) ?></p><p>Vida útil estimada: <b><?= number_format($item['life_batches'],0,',','.') ?> tandas</b>.</p><p><?= $item['required']?'Necesario para esta receta':($key==='pot'?'Opcional para otras preparaciones':(in_array($key,['scale','spatula','mitts'],true)?'Opcional · influye en tu preparación':'Alternativa de preparación')) ?></p><?= cartControl($inCart,'equipment','equipment','equipment',$key,!empty($_SESSION['equipment'][$key])) ?><?php if(!empty($_SESSION['equipment'][$key])): ?><form method="post"><input type="hidden" name="place" value="equipment"><input type="hidden" name="choice" value="<?= esc($key) ?>"><button class="secondary" name="action" value="sell_equipment">Vender usado por <?= money(resaleValue((int)($paidAssets[$item['name']]??0))) ?></button></form><?php endif; ?></article><?php endforeach; ?></div><p class="equipment-source-note">Podés vender los equipos usados por el 80 % de lo que realmente pagaste; el resultado es el precio recibido menos su valor pendiente de depreciar; puede ser una ganancia o una pérdida por venta de equipo, no una venta de galletitas. Precios de referencia consultados en comercios de Paraguay en diciembre de 2026; pueden variar. La capacidad y eficiencia de los hornos y los tiempos de cada método son supuestos educativos. <a href="https://www.shoppingchina.com.py/site/search?query=horno+electrico" target="_blank" rel="noopener">Hornos</a> · <a href="https://www.shoppingchina.com.py/electrodomesticos/batidora" target="_blank" rel="noopener">Batidoras</a> · <a href="https://www.centralshop.com.py/categoria/bazar/utensilios-de-cocina?pagina=10" target="_blank" rel="noopener">Utensilios</a> · <a href="https://www.shoppingchina.com.py/electrodomesticos/balanza-digital-de-cocina" target="_blank" rel="noopener">Balanzas</a>.</p>
<?php elseif ($place === 'market'): ?>
<div class="scene market-scene"><span>🧺</span><div><h2>Mercado de ingredientes</h2><p>Para cada lote necesitás un paquete de harina, uno de azúcar y uno de manteca. Los precios se basan en referencias locales; para aprender, este juego simplifica las cantidades y supone que cada paquete rinde una tanda. En una receta real hay que medir las cantidades.</p></div></div><?php foreach($catalog as $group): ?><div class="heading"><h2><?= esc($group['name']) ?></h2><p>Elegí calidad y precio. Cada paquete rinde un lote de 10 paquetes de galletitas.</p></div><div class="choice-grid"><?php foreach($group['options'] as $key=>$item): ?><article class="choice"><h3><?= esc($item['name']) ?></h3><p class="price"><?= money($item['price']) ?></p><p>Calidad <?= $item['quality']===1?'básica':'alta' ?> · En almacén: <?= (int)($state['materials'][$key]['quantity']??0) ?></p><?= cartControl($inCart,'market','materials','material',$key) ?></article><?php endforeach; ?></div><?php endforeach; ?><p class="tip"><a href="?place=bakery">Ir a mi cocina →</a></p>
<?php elseif ($place === 'bakery'): ?>
<?php require __DIR__.'/staffing.php'; ?>
<div class="scene bakery-scene"><span>👩‍🍳</span><div><h2>Bienvenido/a a tu cocina</h2><p>Tu capital inicial es un regalo de egreso de G. 1.000.000. Es dinero para invertir, no una venta ni una ganancia.</p><p>Elegí tus ingredientes y prepará un lote de 10 paquetes de galletitas.</p></div></div><div class="production"><div><span class="overline">RECETA DEL DÍA</span><h2>🍪 Galletitas caseras</h2><p>Usás un paquete de cada ingrediente. La calidad depende de las opciones que elijas.</p><div class="sheet-status <?= $canCookStandard || $canCookLegacy ? 'success' : 'needs-work' ?>"><?php if (!empty($_SESSION['bakery_job'])): ?>La tanda está en preparación; esperá a que termine según el reloj. <?php elseif ($missingEquipment): ?>Te falta: <?= esc(implode(', ',$missingEquipment)) ?>. Visitá la tienda de equipos. <?php elseif (!$planReady): ?>Primero completá y revisá correctamente tu planilla de costos. <?php elseif (!$matchingOven): ?>La planilla debe usar el horno que compraste. <?php elseif (!$matchingStaff): ?>Contratá el equipo elegido en la planilla, o actualizá la planilla para el equipo contratado. <?php elseif (!$workerAtBakery): ?>La persona debe llegar a la cocina antes de preparar. <?php elseif ($canCookLegacy): ?>Tu planilla está lista para los ingredientes de la versión anterior. <?php else: ?>Tu planilla está lista: usá la misma combinación de ingredientes que calculaste. <?php endif; ?><a href="?place=costs&amp;return=bakery">Abrir planilla →</a></div><div class="recipe"><div>Tu horno <b><?= $oven ? esc($oven['name']) : 'Todavía no tenés' ?></b></div><div>Costos adicionales del lote <b><?= $oven ? money($planDescription['energy']) : 'Elegí un horno' ?></b></div></div><form method="post" class="sale-form"><input type="hidden" name="place" value="bakery"><?php foreach($catalog as $category=>$group): ?><label for="<?= esc($category) ?>"><?= esc($group['name']) ?> · 1 paquete</label><select id="<?= esc($category) ?>" name="<?= esc($category) ?>" required><option value="">Elegí del almacén</option><?php foreach($group['options'] as $key=>$item): ?><option value="<?= esc($key) ?>" <?= ($state['materials'][$key]['quantity']??0)<1?'disabled':'' ?> <?= $canCookStandard && $plan[$category]===$key?'selected':'' ?>><?= esc($item['name']) ?> · disponibles <?= (int)($state['materials'][$key]['quantity']??0) ?></option><?php endforeach; ?></select><?php endforeach; ?><button name="action" value="produce" <?= $canCookStandard?'':'disabled' ?>>Preparar 10 paquetes →</button></form><?php if(($state['materials']['Ingredientes']['quantity']??0)>=10): ?><form method="post"><input type="hidden" name="place" value="bakery"><input type="hidden" name="recipe" value="legacy"><button name="action" value="produce" <?= $canCookLegacy?'':'disabled' ?>>Usar 10 ingredientes de la versión anterior</button></form><p>El lote anterior se considera de calidad media.</p><?php endif; ?></div></div><p class="tip">¿Te falta algo? Visitá la <a href="?place=equipment">tienda de equipos</a> o el <a href="?place=market">mercado</a>.</p>
<?php if ($latestProduction):
$rows=[];foreach($latestProduction['consumed'] as $key=>$data)$rows[]=['name'=>$ingredients[$key]['name']??$key,'cost'=>$data['cost']];while(count($rows)<3)$rows[]=['name'=>'Sin ingrediente','cost'=>0];
$worksheet=WorksheetCalculator::migrateActual($_SESSION['worksheet_practice'][$latestProduction['lot_id']]??null);$formulae=$worksheet['formulae']??[];
$actualCosts=array_column($latestProduction['consumed'],'cost');while(count($actualCosts)<3)$actualCosts[]=0;
$checked=$worksheet?WorksheetCalculator::validateActual($formulae,$actualCosts,$latestProduction['indirect_cost'],$latestProduction['quantity'],$latestProduction['labor_cost']??0,(int)($latestProduction['depreciation_cost']??0),(int)($latestProduction['equipment_depreciation_cost']??0)):null;
?><section class="learning practice" id="planilla"><span class="learning-label">TU ÚLTIMO LOTE · PLANILLA INTERACTIVA</span><h2>Calculá el costo de tus galletitas</h2><p>¿Costó lo que habías estimado? Completá las <strong>3 celdas amarillas</strong>.</p><p id="sheet-progress" class="sheet-progress" role="status" hidden></p><details class="why"><summary>¿Cómo se escribe una fórmula?</summary><p>Seleccioná una celda amarilla y escribí su fórmula. Al terminar con Enter, la celda muestra el resultado y la fórmula queda visible en la barra superior. Mientras escribís una fórmula, hacé clic en importes de la columna B o arrastrá para insertar un rango. Al escribir una función, elegí una sugerencia con Tab o Enter. Los datos del lote ya están cargados.</p></details>
<?php if($checked): ?><div class="sheet-status <?= $checked['valid']?'success':'needs-work' ?>" role="status"><?= $checked['valid']?'¡Correcto! Las tres fórmulas funcionan para este lote.':'Revisá las indicaciones junto a cada celda. Tus fórmulas siguen guardadas para corregirlas.' ?></div><?php endif; ?>
<form method="post" data-sheet-layout="actual2"><input type="hidden" name="place" value="bakery"><input type="hidden" name="lot" value="<?= esc($latestProduction['lot_id']) ?>">
<div class="sheet-toolbar"><span class="sheet-name">Costos</span><label for="formula-bar" id="cell-label">Celda</label><span class="fx">fx</span><input id="formula-bar" type="text" maxlength="150" placeholder="Seleccioná una celda amarilla" disabled></div>
<div class="sheet-wrap"><table class="cost-sheet"><thead><tr><th aria-label="Fila"></th><th>A</th><th>B</th><th>Ayuda</th></tr></thead><tbody><tr><th>1</th><td><strong>Concepto</strong></td><td><strong>Importe (Gs.)</strong></td><td>Referencia</td></tr>
<?php foreach($rows as $i=>$row): ?><tr><th><?= $i+2 ?></th><td><?= esc($row['name']) ?></td><td class="sheet-given"><?= sheetMoney($row['cost']) ?></td><td>Dato del juego</td></tr><?php endforeach; ?>
<?php
$actualEdit=static function(int $row,string $label,string $hint)use($formulae,$checked):void{$cell='B'.$row; ?>
<tr><th><?= $row ?></th><td><?= esc($label) ?></td><td class="sheet-edit"><input class="formula-cell" data-cell="<?= $cell ?>" aria-label="<?= esc($cell.' '.$label) ?>" name="<?= $cell ?>" type="text" maxlength="150" value="<?= esc($formulae[$cell]??'') ?>" placeholder="= ..." required><?php if(isset($checked['errors'][$cell])): ?><small class="sheet-error"><?= esc($checked['errors'][$cell]) ?></small><?php endif; ?></td><td><?= esc($hint) ?></td></tr><?php };
$actualEdit(5,'Subtotal de ingredientes','¿Cuánto gastaste en ingredientes?'); ?>
<tr><th>6</th><td>Costos adicionales de la tanda</td><td class="sheet-given"><?= sheetMoney($latestProduction['indirect_cost']) ?></td><td>Dato del juego</td></tr>
<tr><th>7</th><td>Mano de obra de elaboración</td><td class="sheet-given"><?= sheetMoney($latestProduction['labor_cost']??0) ?></td><td>Pago por preparar el lote</td></tr>
<tr><th>8</th><td>Depreciación del horno de esta tanda</td><td class="sheet-given"><?= sheetMoney((int)($latestProduction['depreciation_cost']??0)) ?></td><td>Depreciación asignada, sin pagar el horno otra vez.</td></tr>
<tr><th>9</th><td>Depreciación de los demás equipos</td><td class="sheet-given"><?= sheetMoney((int)($latestProduction['equipment_depreciation_cost']??0)) ?></td><td><?php foreach(($latestProduction['equipment_depreciation_items']??[]) as $name=>$amount): ?><?= esc($name) ?>: <?= sheetMoney((int)$amount) ?> · <?php endforeach; ?>Asignada a esta tanda, sin otro pago.</td></tr>
<?php $actualEdit(10,'Costo total del lote','¿Cuánto te costó la tanda completa?'); ?>
<tr><th>11</th><td>Paquetes producidos</td><td class="sheet-given"><?= (int)$latestProduction['quantity'] ?></td><td>Dato del juego</td></tr>
<?php $actualEdit(12,'Costo por paquete','¿Cuánto te costó cada paquete?'); ?></tbody></table></div>
<p class="learning-note">La planilla admite suma, resta, multiplicación, división, paréntesis y SUMA. Los datos del lote no se modifican. Usá punto para decimales y punto y coma para separar argumentos de SUMA.</p><button name="action" value="practice_cost">Revisar mis fórmulas</button></form><p class="learning-note">Es un simulador básico dentro del juego. Podrás practicar estas mismas referencias cuando crees tu propia planilla en Excel.</p></section><?php endif; ?>
<?php else: ?>
<?php require __DIR__.'/staffing.php'; ?>
<div class="scene shop-scene"><span>🏪</span><div><h2>Tu puesto de galletitas</h2><p>Elegí un lote y un precio. Los clientes tendrán en cuenta cuánto les gusta y si el precio les parece bueno.</p></div></div><div class="shop-grid"><section class="choice"><h2>Abrir el puesto</h2><?php if(!empty($_SESSION['shop_cycle']['open'])): ?><p>El puesto está abierto; los clientes van llegando. Podés regresar a la calle o a la cocina.</p><form method="post"><input type="hidden" name="place" value="shop"><button name="action" value="close_shop">Cerrar el puesto</button></form><?php endif; ?><form method="post" class="sale-form"><input type="hidden" name="place" value="shop"><label for="lot">Lote para vender</label><select id="lot" name="lot" required><option value="">Seleccioná un lote</option><option value="none">Sin productos para ofrecer</option><?php foreach ($state['lots'] as $id => $lot): $original=$productions[$id]??null; $quality=$original?MarketRules::quality($original['consumed']):2; $lotNumber=array_search($id,array_keys($productions),true); $lotNames=[];if($original)foreach($original['consumed'] as $ingredientId=>$unused)$lotNames[]=$ingredients[$ingredientId]['name']??$ingredientId; ?><option value="<?= esc($id) ?>">Tanda <?= $lotNumber===false?'anterior':$lotNumber+1 ?> · <?= $lot['quantity'] ?> disponibles · <?= esc(implode(', ', $lotNames)) ?> · ingredientes <?= esc($qualityLabels[$quality]) ?><?= !empty($original['preparation']['measured'])?' · con balanza':'' ?> · costo <?= $original?money($original['unit_cost_rounded']):'sin dato' ?></option><?php endforeach; ?></select><label for="price">Precio por paquete (G.)</label><input id="price" name="price" type="number" min="1" max="1000000" value="18000" required><button name="action" value="sell" <?= isset($staffOptions[$_SESSION['staff']??'']) && empty($_SESSION['shop_cycle']['open'])?'':'disabled' ?>>Abrir el puesto →</button></form><p class="small">Cada apertura paga la atención aunque no haya ventas. Si abrís sin productos, los clientes llegarán según la calidad estimada de tu planilla, pero no podrán comprarlos. El costo por paquete se muestra redondeado.</p></section><section class="choice"><h2>¿Cómo decide el mercado?</h2><p>La calidad depende de los ingredientes: todos básicos = básica; mezcla = media; todos seleccionados = alta.</p><div class="demand"><div>Básica: gusta al 50 % <b>Referencia <?= money(14000) ?></b></div><div>Media: gusta al 70 % <b>Referencia <?= money(18000) ?></b></div><div>Alta: gusta al 90 % <b>Referencia <?= money(22000) ?></b></div></div><p>El precio se considera bueno hasta la referencia, aceptable hasta un 20 % más y caro por encima. La demanda combina precio, calidad y percepción; se limita a 0–15 clientes.</p><details><summary>Ver la regla de clientes</summary><p>Base por precio: hasta G. 15.000: 12; hasta 18.000: 10; hasta 22.000: 7; hasta 30.000: 4; más: 1. Calidad: básica −4, media 0, alta +3. Usar balanza agrega 10 puntos de gusto estimado y 1 cliente potencial. Percepción: buena +1, aceptable 0, cara −2. Se vende como máximo el inventario disponible.</p></details></section></div><?php $feedback=$_SESSION['feedback']??[]; ?><section class="summary"><h2>Encuesta de clientes</h2><p>Las caritas aparecen junto a la puerta. Cada cliente opina sobre la atención y el precio; solo quienes compraron califican el producto. La conformidad es el porcentaje de caritas felices en cada aspecto. Son opiniones simuladas.</p><div class="history-table"><table><thead><tr><th>Aspecto</th><th>🙂 Bien</th><th>😐 Regular</th><th>🙁 Mal</th><th>Conformidad</th></tr></thead><tbody><?php foreach(['attention'=>'Atención','product'=>'Producto','price'=>'Precio'] as $key=>$label): ?><tr><td><?= esc($label) ?></td><td><?= (int)($feedback[$key]['happy']??0) ?></td><td><?= (int)($feedback[$key]['neutral']??0) ?></td><td><?= (int)($feedback[$key]['sad']??0) ?></td><td><?php $votes=array_sum($feedback[$key]??[]);$percent=$votes?(int)round(100*($feedback[$key]['happy']??0)/$votes):0; ?><?php if($votes): ?><meter min="0" max="100" value="<?= $percent ?>"><?= $percent ?> %</meter> <?= $percent ?> %<?php else: ?>Sin opiniones<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section><?php $history=$_SESSION['market_history']??[]; if($history): $last=end($history); $d=$last['demand']; ?><section class="summary"><h2>Lo que pasó en la última apertura</h2><div><span>Les gusta (estimado) <b><?= $d['likes_percent'] ?> %</b></span><span>Precio percibido <b><?= esc(ucfirst($d['price_perception'])) ?></b></span><span>Clientes y ventas <b><?= $last['processed']??$d['customers'] ?> / <?= $last['sold'] ?></b></span><span>Resultado de la venta <b><?= money($last['income']-$last['cost']-($last['labor']??0)) ?></b></span></div><p>Referencia para esta calidad: <?= money($d['reference_price']) ?>. Demanda: <?= $d['base'] ?> base <?= $d['quality_adjustment']>=0?'+':'' ?><?= $d['quality_adjustment'] ?> por calidad <?= $d['perception_adjustment']>=0?'+':'' ?><?= $d['perception_adjustment'] ?> por precio percibido + <?= (int)($d['precision_adjustment']??0) ?> por medición precisa = <?= $d['potential_customers']??$d['customers'] ?> clientes potenciales; el equipo puede atender hasta <?= $d['capacity']??15 ?> por apertura. Sin atención: <?= (int)($last['unattended']??0) ?> · Sin producto: <?= (int)($last['no_stock']??0) ?>. Atención: <?= money($last['labor']??0) ?>. Resultado de la apertura = ingresos − costo de lo vendido − atención.</p></section><section class="summary"><h2>Historial de tandas y precios</h2><p>Compará cada apertura y probá precios diferentes para tus lotes.</p><div class="history-table"><table><thead><tr><th>Apertura</th><th>Tanda</th><th>Precio por paquete</th><th>Vendidos</th><th>Ingresos</th></tr></thead><tbody><?php foreach($history as $i=>$entry): $number=isset($entry['lot_id'])?array_search($entry['lot_id'],array_keys($productions),true):false; ?><tr><td><?= $i+1 ?></td><td><?= $number===false?'Anterior':$number+1 ?></td><td><?= money($entry['price']) ?></td><td><?= (int)$entry['sold'] ?></td><td><?= money($entry['income']) ?></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?><section class="summary"><h2>Resultados de tu negocio</h2><div><span>Ingresos <b><?= money($state['income']) ?></b></span><span>Costo de lo vendido <b><?= money($state['cost_of_sales']) ?></b></span><span>Gastos <b><?= money($state['expenses']) ?></b></span><span>Resultado por venta de equipos <b><?= money($state['asset_result']) ?></b></span><span>Ganancia <b><?= money($state['profit']) ?></b></span></div><p>El dinero disponible también refleja lo que compraste, como el horno y los ingredientes. Abriste el puesto <?= count($history) ?> veces en esta sesión.</p></section>
<?php endif; ?>
<footer><?= isset($_SESSION['student_id']) ? 'Tu partida se guarda en el servidor del grupo.' : 'Partida de invitado: uníte a un grupo para guardar tu avance.' ?></footer></main></div></div><script src="keep-scroll.js?v=1"></script><script type="module" src="worksheet.js?v=20261224-corto"></script><?php if(isset($_GET['inside'])&&!empty($_SESSION['city_clock_notice'])): unset($_SESSION['city_clock_notice']); ?><script>window.parent.postMessage({type:'business-clock-change'},location.origin);</script><?php endif; ?><?php if(in_array($place,['bakery','shop'],true)&&!empty($_SESSION['bakery_job'])): ?><script src="bakery-clock.js?v=20261219-reloj"></script><?php endif; ?><?php if (isset($_GET['inside'])): ?><script>document.querySelectorAll('a[href^="?place="]').forEach(a=>{const target=new URL(a.href);target.searchParams.set('inside','1');a.href=target.toString();});</script><?php if($worldNotice): ?><script>window.parent.postMessage(<?= json_encode(['type'=>'business-world-update','event'=>$worldNotice],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?>,window.location.origin);</script><?php endif; ?><?php endif; ?></body></html>
