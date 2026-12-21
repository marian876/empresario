#!/usr/bin/env python3
"""Vinculación real entre dos servidores locales, sin tocar datos existentes."""
import html,http.cookiejar,json,os,re,secrets,socket,subprocess,tempfile,time,urllib.parse,urllib.request
from pathlib import Path
GAME=Path(__file__).resolve().parent.parent
EDUMEG=Path(os.environ.get('EDUMEG_TEST_ROOT',str(Path.home()/'Documents/PPHP/edumeg')))
def port():
 with socket.socket() as s:s.bind(('127.0.0.1',0));return s.getsockname()[1]
gameport,eduport=port(),port();key=secrets.token_hex(32)
with tempfile.TemporaryDirectory() as folder:
 root=Path(folder);edudata=root/'edumeg';edudata.mkdir();(edudata/'empresario_link.json').write_text(json.dumps({'key':key}))
 env=os.environ.copy();env.update(EDUMEG_DATA_DIR=str(edudata),EDUMEG_BUSINESS_CALLBACK=f'http://127.0.0.1:{gameport}/edumeg_callback.php')
 seed="require 'tests/bootstrap.php'; [$c]=EduMeg\\Courses::create('1A BATAN'); [$x]=EduMeg\\Courses::create('3A BATAN'); [$s]=EduMeg\\Students::create('ana@alumnos.sil.edu.py','Pérez, Ana','clave12345',$c,false); echo json_encode([$c,$x]);"
 course,excluded=json.loads(subprocess.check_output(['php','-r',seed],cwd=EDUMEG,env=env,text=True))
 gameenv=os.environ.copy();gameenv.update(BUSINESS_TYCOON_DB_DRIVER='sqlite',BUSINESS_TYCOON_DB=str(root/'game.sqlite'),TYCOON_TEST_EDUMEG_URL=f'http://localhost:{eduport}',TYCOON_TEST_EDUMEG_KEY=key)
 groupcode=subprocess.check_output(['php','-r',"require 'src/GameStore.php'; $g=new BusinessTycoon\\GameStore(); $c=$g->createClass('2A','docente123'); echo $c['code'];"],cwd=GAME,env=gameenv,text=True)
 edu=subprocess.Popen(['php','-d','session.save_path='+str(root),'-S',f'127.0.0.1:{eduport}','-t',str(EDUMEG/'public')],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
 game=subprocess.Popen(['php','-d','session.save_path='+str(root),'-S',f'127.0.0.1:{gameport}','-t',str(GAME/'public')],env=gameenv,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
 try:
  gb=f'http://127.0.0.1:{gameport}/';eb=f'http://localhost:{eduport}/'
  def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
  def get(c,url):
   with c.open(url,timeout=10) as r:return r.read().decode()
  def post(c,url,**values):
   with c.open(url,urllib.parse.urlencode(values).encode(),timeout=10) as r:return r.read().decode()
  def token(c):return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,gb+'group.php')).group(1)
  teacher,student,visitor=client(),client(),client()
  for _ in range(60):
   try:get(teacher,gb+'group.php');break
   except OSError:time.sleep(.05)
  entry=get(student,gb+'group.php?entry=1');assert 'Ingresar con EduMeg' not in entry and 'identify_login' in entry
  page=post(teacher,gb+'group.php',csrf=token(teacher),action='teacher_login',code=groupcode,password='docente123')
  assert 'VISTA DOCENTE' in page
  page=post(teacher,gb+'group.php',csrf=token(teacher),action='edumeg_admin_login',link_key='incorrecta')
  assert 'no coincide' in page and '1A BATAN' not in page
  page=post(teacher,gb+'group.php',csrf=token(teacher),action='edumeg_admin_login',link_key=key)
  assert '1A BATAN → 2A' in page and '3A BATAN' not in page
  req=urllib.request.Request(eb+'empresario_api.php?action=roster&course='+str(excluded),headers={'X-Empresario-Key':key})
  try:urllib.request.urlopen(req,timeout=5);raise AssertionError('expuso un curso excluido')
  except urllib.error.HTTPError as e:assert e.code==404
  page=post(teacher,gb+'group.php',csrf=token(teacher),action='edumeg_import',course_id=str(course))
  assert 'Se revisaron 1 alumnos' in page and 'Pérez, Ana' in page and 'sin iniciar' in page
  # El navegador recibe un estado nuevo, inicia sesión en EduMeg y devuelve el código al juego.
  relay=post(student,gb+'group.php?entry=1',csrf=token(student),action='identify_login',email='ana@alumnos.sil.edu.py');state=re.search(r'name="state" value="([a-f0-9]{64})"',relay).group(1)
  start=post(student,eb+'empresario_acceso.php',intent='identify',state=state,email='ana@alumnos.sil.edu.py');assert 'ana@alumnos.sil.edu.py' in start
  csrfedu=html.unescape(re.search(r'name="_csrf" value="([a-f0-9]+)"',start).group(1))
  wrong=post(student,eb+'empresario_acceso.php',state=state,_csrf=csrfedu,email='ana@alumnos.sil.edu.py',password='incorrecta')
  assert 'Correo o contraseña incorrectos' in wrong
  reply=post(student,eb+'empresario_acceso.php',state=state,_csrf=csrfedu,email='ana@alumnos.sil.edu.py',password='clave12345')
  code=re.search(r'name="code" value="([a-f0-9]{64})"',reply).group(1)
  get(student,gb+'edumeg_callback.php?'+urllib.parse.urlencode({'state':state,'code':code}))
  try: get(student,gb+'edumeg_callback.php?'+urllib.parse.urlencode({'state':state,'code':code}));raise AssertionError('código repetido aceptado')
  except urllib.error.HTTPError as e: assert e.code==400
  state1=json.loads(get(student,gb+'index.php?state=1'));assert state1['cash']==1000000
  post(student,gb+'index.php?place=map',place='map',action='start_game')
  post(student,gb+'index.php?place=equipment',place='equipment',action='oven',choice='basic')
  cart=get(student,gb+'index.php?place=cart');nonce=re.search(r'name="nonce" value="([a-f0-9]{32})"',cart).group(1)
  post(student,gb+'index.php?place=cart',place='cart',action='cart_checkout',nonce=nonce)
  assert json.loads(get(student,gb+'index.php?state=1'))['oven']=='basic'
  ranking=json.loads(get(student,gb+'group.php?json=1'))['rows'];assert ranking[0]['name']=='Pérez, Ana'
  page=get(teacher,gb+'group.php');assert 'Pérez, Ana' in page and 'con partida' in page and '~edumeg:' not in page
  # Nueva sesión: la misma cuenta recupera la compra.
  start=get(visitor,gb+'edumeg_start.php');state=re.search(r'name="state" value="([a-f0-9]{64})"',start).group(1)
  csrfedu=re.search(r'name="_csrf" value="([a-f0-9]+)"',start).group(1)
  reply=post(visitor,eb+'empresario_acceso.php',state=state,_csrf=csrfedu,email='ana@alumnos.sil.edu.py',password='clave12345')
  code=re.search(r'name="code" value="([a-f0-9]{64})"',reply).group(1);get(visitor,gb+'edumeg_callback.php?'+urllib.parse.urlencode({'state':state,'code':code}))
  assert json.loads(get(visitor,gb+'index.php?state=1'))['oven']=='basic'
  page=post(teacher,gb+'group.php',csrf=token(teacher),action='edumeg_import',course_id=str(course));assert 'Se revisaron 1 alumnos' in page
  assert json.loads(get(visitor,gb+'index.php?state=1'))['oven']=='basic'
  print('Importación, acceso EduMeg, ranking y recuperación: correctos')
 finally:
  for p in [edu,game]:p.terminate();p.wait(timeout=5)
