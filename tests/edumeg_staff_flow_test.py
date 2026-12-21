#!/usr/bin/env python3
"""Comprueba el ingreso administrativo entre instalaciones aisladas."""
import http.cookiejar, json, os, re, secrets, socket, subprocess, tempfile, time, urllib.error, urllib.parse, urllib.request
from pathlib import Path
GAME=Path(__file__).resolve().parent.parent
EDU=Path(os.environ.get('EDUMEG_TEST_ROOT', str(Path.home()/'Documents/PPHP/edumeg')))
def port():
    with socket.socket() as s:
        s.bind(('127.0.0.1',0)); return s.getsockname()[1]
gp,ep=port(),port(); key=secrets.token_hex(32)
with tempfile.TemporaryDirectory() as d:
    root=Path(d); data=root/'edu'; data.mkdir(); (data/'empresario_link.json').write_text(json.dumps({'key':key}))
    ee=os.environ.copy(); ee.update(EDUMEG_DATA_DIR=str(data),EDUMEG_BUSINESS_ADMIN_CALLBACK=f'http://127.0.0.1:{gp}/admin_edumeg_callback.php',TYCOON_TEST_STAFF_EMAIL='admin@example.test')
    ge=os.environ.copy(); ge.update(BUSINESS_TYCOON_DB_DRIVER='sqlite',BUSINESS_TYCOON_DB=str(root/'game.sqlite'),TYCOON_TEST_EDUMEG_URL=f'http://localhost:{ep}',TYCOON_TEST_EDUMEG_KEY=key,TYCOON_TEST_STAFF_EMAIL='admin@example.test')
    seed="require 'tests/bootstrap.php'; [$a,$e]=EduMeg\\Users::create('admin@example.test','Administradora Prueba','administrador','clave12345'); [$b,$f]=EduMeg\\Users::create('other@example.test','Otra Cuenta','administrador','clave12345'); if(!$a||!$b)throw new Exception(($e??'').($f??'')); echo $a;"
    subprocess.check_output(['php','-r',seed],cwd=EDU,env=ee,text=True)
    course=subprocess.check_output(['php','-r',"require 'src/GameStore.php'; $g=new BusinessTycoon\\GameStore(); $c=$g->createClass('2A','docente123'); echo $c['id'];"],cwd=GAME,env=ge,text=True)
    servers=[subprocess.Popen(['php','-d','session.save_path='+str(root),'-S',f'127.0.0.1:{p}','-t',str(site/'public')],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL) for p,site,env in [(ep,EDU,ee),(gp,GAME,ge)]]
    try:
        gb=f'http://127.0.0.1:{gp}/'; eb=f'http://localhost:{ep}/'
        def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        def get(c,url):
            with c.open(url,timeout=10) as r:return r.read().decode()
        def post(c,url,**fields):
            with c.open(url,urllib.parse.urlencode(fields).encode(),timeout=10) as r:return r.read().decode()
        def field(page,name): return re.search(r'name="'+name+r'" value="([a-f0-9]+)"',page).group(1)
        c=client()
        for _ in range(60):
            try: page=get(c,gb+'admin.php'); break
            except OSError: time.sleep(.05)
        assert 'Ingresar con EduMeg' in page
        start=get(c,gb+'admin_edumeg_start.php'); state=field(start,'state'); csrf=field(start,'_csrf')
        wrong=post(c,eb+'empresario_admin_acceso.php',state=state,_csrf=csrf,email='admin@example.test',password='incorrecta')
        assert 'incorrect' in wrong.lower()
        result=post(c,eb+'empresario_admin_acceso.php',state=state,_csrf=csrf,email='admin@example.test',password='clave12345')
        code=field(result,'code'); url=gb+'admin_edumeg_callback.php?'+urllib.parse.urlencode({'state':state,'code':code})
        page=get(c,url); assert 'Administradora Prueba' in page and 'Cursos y resultados' in page and '2A' in page
        try: get(c,url); raise AssertionError('El código no debe poder reutilizarse')
        except urllib.error.HTTPError as e: assert e.code==400
        csrf=field(page,'csrf'); page=post(c,gb+'admin.php',csrf=csrf,action='open_course',course_id=course); assert 'VISTA DOCENTE' in page
        count=subprocess.check_output(['php','-r',"require 'src/GameStore.php'; require 'src/AdminStore.php'; echo (new BusinessTycoon\\AdminStore())->staffCount();"],cwd=GAME,env=ge,text=True)
        assert count=='0'
        revoke="require 'tests/bootstrap.php'; EduMeg\\Db::live()->exec(\"UPDATE staff_users SET active=0 WHERE email='admin@example.test'\");"
        subprocess.check_call(['php','-r',revoke],cwd=EDU,env=ee)
        assert 'Ingresar con EduMeg' in get(c,gb+'admin.php')
        assert 'VISTA DOCENTE' not in get(c,gb+'group.php')
        other=client(); start=get(other,gb+'admin_edumeg_start.php'); state=field(start,'state'); csrf=field(start,'_csrf')
        page=post(other,eb+'empresario_admin_acceso.php',state=state,_csrf=csrf,email='other@example.test',password='clave12345')
        assert 'no tiene autorización' in page and 'name="code"' not in page
        print('Ingreso administrativo EduMeg, acceso docente, rechazo de cuentas ajenas y revocación: correctos')
    finally:
        for p in servers: p.terminate(); p.wait(timeout=5)
