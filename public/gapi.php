<?php
declare(strict_types=1);
/**
 * Lectura de puntajes para GAPI (servidor a servidor), con la clave del panel en «X-Gapi-Key».
 *   ?action=courses            → cursos
 *   ?action=grades&course=ID   → actividades con puntaje y puntos de cada alumno (por correo)
 */
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameStore.php';require __DIR__.'/../src/SchoolAccounts.php';require __DIR__.'/../src/EdumegStore.php';require __DIR__.'/../src/GapiLink.php';
use BusinessTycoon\{GameStore,SchoolAccounts,EdumegStore,AdminStore,GapiLink};
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
function gapiReply(array $data,int $status=200):never{http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
if($_SERVER['REQUEST_METHOD']!=='GET')gapiReply(['ok'=>false,'error'=>'Método no permitido.'],405);
try{
    new GameStore();new SchoolAccounts();new EdumegStore();$link=new GapiLink(new AdminStore());
    if(!$link->verify((string)($_SERVER['HTTP_X_GAPI_KEY']??'')))gapiReply(['ok'=>false,'error'=>'Clave incorrecta.'],401);
    $action=(string)($_GET['action']??'');
    if($action==='courses')gapiReply(['ok'=>true,'courses'=>$link->courses()]);
    if($action==='grades'){$grades=$link->grades((int)($_GET['course']??0));if(!$grades)gapiReply(['ok'=>false,'error'=>'El curso no existe.'],404);gapiReply(['ok'=>true]+$grades);}
    gapiReply(['ok'=>false,'error'=>'Acción desconocida.'],400);
}catch(Throwable $e){error_log('gapi.php: '.$e->getMessage());gapiReply(['ok'=>false,'error'=>'No se pudieron leer los puntajes.'],500);}
