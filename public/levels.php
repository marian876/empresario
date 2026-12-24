<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameStore.php';require __DIR__.'/../src/GameProgress.php';require __DIR__.'/../src/GameConfig.php';require __DIR__.'/../src/MarketRules.php';require __DIR__.'/../src/ProductionPlanning.php';require __DIR__.'/../src/WorksheetCalculator.php';require_once __DIR__.'/../src/ShopSimulation.php';require __DIR__.'/../src/BakeryPause.php';require_once __DIR__.'/../src/PrintLevel.php';require_once __DIR__.'/../src/CityClock.php';
use BusinessTycoon\{EconomicEngine,GameStore,GameProgress,GameConfig,MarketRules,BakeryPause,PrintLevel,BusinessFinance,CityClock};
session_start();require __DIR__.'/../src/StudentAccess.php';$store=null;$transaction=false;
try{
 if(isset($_SESSION['student_id'])){$store=new GameStore();if($_SERVER['REQUEST_METHOD']==='POST'){$store->begin();$transaction=true;}$payload=$store->load((int)$_SESSION['student_id']);if($payload===null)throw new DomainException('No encontramos la partida.');GameProgress::restore($_SESSION,$payload);$settings=$store->classSettings((int)$_SESSION['student_class_id']);}
 else $settings=['level2_enabled'=>true,'bakery_running'=>true];
 if(!isset($_SESSION['game'])){$game=new EconomicEngine('demo','partida-demo','ronda-1');$game->contribute('capital',GameConfig::INITIAL_GIFT);$_SESSION['game']=$game;$_SESSION['onboarding']=['status'=>'pending'];}
 $message='';
 if($_SERVER['REQUEST_METHOD']==='POST'){
    if(CityClock::onboarding($_SESSION))throw new DomainException('Primero revisá las indicaciones y comenzá la partida.');
    $target=(int)($_POST['level']??0);if(!in_array($target,[1,2],true))throw new DomainException('Elegí un nivel válido.');
    if($target===2&&!$settings['level2_enabled'])throw new DomainException('Tu docente todavía no habilitó el nivel 2.');
    $now=microtime(true);CityClock::advance($_SESSION,$_SESSION['game'],$now);
    if($target===2){
        if(!isset($_SESSION['printing'])){$_SESSION['printing']=PrintLevel::fresh($now);CityClock::attachPrinting($_SESSION,$now);}
        $raw=(string)($_POST['transfer']??'0');
        if(!preg_match('/^(0|[1-9][0-9]{0,9})$/D',$raw))throw new DomainException('Ingresá un importe entero válido para transferir.');
        $amount=(int)$raw;if($amount>0)BusinessFinance::transfer($_SESSION['game'],$_SESSION['printing'],(string)($_POST['funding_nonce']??''),'to_workshop',$amount);
    }
    $_SESSION['level']=$target;BakeryPause::sync($_SESSION,$_SESSION['game'],$target===2&&!$settings['bakery_running'],CityClock::simulationTime($_SESSION,$now));
    if($store){$payload=GameProgress::extract($_SESSION);$store->save((int)$_SESSION['student_id'],$payload,GameProgress::summarize($payload,MarketRules::catalog(),GameConfig::ovens()));$store->commit();$transaction=false;}
    if(isset($_GET['inside'])){echo '<!doctype html><script>window.parent.postMessage({type:"business-level-change"},location.origin)</script>';exit;}
    header('Location: world.php',true,303);exit;
 }
}catch(Throwable $e){if($transaction)try{$store->rollback();}catch(Throwable $ignored){}$message=$e instanceof DomainException?$e->getMessage():'No se pudo acceder a la configuración. Si usás Hostinger, importá database/002_level_settings.sql.';}
function escLevel(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="learning.css"><link rel="stylesheet" href="group.css"><title>Elegir nivel</title><link rel="icon" type="image/x-icon" href="favicon.ico?v=1"><link rel="stylesheet" href="informacion.css?v=1"><link rel="stylesheet" href="barrio-theme.css?v=20261221-barrio"><link rel="stylesheet" href="film-pages.css?v=1"></head><body><main class="group-page"><section class="panel"><span class="eyebrow">EL MISMO BARRIO · DOS EMPRENDIMIENTOS</span><h1>Elegí tu nivel</h1><?php if(!empty($message)): ?><p role="alert"><?= escLevel($message) ?></p><?php endif; ?><p>Empezaste la panadería con un regalo de egreso de <strong>G. 1.000.000</strong>: es capital para invertir, no una venta ni una ganancia.</p><p>Los locales del otro nivel siguen en el barrio, pero solo podés entrar a los que corresponden al nivel seleccionado.</p><form method="post"><button name="level" value="1">Nivel 1 · Panadería</button></form><?php if(empty($settings['level2_enabled'])): ?><p>El nivel 2 se habilita desde la vista docente del grupo.</p><?php else: ?><?php $bakeryCash=$_SESSION['game']->snapshot()['cash'];$suggested=isset($_SESSION['printing'])?0:($settings['bakery_running']?intdiv($bakeryCash,2):$bakeryCash); ?><p>Al pasar al nivel 2, la panadería <?= $settings['bakery_running']?'continúa funcionando':'queda pausada hasta que vuelvas' ?>. Su dinero disponible es <strong>G. <?= number_format($bakeryCash,0,',','.') ?></strong>.</p><p>Elegí cuánto trasladar al taller. Ese dinero se descuenta de la panadería; si continúa abierta, reservá fondos para sus compras y gastos. También podés solicitar un crédito dentro del taller.</p><form method="post" class="account-form"><label>Transferir al taller (G.) <input type="number" name="transfer" min="0" max="<?= (int)$bakeryCash ?>" step="1" value="<?= (int)$suggested ?>" required></label><input type="hidden" name="funding_nonce" value="<?= bin2hex(random_bytes(16)) ?>"><button name="level" value="2">Nivel 2 · Impresión 3D</button></form><?php endif; ?></section></main></body></html>
