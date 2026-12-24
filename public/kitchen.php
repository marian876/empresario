<?php
use BusinessTycoon\ConceptQuiz;
// Cocina: primero qué se puede preparar hoy, después el equipo.
if(!isset($planDescription,$staffOptions)){http_response_code(403);exit;}
$legacyPlan=$planDescription['recipe']==='legacy';
$stock=[];foreach($planDescription['choices'] as $key)$stock[$key]=(int)($state['materials'][$key]['quantity']??0);
$maxBatches=$legacyPlan?0:min(MAX_BATCHES,min($stock));
$batchPay=$planDescription['energy']+$planDescription['productionLabor'];
$affordable=intdiv(max(0,(int)$state['cash']),max(1,$batchPay));
$lacking=[];foreach($stock as $key=>$quantity)if($quantity<1)$lacking[]=mb_strtolower($ingredients[$key]['name']);
$quizPassed=ConceptQuiz::passed($_SESSION);$readyToCook=$canCookLegacy||($canCookStandard&&$maxBatches>0&&$affordable>0);
// Las preguntas aparecen cuando lo demás ya está: son el último paso antes de cocinar.
$askFirst=$readyToCook&&!$quizPassed;
$canCookLegacy=$canCookLegacy&&$quizPassed;
$canPrepare=$canCookStandard&&$quizPassed&&$maxBatches>0&&$affordable>0;
$hint=match(true){
    !empty($_SESSION['bakery_job'])=>null,
    (bool)$missingEquipment=>'Te falta: '.implode(', ',$missingEquipment).'. Visitá la tienda de equipos.',
    !$planReady=>'Primero completá bien tu planilla de costos y guardala.',
    !$matchingOven=>'La planilla debe usar el horno que compraste.',
    !isset($staffOptions[$_SESSION['staff']??''])=>'Primero contratá a tu equipo, acá arriba.',
    !$matchingStaff=>'El equipo contratado y el de la planilla tienen que ser el mismo.',
    !$workerAtBakery=>'Falta quien prepare: llamá a tu persona a la cocina, acá abajo.',
    $askFirst=>'Respondé tus 3 preguntas, acá arriba, y cocinás.',
    $canCookLegacy=>'Tu planilla está lista para los ingredientes de la versión anterior.',
    (bool)$lacking=>'Te falta '.implode(', ',$lacking).'. Visitá el mercado.',
    $affordable<1=>'No te alcanza el dinero para pagar la preparación ('.money($batchPay).').',
    default=>'¡Todo listo! Elegí cuántos paquetes querés preparar.',
};
?>
<div class="scene bakery-scene"><span>👩‍🍳</span><div><h2>Bienvenido/a a tu cocina</h2><p>Un paquete de cada ingrediente = 10 paquetes de galletitas.</p></div></div>
<?php $hireFirst=!isset($staffOptions[$_SESSION['staff']??'']);if($hireFirst)require __DIR__.'/staffing.php';if($askFirst)require __DIR__.'/concept_quiz.php'; ?>
<section class="summary kitchen-order"><h2>🍪 Galletitas caseras</h2>
<?php if($hint===null): ?><p id="bakery-progress" class="sheet-status success" role="status">Hay una tanda en el horno. El reloj del barrio marca lo que falta.</p>
<?php else: ?><p class="sheet-status <?= $canPrepare||$canCookLegacy?'success':'needs-work' ?>" role="status"><?= esc($hint) ?></p><?php endif; ?>
<?php if(!$legacyPlan): ?><ul class="pantry"><?php foreach($stock as $key=>$quantity): ?><li class="<?= $quantity?'':'is-empty' ?>"><span><?= esc($ingredients[$key]['name']) ?></span><b><?= $quantity ?></b></li><?php endforeach; ?><li class="<?= $oven?'':'is-empty' ?>"><span>Horno</span><b><?= $oven?esc($oven['name']):'Todavía no tenés' ?></b></li></ul>
<?php if(empty($_SESSION['bakery_job'])): ?><form method="post" class="sale-form"><input type="hidden" name="place" value="bakery"><?php foreach($planDescription['choices'] as $category=>$key): ?><input type="hidden" name="<?= esc($category) ?>" value="<?= esc($key) ?>"><?php endforeach; ?>
<label for="batches">¿Cuántos paquetes preparás?</label><select id="batches" name="batches" <?= $canPrepare?'':'disabled' ?>><?php for($n=1;$n<=max(1,$maxBatches);$n++): ?><option value="<?= $n ?>" <?= $n>$affordable?'disabled':'' ?>><?= 10*$n ?> paquetes · <?= $planDescription['minutes']*$n ?> min · pagás <?= money($batchPay*$n) ?><?= $n>$affordable&&$maxBatches>0?' (no te alcanza)':'' ?></option><?php endfor; ?></select>
<button name="action" value="produce" <?= $canPrepare?'':'disabled' ?>>Preparar →</button></form><?php endif; ?>
<?php elseif(empty($_SESSION['bakery_job'])): ?><form method="post"><input type="hidden" name="place" value="bakery"><input type="hidden" name="recipe" value="legacy"><button name="action" value="produce" <?= $canCookLegacy?'':'disabled' ?>>Usar 10 ingredientes de la versión anterior</button></form><?php endif; ?></section>
<?php if(!$hireFirst)require __DIR__.'/staffing.php'; ?>
