<?php
declare(strict_types=1);
require __DIR__.'/../src/Presence.php';
use BusinessTycoon\Presence;
session_start();
$student=(int)($_SESSION['student_id']??0);$class=(int)($_SESSION['student_class_id']??0);$name=(string)($_SESSION['student_name']??'');
// Se libera la sesión enseguida para no hacer esperar a las compras del mismo alumno.
session_write_close();
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
$reply=static function(array $data,int $status=200):never{http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;};
if(!$student||!$class)$reply(['error'=>'Iniciá sesión para continuar jugando.'],401);
if($_SERVER['REQUEST_METHOD']!=='POST')$reply(['error'=>'Método no permitido.'],405);
// Solo la propia página puede mover al personaje.
if(!in_array($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin',['same-origin'],true))$reply(['error'=>'Origen no permitido.'],403);
try{
    // Si varios alumnos la crean a la vez en una base local, se intenta de nuevo.
    try{$presence=new Presence();}catch(PDOException $e){usleep(200000);$presence=new Presence();}
    if(isset($_POST['leave'])){$presence->leave($student);$reply(['queue'=>null,'classmates'=>[]]);}
    // Curso sin ciudad compartida: cada alumno juega por su cuenta, sin compañeros ni fila.
    if(!$presence->shared($class))$reply(['queue'=>null,'classmates'=>[],'unavailable'=>true]);
    $reply($presence->update($student,$class,$name,$_POST));
}catch(DomainException $e){$reply(['error'=>$e->getMessage()],422);}
catch(Throwable $e){
    // Sin la tabla (falta importar la migración 009) el juego sigue como antes, sin compañeros ni fila.
    $reply(['queue'=>null,'classmates'=>[],'unavailable'=>true]);
}
