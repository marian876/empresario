<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';
require __DIR__.'/../src/WorksheetCalculator.php';
require __DIR__.'/../src/MarketRules.php';
require __DIR__.'/../src/ProductionPlanning.php';
require __DIR__.'/../src/GameStore.php';
require __DIR__.'/../src/GameProgress.php';
require __DIR__.'/../src/GameConfig.php';
require __DIR__.'/../src/EdumegClient.php';
require __DIR__.'/../src/EdumegStore.php';
require __DIR__.'/../src/SchoolAccounts.php';
require __DIR__.'/../src/AdminStore.php';
require __DIR__.'/../src/StaffSession.php';
require __DIR__.'/../src/CourseLabels.php';
require_once __DIR__.'/../src/BusinessFinance.php';
use BusinessTycoon\GameStore;
use BusinessTycoon\GameProgress;
use BusinessTycoon\GameConfig;
use BusinessTycoon\MarketRules;
use BusinessTycoon\EdumegClient;
use BusinessTycoon\EdumegStore;
use BusinessTycoon\EdumegPromotion;
use BusinessTycoon\SchoolAccounts;
use BusinessTycoon\AdminStore;
use BusinessTycoon\StaffSession;
use BusinessTycoon\CourseLabels;
session_start();
function h(string $value):string{return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}
$_SESSION['group_csrf']??=bin2hex(random_bytes(24));
$message='';
$isError=false;
try{$store=new GameStore();$school=new SchoolAccounts();}catch(Throwable $e){http_response_code(503);exit('No se pudo abrir la base de datos o falta actualizar el registro escolar. Pedile a la persona administradora que revise el servidor.');}
if(isset($_SESSION['staff_teacher_id'])){
    try{$staffStore=new AdminStore();$staff=StaffSession::current($staffStore);$allowed=$staff?array_map('intval',array_column($staffStore->courses($staff),'id')):[];if(!$staff||(int)$staff['id']!==(int)$_SESSION['staff_teacher_id']||!in_array((int)($_SESSION['teacher_class_id']??0),$allowed,true))unset($_SESSION['staff_teacher_id'],$_SESSION['teacher_class_id'],$_SESSION['edumeg_admin']);}
    catch(Throwable $e){unset($_SESSION['staff_teacher_id'],$_SESSION['teacher_class_id'],$_SESSION['edumeg_admin']);}
}
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        if(!hash_equals($_SESSION['group_csrf'],(string)($_POST['csrf']??'')))throw new DomainException('La sesión venció. Recargá la página e intentá otra vez.');
        $action=(string)($_POST['action']??'');$code=(string)($_POST['code']??'');$name=trim((string)($_POST['name']??''));$password=(string)($_POST['password']??'');
        if($action==='identify_login'){
            $email=mb_strtolower(trim((string)($_POST['email']??'')),'UTF-8');
            if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>255)throw new DomainException('Escribí un correo válido.');
            $_SESSION['login_email']=$email;
            try{$configured=(bool)new EdumegClient();}catch(Throwable $e){$configured=false;}
            if($configured&&!$school->hasLocalAccount($email)){header('Location: edumeg_start.php?identified=1',true,303);exit;}
            header('Location: group.php'.(isset($_GET['entry'])?'?entry=1':''),true,303);exit;
        }elseif($action==='change_login_email'){
            unset($_SESSION['login_email']);header('Location: group.php'.(isset($_GET['entry'])?'?entry=1':''),true,303);exit;
        }elseif($action==='create_class'){
            throw new DomainException('Los cursos los prepara la administración.');
        }elseif($action==='teacher_login'){
            $class=$store->teacherLogin($code,$password);session_regenerate_id(true);$_SESSION['teacher_class_id']=(int)$class['id'];$_SESSION['group_message']='Ingresaste a la vista docente.';
        }elseif($action==='request_reset'){
            $school->requestReset((string)($_POST['email']??''));$_SESSION['group_message']='Si la cuenta existe, tu solicitud quedó registrada. Pedile a tu docente el código temporal.';
        }elseif($action==='reset_password'){
            $student=$school->resetPassword((string)($_POST['email']??''),(string)($_POST['code']??''),$password,(string)($_POST['password2']??''));$payload=$store->load($student['id']);if($payload===null)throw new DomainException('No se encontró la partida.');
            session_regenerate_id(true);unset($_SESSION['edumeg_identity'],$_SESSION['teacher_class_id'],$_SESSION['staff_teacher_id'],$_SESSION['staff_id'],$_SESSION['edumeg_staff_id'],$_SESSION['edumeg_admin']);$_SESSION['student_id']=$student['id'];$_SESSION['student_class_id']=$student['classroom_id'];$_SESSION['student_name']=$student['name'];GameProgress::restore($_SESSION,$payload);$_SESSION['group_message']='Contraseña actualizada.';
        }elseif($action==='school_register'){
            try{$shared=(bool)new EdumegClient();}catch(Throwable $e){$shared=false;}if($shared)throw new DomainException('Creá tu cuenta escolar desde la opción Crear cuenta.');
            $payload=[];
            $student=$school->register((string)($_POST['first_name']??''),(string)($_POST['last_name']??''),(string)($_POST['email']??''),(int)($_POST['course_id']??0),$password,(string)($_POST['password2']??''),$payload,GameProgress::summarize($payload,MarketRules::catalog(),GameConfig::ovens()));
            session_regenerate_id(true);unset($_SESSION['edumeg_identity'],$_SESSION['teacher_class_id'],$_SESSION['staff_teacher_id'],$_SESSION['staff_id'],$_SESSION['edumeg_staff_id'],$_SESSION['edumeg_admin']);$_SESSION['student_id']=$student['id'];$_SESSION['student_class_id']=$student['classroom_id'];$_SESSION['student_name']=$student['name'];
            GameProgress::restore($_SESSION,$payload);$_SESSION['group_message']='Tu cuenta fue creada. Tu partida se guarda en el servidor.';
        }elseif($action==='school_login'){
            $student=$school->login((string)($_POST['email']??''),$password,(string)($_SERVER['REMOTE_ADDR']??''));$payload=$store->load($student['id']);
            if($payload===null)throw new DomainException('No se encontró la partida.');
            session_regenerate_id(true);unset($_SESSION['edumeg_identity'],$_SESSION['teacher_class_id'],$_SESSION['staff_teacher_id'],$_SESSION['staff_id'],$_SESSION['edumeg_staff_id'],$_SESSION['edumeg_admin']);$_SESSION['student_id']=$student['id'];$_SESSION['student_class_id']=$student['classroom_id'];$_SESSION['student_name']=$student['name'];
            GameProgress::restore($_SESSION,$payload);$_SESSION['group_message']='Partida recuperada. Ya podés seguir jugando.';
        }elseif($action==='student_register'){
            throw new DomainException('Para crear una cuenta nueva, completá el registro con tu correo del colegio.');
        }elseif($action==='student_login'){
            $student=$store->studentLogin($code,$name,$password);$payload=$store->load($student['id']);
            if($payload===null)throw new DomainException('No se encontró la partida.');
            session_regenerate_id(true);unset($_SESSION['edumeg_identity'],$_SESSION['teacher_class_id'],$_SESSION['staff_teacher_id'],$_SESSION['staff_id'],$_SESSION['edumeg_staff_id'],$_SESSION['edumeg_admin']);$_SESSION['student_id']=$student['id'];$_SESSION['student_class_id']=$student['classroom_id'];$_SESSION['student_name']=$student['name'];
            GameProgress::restore($_SESSION,$payload);$_SESSION['group_message']='Partida recuperada. Ya podés seguir jugando.';
        }elseif($action==='class_settings'){
            $teacher=(int)($_SESSION['teacher_class_id']??0);if(!$teacher)throw new DomainException('Ingresá como docente para cambiar la configuración.');
            $store->saveClassSettings($teacher,isset($_POST['level2_enabled']),isset($_POST['bakery_running']),isset($_POST['reset_enabled']),isset($_POST['shared_city']));
            $_SESSION['group_message']='Configuración del grupo actualizada.';
        }elseif($action==='edumeg_admin_login'){
            $teacher=(int)($_SESSION['teacher_class_id']??0);if(!$teacher)throw new DomainException('Ingresá como docente para vincular EduMeg.');
            if(!(new EdumegClient())->authorized((string)($_POST['link_key']??'')))throw new DomainException('La clave de conexión no coincide.');
            $_SESSION['edumeg_admin']=['class'=>$teacher,'expires'=>time()+900];$_SESSION['group_message']='Conexión autorizada. Elegí el curso que corresponde a este grupo.';
        }elseif($action==='edumeg_import'){
            $teacher=(int)($_SESSION['teacher_class_id']??0);$auth=$_SESSION['edumeg_admin']??[];
            if(!$teacher||($auth['class']??0)!==$teacher||($auth['expires']??0)<time())throw new DomainException('Autorizá la conexión de EduMeg para importar.');
            $id=filter_var($_POST['course_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)throw new DomainException('Elegí un curso válido.');
            $count=(new EdumegStore())->import($teacher,(new EdumegClient())->roster($id));
            $_SESSION['group_message']='Se revisaron '.$count.' alumnos de EduMeg. Sus partidas existentes se conservaron.';
        }elseif($action==='teacher_logout'){unset($_SESSION['teacher_class_id'],$_SESSION['edumeg_admin'],$_SESSION['staff_teacher_id']);$_SESSION['group_message']='Saliste de la vista docente.';
        }elseif($action==='student_logout'){unset($_SESSION['student_id'],$_SESSION['student_class_id'],$_SESSION['student_name'],$_SESSION['edumeg_identity']);GameProgress::restore($_SESSION,[]);$_SESSION['group_message']='Cerraste la sesión de alumno. La partida quedó guardada.';
        }else throw new DomainException('Acción desconocida.');
        if(in_array($action,['school_register','school_login','reset_password','student_login','student_logout'],true))unset($_SESSION['login_email']);
        $destination=$action==='student_logout'?'entrada.php':(in_array($action,['school_register','school_login','reset_password','student_login'],true)?(isset($_GET['entry'])?'entrada_lista.php':'world.php'):'group.php'.(isset($_GET['entry'])?'?entry=1':(isset($_GET['inside'])?'?inside=1':'')));
        header('Location: '.$destination,true,303);exit;
    }catch(DomainException $e){$message=$e->getMessage();$isError=true;}
    catch(Throwable $e){$message='No se pudo completar la operación. Revisá la conexión con el servidor.';$isError=true;}
}
if(isset($_SESSION['group_message'])){
    if(!$isError)$message=$_SESSION['group_message'];
    unset($_SESSION['group_message']);
}
$entry=isset($_GET['entry']);$teacherId=$entry?0:(int)($_SESSION['teacher_class_id']??0);$studentClass=$entry?0:(int)($_SESSION['student_class_id']??0);
$classId=$teacherId?:$studentClass;$class=$classId?$store->classroom($classId):null;$ranking=$class?$store->leaderboard($classId):[];
$edumegConfigured=false;$edumegCourses=[];$edumegRoster=[];$edumegLinked=[];$edumegError='';$edumegAuthorized=false;
try{$edumeg=new EdumegClient();$edumegConfigured=true;
    if($classId){$linkStore=new EdumegStore();$edumegRoster=$linkStore->rosterFor($classId);$edumegLinked=$linkStore->coursesFor($classId);$names=[];foreach($edumegRoster as $member)if($member['student_id']!==null)$names[(int)$member['student_id']]=$member['full_name'];
        foreach($ranking as &$ranked)if(isset($names[(int)$ranked['id']]))$ranked['name']=$names[(int)$ranked['id']];unset($ranked);
        usort($ranking,fn($a,$b)=>($b['summary']['sold']??0)<=>($a['summary']['sold']??0) ?: ($b['summary']['income']??0)<=>($a['summary']['income']??0) ?: strcasecmp($a['name'],$b['name']));}
    $auth=$_SESSION['edumeg_admin']??[];$edumegAuthorized=$teacherId>0&&($auth['class']??0)===$teacherId&&($auth['expires']??0)>=time();
    if($edumegAuthorized)$edumegCourses=array_values(array_filter($edumeg->courses(),fn($course)=>EdumegPromotion::destination((string)($course['name']??''))!==null));
}catch(Throwable $e){if($teacherId && $edumegConfigured)$edumegError='No se pudo consultar EduMeg. Revisá la conexión y la actualización de la base de datos.';}

