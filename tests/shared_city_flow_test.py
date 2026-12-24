#!/usr/bin/env python3
"""Ciudad compartida: compañeros, fila y la opción del docente para apagarla."""
import http.cookiejar, json, os, re, socket, subprocess, tempfile, time, urllib.error, urllib.parse, urllib.request
from pathlib import Path

root=Path(__file__).resolve().parent.parent
with socket.socket() as s:
    s.bind(('127.0.0.1',0)); port=s.getsockname()[1]
with tempfile.TemporaryDirectory() as folder:
    env=os.environ|{'BUSINESS_TYCOON_DB_DRIVER':'sqlite','BUSINESS_TYCOON_DB':folder+'/game.sqlite'}
    seed="require 'src/GameStore.php'; $g=new BusinessTycoon\\GameStore(); echo $g->createClass('2A','docente123')['code'];"
    code=subprocess.check_output(['php','-r',seed],cwd=root,env=env,text=True)
    server=subprocess.Popen(['php','-d','session.save_path='+folder,'-S',f'127.0.0.1:{port}','-t',str(root/'public')],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    base=f'http://127.0.0.1:{port}/'
    def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def get(c,path):
        with c.open(base+path,timeout=5) as r:return r.read().decode()
    def post(c,path,**data):
        with c.open(base+path,urllib.parse.urlencode(data).encode(),timeout=5) as r:return r.read().decode()
    def token(c): return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,'group.php')).group(1)
    def city(c,queue=''): return json.loads(post(c,'presence.php',place=queue or 'street',x='1',z='2',yaw='0',queue=queue))
    def student(first,email):
        c=client();course=re.search(r'<option value="(\d+)">2A BATAN</option>',get(c,'group.php')).group(1)
        post(c,'group.php',csrf=token(c),action='school_register',first_name=first,last_name='Pérez',email=email+'@alumnos.sil.edu.py',course_id=course,password='alumno123',password2='alumno123');return c
    try:
        teacher=client()
        for _ in range(100):
            try:get(teacher,'group.php');break
            except OSError:time.sleep(.05)
        try:city(client());raise AssertionError('la ciudad exige iniciar sesión')
        except urllib.error.HTTPError as e:assert e.code==401
        ana,luis=student('Ana','ana'),student('Luis','luis')
        city(ana);assert [m['name'] for m in city(luis)['classmates']]==['Ana P.']
        assert city(ana,'market')['queue']['status']=='turn' and city(luis,'market')['queue']['status']=='waiting'
        post(teacher,'group.php',csrf=token(teacher),action='teacher_login',code=code,password='docente123')
        assert re.search(r'name="shared_city" value="1" checked',get(teacher,'group.php')), 'empieza compartida'
        post(teacher,'group.php',csrf=token(teacher),action='class_settings',reset_enabled='1')
        assert not re.search(r'name="shared_city" value="1" checked',get(teacher,'group.php'))
        off=city(luis,'market');assert off=={'queue':None,'classmates':[],'unavailable':True}, off
        post(teacher,'group.php',csrf=token(teacher),action='class_settings',reset_enabled='1',shared_city='1')
        city(ana);assert len(city(luis)['classmates'])==1
        print('Ciudad compartida y opción del docente: correctos')
    finally:
        server.terminate();server.wait()
