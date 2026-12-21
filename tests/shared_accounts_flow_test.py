#!/usr/bin/env python3
"""Cuenta escolar única: alta, recuperación y partida en dos servidores aislados."""
import http.cookiejar,json,os,re,secrets,socket,subprocess,tempfile,time,urllib.error,urllib.parse,urllib.request
from pathlib import Path
GAME=Path(__file__).resolve().parent.parent
EDU=Path(os.environ.get('EDUMEG_TEST_ROOT',str(Path.home()/'Documents/PPHP/edumeg')))
def port():
 with socket.socket() as s:s.bind(('127.0.0.1',0));return s.getsockname()[1]
gp,ep=port(),port(); key=secrets.token_hex(32)
with tempfile.TemporaryDirectory() as folder:
 root=Path(folder);data=root/'edumeg';data.mkdir();(data/'empresario_link.json').write_text(json.dumps({'key':key}))
 ee=os.environ.copy();ee.update(EDUMEG_DATA_DIR=str(data),EDUMEG_BUSINESS_CALLBACK=f'http://127.0.0.1:{gp}/edumeg_callback.php')
 seed="require 'tests/bootstrap.php'; [$one]=EduMeg\\Courses::create('1A BATAN'); [$bad]=EduMeg\\Courses::create('1A BATIN'); [$id]=EduMeg\\Students::create('ana@alumnos.sil.edu.py','Pérez, Ana','anterior123',$one,true); echo json_encode([$one,$bad,$id]);"
 one,bad,uid=json.loads(subprocess.check_output(['php','-r',seed],cwd=EDU,env=ee,text=True))
 ge=os.environ.copy();ge.update(TYCOON_TEST_EDUMEG_URL=f'http://localhost:{ep}',TYCOON_TEST_EDUMEG_KEY=key)
 if ge.get('TYCOON_TEST_MYSQL')!='1':ge.update(BUSINESS_TYCOON_DB_DRIVER='sqlite',BUSINESS_TYCOON_DB=str(root/'game.sqlite'))
 seedgame="require 'src/GameStore.php';require 'src/SchoolAccounts.php';require 'src/EdumegStore.php';require 'src/AdminStore.php'; $g=new BusinessTycoon\\GameStore();$c=$g->createClass('2A','docente123');$g->createClass('9A','docente123');$link=new BusinessTycoon\\EdumegStore();$link->import($c['id'],['course'=>['id'=>"+str(one)+",'name'=>'1A BATAN'],'students'=>[['id'=>"+str(uid)+",'courseId'=>"+str(one)+",'email'=>'ana@alumnos.sil.edu.py','name'=>'Pérez, Ana']]]);$a=new BusinessTycoon\\AdminStore();$a->createStaff('admin@example.test','Admin','administrador','adminpass123');"
 subprocess.check_call(['php','-r',seedgame],cwd=GAME,env=ge)
 servers=[subprocess.Popen(['php','-d','session.save_path='+str(root),'-S',f'127.0.0.1:{p}','-t',str(site/'public')],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL) for p,site,env in [(ep,EDU,ee),(gp,GAME,ge)]]
 try:
  gb=f'http://127.0.0.1:{gp}/';eb=f'http://localhost:{ep}/'
  def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
  def get(c,url):
   with c.open(url,timeout=12) as r:return r.read().decode()
  def post(c,url,**v):
   with c.open(url,urllib.parse.urlencode(v).encode(),timeout=12) as r:return r.read().decode()
  def field(page,name):return re.search(r'name="'+name+r'" value="([a-f0-9]+)"',page).group(1)
  def groupcsrf(c):return field(get(c,gb+'group.php?entry=1'),'csrf')
  def admincsrf(c):return field(get(c,gb+'admin.php'),'csrf')
  admin,student,new=client(),client(),client()
  for _ in range(80):
   try:get(admin,gb+'admin.php');break
   except OSError:time.sleep(.05)
  post(admin,gb+'admin.php',csrf=admincsrf(admin),action='login',email='admin@example.test',password='adminpass123')
  # La cuenta importada solicita una contraseña nueva; la administradora autoriza el código.
  assert 'solicitud quedó registrada' in post(student,gb+'group.php?entry=1',csrf=groupcsrf(student),action='request_reset',email='ana@alumnos.sil.edu.py')
  page=get(admin,gb+'admin.php'); sid=re.search(r'name="student_id" value="(\d+)"',page).group(1)
  page=post(admin,gb+'admin.php',csrf=admincsrf(admin),action='grant_reset',student_id=sid);code=re.search(r'Código temporal: (\d{6})',page).group(1)
  wrong='000000' if code!='000000' else '000001'
  page=post(student,gb+'group.php?entry=1',csrf=groupcsrf(student),action='reset_password',email='ana@alumnos.sil.edu.py',code=wrong,password='nueva123',password2='nueva123');assert 'incorrecto o venció' in page
  page=post(student,gb+'group.php?entry=1',csrf=groupcsrf(student),action='reset_password',email='ana@alumnos.sil.edu.py',code=code,password='nueva123',password2='nueva123');assert 'Entrando al barrio' in page
  check="require 'tests/bootstrap.php'; $q=EduMeg\\Db::pdo()->query(\"SELECT password_hash FROM students WHERE email='ana@alumnos.sil.edu.py'\"); $h=$q->fetchColumn(); echo (int)password_verify('nueva123',$h).(int)password_verify('anterior123',$h);"
  assert subprocess.check_output(['php','-r',check],cwd=EDU,env=ee,text=True)=='10'
  replay=urllib.request.Request(eb+'empresario_api.php?action=student_reset_finish',data=urllib.parse.urlencode({'id':uid,'email':'ana@alumnos.sil.edu.py','code':code,'password':'cambiada123'}).encode(),headers={'X-Empresario-Key':key})
  try:urllib.request.urlopen(replay,timeout=5);raise AssertionError('El código de recuperación se reutilizó')
  except urllib.error.HTTPError as e:assert e.code==400
  assert subprocess.check_output(['php','-r',check],cwd=EDU,env=ee,text=True)=='10'
  # Un único ingreso reconoce la cuenta importada incluso después de solicitar recuperación.
  visitor=client();relay=post(visitor,gb+'group.php?entry=1',csrf=groupcsrf(visitor),action='identify_login',email='ana@alumnos.sil.edu.py');state=field(relay,'state')
  assert 'identify_login' in get(visitor,gb+'group.php?entry=1')
  form=post(visitor,eb+'empresario_acceso.php',intent='identify',state=state,email='ana@alumnos.sil.edu.py');reply=post(visitor,eb+'empresario_acceso.php',state=state,_csrf=field(form,'_csrf'),email='ana@alumnos.sil.edu.py',password='nueva123')
  get(visitor,gb+'edumeg_callback.php?'+urllib.parse.urlencode({'state':state,'code':field(reply,'code')}))
  assert 'Tu partida' in get(visitor,gb+'group.php')
  # La cuenta nueva se crea en EduMeg y entra al juego con el mismo acceso.
  form=get(new,gb+'edumeg_start.php?register=1');state=field(form,'state');assert 'Crear cuenta' in form and '1A BATIN' not in form
  assert 'value="new:9A"' in form
  reply=post(new,eb+'empresario_acceso.php',state=state,_csrf=field(form,'_csrf'),mode='register',last_name='Nuevo',first_name='Alumno',course_id='new:9A',email='nuevo@alumnos.sil.edu.py',password='nuevo123',password2='nuevo123')
  page=get(new,gb+'edumeg_callback.php?'+urllib.parse.urlencode({'state':state,'code':field(reply,'code')}));assert 'Bienvenido al barrio' in page
  group=get(new,gb+'group.php');assert '9A' in group and 'Nuevo, Alumno' in group and 'Crear cuenta' not in group
  adminpage=get(admin,gb+'admin.php');assert 'nuevo@alumnos.sil.edu.py' in adminpage
  recovery=client();post(recovery,gb+'group.php?entry=1',csrf=groupcsrf(recovery),action='request_reset',email='nuevo@alumnos.sil.edu.py')
  adminpage=get(admin,gb+'admin.php');directid=re.search(r'name="student_id" value="(\d+)"',adminpage).group(1)
  grant=post(admin,gb+'admin.php',csrf=admincsrf(admin),action='grant_reset',student_id=directid);newcode=re.search(r'Código temporal: (\d{6})',grant).group(1)
  post(recovery,gb+'group.php?entry=1',csrf=groupcsrf(recovery),action='reset_password',email='nuevo@alumnos.sil.edu.py',code=newcode,password='renovada123',password2='renovada123')
  verify="require 'tests/bootstrap.php'; $q=EduMeg\\Db::pdo()->query(\"SELECT password_hash FROM students WHERE email='nuevo@alumnos.sil.edu.py'\"); echo (int)password_verify('renovada123',$q->fetchColumn());"
  assert subprocess.check_output(['php','-r',verify],cwd=EDU,env=ee,text=True)=='1'
  print('Cuenta única: registro, contraseña compartida, recuperación autorizada y acceso al juego: correctos')
 finally:
  for p in servers:p.terminate();p.wait(timeout=5)
