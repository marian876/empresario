#!/usr/bin/env python3
"""Comprueba grupos, recuperación entre sesiones, ranking y vista docente reales."""
import http.cookiejar
import json
import os
import re
import socket
import subprocess
import tempfile
import time
import urllib.parse
import urllib.request
from pathlib import Path

ROOT=Path(__file__).resolve().parent.parent
with socket.socket() as sock:
    sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
with tempfile.TemporaryDirectory() as temp:
    env=os.environ.copy()
    if env.get('TYCOON_TEST_MYSQL') != '1':
        env['BUSINESS_TYCOON_DB']=str(Path(temp)/'games.sqlite')
        env['BUSINESS_TYCOON_DB_DRIVER']='sqlite'
    else:
        env.pop('BUSINESS_TYCOON_DB',None)
    public=Path(os.environ.get('TYCOON_TEST_PUBLIC',str(ROOT/'public')))
    server=subprocess.Popen(['php','-d',f'session.save_path={temp}','-S',f'127.0.0.1:{port}','-t',str(public)],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    try:
        base=f'http://127.0.0.1:{port}/'
        def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        teacher,alice,bob,recovered,visitor,otherTeacher=(client() for _ in range(6))
        def get(who,path):
            with who.open(base+path,timeout=5) as r:return r.read().decode()
        def post(who,path,**values):
            with who.open(base+path,urllib.parse.urlencode(values).encode(),timeout=5) as r:return r.read().decode()
        def token(who):return re.search(r'name="csrf" value="([a-f0-9]+)"',get(who,'group.php')).group(1)
        for _ in range(40):
            try:get(teacher,'group.php');break
            except OSError:time.sleep(.05)
        page=post(teacher,'group.php',csrf=token(teacher),action='create_class',name='Curso 1',password='docente123')
        code=re.search(r'Código para alumnos: <strong>([A-F0-9]+)',page).group(1)
        for who,name in [(alice,'Ana'),(bob,'Benito')]:
            page=post(who,'group.php',csrf=token(who),action='student_register',code=code,name=name,password='alumno123')
            assert 'Tu partida se guarda' in page
        post(alice,'index.php?place=map',place='map',action='start_game')
        def act(place,**params):return post(alice,'index.php?place='+place,place=place,**params)
        def buy(place,action,choice):
            before=json.loads(get(alice,'index.php?state=1'))['cash'];page=act(place,action=action,choice=choice);assert 'al carrito' in page
            assert json.loads(get(alice,'index.php?state=1'))['cash']==before
            cart=get(alice,'index.php?place=cart');nonce=re.search(r'name="nonce" value="([a-f0-9]{32})"',cart).group(1)
            return act('cart',action='cart_checkout',nonce=nonce)
        buy('equipment',action='oven',choice='basic')
        for equipment in ['bowl','tray','spatula','mitts','scale','whisk']:buy('equipment',action='equipment',choice=equipment)
        act('bakery',action='clock_speed',speed=3600)
        act('bakery',action='staff_update',staff='separate')
        for choice in ['harina_basica','azucar_basica','manteca_basica']:buy('market',action='materials',choice=choice)
        act('costs',action='plan_update',recipe='standard',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica',oven='basic',staff='separate',use_scale='1',use_spatula='1',use_mitts='1')
        act('costs',action='practice_plan',B5='=SUMA(B2:B4)',B20='=B5+B6+B7+B10+B19',B22='=B20/B21',B25='=B20+B23*B24',B26='=B25/B21', B10='=B8/B9', B19='=SUMA(B11:B18)')
        act('bakery',action='clock_speed',speed=0)
        assert 'Tanda iniciada' in act('bakery',action='produce',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica')
        post(recovered,'group.php',csrf=token(recovered),action='student_login',code=code,name='Ana',password='alumno123')
        pending=json.loads(get(recovered,'index.php?state=1'));assert pending['bakery_job']['minutes']==75 and pending['units']==0 and pending['equipment']['whisk']
        recovered_sheet=get(recovered,'index.php?place=costs');assert 'Valor pendiente: Gs. 29.985' in recovered_sheet and 'Depreciación total de utensilios y equipos' in recovered_sheet
        post(recovered,'index.php?place=bakery',place='bakery',action='clock_speed',speed=3600)
        time.sleep(1.4);act('map',action='tick')
        act('bakery',action='clock_speed',speed=600)
        shop=get(alice,'index.php?place=shop');lot=re.search(r'<option value="([a-f0-9]+)">Tanda 1',shop).group(1)
        act('shop',action='sell',lot=lot,price=14000)
        time.sleep(4.2)
        act('map',action='tick')
        ranking=json.loads(get(bob,'group.php?json=1'))['rows']
        assert len(ranking)==2 and ranking[0]['name']=='Ana' and ranking[0]['sold']>0 and ranking[1]['name']=='Benito'
        assert json.loads(get(visitor,'group.php?json=1'))['rows']==[], 'visitantes no deben ver resultados de grupos'
        teacherPage=get(teacher,'group.php');assert 'Ana' in teacherPage and 'Tandas' in teacherPage and 'Ventas' in teacherPage and 'completa' in teacherPage
        other=post(otherTeacher,'group.php',csrf=token(otherTeacher),action='create_class',name='Curso 2',password='docente456')
        assert 'Ana' not in other and json.loads(get(otherTeacher,'group.php?json=1'))['rows']==[]
        unauthorized=post(visitor,'group.php',csrf=token(visitor),action='teacher_login',code=code,password='incorrecta')
        assert 'incorrectos' in unauthorized and 'Avance y resultados' not in unauthorized
        bad=post(recovered,'group.php',csrf=token(recovered),action='student_login',code=code,name='Ana',password='incorrecta')
        assert 'incorrectos' in bad
        ok=post(recovered,'group.php',csrf=token(recovered),action='student_login',code=code,name='Ana',password='alumno123')
        assert 'Partida recuperada' in ok
        assert json.loads(get(recovered,'index.php?state=1'))['staff']=='separate'
        a=json.loads(get(recovered,'index.php?state=1')); b=json.loads(get(alice,'index.php?state=1'));a.pop('server_time');b.pop('server_time');a.pop('simulation_time');b.pop('simulation_time');a.pop('bakery_clock');b.pop('bakery_clock');a.pop('city_clock');b.pop('city_clock');assert a==b
        feedback=get(recovered,'index.php?place=feedback');assert 'Entre 1 persona que compró' in feedback and 'Opiniones recibidas sobre el precio' in feedback and 'Apertura 1' in feedback, 'las causas por apertura se recuperan en otro dispositivo'
        post(recovered,'index.php?place=map',place='map',action='reset')
        assert json.loads(get(alice,'index.php?state=1'))['units']==0, 'reiniciar se comparte entre sesiones'
        assert json.loads(get(bob,'group.php?json=1'))['rows'][0]['sold']==0
        print('Pruebas de partidas compartidas, ranking y docente: correctas')
    finally:
        server.terminate();server.wait(timeout=5)
