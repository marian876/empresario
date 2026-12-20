#!/usr/bin/env python3
"""Roles, alcance docente y recuperación de cuentas en una base temporal."""
import http.cookiejar,json,os,re,socket,subprocess,tempfile,time,urllib.parse,urllib.request
from pathlib import Path
root=Path(__file__).resolve().parent.parent
with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
with tempfile.TemporaryDirectory() as folder:
 env=os.environ.copy()
 if env.get('TYCOON_TEST_MYSQL')!='1':env.update(BUSINESS_TYCOON_DB_DRIVER='sqlite',BUSINESS_TYCOON_DB=folder+'/game.sqlite')
 seed=r'''require 'src/EconomicEngine.php';require 'src/GameStore.php';require 'src/SchoolAccounts.php';require 'src/EdumegStore.php';require 'src/AdminStore.php';
 $g=new BusinessTycoon\GameStore();$c=$g->createClass('2A','docente123');$d=$g->createClass('3A','docente123');$s=new BusinessTycoon\SchoolAccounts();$link=new BusinessTycoon\EdumegStore();$a=new BusinessTycoon\AdminStore();
 $i=$s->register('Ana','Prueba','ana@alumnos.sil.edu.py',$c['id'],'secreto1','secreto1',['value'=>42],['sold'=>7]);$s->register('Luis','Privado','luis@alumnos.sil.edu.py',$d['id'],'secreto2','secreto2',[],[]);
 $source=['course'=>['id'=>4,'name'=>'1A BATAN'],'students'=>[['id'=>55,'courseId'=>4,'name'=>'Importada, Luz','email'=>'luz@alumnos.sil.edu.py']]];$link->import($c['id'],$source);$imported=$link->enter(['id'=>55,'courseId'=>4,'email'=>'luz@alumnos.sil.edu.py']);$g->save($imported['id'],['value'=>77],['sold'=>4]);
 $admin=$a->createStaff('admin@example.test','Admin','administrador','adminpass123');$teacher=$a->createStaff('teacher@example.test','Docente','docente','teacherpass123');$a->assign($teacher,$c['id'],true);echo json_encode([$i['id'],$c['id'],$d['id'],$teacher,$imported['id']]);'''
 sid,cid,othercid,tid,importedid=json.loads(subprocess.check_output(['php','-r',seed],cwd=root,env=env,text=True))
 server=subprocess.Popen(['php','-d','session.save_path='+folder,'-S',f'127.0.0.1:{port}','-t',str(root/'public')],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL);base=f'http://127.0.0.1:{port}/'
 def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
 def get(c,path):
  with c.open(base+path,timeout=5) as r:return r.read().decode()
 def post(c,path,**fields):
  with c.open(base+path,urllib.parse.urlencode(fields).encode(),timeout=5) as r:return r.read().decode()
 def token(c,path='admin.php'):return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,path)).group(1)
 try:
  admin,teacher,student,visitor=(client() for _ in range(4))
  for _ in range(80):
   try:get(admin,'admin.php');break
   except OSError:time.sleep(.05)
  assert 'ana@alumnos' not in get(visitor,'admin.php')
  post(admin,'admin.php',csrf=token(admin),action='login',email='admin@example.test',password='adminpass123')
  post(teacher,'admin.php',csrf=token(teacher),action='login',email='teacher@example.test',password='teacherpass123')
  teacherpage=get(teacher,'admin.php');assert 'ana@alumnos' in teacherpage and 'luis@alumnos' not in teacherpage
  duplicate=post(visitor,'group.php',csrf=token(visitor,'group.php'),action='school_register',first_name='Luz',last_name='Importada',email='luz@alumnos.sil.edu.py',course_id=cid,password='nuevo123',password2='nuevo123');assert 'ya fue importado' in duplicate
  denied=post(teacher,'admin.php',csrf=token(teacher),action='open_course',course_id=othercid);assert 'No tenés acceso' in denied
  denied=post(teacher,'admin.php',csrf=token(teacher),action='set_role',staff_id=tid,role='administrador',active='1');assert 'Solo la administración' in denied
  msg=post(student,'group.php',csrf=token(student,'group.php'),action='request_reset',email='ana@alumnos.sil.edu.py');assert 'solicitud quedó registrada' in msg
  page=post(admin,'admin.php',csrf=token(admin),action='grant_reset',student_id=sid);code=re.search(r'Código temporal: (\d{6})',page).group(1)
  bad=post(student,'group.php',csrf=token(student,'group.php'),action='reset_password',email='ana@alumnos.sil.edu.py',code='000000' if code!='000000' else '000001',password='nuevopass',password2='nuevopass');assert 'incorrecto o venció' in bad
  post(student,'group.php',csrf=token(student,'group.php'),action='reset_password',email='ana@alumnos.sil.edu.py',code=code,password='nuevopass',password2='nuevopass')
  state=json.loads(get(student,'index.php?state=1'));assert state['cash']==1000000
  bad=post(visitor,'group.php',csrf=token(visitor,'group.php'),action='reset_password',email='ana@alumnos.sil.edu.py',code=code,password='otrapass',password2='otrapass');assert 'incorrecto o venció' in bad
  post(visitor,'group.php',csrf=token(visitor,'group.php'),action='request_reset',email='luz@alumnos.sil.edu.py')
  page=get(admin,'admin.php');assert page.count('luz@alumnos.sil.edu.py')==1
  page=post(admin,'admin.php',csrf=token(admin),action='grant_reset',student_id=importedid);code2=re.search(r'Código temporal: (\d{6})',page).group(1)
  post(visitor,'group.php',csrf=token(visitor,'group.php'),action='reset_password',email='luz@alumnos.sil.edu.py',code=code2,password='nuevo123',password2='nuevo123')
  check="require 'src/EconomicEngine.php';require 'src/GameStore.php';$g=new BusinessTycoon\\GameStore();echo $g->load("+str(importedid)+")[\"value\"];"
  assert subprocess.check_output(['php','-r',check],cwd=root,env=env,text=True)=='77'
  msg=post(admin,'admin.php',csrf=token(admin),action='set_role',staff_id=1,role='docente',active='1');assert 'al menos una persona administradora' in msg
  post(admin,'admin.php',csrf=token(admin),action='assign',staff_id=tid,course_id=cid,enabled='0');assert 'ana@alumnos' not in get(teacher,'admin.php')
  print('Administración, permisos por curso y recuperación temporal: correctos')
 finally:server.terminate();server.wait(timeout=5)
