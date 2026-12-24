<?php
// Equipo compartido por la cocina y el puesto: se incluye en los dos locales.
if(!isset($staffOptions)){http_response_code(403);exit;}
$hired=$_SESSION['staff']??'';$isHired=isset($staffOptions[$hired]);
$where=$hired==='shared'?\BusinessTycoon\ShopSimulation::location($_SESSION['worker']??null,\BusinessTycoon\CityClock::simulationTime($_SESSION,microtime(true))):null;
$moveTo=$place==='shop'?'shop':'bakery';
ob_start(); ?>
<form method="post" class="sale-form"><input type="hidden" name="place" value="<?= esc($place) ?>"><label for="staff-choice">Elegí el equipo para ambos locales</label><select id="staff-choice" name="staff"><?php foreach($staffOptions as $key=>$option): ?><option value="<?= esc($key) ?>" <?= $hired===$key?'selected':'' ?>><?= esc($option['name']) ?> · atender <?= money($option['sales']) ?>/apertura · hasta <?= $option['capacity'] ?> clientes</option><?php endforeach; ?></select><button name="action" value="staff_update"><?= $isHired?'Cambiar equipo':'Contratar equipo' ?></button></form>
<p>Para cocinar, el equipo de la <a href="?place=costs&amp;return=<?= esc($place) ?>">planilla</a> debe coincidir con el contratado.</p>
<details class="why"><summary>¿Por qué?</summary><p>Elegí quién prepara las galletitas y quién atiende. Una sola persona hace las dos tareas en momentos distintos y puede atender hasta 8 clientes por apertura; con dos personas pueden atender hasta 15.</p>
<p>Los tiempos e importes de mano de obra son supuestos del juego. La elaboración depende del método elegido en la planilla y se paga por tanda y forma parte de su costo. La atención se paga por cada apertura, incluso si no se vende; es un gasto de venta. Contratar o cambiar de equipo no tiene un pago adicional.</p></details>
<?php $staffForm=(string)ob_get_clean(); ?>
<section class="summary staffing"><h2><?= $isHired?'Tu equipo':'Contratá a tu equipo' ?></h2>
<?php if(!$isHired): ?><p>¿Una persona para todo o una para cada tarea?</p><?= $staffForm ?>
<?php else: ?><p><strong><?= esc($staffOptions[$hired]['name']) ?>.</strong>
<?php if($where===null): ?>Una está en la cocina y la otra en el mostrador.</p>
<?php elseif($where==='moving'): ?>Está caminando <?= ($_SESSION['worker']['to']??'')==='shop'?'al mostrador de tu puesto':'a la cocina' ?>.</p>
<?php else: ?>Ahora está <?= $where==='bakery'?'en la cocina':'en el mostrador de tu puesto' ?>.<?= $place==='shop'&&$where==='bakery'?' Sin nadie en el mostrador, los clientes se van.':'' ?></p>
<?php if($where!==$moveTo&&empty($_SESSION['bakery_job'])): ?><form method="post"><input type="hidden" name="place" value="<?= esc($place) ?>"><input type="hidden" name="target" value="<?= $moveTo ?>"><button name="action" value="staff_move"><?= $moveTo==='shop'?'Traer al mostrador':'Llamar a la cocina' ?> →</button></form>
<?php elseif($where!==$moveTo): ?><p>Cuando termine la tanda, vuelve solo al mostrador.</p><?php endif; ?>
<?php endif; ?>
<details class="why"><summary>Cambiar equipo</summary><?= $staffForm ?></details><?php endif; ?></section>
