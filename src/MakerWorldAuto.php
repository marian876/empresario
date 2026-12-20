<?php
declare(strict_types=1);
namespace BusinessTycoon;
use DomainException;

/** Importación del perfil publicado, usando una cuenta Bambu configurada en el servidor. */
final class MakerWorldAuto
{
    public static function token():string
    {
        $token=getenv('BUSINESS_TYCOON_BAMBU_TOKEN');
        if($token===false || $token===''){
            $path=dirname(__DIR__).'/config/makerworld.local.php';
            $config=is_file($path)?require $path:[];$token=is_array($config)?($config['token']??''):'';
        }
        if(!is_string($token)||$token===''||strlen($token)>4096||preg_match('/[\s\x00-\x1f]/',$token))throw new DomainException('La conexión automática con MakerWorld todavía no está configurada en el servidor.');
        return $token;
    }
    public static function signedUrl(string $url):bool
    {
        if(strlen($url)>8192)return false;$p=parse_url($url);$host=strtolower((string)($p['host']??''));
        return ($p['scheme']??'')==='https' && !isset($p['user'],$p['pass']) && !isset($p['user']) && !isset($p['pass']) && !isset($p['port']) && isset($p['query'])
            && (bool)preg_match('/^(?:[a-z0-9][a-z0-9.-]*\.)?s3(?:[.-][a-z0-9-]+)?\.amazonaws\.com$/D',$host);
    }
    /** Carga acotada. Nunca envía credenciales al CDN y no sigue redirecciones. */
    public static function request(string $url,?string $token,int $limit):array
    {
        if(!function_exists('curl_init'))throw new DomainException('El servidor necesita la extensión PHP cURL.');
        $body='';$location='';$tooLarge=false;$ch=curl_init($url);$headers=['Accept: application/json, application/octet-stream'];
        if($token!==null)$headers[]='Authorization: Bearer '.$token;
        curl_setopt_array($ch,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>7,CURLOPT_TIMEOUT=>30,CURLOPT_USERAGENT=>'BusinessTycoon/1.0',CURLOPT_HTTPHEADER=>$headers,
          CURLOPT_HEADERFUNCTION=>static function($c,string $line)use(&$location){if(stripos($line,'Location:')===0)$location=trim(substr($line,9));return strlen($line);},
          CURLOPT_WRITEFUNCTION=>static function($c,string $part)use(&$body,&$tooLarge,$limit){if(strlen($body)+strlen($part)>$limit){$tooLarge=true;return 0;}$body.=$part;return strlen($part);}]);
        $ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);unset($ch);
        if($tooLarge)throw new DomainException('El archivo 3D supera el límite de 20 MB.');
        if($ok===false)throw new DomainException('No se pudo contactar al servicio de MakerWorld.');
        return ['status'=>$status,'body'=>$body,'location'=>$location];
    }
    private static function manifestUrl(array $response):string
    {
        if(($response['status']??0)>=300&&($response['status']??0)<400)return (string)($response['location']??'');
        $json=json_decode((string)($response['body']??''),true);if(!is_array($json))return '';
        foreach(['url','downloadUrl','download_url'] as $key)if(is_string($json[$key]??null)&&$json[$key]!=='')return $json[$key];
        $data=$json['data']??[];if(is_array($data))foreach(['url','downloadUrl','download_url'] as $key)if(is_string($data[$key]??null)&&$data[$key]!=='')return $data[$key];
        return '';
    }
    private static function authenticationFailed(array $response):bool
    {
        if(in_array((int)($response['status']??0),[401,403],true))return true;
        $json=json_decode((string)($response['body']??''),true);if(!is_array($json))return false;
        return ($json['code']??null)===4 || str_contains(strtolower((string)($json['error']??'').' '.(string)($json['message']??'')),'please login');
    }
    /** El transporte inyectable permite verificar las dos solicitudes sin usar una cuenta real. */
    public static function fetch(string $link,string $printer,string $profileId,int $plate,string $token,?callable $transport=null):array
    {
        if(!preg_match('/^[1-9][0-9]{0,18}$/D',$profileId)||$plate<1||$plate>999)throw new DomainException('Elegí un perfil de impresión válido.');
        if($token===''||strlen($token)>4096||preg_match('/[\s\x00-\x1f]/',$token))throw new DomainException('La conexión con MakerWorld no está configurada.');
        $call=$transport??[self::class,'request'];$id=MakerWorld::modelId($link);
        $metadata=$call('https://api.bambulab.com/v1/design-service/design/'.$id,null,6000000);
        if(($metadata['status']??0)!==200)throw new DomainException('No se pudieron consultar los perfiles de MakerWorld.');
        $design=json_decode((string)$metadata['body'],true);if(!is_array($design))throw new DomainException('MakerWorld devolvió datos que no se pudieron leer.');
        $parsed=MakerWorld::parse($design,$id,$printer);$chosen=null;
        foreach($parsed['profiles'] as $p)if((string)$p['profile_id']===$profileId&&(int)$p['plate']===$plate){$chosen=$p;break;}
        if(!$chosen)throw new DomainException('El perfil ya no está disponible para esta impresora. Consultá el modelo otra vez.');
        if((int)$chosen['plates']!==1)throw new DomainException('Este perfil contiene varias placas. Elegí un perfil de una sola placa para ver la pieza correcta en el taller.');
        $remoteModel=(string)($design['modelId']??'');if(!preg_match('/^[a-zA-Z0-9_-]{1,100}$/D',$remoteModel))throw new DomainException('MakerWorld no publicó la referencia del archivo 3D.');
        $api='https://api.bambulab.com/v1/iot-service/api/user/profile/'.$profileId.'?model_id='.rawurlencode($remoteModel);
        $res=$call($api,$token,1000000);if(self::authenticationFailed($res))throw new DomainException('La conexión Bambu venció o no permite descargar este modelo. El administrador debe volver a vincularla.');
        $asset=self::manifestUrl($res);
        if($asset===''){
            // El archivo de la instancia original puede tener otra impresora u otra disposición.
            if((string)($chosen['source_profile_id']??'')!==$profileId)throw new DomainException('MakerWorld no devolvió el archivo del perfil compatible elegido. Probá otro perfil.');
            $instance=(int)($chosen['instance_id']??0);if($instance<1)throw new DomainException('MakerWorld no devolvió un archivo para este perfil.');
            $fallback=$call('https://api.bambulab.com/v1/design-service/instance/'.$instance.'/f3mf?type=download',$token,20*1024*1024);
            if(self::authenticationFailed($fallback))throw new DomainException('La conexión Bambu venció o no permite descargar este modelo. El administrador debe volver a vincularla.');
            if(($fallback['status']??0)===200&&str_starts_with((string)$fallback['body'],"PK\x03\x04"))return ['body'=>$fallback['body'],'model_id'=>$id,'profile_id'=>$profileId,'plate'=>$plate,'name'=>(string)$parsed['title']];
            $asset=self::manifestUrl($fallback);
        }
        if(!self::signedUrl($asset))throw new DomainException('MakerWorld no proporcionó una descarga válida para este perfil.');
        $file=$call($asset,null,20*1024*1024);
        if(($file['status']??0)!==200||!str_starts_with((string)($file['body']??''),"PK\x03\x04"))throw new DomainException('No se pudo descargar el archivo 3D de MakerWorld.');
        return ['body'=>$file['body'],'model_id'=>$id,'profile_id'=>$profileId,'plate'=>$plate,'name'=>(string)$parsed['title']];
    }
    public static function validate3mf(string $path):void
    {
        if(!class_exists(\ZipArchive::class))throw new DomainException('El servidor necesita la extensión PHP ZIP para abrir archivos 3MF.');
        $zip=new \ZipArchive();if($zip->open($path)!==true)throw new DomainException('MakerWorld devolvió un archivo 3MF inválido.');$total=0;$found=false;
        if($zip->numFiles>500){$zip->close();throw new DomainException('El modelo contiene demasiados elementos.');}
        for($i=0;$i<$zip->numFiles;$i++){$stat=$zip->statIndex($i);$total+=(int)$stat['size'];if(preg_match('~^3D/.+\.model$~i',$stat['name']))$found=true;}
        $zip->close();if(!$found||$total>48*1024*1024)throw new DomainException('El modelo no es compatible o supera el límite de contenido descomprimido.');
    }
}
