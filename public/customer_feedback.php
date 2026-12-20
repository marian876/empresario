<?php
// Esta vista explica únicamente datos conservados en la partida y reglas de la simulación.
$allFeedback=$_SESSION['feedback']??[];$history=$_SESSION['market_history']??[];$last=$history?end($history):null;
$topics=['attention'=>'Atención','product'=>'Producto','price'=>'Precio'];
$previous=count($history)>1?$history[count($history)-2]:null;
$costLink='?place=costs'.(isset($_GET['inside'])?'&amp;inside=1':'');
?>
<section class="summary customer-insights">
<h2>¿Qué nos dicen las caritas?</h2>
<p>El cartel suma las opiniones simuladas de <strong>todas las aperturas</strong>. Cada cliente puede opinar de la atención y del precio publicado; solo quien compró califica el producto. Los datos se registran cuando se procesa cada visita, por lo que pueden aparecer aquí antes de que el personaje termine su recorrido hasta el cartel.</p>
<div class="history-table"><table><thead><tr><th>Aspecto</th><th>🙂 Bien</th><th>😐 Regular</th><th>🙁 Mal</th><th>Conformidad</th></tr></thead><tbody>
<?php foreach($topics as $key=>$label): $votes=$allFeedback[$key]??[];$happy=(int)($votes['happy']??0);$neutral=(int)($votes['neutral']??0);$sad=(int)($votes['sad']??0);$count=$happy+$neutral+$sad; ?>
<tr><th><?= esc($label) ?></th><td><?= $happy ?></td><td><?= $neutral ?></td><td><?= $sad ?></td><td><?= $count?((int)round($happy*100/$count)).' % ('.$happy.' de '.$count.')':'Sin opiniones' ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<p>Conformidad = caritas felices ÷ total de opiniones de ese aspecto × 100. Una muestra pequeña puede cambiar mucho con la próxima opinión.</p>
</section>
<?php if(!$last): ?>
<section class="summary"><h2>Todavía no hay una apertura</h2><p>Prepará una tanda, elegí un precio y abrí el puesto. Después volvé al cartel para analizar qué pasó.</p><p><a href="<?= $costLink ?>">Abrir mi planilla de costos →</a></p></section>
<?php else:
$d=$last['demand']??[];$quality=(int)($last['quality']??0);$price=(int)($last['price']??0);$reference=(int)($d['reference_price']??0);$likes=(int)($d['likes_percent']??0);$perception=(string)($d['price_perception']??'');
$processed=(int)($last['processed']??0);$sold=(int)($last['sold']??0);$unattended=(int)($last['unattended']??0);$noStock=(int)($last['no_stock']??0);$capacityLost=$last['capacity_lost']??null;
$income=(int)($last['income']??0);$cost=(int)($last['cost']??0);$labor=(int)($last['labor']??0);$result=$income-$cost-$labor;
$byOpening=$last['feedback']??null;$product=$byOpening['product']??[];$productTotal=(int)($product['happy']??0)+(int)($product['neutral']??0)+(int)($product['sad']??0);
$lotId=(string)($last['lot_id']??'');$production=$productions[$lotId]??null;$recipe=[];foreach(($production['consumed']??[]) as $id=>$unused)$recipe[]=$ingredients[$id]['name']??($id==='Ingredientes'?'Ingredientes de la versión anterior':$id);
?>
<section class="summary customer-insights">
<h2>La última apertura: datos para decidir</h2>
<?php if(!empty($_SESSION['shop_cycle']['open'])): ?><p><strong>La apertura sigue en curso.</strong> Estos resultados pueden cambiar a medida que llegan los clientes.</p><?php endif; ?>
<p><?= $lotId==='none'?'Abriste sin ofrecer productos.':('Tanda con ingredientes de calidad '.esc(mb_strtolower($qualityLabels[$quality]??'sin registrar')).'.') ?> Precio: <strong><?= money($price) ?></strong>. Clientes procesados: <strong><?= $processed ?></strong> de <?= (int)($d['potential_customers']??$d['customers']??0) ?> estimados. Paquetes vendidos: <strong><?= $sold ?></strong>.</p>
<?php if($recipe): ?><p>Ingredientes de esta tanda: <?= esc(implode(', ',$recipe)) ?>.</p><?php endif; ?><?php if(isset($production['preparation']['measured'])): ?><p><?= !empty($production['preparation']['measured'])?'Esta tanda se preparó con balanza: la precisión suma 10 puntos al gusto estimado.':'Esta tanda se preparó sin balanza: se aplica el gusto base de sus ingredientes.' ?> Es una regla simulada.</p><?php endif; ?>
<div class="insight-grid">
<article class="choice"><h3>🙂 Atención</h3>
<?php if($processed===0): ?><p>Todavía no hay visitas procesadas para evaluar la atención.</p><?php else: ?><p><?= $unattended ?> <?= $unattended===1?'cliente se fue':'clientes se fueron' ?> porque no había nadie atendiendo.<?php if($capacityLost!==null): ?> <?= (int)$capacityLost ?> no <?= (int)$capacityLost===1?'pudo':'pudieron' ?> ser <?= (int)$capacityLost===1?'atendido':'atendidos' ?> por la capacidad del equipo.<?php endif; ?></p><p><?= $noStock ?> <?= $noStock===1?'persona encontró':'personas encontraron' ?> el puesto sin producto. Esa situación se registra por separado de la atención.</p><?php endif; ?>
<p><strong>Para probar:</strong> comprobá que la persona esté en el puesto al abrir, compará la capacidad de los equipos y prepará existencias suficientes.</p></article>
<article class="choice"><h3>🍪 Producto</h3>
<?php if($lotId==='none'): ?><p>No había producto: nadie pudo probarlo ni calificar su sabor en esta apertura. La calidad del plan solo se usó para estimar la demanda.</p>
<?php elseif(!$processed): ?><p>Nadie llegó a probar esta tanda durante la apertura, así que no hay opiniones nuevas sobre el producto.</p>
<?php elseif($byOpening===null): ?><p>Esta apertura es anterior al registro detallado: no podemos separar sus opiniones del total histórico.</p>
<?php elseif(!$productTotal): ?><p>Nadie compró en esta apertura, por eso no hay opiniones nuevas sobre el producto.</p>
<?php else: ?><p>Entre <?= $productTotal ?> <?= $productTotal===1?'persona que compró':'personas que compraron' ?>: <?= (int)($product['happy']??0) ?> <?= (int)($product['happy']??0)===1?'indicó que le gustó':'indicaron que les gustó' ?>, <?= (int)($product['neutral']??0) ?> regular y <?= (int)($product['sad']??0) ?> mal.</p><?php endif; ?>
<?php if($likes): ?><p>Para esta calidad, el juego estima que gusta al <?= $likes ?> % de los clientes. Las preferencias individuales son simuladas: una opinión negativa indica que a esa persona no le gustó; el juego no identifica un ingrediente concreto como causa.</p><?php endif; ?>
<p><strong>Para probar:</strong> cambiá la combinación de ingredientes o probá usar balanza y revisá cómo varían la calidad estimada y el costo en la planilla antes de cocinar.</p></article>
<article class="choice"><h3>🏷️ Precio</h3>
<?php if($reference>0): ?><p>Para esta calidad, el valor de referencia simulado es <?= money($reference) ?>. Elegiste <?= money($price) ?>: el juego lo considera <strong><?= esc($perception) ?></strong> (bueno hasta la referencia; aceptable hasta un 20 % más; caro por encima).</p><?php if($processed===0): ?><p>No hubo visitas procesadas: esta percepción es una regla del modelo, no una opinión recibida.</p><?php elseif($byOpening!==null): $priceVotes=$byOpening['price']??[]; ?><p>Opiniones recibidas sobre el precio en esta apertura: <?= (int)($priceVotes['happy']??0) ?> bien, <?= (int)($priceVotes['neutral']??0) ?> regular y <?= (int)($priceVotes['sad']??0) ?> mal.</p><?php endif; ?><?php else: ?><p>No quedó guardada la referencia de esta apertura anterior.</p><?php endif; ?>
<p><strong>Para probar:</strong> compará otro precio con la referencia y con el costo por paquete. Un precio menor puede atraer más personas, pero también reduce el ingreso por venta.</p></article>
</div>
<h3>¿La apertura dejó ganancia?</h3><p><?= money($income) ?> ingresos − <?= money($cost) ?> costo de los paquetes vendidos − <?= money($labor) ?> atención = <strong><?= money($result) ?></strong>. Los paquetes sin vender siguen en inventario.</p>
<?php if($processed===0 && (int)($d['customers']??0)===0): ?><p>Esta combinación de precio y calidad no atrajo interesados según la regla de demanda. Se pagó la atención aunque no hubiera ventas.</p><?php endif; ?>
<?php if($previous): $prevResult=(int)($previous['income']??0)-(int)($previous['cost']??0)-(int)($previous['labor']??0); ?><p>En la apertura anterior vendiste <?= (int)($previous['sold']??0) ?> paquetes y su resultado fue <?= money($prevResult) ?>. Compará también el precio, la calidad, las existencias y la atención: si cambian varios factores, no se puede atribuir la diferencia a uno solo.</p><?php endif; ?>
<p><a href="<?= $costLink ?>">Abrir mi planilla de costos →</a></p>
</section>
<section class="summary customer-insights"><h2>Compará todas las aperturas</h2><p>Abrí cada fila para ver qué decisiones y opiniones aportaron al total del cartel.</p>
<?php foreach(array_reverse($history,true) as $index=>$entry): $detail=$entry['demand']??[];$scores=$entry['feedback']??null;$entryQuality=(int)($entry['quality']??0);$entryCost=(int)($entry['income']??0)-(int)($entry['cost']??0)-(int)($entry['labor']??0); ?>
<details class="choice"><summary>Apertura <?= (int)$index+1 ?> · <?= money((int)($entry['price']??0)) ?> · <?= (int)($entry['sold']??0) ?> vendidos · resultado <?= money($entryCost) ?></summary>
<p>Calidad <?= esc(mb_strtolower($qualityLabels[$entryQuality]??'sin registrar')) ?><?php if(isset($detail['likes_percent'])): ?> · estimación de gusto <?= (int)$detail['likes_percent'] ?> %<?php endif; ?><?php if(isset($detail['reference_price'],$detail['price_perception'])): ?> · precio <?= esc((string)$detail['price_perception']) ?> frente a referencia de <?= money((int)$detail['reference_price']) ?><?php endif; ?>.</p>
<p>Visitas procesadas: <?= (int)($entry['processed']??0) ?> · sin atención: <?= (int)($entry['unattended']??0) ?> · sin producto: <?= (int)($entry['no_stock']??0) ?><?php if(isset($entry['capacity_lost'])): ?> · capacidad agotada: <?= (int)$entry['capacity_lost'] ?><?php endif; ?>.</p>
<?php if($scores===null): ?><p>Esta apertura es anterior al registro detallado; sus opiniones están en el acumulado, pero no se pueden separar con seguridad.</p><?php else: ?><ul><?php foreach($topics as $key=>$label): $v=$scores[$key]??[]; ?><li><?= esc($label) ?>: <?= (int)($v['happy']??0) ?> bien, <?= (int)($v['neutral']??0) ?> regular, <?= (int)($v['sad']??0) ?> mal.</li><?php endforeach; ?></ul><?php endif; ?>
</details><?php endforeach; ?></section>
<?php endif; ?>
