#!/usr/bin/env python3
"""Compra, compara batidora y completa una tanda con tiempo simulado."""
import http.cookiejar,json,os,socket,subprocess,tempfile,time,urllib.parse,urllib.request
from pathlib import Path
root=Path(__file__).resolve().parent.parent
with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
with tempfile.TemporaryDirectory() as tmp:
 public=Path(os.environ.get('TYCOON_TEST_PUBLIC',str(root/'public')))
 server=subprocess.Popen(['php','-d','session.save_path='+tmp,'-S',f'127.0.0.1:{port}','-t',str(public)],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
 try:
  browser=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()));base=f'http://127.0.0.1:{port}/index.php'
  def get(q):
   with browser.open(base+q,timeout=5) as r:return r.read().decode()
  def post(place,**data):
   with browser.open(base+'?place='+place,urllib.parse.urlencode(dict(place=place,**data)).encode(),timeout=5) as r:return r.read().decode()
  def state():return json.loads(get('?state=1'))
  for _ in range(40):
   try:get('?place=equipment');break
   except OSError:time.sleep(.05)
  post('map',action='start_game')
  def buy(place,action,choice):
   before=state()['cash'];added=post(place,action=action,choice=choice);assert 'al carrito' in added and state()['cash']==before
   cart=get('?place=cart');nonce=__import__('re').search(r'name="nonce" value="([a-f0-9]{32})"',cart).group(1)
   return post('cart',action='cart_checkout',nonce=nonce)
  assert 'G. 522.000' in get('?place=equipment')
  buy('equipment',action='oven',choice='basic')
  for key in ['bowl','tray','spatula','mitts','scale','mixer']:buy('equipment',action='equipment',choice=key)
  assert 'Ya tenés ese equipo' in post('equipment',action='equipment',choice='mixer')
  post('bakery',action='staff_update',staff='separate')
  for key in ['harina_basica','azucar_basica','manteca_basica']:buy('market',action='materials',choice=key)
  post('costs',action='plan_update',recipe='standard',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica',oven='basic',staff='separate',method='mixer',use_scale='1',use_spatula='1',use_mitts='1')
  sheet=post('costs',action='practice_plan',B5='=SUMA(B2:B4)',B20='=B5+B6+B7+B10+B19',B22='=B20/B21',B25='=B20+B23*B24',B26='=B25/B21', B10='=B8/B9', B19='=SUMA(B11:B18)')
  assert 'Planilla completa y correcta' in sheet and '45 minutos' in sheet and 'Gs. 18.000' in sheet and 'Gs. 2.500' in sheet and 'Gs. 8.500' in sheet
  post('bakery',action='clock_speed',speed=0)
  result=post('bakery',action='produce',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica')
  assert 'Tanda iniciada' in result
  first=state();assert first['units']==0 and first['bakery_job']['minutes']==45
  assert first['materials']['harina_basica']==0 and first['equipment']['mixer'] is True
  time.sleep(.3);post('map',action='tick');assert state()['units']==0
  assert 'Ya hay una tanda' in post('bakery',action='produce',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica')
  assert 'Esperá a que termine la tanda' in post('equipment',action='sell_equipment',choice='oven')
  assert state()['oven']=='basic'
  post('bakery',action='clock_speed',speed=3600);time.sleep(.9);post('map',action='tick')
  final=state();assert final['units']==10 and final['bakery_job'] is None
  assert 'Vender horno usado por G. 417.600' in get('?place=equipment')
  sold=post('equipment',action='sell_equipment',choice='oven');assert '417.600 G.' in sold
  after=state();assert after['oven'] is None and after['cash']==final['cash']+417600 and after['profit']==-103878 and after['units']==10
  print('Compras, batidora, planilla y reloj de producción: correctos')
 finally:server.terminate();server.wait(timeout=5)
