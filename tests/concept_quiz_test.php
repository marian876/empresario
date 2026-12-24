<?php
declare(strict_types=1);
require __DIR__.'/../src/ConceptQuiz.php';
use BusinessTycoon\ConceptQuiz;
function verify(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
$bank=ConceptQuiz::bank();$byConcept=[];
foreach($bank as $id=>[$concept,$question,$options,$explain]){
    verify(isset(ConceptQuiz::concepts()[$concept])&&count($options)===3&&count(array_unique($options))===3&&$question!==''&&$explain!=='','pregunta completa: '.$id);
    $byConcept[$concept][]=$id;
}
verify(count($byConcept)===count(ConceptQuiz::concepts())&&min(array_map('count',$byConcept))>=3,'cada concepto explicado tiene al menos 3 preguntas');
$reply=static function(array $session,array $wrong=[]):array{$ids=[];$choices=[];foreach(ConceptQuiz::current($session) as $slot=>$item){if($item['ok'])continue;$ids[$slot]=$item['id'];$choices[$slot]=(string)array_search(in_array($slot,$wrong,true)?1:0,$item['order'],true);}return [$ids,$choices];};
$session=[];verify(!ConceptQuiz::sheetOpen($session)&&!ConceptQuiz::passed($session),'comienza cerrada');
ConceptQuiz::start($session);$first=ConceptQuiz::current($session);
verify(count($first)===3&&count(array_unique(array_map(fn($i)=>$bank[$i['id']][0],$first)))===3,'tres preguntas de conceptos distintos');
ConceptQuiz::start($session);verify(ConceptQuiz::current($session)===$first,'recargar no cambia las preguntas');
[$ids,$choices]=$reply($session,[1]);verify(!ConceptQuiz::answer($session,$ids,$choices),'un error no aprueba');
$next=ConceptQuiz::current($session);verify($next[0]['ok']&&$next[2]['ok']&&!$next[1]['ok'],'conserva las correctas');
verify($next[1]['id']!==$first[1]['id']&&$bank[$next[1]['id']][0]===$bank[$first[1]['id']][0]&&$next[1]['missed']===$first[1]['id'],'explica y cambia por otra del mismo concepto');
try{ConceptQuiz::answer($session,$ids,$choices);verify(false,'faltó rechazar el envío viejo');}catch(DomainException $e){}
foreach([['x'],[''],[]] as $bad)try{ConceptQuiz::answer($session,[1=>$next[1]['id']],$bad?[1=>$bad[0]]:[]);verify(false,'faltó rechazar la respuesta inválida');}catch(DomainException $e){}
verify(ConceptQuiz::answer($session,...$reply($session))&&ConceptQuiz::passed($session)&&ConceptQuiz::sheetOpen($session),'las tres correctas aprueban');
verify(ConceptQuiz::answer($session,[],[])&&$session['concept_quiz']['rounds']===1,'un reenvío no suma otra ronda');
ConceptQuiz::consume($session);verify(!ConceptQuiz::passed($session)&&ConceptQuiz::sheetOpen($session)&&count(ConceptQuiz::current($session))===3,'cada tanda pide preguntas nuevas');
$used=array_column($first,'id');verify(!array_intersect($used,array_column(ConceptQuiz::current($session),'id')),'no repite mientras haya nuevas');
for($i=0;$i<60;$i++){verify(ConceptQuiz::answer($session,...$reply($session)),'ronda '.$i);ConceptQuiz::consume($session);verify(count(array_unique(array_map(fn($x)=>$bank[$x['id']][0],ConceptQuiz::current($session))))===3,'tres conceptos aunque se agote el banco');}
$draws=[];$places=[0,0,0];for($i=0;$i<200;$i++){$s=[];ConceptQuiz::start($s);$draws[implode(',',array_column(ConceptQuiz::current($s),'id'))]=1;foreach(ConceptQuiz::current($s) as $x)$places[array_search(0,$x['order'],true)]++;}
verify(count($draws)>150&&min($places)>120,'cada alumno recibe un sorteo distinto y la correcta cambia de lugar');
verify(ConceptQuiz::sheetOpen(['plan_worksheet'=>['formulae'=>[]]]),'quien ya usaba la planilla no la pierde');
echo "Preguntas de conceptos: sorteo, corrección, explicación y repetición correctas\n";
