<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/GameStore.php';require __DIR__.'/../src/SchoolAccounts.php';require __DIR__.'/../src/EdumegStore.php';require __DIR__.'/../src/AdminStore.php';
use BusinessTycoon\{GameStore,SchoolAccounts,EdumegStore,AdminStore};
try{
    new GameStore();new SchoolAccounts();new EdumegStore();$store=new AdminStore();
    if($store->staffCount()!==0)throw new RuntimeException('Ya existe un usuario del equipo.');
    fwrite(STDOUT,"Nombre de la administradora: ");$name=trim((string)fgets(STDIN));fwrite(STDOUT,"Correo de acceso: ");$email=trim((string)fgets(STDIN));
    fwrite(STDOUT,"Contraseña (mínimo 10 caracteres): ");
    $isTty=function_exists('stream_isatty')&&stream_isatty(STDIN);if($isTty)shell_exec('stty -echo');
    try{$password=rtrim((string)fgets(STDIN),"\r\n");}finally{if($isTty){shell_exec('stty echo');fwrite(STDOUT,"\n");}}
    $store->createStaff($email,$name,'administrador',$password);echo "Administración creada. Ya podés ingresar en /public/admin.php.\n";
}catch(Throwable $e){fwrite(STDERR,"No se creó la administración: ".$e->getMessage()."\n");exit(1);}
