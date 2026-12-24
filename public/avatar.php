<?php
declare(strict_types=1);
require __DIR__.'/../src/Avatar.php';require __DIR__.'/../src/Presence.php';
use BusinessTycoon\{Avatar,Presence};
session_start();require __DIR__.'/../src/StudentAccess.php';
$student=(int)$_SESSION['student_id'];$class=(int)$_SESSION['student_class_id'];$name=(string)($_SESSION['student_name']??'');
$_SESSION['group_csrf']??=bin2hex(random_bytes(24));$csrf=$_SESSION['group_csrf'];
// Se libera la sesión enseguida para no hacer esperar al resto del juego.
session_write_close();header('Cache-Control: no-store');
$json=static function(array $data,int $status=200):never{http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;};
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!hash_equals($csrf,(string)($_POST['csrf']??'')))$json(['error'=>'La página venció. Cerrá y abrí de nuevo tu avatar.'],403);
    try{$json(['avatar'=>Avatar::save($student,$_POST)]);}
    catch(DomainException $e){$json(['error'=>$e->getMessage()],422);}
    catch(Throwable $e){$json(['error'=>'No se pudo guardar. Probá de nuevo.'],503);}
}
if(isset($_GET['curso'])){
    // Si el curso no comparte la ciudad, nadie recibe los datos de sus compañeros.
    try{$avatars=(new Presence())->shared($class)?Avatar::ofClass($class):[];}catch(Throwable $e){$avatars=[];}
    $json(['avatars'=>(object)$avatars]);
}
try{$mine=Avatar::ofClass($class)[$student]??null;}catch(Throwable $e){$mine=null;}
$h=static fn(string $text):string=>htmlspecialchars($text,ENT_QUOTES,'UTF-8');
$data=json_encode(['student'=>$student,'avatar'=>$mine,'options'=>Avatar::options()],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mi avatar</title><link rel="stylesheet" href="avatar.css?v=2"></head>
<body><main class="avatar">
<section class="avatar-stage"><canvas id="avatar-view" role="img" aria-label="Vista previa de tu personaje"></canvas><b class="avatar-name"><?= $h(Presence::shortName($name)) ?></b><button type="button" id="avatar-random">🎲 Sorprendeme</button></section>
<form id="avatar-form"><input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><h1 id="avatar-title">¿Cómo te van a ver tus compañeros?</h1>
<?php $groups=[];foreach(Avatar::options() as $part=>$group){if(isset($group['together']))$groups[$group['together']][$part]=$group;else $groups[$part]=$group;}
foreach($groups as $name=>$group): $single=isset($group['options']);$inputs=$single?$group['options']:$group; ?><fieldset data-part="<?= $h($name) ?>"><legend><?= $h($single?$group['label']:$name) ?><?php if(!$single): ?> <small>Podés elegir varios</small><?php endif; ?></legend><div class="choices"><?php foreach($inputs as $key=>$option): ?><label class="<?= isset($option['color'])?'swatch':'chip' ?>"<?= isset($option['color'])?' style="--tone:'.$h($option['color']).'" title="'.$h($option['label']).'"':'' ?>><?php if($single): ?><input type="radio" name="<?= $h($name) ?>" value="<?= $h($key) ?>" required><?php else: ?><input type="checkbox" name="<?= $h($key) ?>" value="yes"><?php endif; ?><span><?= $h($option['label']) ?></span></label><?php endforeach; ?><?php if(array_filter($inputs,static fn(array $o):bool=>isset($o['for']))): ?><button type="button" class="more" aria-expanded="false">Ver más</button><?php endif; ?></div></fieldset><?php endforeach; ?>

<div class="avatar-save"><button type="submit">Guardar mi avatar</button><p id="avatar-status" role="status"></p></div></form>
</main><script type="application/json" id="avatar-data"><?= $data ?></script><script type="module" src="avatar-editor.mjs?v=2"></script></body></html>
