#!/usr/bin/env python3
import http.cookiejar, io, json, os, re, socket, subprocess, tempfile, time, urllib.parse, urllib.request, urllib.error, zipfile
from pathlib import Path
root=Path(__file__).resolve().parent.parent
with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
with tempfile.TemporaryDirectory() as tmp:
 env=os.environ.copy();env['BUSINESS_TYCOON_MODEL_DIR']=str(Path(tmp)/'models')
 if env.get('TYCOON_TEST_MYSQL')!='1':env['BUSINESS_TYCOON_DB']=str(Path(tmp)/'test.sqlite');env['BUSINESS_TYCOON_DB_DRIVER']='sqlite'
 else:env.pop('BUSINESS_TYCOON_DB',None)
 public=Path(os.environ.get('TYCOON_TEST_PUBLIC',str(root/'public')))
 server=subprocess.Popen(['php','-d','session.save_path='+tmp,'-S',f'127.0.0.1:{port}','-t',str(public)],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
 try:
  base=f'http://127.0.0.1:{port}/'
  def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
  teacher,student,recovered=client(),client(),client()
  def get(who,path):
   with who.open(base+path,timeout=5) as r:return r.read().decode()
  def post(who,path,**fields):
   with who.open(base+path,urllib.parse.urlencode(fields).encode(),timeout=5) as r:return r.read().decode()
  def csrf(who):return re.search(r'name="csrf" value="([a-f0-9]+)"',get(who,'group.php')).group(1)
  for _ in range(40):
   try:get(teacher,'group.php');break
   except OSError:time.sleep(.05)
  page=post(teacher,'group.php',csrf=csrf(teacher),action='create_class',name='Curso 3D',password='docente123')
  code=re.search(r'Código para alumnos: <strong>([A-F0-9]+)',page).group(1)
  post(student,'group.php',csrf=csrf(student),action='student_register',code=code,name='Ana',password='alumno123')
  post(student,'index.php?place=map',place='map',action='start_game')
  page=post(student,'levels.php',level=2);assert 'todavía no habilitó' in page
  post(teacher,'group.php',csrf=csrf(teacher),action='class_settings',level2_enabled='1',bakery_running='1')
  post(student,'levels.php',level=2,transfer='500000',funding_nonce='1'*32)
  finance=post(student,'printing.php?place=financing',place='financing',action='finance_loan',amount='3000000',nonce='2'*32)
  assert 'Alquiler del taller' in finance and 'G. 3.360.000' in finance
  initial=json.loads(post(student,'printing.php?place=workshop',place='workshop',action='tick'))['printing']
  assert initial['cash']==3500000 and initial['profit']==0 and len(initial['loans'])==1
  post(recovered,'group.php',csrf=csrf(recovered),action='student_login',code=code,name='Ana',password='alumno123')
  replay=post(recovered,'printing.php?place=financing',place='financing',action='finance_loan',amount='3000000',nonce='2'*32)
  recovered_initial=json.loads(post(recovered,'printing.php?place=workshop',place='workshop',action='tick'))['printing']
  assert recovered_initial['cash']==3500000 and len(recovered_initial['loans'])==1
  fail=post(recovered,'printing.php?place=financing',place='financing',action='finance_transfer',direction='to_workshop',amount='500001',nonce='3'*32)
  assert 'no tiene dinero suficiente' in fail
  post(student,'levels.php',level=1)
  blocked=post(student,'index.php?place=map',action='reset',place='map')
  assert 'No se puede reiniciar por separado' in blocked
  post(student,'levels.php',level=2)
  after_reset=json.loads(post(student,'printing.php?place=workshop',place='workshop',action='tick'))['printing']
  assert after_reset['cash']==3500000 and len(after_reset['loans'])==1
  try:get(student,'index.php?place=shop');raise AssertionError('nivel anterior accesible directamente')
  except urllib.error.HTTPError as e:assert e.code==403
  def act(place,**kw):
   response=post(student,'printing.php?place='+place,place=place,**kw)
   if kw.get('action') in ('printer','filament','accessory'):
    assert 'al carrito' in response
    cart=get(student,'printing.php?place=cart');nonce=re.search(r'name="nonce" value="([a-f0-9]{32})"',cart).group(1)
    post(student,'printing.php?place=cart',place='cart',action='cart_checkout',nonce=nonce)
    return get(student,'printing.php?place='+place)
   return response
  lesson=act('academy',action='lesson',lesson='concept',choice='a');assert 'Respuesta correcta' in lesson and '1 / 9' in lesson
  page=act('printers',action='printer',choice='mini');assert 'Tu impresora: Bambu Lab A1 mini' in page
  act('filaments',action='filament',choice='pla_basic',color='rojo')
  act('accessories',action='accessory',choice='rings')
  values=dict(name='Llavero',url='https://makerworld.com/es/models/12345-ejemplo',filament='pla_basic:rojo',grams='20',filament2='',grams2='0',hours='.1',pieces='2',mode='personal',accessory='rings',price='50000',license='commercial')
  # Una geometría sintética: la carga se guarda, se vincula al enlace y no se expone a otra sesión.
  stl=b'solid prueba\nfacet normal 0 0 1\nouter loop\nvertex 0 0 0\nvertex 20 0 0\nvertex 0 10 12\nendloop\nendfacet\nendsolid prueba\n'
  boundary='tycoonboundary123'
  body=(f'--{boundary}\r\nContent-Disposition: form-data; name="url"\r\n\r\n{values["url"]}\r\n--{boundary}\r\nContent-Disposition: form-data; name="model"; filename="prueba.stl"\r\nContent-Type: application/octet-stream\r\n\r\n'.encode()+stl+f'\r\n--{boundary}--\r\n'.encode())
  request=urllib.request.Request(base+'model3d.php',body,{'Content-Type':'multipart/form-data; boundary='+boundary})
  with student.open(request,timeout=5) as r: model=json.load(r)['model']
  assert model['model_id']=='12345' and student.open(base+'model3d.php?id='+model['id']).read()==stl
  try: teacher.open(base+'model3d.php?id='+model['id']);raise AssertionError('modelo privado accesible a otro usuario')
  except urllib.error.HTTPError as e: assert e.code==422
  page=act('costs',action='quote',**values);assert 'Planilla de costos ·' in page and 'G. 45.000' in page
  state=json.loads(act('workshop',action='tick'))['printing'];assert state['quote']['model3d']['id']==model['id']
  assert 'Primero contratá' in act('costs',action='start')
  assert 'contratada' in act('workshop',action='staff',choice='hire')
  act('workshop',action='speed',speed='3600');assert 'Impresión iniciada' in act('costs',action='start')
  state=json.loads(act('workshop',action='tick'))['printing'];assert state['job']['model3d']['id']==model['id']

  time.sleep(.25);state=json.loads(act('workshop',action='tick'))['printing'];assert state['job']['status']=='problem'
  assert 'Esa opción no resuelve' in act('workshop',action='solve',choice='hot')
  assert 'continuar imprimiendo' in act('workshop',action='solve',choice='clean')
  synchronized=json.loads(post(student,'index.php?place=map',place='map',action='tick'));assert abs(synchronized['city_clock']['minutes']-synchronized['printing']['clock'])<0.00001 and abs(synchronized['city_clock']['minutes']-synchronized['bakery_clock']['minutes'])<0.00001
  time.sleep(.25);state=json.loads(act('workshop',action='tick'))['printing'];assert state['job']['status']=='done'
  assert 'Venta registrada' in act('accessories',action='sell',item='0',sell_price='50000')
  # Se acepta también 3MF y el trabajo terminado conserva su archivo anterior.
  buffer=io.BytesIO()
  with zipfile.ZipFile(buffer,'w',zipfile.ZIP_DEFLATED) as archive:
   archive.writestr('3D/3dmodel.model','<model xmlns="http://schemas.microsoft.com/3dmanufacturing/core/2015/02"><resources/><build/></model>')
  data3mf=buffer.getvalue()
  body3mf=(f'--{boundary}\r\nContent-Disposition: form-data; name="url"\r\n\r\n{values["url"]}\r\n--{boundary}\r\nContent-Disposition: form-data; name="model"; filename="modelo.3mf"\r\nContent-Type: application/octet-stream\r\n\r\n'.encode()+data3mf+f'\r\n--{boundary}--\r\n'.encode())
  with student.open(urllib.request.Request(base+'model3d.php',body3mf,{'Content-Type':'multipart/form-data; boundary='+boundary}),timeout=5) as r: second=json.load(r)['model']
  assert second['format']=='3mf' and student.open(base+'model3d.php?id='+second['id']).read()==data3mf
  assert student.open(base+'model3d.php?id='+model['id']).read()==stl
  act('costs',action='quote',**values);assert 'Impresión iniciada' in act('costs',action='start')
  assert student.open(base+'model3d.php?id='+model['id']).read()==stl, 'el producto anterior sin vender conserva su geometría aunque cambie el trabajo'
  teacher_page=get(teacher,'group.php');assert 'piezas vendidas 1' in teacher_page
  post(recovered,'group.php',csrf=csrf(recovered),action='student_login',code=code,name='Ana',password='alumno123')
  recovered_state=json.loads(post(recovered,'printing.php?place=workshop',place='workshop',action='tick'))['printing'];assert recovered_state['sold']==1 and recovered_state['job']['model3d']['id']==second['id']
  assert recovered.open(base+'model3d.php?id='+model['id']).read()==stl
  print('Pruebas de nivel 3D, docentes y recuperación: correctas')
 finally:server.terminate();server.wait(timeout=5)
