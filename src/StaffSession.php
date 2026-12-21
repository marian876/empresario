<?php
declare(strict_types=1);
namespace BusinessTycoon;
require_once __DIR__.'/EdumegClient.php';

/** La autorización externa se comprueba de nuevo en EduMeg en cada solicitud. */
final class StaffSession
{
    public static function validExternal(array $u):bool
    {
        $email='profmarian@sil.edu.py';
        if(PHP_SAPI==='cli-server'&&getenv('TYCOON_TEST_STAFF_EMAIL'))$email=strtolower(trim((string)getenv('TYCOON_TEST_STAFF_EMAIL')));
        return (int)($u['id']??0)>0&&strtolower(trim((string)($u['email']??'')))===$email&&($u['role']??'')==='administrador'&&trim((string)($u['name']??''))!=='';
    }
    public static function current(AdminStore $store):?array
    {
        $id=(int)($_SESSION['edumeg_staff_id']??0);
        if($id){try{$u=(new EdumegClient())->staffStatus($id);if(self::validExternal($u)&&(int)$u['id']===$id)return ['id'=>0,'name'=>$u['name'],'email'=>$u['email'],'role'=>'administrador','active'=>1,'source'=>'edumeg'];}catch(\Throwable $e){}
            unset($_SESSION['edumeg_staff_id'],$_SESSION['teacher_class_id'],$_SESSION['staff_teacher_id'],$_SESSION['edumeg_admin']);return null;}
        return $store->staff((int)($_SESSION['staff_id']??0));
    }
}
