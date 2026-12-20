<?php
declare(strict_types=1);
/** Ejecutar por SSH: la contraseña no se guarda; solo el token fuera de public_html. */
if(PHP_SAPI!=='cli'||!function_exists('stream_isatty')||!stream_isatty(STDIN)){fwrite(STDERR,"Ejecutá este asistente en una terminal interactiva por SSH.\n");exit(1);}
if(!function_exists('curl_init')||!function_exists('shell_exec')||!function_exists('exec')){fwrite(STDERR,"Se necesitan PHP cURL y acceso a una terminal interactiva.\n");exit(1);}
function ask(string $prompt):string{fwrite(STDOUT,$prompt);$line=fgets(STDIN);return $line===false?'':trim($line);}
function password():string{
    $state=trim((string)shell_exec('stty -g 2>/dev/null'));if($state===''||!preg_match('/^[a-zA-Z0-9:=;_-]+$/D',$state))throw new RuntimeException('No se pudo ocultar la contraseña en esta terminal.');
    exec('stty -echo 2>/dev/null',$unused,$status);if($status!==0)throw new RuntimeException('No se pudo ocultar la contraseña en esta terminal.');
    try{return ask('Contraseña de Bambu Cloud: ');}finally{exec('stty '.escapeshellarg($state).' 2>/dev/null');fwrite(STDOUT,"\n");}
}
function requestLogin(string $url,array $body,array $headers=[]):array{
    $c=curl_init($url);$raw='';$responseHeaders=[];
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($body,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>array_merge(['Content-Type: application/json','Accept: application/json'],$headers),CURLOPT_USERAGENT=>'BusinessTycoon/1.0',CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20,
      CURLOPT_HEADERFUNCTION=>static function($c,string $line)use(&$responseHeaders){$responseHeaders[]=$line;return strlen($line);},CURLOPT_WRITEFUNCTION=>static function($c,string $data)use(&$raw){if(strlen($raw)+strlen($data)>100000)return 0;$raw.=$data;return strlen($data);}]);
    $ok=curl_exec($c);$code=(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);unset($c);$data=json_decode($raw,true);
    if($ok===false||$code!==200||!is_array($data))throw new RuntimeException('Bambu Cloud rechazó la conexión o no respondió. Revisá tu cuenta y el acceso a internet.');return $data;
}
function csrf():string{
    $headers=[];$c=curl_init('https://bambulab.com/api/csrf');curl_setopt_array($c,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>15,CURLOPT_USERAGENT=>'BusinessTycoon/1.0',CURLOPT_HEADERFUNCTION=>static function($c,string $line)use(&$headers){$headers[]=$line;return strlen($line);}]);$ok=curl_exec($c);$code=(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);unset($c);
    if($ok===false||$code!==200)throw new RuntimeException('No se pudo obtener el token de seguridad de Bambu Cloud.');
    foreach($headers as $line)if(preg_match('/^set-cookie:\s*bbl_csrf_token=([A-Za-z0-9._~-]+)(?:;|\s|$)/i',$line,$m))return $m[1];
    throw new RuntimeException('Bambu Cloud no proporcionó el token de seguridad.');
}
try{
 fwrite(STDOUT,"Vinculación Bambu Cloud para importar modelos de MakerWorld.\nLa contraseña se envía por HTTPS a Bambu y no se guarda. El servidor guardará un token de la cuenta para descargar modelos solicitados por alumnos.\n");
 $account=ask('Correo de la cuenta Bambu: ');if(!filter_var($account,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Ingresá un correo válido.');
 $secret=password();if($secret==='')throw new RuntimeException('Falta la contraseña.');
 try{$data=requestLogin('https://api.bambulab.com/v1/user-service/user/login',['account'=>$account,'password'=>$secret]);}finally{$secret='';}
 if(($data['loginType']??'')==='verifyCode'){
    $code=ask('Código enviado por Bambu a tu correo: ');if(!preg_match('/^[0-9]{4,10}$/D',$code))throw new RuntimeException('Código inválido.');
    $data=requestLogin('https://api.bambulab.com/v1/user-service/user/login',['account'=>$account,'code'=>$code]);
 }elseif(($data['loginType']??'')==='tfa'||!empty($data['tfaKey'])){
    $key=(string)($data['tfaKey']??'');$code=ask('Código de la aplicación autenticadora: ');if($key===''||!preg_match('/^[0-9]{6,10}$/D',$code))throw new RuntimeException('Código inválido.');
    $csrf=csrf();$data=requestLogin('https://bambulab.com/api/sign-in/tfa',['tfaKey'=>$key,'tfaCode'=>$code],['x-bbl-csrf-token: '.$csrf,'Cookie: bbl_csrf_token='.$csrf]);
 }
 $token=$data['accessToken']??$data['token']??'';if(!is_string($token)||$token===''||strlen($token)>4096||preg_match('/[\s\x00-\x1f]/',$token))throw new RuntimeException('Bambu Cloud no devolvió un token válido; no se modificó la configuración.');
 $dir=dirname(__DIR__).'/config';if(!is_dir($dir))throw new RuntimeException('No existe la carpeta privada config.');$tmp=tempnam($dir,'.makerworld-');if($tmp===false)throw new RuntimeException('No se pudo crear la configuración privada.');
 $payload="<?php\n// Token privado de Bambu Cloud; no copiar dentro de public_html.\nreturn ".var_export(['token'=>$token],true).";\n";
 try{if(file_put_contents($tmp,$payload,LOCK_EX)!==strlen($payload))throw new RuntimeException('No se pudo guardar la conexión.');chmod($tmp,0600);if(!rename($tmp,$dir.'/makerworld.local.php'))throw new RuntimeException('No se pudo activar la conexión.');}finally{if(is_file($tmp))unlink($tmp);$token='';$payload='';}
 fwrite(STDOUT,"Conexión guardada fuera de public_html. Probá pegar un enlace de MakerWorld en el juego. Si Bambu invalida la sesión, ejecutá este asistente otra vez.\n");
}catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
