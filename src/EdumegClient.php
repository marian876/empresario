<?php
declare(strict_types=1);
namespace BusinessTycoon;

use DomainException;

/** Conexión privada a EduMeg. No sigue redirecciones ni acepta una URL del navegador. */
final class EdumegClient
{
    private string $base;
    private string $key;
    public function __construct(?array $config=null)
    {
        if($config===null){$file=dirname(__DIR__).'/config/edumeg.local.php';$config=is_file($file)?require $file:[];if(!$config&&PHP_SAPI==='cli-server'&&getenv('TYCOON_TEST_EDUMEG_URL'))$config=['url'=>getenv('TYCOON_TEST_EDUMEG_URL'),'key'=>getenv('TYCOON_TEST_EDUMEG_KEY')];}
        if(!is_array($config))throw new DomainException('Falta configurar la conexión con EduMeg.');
        $this->base=rtrim((string)($config['url']??''),'/');$this->key=(string)($config['key']??'');
        $validHttps=(bool)preg_match('#^https://[a-z0-9.-]+(?::[0-9]+)?(?:/[a-zA-Z0-9_/-]+)?$#D',$this->base);
        $testLocal=PHP_SAPI==='cli-server'&&(bool)preg_match('#^http://(?:127\\.0\\.0\\.1|localhost):[0-9]+$#D',$this->base);
        if((!$validHttps&&!$testLocal)||!preg_match('/^[a-f0-9]{64}$/D',$this->key))throw new DomainException('Falta configurar la conexión con EduMeg.');
    }
    public function startUrl(string $state):string{return $this->base.'/empresario_acceso.php?state='.rawurlencode($state);}
    public function staffStartUrl(string $state):string{return $this->base.'/empresario_admin_acceso.php?state='.rawurlencode($state);}
    public function authorized(string $key):bool{return $key!==''&&hash_equals($this->key,$key);}
    public function courses():array{return $this->request('courses')['courses']??[];}
    public function roster(int $course):array{return $this->request('roster&course='.$course);}
    public function redeem(string $code,string $state):array{return $this->request('redeem',['code'=>$code,'state'=>$state])['student']??[];}
    public function redeemStaff(string $code,string $state):array{return $this->request('staff_redeem',['code'=>$code,'state'=>$state])['staff']??[];}
    public function staffStatus(int $id):array{return $this->request('staff_status',['id'=>$id])['staff']??[];}
    public function grantStudentReset(int $id,string $email):string
    {
        $code=(string)($this->request('student_reset_grant',['id'=>$id,'email'=>$email])['code']??'');
        if(!preg_match('/^[0-9]{6}$/D',$code))throw new DomainException('No se pudo habilitar el acceso temporal.');return $code;
    }
    public function finishStudentReset(int $id,string $email,string $code,string $password):void
    {
        $this->request('student_reset_finish',['id'=>$id,'email'=>$email,'code'=>$code,'password'=>$password]);
    }
    private function request(string $action,?array $post=null):array
    {
        $ch=curl_init($this->base.'/empresario_api.php?action='.$action);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,
            CURLOPT_HTTPHEADER=>['X-Empresario-Key: '.$this->key,'Accept: application/json'],CURLOPT_MAXREDIRS=>0]);
        if($post!==null)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($post)]);
        $body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
        $data=is_string($body)?json_decode($body,true):null;
        if($status!==200||!is_array($data)||empty($data['ok']))throw new DomainException('No se pudo completar la conexión con EduMeg.');
        return $data;
    }
}
