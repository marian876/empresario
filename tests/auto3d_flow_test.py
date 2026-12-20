#!/usr/bin/env python3
"""Prueba la descarga y asociación con un servidor Bambu simulado y sesiones reales."""
import http.cookiejar, json, os, re, shutil, socket, subprocess, tempfile, time, urllib.parse, urllib.request, urllib.error, zipfile
from pathlib import Path
root=Path(os.environ.get('TYCOON_TEST_PACKAGE',str(Path(__file__).resolve().parent.parent)))
with socket.socket() as sock:sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
with tempfile.TemporaryDirectory(prefix='tycoon-auto3d-') as folder:
    base_path=Path(folder)
    shutil.copytree(root/'src',base_path/'src')
    shutil.copytree(root/('public_html' if (root/'public_html').is_dir() else 'public'),base_path/'public')
    (base_path/'config').mkdir()
    fixture=base_path/'model.3mf'
    with zipfile.ZipFile(fixture,'w') as archive:archive.writestr('3D/3dmodel.model','<model/>')
    service=base_path/'src'/'MakerWorldAuto.php';code=service.read_text()
    signature='''    {
        if(!preg_match('/^[1-9][0-9]{0,18}$/D',$profileId)'''
    replacement='''    {
        if(getenv('TYCOON_TEST_STUB')==='1')return ['body'=>file_get_contents(getenv('TYCOON_TEST_3MF')),'model_id'=>MakerWorld::modelId($link),'profile_id'=>$profileId,'plate'=>$plate,'name'=>'Modelo de prueba'];
        if(!preg_match('/^[1-9][0-9]{0,18}$/D',$profileId)'''
    assert signature in code;service.write_text(code.replace(signature,replacement,1))
    env=os.environ.copy();env.update(BUSINESS_TYCOON_DB_DRIVER='sqlite',BUSINESS_TYCOON_DB=str(base_path/'game.sqlite'),BUSINESS_TYCOON_MODEL_DIR=str(base_path/'models'),BUSINESS_TYCOON_BAMBU_TOKEN='test-token',TYCOON_TEST_STUB='1',TYCOON_TEST_3MF=str(fixture))
    server=subprocess.Popen(['php','-d','session.save_path='+folder,'-S',f'127.0.0.1:{port}','-t',str(base_path/'public')],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    try:
        base=f'http://127.0.0.1:{port}/'
        def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        teacher,student,other,recovered=client(),client(),client(),client()
        def get(who,path):
            with who.open(base+path,timeout=10) as response:return response.read()
        def post(who,path,**fields):
            with who.open(base+path,urllib.parse.urlencode(fields).encode(),timeout=10) as response:return response.read().decode()
        def token(who):return re.search(r'name="csrf" value="([a-f0-9]+)"',get(who,'group.php').decode()).group(1)
        for _ in range(40):
            try:get(teacher,'group.php');break
            except OSError:time.sleep(.05)
        page=post(teacher,'group.php',csrf=token(teacher),action='create_class',name='Prueba 3D',password='docente123')
        code=re.search(r'Código para alumnos: <strong>([A-F0-9]+)',page).group(1)
        for who,name in [(student,'Ana'),(other,'Luis')]:post(who,'group.php',csrf=token(who),action='student_register',code=code,name=name,password='alumno123')
        for who in (student,other):post(who,'index.php?place=map',place='map',action='start_game')
        post(teacher,'group.php',csrf=token(teacher),action='class_settings',level2_enabled='1')
        for who in (student,other):post(who,'levels.php',level=2,transfer='500000',funding_nonce='1'*32)
        post(student,'printing.php?place=financing',place='financing',action='finance_loan',amount='3000000',nonce='2'*32)
        def action(place,**kw):
            response=post(student,'printing.php?place='+place,place=place,**kw)
            if kw.get('action') in ('printer','filament','accessory'):
                assert 'al carrito' in response
                cart=get(student,'printing.php?place=cart').decode();nonce=re.search(r'name="nonce" value="([a-f0-9]{32})"',cart).group(1)
                post(student,'printing.php?place=cart',place='cart',action='cart_checkout',nonce=nonce)
                return get(student,'printing.php?place='+place).decode()
            return response
        action('printers',action='printer',choice='mini');action('filaments',action='filament',choice='pla_basic',color='blanco');action('workshop',action='staff',choice='hire')
        args=dict(url='https://makerworld.com/en/models/123-test',profile_id='777',plate='1')
        pending=json.loads(post(student,'model3d_auto.php',action='download',**args))['model'];assert get(student,'model3d.php?id='+pending['id'])==fixture.read_bytes()
        try:get(other,'model3d.php?id='+pending['id']);raise AssertionError('el archivo temporal es accesible desde otra cuenta')
        except urllib.error.HTTPError as error:assert error.code==422
        try:post(student,'model3d_auto.php',action='attach',id=pending['id'],**(args|{'profile_id':'778'}));raise AssertionError('perfil distinto aceptado')
        except urllib.error.HTTPError as error:assert error.code==422
        attached=json.loads(post(student,'model3d_auto.php',action='attach',id=pending['id'],**args))['model'];assert attached['id']==pending['id']
        values=dict(name='Modelo',url=args['url'],filament='pla_basic:blanco',grams='20',hours='1',pieces='1',mode='standard',accessory='none',price='50000',license='commercial',maker_profile_id='778',maker_plate='1')
        assert 'Planilla de costos' in action('costs',action='quote',**values)
        state=json.loads(action('workshop',action='tick'))['printing'];assert 'model3d' not in state['quote']
        values['maker_profile_id']='777';assert 'Planilla de costos' in action('costs',action='quote',**values)
        state=json.loads(action('workshop',action='tick'))['printing'];assert state['quote']['model3d']['id']==pending['id']
        assert 'Impresión iniciada' in action('costs',action='start')
        post(recovered,'group.php',csrf=token(recovered),action='student_login',code=code,name='Ana',password='alumno123')
        assert get(recovered,'model3d.php?id='+pending['id'])==fixture.read_bytes(), 'la geometría se recupera en otra sesión del mismo alumno'
        print('Importación 3D simulada, perfiles y persistencia entre sesiones: correctas')
    finally:server.terminate();server.wait(timeout=5)
