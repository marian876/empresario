#!/usr/bin/env python3
"""El juego exige cuenta y recupera partidas; usa una base local temporal."""
import http.cookiejar, json, os, re, socket, subprocess, tempfile, time, urllib.parse, urllib.request, urllib.error
from pathlib import Path

root=Path(__file__).resolve().parent.parent
with socket.socket() as s:
    s.bind(('127.0.0.1',0)); port=s.getsockname()[1]
with tempfile.TemporaryDirectory() as folder:
    env=os.environ.copy(); env.update(BUSINESS_TYCOON_DB_DRIVER='sqlite', BUSINESS_TYCOON_DB=folder+'/game.sqlite')
    server=subprocess.Popen(['php','-d','session.save_path='+folder,'-S',f'127.0.0.1:{port}','-t',str(root/'public')],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    base=f'http://127.0.0.1:{port}/'
    def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def get(c,path):
        with c.open(base+path,timeout=5) as r:return r.geturl(),r.read().decode()
    def post(c,path,**data):
        with c.open(base+path,urllib.parse.urlencode(data).encode(),timeout=5) as r:return r.geturl(),r.read().decode()
    def token(c): return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,'group.php')[1]).group(1)
    try:
        teacher,student,other=client(),client(),client()
        for _ in range(100):
            try:get(teacher,'group.php');break
            except OSError:time.sleep(.05)
        url,page=get(student,'world.php'); assert 'group.php?acceso=1' in url and 'Ingresá a Empresario SIL' in page
        for path in ['index.php?state=1','makerworld.php','model3d.php','model3d_auto.php']:
            try:get(student,path);raise AssertionError('permitió acceso sin sesión: '+path)
            except urllib.error.HTTPError as e: assert e.code==401
        for path in ['index.php?place=market','levels.php','printing.php']:
            assert 'group.php?acceso=1' in get(student,path)[0]
        _,page=post(teacher,'group.php',csrf=token(teacher),action='create_class',name='2A prueba',password='docente123')
        code=re.search(r'Código para alumnos: <strong>([A-Z0-9]+)',page).group(1)
        url,page=post(student,'group.php',csrf=token(student),action='student_register',code=code,name='Alumno Prueba',password='alumno123')
        assert url.endswith('/world.php') and 'Bienvenido al barrio' in page
        state=json.loads(get(student,'index.php?state=1')[1]);assert state['cash']==1000000
        post(student,'index.php?place=map',place='map',action='start_game')
        post(student,'group.php',csrf=token(student),action='student_logout')
        assert 'group.php?acceso=1' in get(student,'world.php')[0]
        url,page=post(other,'group.php',csrf=token(other),action='student_login',code=code,name='Alumno Prueba',password='alumno123')
        assert url.endswith('/world.php') and json.loads(get(other,'index.php?state=1')[1])['onboarding']['status']=='completed'
        assert 'VISTA DOCENTE' in get(teacher,'group.php')[1]
        print('Acceso obligatorio, cierre de sesión y recuperación de partida: correctos')
    finally:
        server.terminate();server.wait(timeout=5)
