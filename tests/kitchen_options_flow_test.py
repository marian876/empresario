#!/usr/bin/env python3
"""Revisa requisitos, utensilios opcionales y calidad guardada por tanda."""
import http.cookiejar,json,os,re,socket,subprocess,tempfile,time,urllib.parse,urllib.request
from pathlib import Path
root=Path(__file__).resolve().parent.parent
with socket.socket() as sock:sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
with tempfile.TemporaryDirectory() as tmp:
 public=Path(os.environ.get('TYCOON_TEST_PUBLIC',str(root/'public')))
 server=subprocess.Popen(['php','-d','session.save_path='+tmp,'-S',f'127.0.0.1:{port}','-t',str(public)],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
 try:
  browser=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()));base=f'http://127.0.0.1:{port}/index.php'
  def get(query):
   with browser.open(base+query,timeout=5) as r:return r.read().decode()
  def post(place,**values):
   with browser.open(base+'?place='+place,urllib.parse.urlencode(dict(place=place,**values)).encode(),timeout=5) as r:return r.read().decode()
  def state():return json.loads(get('?state=1'))
  def checkout():
   page=get('?place=cart');n=re.search(r'name="nonce" value="([a-f0-9]{32})"',page).group(1)
   assert 'Compra confirmada' in post('cart',action='cart_checkout',nonce=n)
  def add(place,action,choice):assert 'al carrito' in post(place,action=action,choice=choice)
  def plan(**tools):
   post('costs',action='plan_update',recipe='standard',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica',oven='basic',staff='separate',method='manual',**tools)
   return post('costs',action='practice_plan',B5='=SUMA(B2:B4)',B20='=B5+B6+B7+B10+B19',B22='=B20/B21',B25='=B20+B23*B24',B26='=B25/B21', B10='=B8/B9', B19='=SUMA(B11:B18)')
  for _ in range(40):
   try:get('?place=equipment');break
   except OSError:time.sleep(.05)
  post('map',action='start_game')
  add('equipment','oven','basic')
  for key in ['tray','whisk']:add('equipment','equipment',key)
  for key in ['harina_basica','azucar_basica','manteca_basica']:add('market','materials',key)
  checkout();post('bakery',action='staff_update',staff='separate');post('bakery',action='clock_speed',speed=0)
  assert 'Planilla completa y correcta' in plan()
  before=state();reply=post('bakery',action='produce',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica')
  assert 'Falta equipamiento' in reply and 'Bol para mezclar' in reply and state()['cash']==before['cash']
  add('equipment','equipment','bowl');checkout()
  assert 'Tanda iniciada' in post('bakery',action='produce',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica')
  assert state()['bakery_job']['minutes']==110 and state()['units']==0
  post('bakery',action='clock_speed',speed=3600);time.sleep(2.0);post('map',action='tick');assert state()['units']==10
  post('bakery',action='clock_speed',speed=0)
  for key in ['harina_basica','azucar_basica','manteca_basica']:add('market','materials',key)
  checkout();assert 'Planilla completa y correcta' in plan(use_scale='1')
  no_scale=post('bakery',action='produce',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica');assert 'Balanza de cocina' in no_scale
  add('equipment','equipment','scale');checkout()
  assert 'Tanda iniciada' in post('bakery',action='produce',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica')
  post('bakery',action='clock_speed',speed=3600);time.sleep(2.0);post('map',action='tick');assert state()['units']==20
  post('bakery',action='clock_speed',speed=0);post('equipment',action='sell_equipment',choice='scale')
  lots=re.findall(r'<option value="([a-f0-9]+)">Tanda [12]',get('?place=shop'));assert len(lots)==2
  post('shop',action='sell',lot=lots[0],price=14000);one=state()['cycle']['demand'];post('shop',action='close_shop')
  post('shop',action='sell',lot=lots[1],price=14000);two=state()['cycle']['demand']
  assert one['likes_percent']==50 and two['likes_percent']==60 and not one['measured'] and two['measured']
  assert 'se preparó con balanza' in get('?place=feedback')
  print('Cocina sin extras, seguridad y calidad guardada por tanda: correctos')
 finally:server.terminate();server.wait(timeout=5)
