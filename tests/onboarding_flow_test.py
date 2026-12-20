#!/usr/bin/env python3
"""Inicio guiado, planilla, reloj y recuperación desde otro dispositivo."""
import http.cookiejar,json,os,re,socket,subprocess,tempfile,time,urllib.parse,urllib.request
from pathlib import Path
root=Path(__file__).resolve().parent.parent
with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
with tempfile.TemporaryDirectory() as tmp:
 env=os.environ.copy();env.update(BUSINESS_TYCOON_DB_DRIVER='sqlite',BUSINESS_TYCOON_DB=str(Path(tmp)/'game.sqlite'))
 public=Path(os.environ.get('TYCOON_TEST_PUBLIC',str(root/'public')))
 server=subprocess.Popen(['php','-d','session.save_path='+tmp,'-S',f'127.0.0.1:{port}','-t',str(public)],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
 try:
  base=f'http://127.0.0.1:{port}/'
  def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
  def get(c,path):
   with c.open(base+path,timeout=5) as r:return r.read().decode()
  def post(c,path,**data):
   with c.open(base+path,urllib.parse.urlencode(data).encode(),timeout=5) as r:return r.read().decode()
  def tick(c):return json.loads(post(c,'index.php?place=map',place='map',action='tick'))
  def act(c,action):return json.loads(post(c,'index.php?place=map',place='map',action=action,json=1))
  teacher,student,other=client(),client(),client()
  for _ in range(40):
   try:get(teacher,'group.php');break
   except OSError:time.sleep(.05)
  def csrf(c):return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,'group.php')).group(1)
  page=post(teacher,'group.php',csrf=csrf(teacher),action='create_class',name='Inicio guiado',password='docente123');code=re.search(r'Código para alumnos: <strong>([A-F0-9]+)',page).group(1)
  post(student,'group.php',csrf=csrf(student),action='student_register',code=code,name='Ana',password='alumno123')
  a=tick(student);assert a['onboarding']['status']=='pending' and a['city_clock']['minutes']==480 and a['cash']==1000000
  time.sleep(.2);assert tick(student)['city_clock']['minutes']==480
  post(student,'index.php?place=equipment',place='equipment',action='oven',choice='basic');assert tick(student)['cart_count']==0
  page=post(student,'index.php?place=costs',place='costs',action='practice_plan',B5='=SUMA(B2:B4)',B20='=SUMA(B5:B7)+B10+B19',B22='=B20/B21',B25='=B20+B23*B24',B26='=B25/B21', B10='=B8/B9', B19='=SUMA(B11:B18)');assert '¡Correcto!' in page
  assert tick(student)['worksheet_ready'] and tick(student)['city_clock']['minutes']==480
  post(other,'group.php',csrf=csrf(other),action='student_login',code=code,name='Ana',password='alumno123');assert tick(other)['onboarding']['status']=='pending' and tick(other)['worksheet_ready']
  a=act(other,'start_game');assert a['onboarding']['status']=='completed' and a['city_clock']['minutes']==480
  time.sleep(.2);assert tick(student)['city_clock']['minutes']>480
  post(student,'index.php?place=equipment',place='equipment',action='oven',choice='basic');assert tick(other)['cart_count']==1
  a=act(student,'guide_open');paused=a['city_clock']['minutes'];time.sleep(.2);assert tick(other)['city_clock']['minutes']==paused
  assert act(other,'start_game')['onboarding']['status']=='completed'
  print('Inicio guiado, planilla, reloj pausado y partida compartida: correctos')
 finally:server.terminate();server.wait(timeout=5)
