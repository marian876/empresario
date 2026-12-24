#!/usr/bin/env python3
"""Lista de compras, perfil del alumno y permiso docente para reiniciar."""
import html, http.cookiejar, json, os, re, socket, subprocess, tempfile, time, urllib.parse, urllib.request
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
        with c.open(base+path,timeout=5) as r:return r.geturl(),r.read().decode()
    def post(c,path,**data):
        with c.open(base+path,urllib.parse.urlencode(data).encode(),timeout=5) as r:return r.geturl(),r.read().decode()
    def token(c): return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,'group.php')[1]).group(1)
    try:
        teacher,student=client(),client()
        for _ in range(100):
            try:get(teacher,'group.php');break
            except OSError:time.sleep(.05)
        course=re.search(r'<option value="(\d+)">2A BATAN</option>',get(student,'group.php')[1]).group(1)
        post(student,'group.php',csrf=token(student),action='school_register',first_name='Ana <b>',last_name='Pérez',email='ana@alumnos.sil.edu.py',course_id=course,password='alumno123',password2='alumno123')
        world=get(student,'world.php')[1]
        assert 'Pérez, Ana &lt;b&gt;</b>' in world and 'student_logout' in world, 'el perfil muestra el nombre escapado y permite salir'
        def act(place,**data): return post(student,'index.php?place='+place,place=place,**data)[1]
        def state(): return json.loads(get(student,'index.php?state=1')[1])
        def status(): return {i['id']:i['status'] for i in state()['shopping_list']['items']}
        act('map',action='start_game')
        assert state()['shopping_list'] is None, 'sin planilla aprobada no hay lista'
        page=get(student,'index.php?place=costs')[1]
        assert 'Ver ejemplo' not in page and 'SUMA(B2:B4)' not in page and 'Sumá B2' not in page, 'la planilla no regala las respuestas'
        plan=dict(recipe='standard',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica',oven='basic',staff='separate',method='manual',use_mitts='1')
        act('costs',action='plan_update',**plan)
        bank=json.loads(subprocess.check_output(['php','-r',"require 'src/ConceptQuiz.php'; echo json_encode(array_map(fn($q)=>$q[2][0],BusinessTycoon\\ConceptQuiz::bank()));"],cwd=root,text=True))
        def quiz(place,page,right=True):
            data={}
            for slot,item,body in re.findall(r'name="quiz_id\[(\d)\]" value="(\w+)">(.*?)</fieldset>',page,re.S):
                options=[html.unescape(t) for t in re.findall(r'<span>(.*?)</span>',body)];good=options.index(bank[item])
                data[f'quiz_id[{slot}]']=item;data[f'quiz[{slot}]']=str(good if right else (good+1)%3)
            assert data,'hay preguntas para responder'
            return act(place,action='quiz_answer',**data)
        assert 'id="planilla"' not in page and 'Las palabras que vas a usar' in page,'primero las palabras y las preguntas'
        assert 'respondé tus 3 preguntas' in act('costs',action='practice_plan',B4='=B2/B3') and state()['worksheet_ready'] is False
        page=act('costs',action='quiz_start');assert page.count('<fieldset')==3 and page==get(student,'index.php?place=costs')[1]
        page=quiz('costs',page,False);assert page.count('Casi.')==3 and 'id="planilla"' not in page
        page=quiz('costs',page);assert 'id="planilla"' in page and '<fieldset' not in page
        act('costs',action='practice_plan',B5='=SUMA(B2:B4)',B10='=B8/B9',B19='=SUMA(B11:B18)',B20='=SUMA(B5:B7)+B10+B19',B22='=B20/B21',B25='=B20+B23*B24',B26='=B25/B21')
        wanted={'basic','bowl','tray','mitts','whisk','harina_basica','azucar_basica','manteca_basica'}
        items=state()['shopping_list'];assert set(status())==wanted and items['missing']==8 and items['total']==522000+30000+38000+15000+17000+5000+9300+13800
        act('equipment',action='oven',choice='basic');assert status()['basic']=='cart' and state()['shopping_list']['missing']==8
        for key in ['bowl','tray','mitts','whisk']:act('equipment',action='equipment',choice=key)
        for key in ['harina_basica','azucar_basica','manteca_basica']:page=act('market',action='materials',choice=key)
        assert page.count('En el carrito')==3, 'el mercado marca lo que ya está cargado'
        line=re.search(r'name="line" value="([a-f0-9]+)">.*?aria-label="Agregar uno de Harina básica"',page).group(1)
        assert '<b>2</b>' in act('market',action='cart_set',line=line,quantity='2') and '<b>1</b>' in act('market',action='cart_set',line=line,quantity='1')
        assert get(student,'index.php?place=equipment')[1].count('En el carrito')==5
        nonce=re.search(r'name="nonce" value="([a-f0-9]{32})"',get(student,'index.php?place=cart')[1]).group(1)
        act('cart',action='cart_checkout',nonce=nonce)
        assert set(status().values())=={'done'} and state()['shopping_list']['total']==0
        assert 'Ya tenés un horno' in get(student,'index.php?place=equipment')[1]
        act('bakery',action='staff_update',staff='separate')
        assert 'Tanda iniciada' in act('bakery',action='produce',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica')
        assert state()['shopping_list']['missing']==3, 'para la próxima tanda solo faltan ingredientes'
        # La lista no se pierde al cambiar la simulación ni al guardar con errores.
        act('costs',action='plan_update',**(plan|{'harina':'harina_selecta'}))
        kept=state();assert kept['worksheet_ready'] is False and kept['shopping_list']['outdated'] and 'harina_basica' in status(), 'la lista anterior sigue visible'
        act('costs',action='plan_update',**plan);save=dict(layout='3',B4='=B2/B3',B13='=SUMA(B5:B12)',B17='=SUMA(B14:B16)',B20='=B4+B13+SUMA(B17:B19)',B22='=B20/B21',B25='=B20+B23*B24',B26='=B25/B21')
        act('costs',action='practice_plan',**(save|{'B17':'=1'}));assert state()['shopping_list'] is not None
        assert '>Guardar</button>' in act('costs',action='practice_plan',**save) and state()['shopping_list']['outdated'] is False
        # Total y pago dentro de la tienda; nada de eso con el carrito vacío.
        assert 'pay-bar' not in get(student,'index.php?place=market&inside=1')[1] and state()['cart_count']==0
        for key in ['harina_basica','azucar_basica','manteca_basica']:
            for _ in range(3):page=act('market',action='materials',choice=key)
        assert state()['cart_total']==3*28100 and 'Pagar G. 84.300' in page and 'Ver carrito' not in page and 'Abrir mi planilla' not in page and '<footer' not in page
        page=act('market',action='cart_checkout',nonce=re.search(r'name="nonce" value="([a-f0-9]{32})"',page).group(1))
        assert 'Compra confirmada' in page and state()['cart_count']==0
        # El reloj se maneja desde el Perfil; cocina y puesto quedan sin reloj ni contratación del gerente.
        fast=json.loads(act('map',action='clock_speed',json='1',speed='3600'));assert fast['city_clock']['speed']==3600
        for _ in range(100):
            if not state()['bakery_job']:break
            time.sleep(.1);act('map',action='tick')
        kitchen,shop=[get(student,'index.php?place='+x)[1] for x in ('bakery','shop')]
        for page in (kitchen,shop):assert 'clock_speed' not in page and 'manager_update' not in page and '¡Correcto' not in page
        assert '?place=manager' in shop and 'manager_update' in get(student,'index.php?place=manager')[1]
        # Se elige cuántos paquetes preparar, hasta donde alcanzan los ingredientes.
        assert '30 paquetes' in kitchen and '40 paquetes' not in kitchen
        cook=dict(action='produce',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica')
        page=act('bakery',batches='2',**cook);assert 'respondé tus 3 preguntas' in page and not state()['bakery_job'],'cada tanda pide otra ronda'
        assert 'ya podés cocinar' in quiz('bakery',page) and 'id="preguntas"' not in get(student,'index.php?place=bakery')[1]
        assert 'No te alcanza' in act('bakery',batches='4',**cook) and 'cantidad de paquetes válida' in act('bakery',batches='0',**cook) and not state()['bakery_job']
        before=state();assert 'estarán listos 20 paquetes' in act('bakery',batches='2',**cook)
        after=state();assert before['cash']-after['cash']==2*((2000+5000+1000)+90*400) and after['materials']['harina_basica']==1 and after['bakery_job']['minutes']==180
        for _ in range(100):
            if not state()['bakery_job']:break
            time.sleep(.1);act('map',action='tick')
        assert state()['units']==30
        # El docente apaga y enciende el permiso.
        post(teacher,'group.php',csrf=token(teacher),action='teacher_login',code=code,password='docente123')
        assert state()['reset_enabled'] is True
        post(teacher,'group.php',csrf=token(teacher),action='class_settings')
        assert state()['reset_enabled'] is False
        cash=state()['cash'];assert 'Tu docente desactivó' in html.unescape(act('map',action='reset')) and state()['cash']==cash
        post(teacher,'group.php',csrf=token(teacher),action='class_settings',reset_enabled='1')
        act('map',action='reset');assert state()['cash']==1000000
        # En el nivel 2 el reloj del Perfil también funciona.
        post(teacher,'group.php',csrf=token(teacher),action='class_settings',reset_enabled='1',level2_enabled='1',bakery_running='1')
        act('map',action='start_game')
        fields=dict(re.findall(r'name="(\w+)" value="([^"]*)"',get(student,'levels.php')[1]))
        post(student,'levels.php',**(fields|{'level':'2'}))
        clock=json.loads(act('map',action='clock_speed',json='1',speed='0'));assert clock['level']==2 and clock['city_clock']['speed']==0
        assert '>Carrito</a>' not in get(student,'printing.php?place=filaments&inside=1')[1]
        url,_=post(student,'group.php',csrf=re.search(r'name="csrf" value="([a-f0-9]+)"',get(student,'world.php')[1]).group(1),action='student_logout')
        assert url.endswith('/entrada.php') and get(student,'world.php')[0].endswith('/entrada.php')
        print('Lista de compras, perfil y permiso de reinicio: correctos')
    finally:
        server.terminate();server.wait(timeout=5)