try{$settings=$class?$store->classSettings($classId):['level2_enabled'=>false,'bakery_running'=>false,'reset_enabled'=>false];}catch(Throwable $e){http_response_code(503);exit('Falta actualizar la base de datos: importá database/002_level_settings.sql.');}
if(isset($_GET['json'])){
    header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
    $rows=[];foreach($ranking as $r)$rows[]=['name'=>$r['name'],'sold'=>$r['summary']['sold']??0,'income'=>$r['summary']['income']??0];
    $rows3d=[];if($settings['level2_enabled'])foreach($ranking as $r){$ps=$r['summary']['printing']??[];$rows3d[]=['name'=>$r['name'],'sold'=>$ps['sold']??0,'income'=>$ps['income']??0];}
    usort($rows3d,fn($a,$b)=>$b['sold']<=>$a['sold'] ?: $b['income']<=>$a['income'] ?: strcasecmp($a['name'],$b['name']));
    echo json_encode(['class'=>$class?CourseLabels::display($class['name']):null,'rows'=>$rows,'rows3d'=>$rows3d],JSON_THROW_ON_ERROR);exit;
}
$csrf=h($_SESSION['group_csrf']);$inside=isset($_GET['inside'])||$entry;
$schoolCourses=$school->courses();
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $entry?'Acceso de alumnos':'Grupo y ranking' ?> · Empresario SIL</title>
<link rel="icon" type="image/x-icon" href="favicon.ico?v=1">
<?php if($entry): ?>
<link rel="stylesheet" href="entrada.css?v=recepcion-1">
<?php else: ?>
<link rel="stylesheet" href="style.css"><link rel="stylesheet" href="group.css?v=2"><link rel="stylesheet" href="informacion.css?v=1"><link rel="stylesheet" href="barrio-theme.css?v=20261221-barrio"><link rel="stylesheet" href="film-pages.css?v=1">
<?php endif; ?>
</head><body<?= $entry?' class="entry-page"':'' ?>><main class="group-page">
<header class="group-header"><div><span>EMPRESARIO SIL · COMUNIDAD</span><h1><?= isset($_SESSION['student_id'])||$teacherId?'Grupo y ranking':'Ingresá a Empresario SIL' ?></h1><p><?= isset($_SESSION['student_id'])||$teacherId?'Partidas reales compartidas entre estudiantes del mismo grupo.':'Iniciá sesión o creá tu partida para entrar al barrio y guardar tu progreso.' ?></p></div><?php if(!$inside && isset($_SESSION['student_id'])): ?><a class="button" href="world.php">Volver al barrio</a><?php endif; ?></header>
<?php if($message): ?><div class="notice<?= $entry&&$isError?' notice--error':'' ?>" role="<?= $isError?'alert':'status' ?>"><?= h($message) ?></div><?php endif; ?>
<?php if($class): ?><section class="panel"><div class="section-head"><div><span class="eyebrow">GRUPO ACTUAL</span><h2><?= h(CourseLabels::display($class['name'])) ?></h2><?php if($edumegLinked): ?><p>Origen en EduMeg: <?= h(implode(', ',array_column($edumegLinked,'course_name'))) ?></p><?php endif; ?></div><span class="badge">Actualización automática</span></div>
<div class="ranking-wrap"><table><thead><tr><th>Puesto</th><th>Estudiante</th><th>Paquetes vendidos</th><th>Ingresos</th></tr></thead><tbody id="ranking-rows"><?php foreach($ranking as $i=>$row): ?><tr><td><?= $i+1 ?></td><td><?= h($row['name']) ?></td><td><?= (int)($row['summary']['sold']??0) ?></td><td>G. <?= number_format((int)($row['summary']['income']??0),0,',','.') ?></td></tr><?php endforeach; ?></tbody></table><p id="ranking-empty" <?= $ranking?'hidden':'' ?>>Todavía no hay estudiantes en este grupo.</p></div><p class="note">Ordenado por paquetes vendidos; los ingresos desempatarán. Los resultados provienen de las partidas de este grupo.</p></section><?php endif; ?>
<?php if($class && $settings['level2_enabled']): ?><section class="panel"><h2>Ranking · Impresión 3D</h2><p>Compará las piezas vendidas y los ingresos del segundo emprendimiento.</p><div class="ranking-wrap"><table><thead><tr><th>Puesto</th><th>Estudiante</th><th>Piezas vendidas</th><th>Ingresos</th></tr></thead><tbody id="ranking3d-rows"></tbody></table><p id="ranking3d-empty">Cargando resultados del nivel 2…</p></div></section><?php endif; ?>
<?php if($teacherId && $class): ?><section class="panel"><h2>Niveles y panadería</h2><p>Esta configuración se aplica a todos los estudiantes del grupo.</p><form method="post" class="account-form"><input type="hidden" name="csrf" value="<?= $csrf ?>"><label><input type="checkbox" name="level2_enabled" value="1" <?= $settings['level2_enabled']?'checked':'' ?>> Habilitar el nivel 2 y sus locales de impresión 3D</label><label><input type="checkbox" name="bakery_running" value="1" <?= $settings['bakery_running']?'checked':'' ?>> Mantener funcionando la panadería mientras juegan el nivel 2</label><label><input type="checkbox" name="reset_enabled" value="1" <?= $settings['reset_enabled']?'checked':'' ?>> Permitir que los alumnos reinicien su panadería</label><label><input type="checkbox" name="shared_city" value="1" <?= $settings['shared_city']?'checked':'' ?>> Compartir la ciudad: los alumnos del curso se ven entre sí y hacen fila en las tiendas</label><button name="action" value="class_settings">Guardar configuración del grupo</button></form><p class="note">Si la panadería está pausada, se reanuda al volver al nivel 1. El gerente es una contratación opcional del alumno.</p></section><?php endif; ?>
<?php if($teacherId && $class): ?><section class="panel"><div class="section-head"><div><span class="eyebrow">VISTA DOCENTE</span><h2>Avance y resultados</h2><p>Consultá la planilla, las tandas y las ventas registradas por cada estudiante.</p></div><form method="post"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button class="secondary" name="action" value="teacher_logout">Salir de vista docente</button></form></div>
<?php if(!$ranking): ?><p>Aún no se unió ningún estudiante.</p><?php endif; ?>
<?php foreach($ranking as $row): $s=$row['summary']; ?><details class="student-detail"><summary><strong><?= h($row['name']) ?></strong> · <?= (int)($s['batches']??0) ?> tandas · <?= (int)($s['sold']??0) ?> vendidos · planilla <?= h($s['worksheet']??'pendiente') ?></summary><div class="student-body"><p>Dinero disponible: G. <?= number_format((int)($s['cash']??0),0,',','.') ?> · Ingresos: G. <?= number_format((int)($s['income']??0),0,',','.') ?> · Ganancia: G. <?= number_format((int)($s['profit']??0),0,',','.') ?> · Inventario: <?= (int)($s['units']??0) ?> paquetes.</p><?php if(!empty($s['printing'])): $ps=$s['printing']; ?><p><strong>Nivel 2 · Impresión 3D:</strong> <?= h($ps['printer']??'sin impresora') ?> · dinero G. <?= number_format((int)$ps['cash'],0,',','.') ?> · piezas vendidas <?= (int)$ps['sold'] ?> · ganancia G. <?= number_format((int)$ps['profit'],0,',','.') ?> · clases completadas <?= count($ps['lessons']['completed']??[]) ?>/9 · trabajo <?= h($ps['job']['status']??'sin iniciar') ?>.</p><?php endif; ?><?php if(!empty($s['printing'])): $finance=\BusinessTycoon\BusinessFinance::report($s['printing']); ?><p>Crédito 3D pendiente: G. <?= number_format($finance['debt'],0,',','.') ?> · cuotas vencidas: G. <?= number_format($finance['overdue'],0,',','.') ?> · alquiler pendiente: G. <?= number_format($finance['rentArrears'],0,',','.') ?>.</p><?php endif; ?><?php if(!empty($s['bakery_job'])): ?><p>Tanda en preparación: <?= (int)$s['bakery_job']['minutes'] ?> minutos simulados · método <?= h($s['bakery_job']['method']==='mixer'?'batidora':'manual') ?>.</p><?php endif; ?><p>Equipo contratado: <?= h(GameConfig::staffOptions()[$s['staff']??'']['name']??'Sin registrar') ?>.</p><p>Gerente: <?= !empty($s['manager']['enabled'])?'contratado':'no contratado' ?><?= !empty($s['manager']['enabled'])?' · '.h($s['manager']['last']??''):'' ?>.</p><p>Clientes que se fueron sin atención: <?= (int)($s['unattended']??0) ?> · Sin producto: <?= (int)($s['no_stock']??0) ?>.</p><?php if(!empty($s['feedback'])): ?><p>Encuesta (bien / regular / mal): <?php foreach(['attention'=>'atención','product'=>'producto','price'=>'precio'] as $topic=>$label): $votes=$s['feedback'][$topic]??[]; ?><?= h($label) ?> <?= (int)($votes['happy']??0) ?>/<?= (int)($votes['neutral']??0) ?>/<?= (int)($votes['sad']??0) ?> · <?php endforeach; ?></p><?php endif; ?><p>Última actualización del servidor: <?= h($row['updated_at']) ?> UTC.</p>
<?php if(!empty($s['lots'])): ?><h3>Tandas</h3><ul><?php foreach($s['lots'] as $i=>$lot): ?><li>Tanda <?= $i+1 ?>: <?= (int)$lot['quantity'] ?> paquetes · costo G. <?= number_format((int)$lot['total_cost'],0,',','.') ?> · elaboración G. <?= number_format((int)($lot['labor']??0),0,',','.') ?> · <?= h(implode(', ',array_map(fn($x)=>str_replace('_',' ',$x),$lot['materials']))) ?><?php if(!empty($lot['preparation'])): ?> · <?= !empty($lot['preparation']['measured'])?'con balanza':'sin balanza' ?> · <?= (int)($lot['preparation']['minutes']??0) ?> minutos simulados<?php endif; ?></li><?php endforeach; ?></ul><?php endif; ?>
<?php if(!empty($s['sales'])): ?><h3>Ventas</h3><ul><?php foreach($s['sales'] as $sale): ?><li><?= (int)$sale['quantity'] ?> paquetes a G. <?= number_format((int)$sale['price'],0,',','.') ?> · ingreso G. <?= number_format((int)$sale['income'],0,',','.') ?> · atención G. <?= number_format((int)($sale['labor']??0),0,',','.') ?></li><?php endforeach; ?></ul><?php else: ?><p>Todavía no registra ventas.</p><?php endif; ?></div></details><?php endforeach; ?><p class="note">Para actualizar el detalle docente, recargá este panel. El ranking se actualiza automáticamente.</p></section><?php endif; ?>
<?php if($teacherId && $class): ?><section class="panel"><h2>Alumnos de EduMeg</h2>
<?php if(!$edumegConfigured): ?><p>La conexión con EduMeg todavía no está configurada.</p>
<?php elseif($edumegError): ?><p role="alert"><?= h($edumegError) ?></p>
<?php elseif(!$edumegAuthorized): ?><p>La persona administradora autoriza la importación con la clave de conexión de EduMeg. Este grupo se vinculará a un curso.</p><form method="post" class="account-form"><input type="hidden" name="csrf" value="<?= $csrf ?>"><label>Clave de conexión <input type="password" name="link_key" required autocomplete="off"></label><button name="action" value="edumeg_admin_login">Autorizar conexión</button></form>
<?php else: ?><p>Se importan únicamente cursos BATAN: primero pasa a segundo y segundo a tercero, conservando la sección. BATIN, tercero y los demás cursos no se importan. EduMeg no se modifica.</p><p>La importación actualiza nombres y correos sin reemplazar partidas ni eliminar alumnos.</p><form method="post" class="account-form"><input type="hidden" name="csrf" value="<?= $csrf ?>"><label>Curso de EduMeg → curso en el juego <select name="course_id" required><option value="">Elegí un curso</option><?php foreach($edumegCourses as $course): ?><option value="<?= (int)$course['id'] ?>"><?= h((string)$course['name']) ?> → <?= h(CourseLabels::display((string)EdumegPromotion::destination((string)$course['name']))) ?></option><?php endforeach; ?></select></label><button name="action" value="edumeg_import">Importar alumnos</button></form><?php endif; ?>
<?php if($edumegRoster): ?><p><?= count($edumegRoster) ?> alumnos importados. Los que todavía no ingresaron no tienen partida iniciada.</p><details><summary>Ver alumnos importados</summary><ul><?php foreach($edumegRoster as $member): ?><li><?= h($member['full_name']) ?> · <?= h($member['email']) ?> · <?= $member['student_id']===null?'sin iniciar':'con partida' ?></li><?php endforeach; ?></ul></details><?php endif; ?></section><?php endif; ?>
<?php if(isset($_SESSION['student_id'])): ?><section class="panel"><h2>Tu partida</h2><p>Estás jugando como <strong><?= h($_SESSION['student_name']) ?></strong>. Tu partida se guarda en el servidor.</p><form method="post" target="_top"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button class="secondary" name="action" value="student_logout">Cerrar sesión de alumno</button></form></section><?php endif; ?>
<?php if(!isset($_SESSION['student_id']) && !$teacherId): ?>
<div class="group-grid"><section class="panel"><span class="eyebrow">ALUMNOS</span><h2>Ingresar</h2>
<?php if(empty($_SESSION['login_email'])): ?><form method="post" class="account-form"><input type="hidden" name="csrf" value="<?= $csrf ?>"><label>Correo del colegio <input type="email" name="email" placeholder="nombre@alumnos.sil.edu.py" autocomplete="username" required></label><button name="action" value="identify_login">Continuar →</button></form>
<?php else: ?><p><?= h((string)$_SESSION['login_email']) ?></p><form method="post" class="account-form"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="email" value="<?= h((string)$_SESSION['login_email']) ?>"><label>Contraseña <input name="password" type="password" required autocomplete="current-password"></label><button name="action" value="school_login">Ingresar →</button></form><form method="post"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button class="secondary" name="action" value="change_login_email">Cambiar correo</button></form><?php endif; ?>
<?php if($edumegConfigured): ?><details><summary>Crear cuenta</summary><p>Creá una sola cuenta escolar para el juego y EduMeg.</p><a class="button" href="edumeg_start.php?register=1">Crear mi cuenta</a></details><?php else: ?><details><summary>Crear cuenta</summary><form method="post" class="account-form"><input type="hidden" name="csrf" value="<?= $csrf ?>"><label>Apellidos <input name="last_name" autocomplete="family-name" required maxlength="191"></label><label>Nombres <input name="first_name" autocomplete="given-name" required maxlength="191"></label><label>Correo del colegio <input type="email" name="email" placeholder="nombre@alumnos.sil.edu.py" autocomplete="username" required maxlength="255"></label><label>Curso <select name="course_id" required><option value="">Elegí tu curso…</option><?php foreach($schoolCourses as $course): ?><option value="<?= (int)$course['id'] ?>"><?= h(CourseLabels::display($course['name'])) ?></option><?php endforeach; ?></select></label><label>Contraseña (mínimo 6 caracteres) <input type="password" name="password" minlength="6" maxlength="200" autocomplete="new-password" required></label><label>Repetí la contraseña <input type="password" name="password2" minlength="6" maxlength="200" autocomplete="new-password" required></label><button name="action" value="school_register" <?= $schoolCourses?'':'disabled' ?>>Crear mi cuenta</button><?php if(!$schoolCourses): ?><p role="status">Todavía no hay cursos disponibles. Pedile a tu docente que prepare tu curso.</p><?php endif; ?></form></details><?php endif; ?>
<details><summary>Olvidé mi contraseña</summary><p>Solicitá acceso temporal y pedile a tu docente el código de seis cifras.</p><form method="post" class="account-form"><input type="hidden" name="csrf" value="<?= $csrf ?>"><label>Correo del colegio <input type="email" name="email" required></label><button name="action" value="request_reset">Solicitar acceso temporal</button></form><form method="post" class="account-form"><input type="hidden" name="csrf" value="<?= $csrf ?>"><label>Correo del colegio <input type="email" name="email" required></label><label>Código temporal <input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label><label>Nueva contraseña <input name="password" type="password" minlength="6" maxlength="200" required autocomplete="new-password"></label><label>Repetí la contraseña <input name="password2" type="password" minlength="6" maxlength="200" required autocomplete="new-password"></label><button name="action" value="reset_password">Guardar y entrar</button></form></details>
</section></div><?php endif; ?>
<?php if($teacherId && isset($_SESSION['staff_teacher_id'])): ?><p><a href="admin.php" target="_top">Volver al panel del equipo</a></p><?php endif; ?>
<?php if($class): ?><script src="group.js"></script><?php endif; ?></main></body></html>
