<?php
// Palabras clave y tres preguntas al azar. Se incluye en la planilla y en la cocina.
use BusinessTycoon\ConceptQuiz;
if(!isset($planDescription)){http_response_code(403);exit;}
$conceptList=static function(array $keys): void { ?><ul class="concept-cards"><?php foreach($keys as $key): [$icon,$name,$text]=ConceptQuiz::concepts()[$key]; ?><li><span aria-hidden="true"><?= $icon ?></span><div><b><?= esc($name) ?></b><p><?= esc($text) ?></p></div></li><?php endforeach; ?></ul><?php };
$main=['costo','gasto','inversion','depreciacion'];$more=array_values(array_diff(array_keys(ConceptQuiz::concepts()),$main));
$items=ConceptQuiz::current($_SESSION);$bank=ConceptQuiz::bank();$quizPassed=ConceptQuiz::passed($_SESSION);
$quizShown=$place!=='costs'||(!$quizPassed&&empty($_SESSION['concept_quiz']['rounds']));
if(!$quizShown): ?>
<details class="why concept-help"><summary>📖 ¿Qué es un costo, un gasto, una inversión…?</summary><?php $conceptList(array_keys(ConceptQuiz::concepts())); ?></details>
<?php return; endif; ?>
<section class="learning concept-quiz" id="preguntas"><span class="learning-label"><?= $place==='costs'?'PASO 2':'ANTES DE COCINAR' ?></span>
<?php if(!$items): ?><h2>Las palabras que vas a usar</h2><?php $conceptList($main); ?>
<details class="why"><summary>Más palabras</summary><?php $conceptList($more); ?></details>
<p>¿Listo/a? Respondé <strong>3 preguntas</strong> para <?= ConceptQuiz::sheetOpen($_SESSION)?'poder cocinar':'abrir tu planilla' ?>.</p>
<form method="post"><input type="hidden" name="place" value="<?= esc($place) ?>"><button name="action" value="quiz_start">Ver mis preguntas →</button></form>
<?php else: ?><h2>3 preguntas y seguís</h2><p>Si alguna no sale, te explicamos y te toca otra. No perdés dinero.</p>
<details class="why"><summary>📖 Repasar las palabras</summary><?php $conceptList(array_keys(ConceptQuiz::concepts())); ?></details>
<form method="post"><input type="hidden" name="place" value="<?= esc($place) ?>">
<?php foreach($items as $slot=>$item): [,$question,$options,$explain]=$bank[$item['id']]; ?>
<?php if($item['ok']): ?><div class="quiz-item is-right"><b>✓ <?= esc($question) ?></b><p><?= esc($options[0]) ?>. <?= esc($explain) ?></p></div>
<?php else: ?><?php if(isset($bank[$item['missed']??''])): $missed=$bank[$item['missed']]; ?><div class="quiz-note" role="status"><b>Casi. <?= esc($missed[1]) ?></b><p>Era: <strong><?= esc($missed[2][0]) ?></strong>. <?= esc($missed[3]) ?> Ahora probá con esta:</p></div><?php endif; ?>
<fieldset class="quiz-item"><legend><?= $slot+1 ?>. <?= esc($question) ?></legend><input type="hidden" name="quiz_id[<?= $slot ?>]" value="<?= esc($item['id']) ?>"><?php foreach($item['order'] as $position=>$option): ?><label><input type="radio" name="quiz[<?= $slot ?>]" value="<?= $position ?>" required> <span><?= esc($options[$option]) ?></span></label><?php endforeach; ?></fieldset><?php endif; ?>
<?php endforeach; ?><button name="action" value="quiz_answer">Responder</button></form><?php endif; ?></section>
