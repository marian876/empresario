<?php
declare(strict_types=1);
// Ejecutar solo desde la cuenta administradora del hosting, después de autorizar el vínculo.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$edumeg=isset($argv[1])?realpath($argv[1]):false;$url=rtrim((string)($argv[2]??''),'/');$game=realpath(dirname(__DIR__));
if(!$edumeg||!$game||!is_file($edumeg.'/src/EmpresarioLink.php')||!is_file($edumeg.'/public/empresario_api.php')||
   !is_file($edumeg.'/data/.htaccess')||!is_dir($game.'/config')||!is_file($game.'/.htaccess')||
   !preg_match('#^https://[a-z0-9.-]+(?::[0-9]+)?(?:/[a-zA-Z0-9_/-]+)?$#D',$url)){
    fwrite(STDERR,"Indicá la ruta de EduMeg actualizada y su dirección HTTPS. No se modificó nada.\n");exit(1);
}
$source=$edumeg.'/data/empresario_link.json';$target=$game.'/config/edumeg.local.php';
if(file_exists($source)||file_exists($target)){fwrite(STDERR,"Ya existe una configuración; no se reemplazó. Revisala antes de continuar.\n");exit(1);}
$key=bin2hex(random_bytes(32));$config=['url'=>$url,'key'=>$key];
$files=[$source=>json_encode(['key'=>$key],JSON_THROW_ON_ERROR),$target=>"<?php\nreturn ".var_export($config,true).";\n"];
$created=[];
try{
    foreach($files as $path=>$content){
        $tmp=tempnam(dirname($path),'.conexion-');if($tmp===false)throw new RuntimeException('No se pudo crear el archivo privado.');
        try{
            if(!chmod($tmp,0600)||file_put_contents($tmp,$content,LOCK_EX)===false||!link($tmp,$path))throw new RuntimeException('No se pudo preparar la conexión.');
            $created[]=$path;
        }finally{@unlink($tmp);}
    }
    echo "Conexión preparada en ambos sitios. La clave no se muestra ni se sube a Git.\n";
}catch(Throwable $e){foreach($created as $path)@unlink($path);fwrite(STDERR,"No se pudo activar la conexión; no se reemplazó ninguna configuración anterior.\n");exit(1);}
