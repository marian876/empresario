#!/usr/bin/env python3
"""Carritos compartidos, confirmación atómica y reloj único en rutas reales."""
import http.cookiejar,json,os,re,socket,subprocess,tempfile,time,urllib.parse,urllib.request
from pathlib import Path
root=Path(__file__).resolve().parent.parent
with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
with tempfile.TemporaryDirectory() as tmp:
 env=os.environ.copy()
 if env.get('TYCOON_TEST_MYSQL')!='1':env.update(BUSINESS_TYCOON_DB_DRIVER='sqlite',BUSINESS_TYCOON_DB=str(Path(tmp)/'game.sqlite'))
 else:env.pop('BUSINESS_TYCOON_DB',None)
 public=Path(os.environ.get('TYCOON_TEST_PUBLIC',str(root/'public')))
 server=subprocess.Popen(['php','-d','session.save_path='+tmp,'-S',f'127.0.0.1:{port}','-t',str(public)],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
 try:
  base=f'http://127.0.0.1:{port}/'
  def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
  teacher,student,recovered=client(),client(),client()
  def get(who,path):
   with who.open(base+path,timeout=5) as r:return r.read().decode()
  def post(who,path,**kw):
   with who.open(base+path,urllib.parse.urlencode(kw).encode(),timeout=5) as r:return r.read().decode()
  def csrf(who):return re.search(r'name="csrf" value="([a-f0-9]+)"',get(who,'group.php')).group(1)
  def tick(who):return json.loads(post(who,'index.php?place=map',place='map',action='tick'))
  def cart(who,which='index.php'):return get(who,which+'?place=cart')
  def nonce(page):return re.search(r'name="nonce" value="([a-f0-9]{32})"',page).group(1)
  for _ in range(40):
   try:get(teacher,'group.php');break
   except OSError:time.sleep(.05)
  page=post(teacher,'group.php',csrf=csrf(teacher),action='create_class',name='Carritos',password='docente123');code=re.search(r'Código para alumnos: <strong>([A-F0-9]+)',page).group(1)
  post(student,'group.php',csrf=csrf(student),action='student_register',code=code,name='Ana',password='alumno123')
  post(student,'index.php?place=map',place='map',action='start_game')
  post(teacher,'group.php',csrf=csrf(teacher),action='class_settings',level2_enabled='1',bakery_running='1')
  post(student,'index.php?place=equipment',place='equipment',action='oven',choice='basic')
  post(student,'index.php?place=market',place='market',action='materials',choice='harina_basica')
  before=tick(student);assert before['cash']==1000000 and before['oven'] is None and before['materials']==[] and before['cart_count']==2
  post(recovered,'group.php',csrf=csrf(recovered),action='student_login',code=code,name='Ana',password='alumno123')
  page=cart(recovered);assert 'Horno sencillo' in page and 'Harina básica' in page
  key=re.search(r'name="line" value="([a-f0-9]{64})"><input type="number" name="quantity"[^>]+aria-label="Cantidad de Harina básica"',page).group(1)
  post(recovered,'index.php?place=cart',place='cart',action='cart_set',line=key,quantity='3')
  page=cart(student);assert 'G. 537.000' in page;n=nonce(page)
  result=post(student,'index.php?place=cart',place='cart',action='cart_checkout',nonce=n);assert 'Compra confirmada' in result
  bought=tick(student);assert bought['cash']==463000 and bought['oven']=='basic' and bought['materials']['harina_basica']==3 and bought['cart_count']==0
  post(recovered,'index.php?place=cart',place='cart',action='cart_checkout',nonce=n);assert tick(recovered)['cash']==463000
  post(student,'index.php?place=bakery',place='bakery',action='clock_speed',speed=0);before=tick(student);clock=before['city_clock']['minutes']
  post(student,'levels.php',level=2,transfer=0);st=tick(student);assert st['city_clock']['minutes']==clock and st['printing']['clock']==clock and st['printing']['speed']==0
  post(student,'printing.php?place=financing',place='financing',action='finance_loan',amount='2000000',nonce='a'*32)
  post(student,'printing.php?place=printers',place='printers',action='printer',choice='mini')
  post(student,'printing.php?place=filaments',place='filaments',action='filament',choice='pla_basic',color='rojo')
  page=cart(student,'printing.php');assert 'G. 2.170.000' in page and 'supera el dinero disponible' in page;n=nonce(page)
  fail=post(student,'printing.php?place=cart',place='cart',action='cart_checkout',nonce=n);assert 'No hay dinero suficiente' in fail
  after=tick(student);assert after['printing']['cash']==2000000 and after['printing']['printer'] is None and after['printing']['stock']==[] and after['cart_count']==2
  key=re.search(r'name="line" value="([a-f0-9]{64})"><input type="number" name="quantity"[^>]+aria-label="Cantidad de Bambu PLA Basic',page).group(1)
  post(student,'printing.php?place=cart',place='cart',action='cart_remove',line=key)
  page=cart(student,'printing.php');post(student,'printing.php?place=cart',place='cart',action='cart_checkout',nonce=nonce(page))
  assert tick(student)['printing']['printer']=='mini' and tick(student)['printing']['cash']==0
  post(student,'printing.php?place=workshop',place='workshop',action='speed',speed=600);time.sleep(.2);common=tick(student)
  assert common['city_clock']['speed']==600 and common['printing']['speed']==600 and abs(common['city_clock']['minutes']-common['printing']['clock'])<0.00001 and abs(common['city_clock']['minutes']-common['bakery_clock']['minutes'])<0.00001
  post(student,'printing.php?place=workshop',place='workshop',action='speed',speed=0);frozen=tick(student);post(student,'levels.php',level=1);back=tick(student)
  assert back['city_clock']['minutes']==frozen['city_clock']['minutes'] and back['bakery_clock']['speed']==0
  print('Carrito entre dispositivos, pagos atómicos y reloj compartido: correctos')
 finally:server.terminate();server.wait(timeout=5)
