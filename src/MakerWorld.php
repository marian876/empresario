<?php
declare(strict_types=1);
namespace BusinessTycoon;
use DomainException;

/** Datos públicos de MakerWorld; no solicita credenciales ni descarga diseños. */
final class MakerWorld
{
    private const PRINTERS=['mini'=>'N1','a1'=>'N2S','a2l'=>'N9'];
    public static function modelId(string $url): string
    {
        $parts=parse_url(trim($url));
        if(!$parts||strtolower($parts['scheme']??'')!=='https'||!in_array(strtolower($parts['host']??''),['makerworld.com','www.makerworld.com'],true)||isset($parts['user'])||isset($parts['pass'])||isset($parts['port'])||!preg_match('~^/(?:[a-z]{2}(?:-[a-z]{2})?/)?models/([0-9]{1,12})(?:[-/]|$)~i',$parts['path']??'',$m))throw new DomainException('Pegá un enlace HTTPS válido de un modelo de MakerWorld.');
        return $m[1];
    }
    public static function imageUrl(string $url):bool
    {
        $p=parse_url($url);return strlen($url)<=2048 && $p && strtolower($p['scheme']??'')==='https' && in_array(strtolower($p['host']??''),['makerworld.bblmw.com','public-cdn.bblmw.com'],true) && !isset($p['user']) && !isset($p['pass']) && !isset($p['port']);
    }
    /** Acceso fijo a dominios públicos, sin seguir redirecciones y con límite de tamaño. */
    public static function download(string $url,int $limit=6000000):array
    {
        if(!function_exists('curl_init'))throw new DomainException('El servidor necesita la extensión PHP cURL para consultar MakerWorld.');
        $ch=curl_init($url);$body='';$tooLarge=false;
        curl_setopt_array($ch,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,CURLOPT_USERAGENT=>'BusinessTycoon/1.0',CURLOPT_HTTPHEADER=>['Accept: application/json, image/*'],CURLOPT_WRITEFUNCTION=>static function($curl,string $part)use(&$body,&$tooLarge,$limit){if(strlen($body)+strlen($part)>$limit){$tooLarge=true;return 0;}$body.=$part;return strlen($part);}]);
        $ok=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);unset($ch);
        if($tooLarge)throw new DomainException('La respuesta de MakerWorld es demasiado grande.');
        if($ok===false||$code!==200)throw new DomainException('No se pudo consultar MakerWorld. Comprobá el enlace e intentá más tarde.');
        return ['body'=>$body];
    }
    public static function lookup(string $url,string $printer):array
    {
        $id=self::modelId($url);$response=self::download('https://api.bambulab.com/v1/design-service/design/'.$id);
        try{$data=json_decode($response['body'],true,512,JSON_THROW_ON_ERROR);}catch(\JsonException $e){throw new DomainException('MakerWorld devolvió datos que no pudimos interpretar.');}
        return self::parse($data,$id,$printer);
    }
    public static function parse(array $data,string $id,string $printer):array
    {
        if((string)($data['id']??'')!==$id||empty($data['title'])||!empty($data['nsfw']))throw new DomainException('No se encontró un modelo público disponible para esta actividad.');
        $cover=(string)($data['coverUrl']??'');if(!self::imageUrl($cover))$cover='';
        $code=self::PRINTERS[$printer]??null;$profiles=[];
        foreach(($data['instances']??[]) as $instance){
            if(!is_array($instance)||($instance['status']??1)!==1)continue;
            $ext=$instance['extention']??[];$main=$ext['modelInfo']??[];$base=$main['compatibility']['devModelName']??'';
            $variants=[];
            if($code===null||$base===$code)$variants[]=['code'=>$base,'model'=>$main,'prediction'=>$instance['prediction']??null,'weight'=>$instance['weight']??null,'filaments'=>$instance['instanceFilaments']??[],'profileId'=>$instance['profileId']??null];
            if($code!==null&&$base!==$code)foreach(($ext['otherCompatibilityModelInfo']??[]) as $alt)if(($alt['devModelName']??'')===$code)$variants[]=['code'=>$code,'model'=>$alt['modelInfo']??[],'prediction'=>$alt['prediction']??null,'weight'=>$alt['weight']??null,'filaments'=>$alt['instanceFilaments']??[],'profileId'=>$alt['profileId']??null];
            foreach($variants as $v){
                $plates=$v['model']['plates']??[];if(!$plates)$plates=[['index'=>1,'prediction'=>$v['prediction'],'weight'=>$v['weight'],'filaments'=>$v['filaments']]];
                foreach($plates as $plate){
                    $sec=$plate['prediction']??null;$weight=$plate['weight']??null;
                    if(count($plates)===1){if(!is_numeric($sec)||(float)$sec<=0)$sec=$v['prediction'];if(!is_numeric($weight)||(float)$weight<=0)$weight=$v['weight'];}
                    $sec=is_numeric($sec)&&(float)$sec>0?(float)$sec:null;$weight=is_numeric($weight)&&(float)$weight>0?(float)$weight:null;
                    $sourceFilaments=$plate['filaments']??[];if(!$sourceFilaments && count($plates)===1)$sourceFilaments=$v['filaments'];
                    $filaments=[];foreach($sourceFilaments as $f){if(!is_array($f))continue;$g=$f['usedG']??null;if(is_numeric($g)&&(float)$g>0)$filaments[]=['grams'=>(float)$g,'type'=>mb_substr((string)($f['type']??''),0,25),'color'=>preg_match('/^#[0-9a-fA-F]{6}$/',(string)($f['color']??''))?$f['color']:null];}
                    // Conservar información parcial: no inventar el dato que MakerWorld no publica.
                    if($sec===null && $weight===null && !$filaments)continue;
                    $profiles[]=['instance_id'=>(int)($instance['id']??0),'profile_id'=>(int)($v['profileId']??0),'source_profile_id'=>(int)($instance['profileId']??0),'title'=>mb_substr(strip_tags((string)($instance['title']??'Perfil')),0,120),'printer'=>$v['model']['compatibility']['devProductName']??$v['code'],
                        'plate'=>(int)($plate['index']??1),'plates'=>count($plates),'seconds'=>$sec,'grams'=>$weight,'filaments'=>$filaments,'default'=>(bool)($instance['isDefault']??false),'needs_ams'=>(bool)($instance['needAms']??false)];
                    if(count($profiles)>=200)break 3;
                }
            }
        }
        return ['id'=>$id,'title'=>mb_substr(strip_tags((string)$data['title']),0,80),'cover'=>$cover,'license'=>mb_substr((string)($data['license']??''),0,60),'printer_selected'=>$code,'profiles'=>$profiles];
    }
}
