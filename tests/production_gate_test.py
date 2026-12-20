#!/usr/bin/env python3
"""Prueba el requisito de planilla a través de las rutas reales de la aplicación."""
import http.cookiejar
import socket
import subprocess
import tempfile
import time
import urllib.parse
import urllib.request
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
with socket.socket() as sock:
    sock.bind(('127.0.0.1', 0))
    port = sock.getsockname()[1]
with tempfile.TemporaryDirectory() as sessions:
    server = subprocess.Popen(['php', '-d', f'session.save_path={sessions}', '-S', f'127.0.0.1:{port}', '-t', str(ROOT / 'public')], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        base = f'http://127.0.0.1:{port}/index.php'
        def get(query):
            with opener.open(base + query, timeout=5) as response:
                return response.read().decode()
        def post(place, **data):
            body = urllib.parse.urlencode({'place': place, **data}).encode()
            with opener.open(base + '?place=' + place, body, timeout=5) as response:
                return response.read().decode()
        for _ in range(40):
            try:
                get('?place=bakery')
                break
            except OSError:
                time.sleep(.05)
        post('map',action='start_game')
        def buy(place,action,choice):
            before=state()['cash'];page=post(place,action=action,choice=choice);assert 'al carrito' in page and state()['cash']==before
            cart=get('?place=cart');nonce=re.search(r'name="nonce" value="([a-f0-9]{32})"',cart).group(1)
            return post('cart',action='cart_checkout',nonce=nonce)
        def state():
            import json
            result=json.loads(get('?state=1'));result.pop('server_time',None);result.pop('simulation_time',None);result.pop('bakery_clock',None);result.pop('city_clock',None);return result
        initial=state()
        assert initial['units']==0 and initial['oven'] is None and initial['materials']==[]
        recipe = dict(action='produce', harina='harina_basica', azucar='azucar_basica', manteca='manteca_basica')
        buy('equipment', action='oven', choice='basic')
        for equipment in ['bowl','tray','spatula','mitts','scale','whisk']:buy('equipment',action='equipment',choice=equipment)
        post('bakery',action='clock_speed',speed=3600)
        for choice in ['harina_basica', 'azucar_basica', 'manteca_basica', 'harina_selecta']:
            buy('market', action='materials', choice=choice)
        purchased=state()
        assert purchased['oven']=='basic' and purchased['materials']['harina_basica']==1 and purchased['materials']['harina_selecta']==1
        assert 'Primero contratá' in post('bakery', **recipe)
        post('bakery', action='staff_update', staff='shared')
        post('costs',action='plan_update',recipe='standard',harina='harina_basica',azucar='azucar_basica',manteca='manteca_basica',oven='basic',staff='shared',use_scale='1',use_spatula='1',use_mitts='1')
        before = state()
        assert 'Antes de cocinar' in post('bakery', **recipe)
        assert state() == before, 'un envío directo sin planilla no debe alterar la partida'
        invalid = post('costs', action='practice_plan', B5='=B2+B3', B20='=B5+B6+B7+B10+B19', B22='=B20/B21', B25='=B20+B23*B24', B26='=B25/B21', B10='=B8/B9', B19='=SUMA(B11:B18)')
        assert 'Revisá' in invalid
        assert 'Antes de cocinar' in post('bakery', **recipe)
        assert state() == before
        valid = post('costs', action='practice_plan', B5='=SUMA(B2:B4)', B20='=B5+B6+B7+B10+B19', B22='=B20/B21', B25='=B20+B23*B24', B26='=B25/B21', B10='=B8/B9', B19='=SUMA(B11:B18)')
        assert 'Planilla completa y correcta' in valid
        legacy = post('costs', action='practice_plan', B5='=SUMA(B2:B4)', B8='=B5+B6+B7+B15+B18', B10='=B8/B9', B13='=B8+B11*B12', B14='=B13/B9', B15='=B16/B17', B18='=SUMA(B19:B26)')
        assert 'Planilla completa y correcta' in legacy and 'name="B20"' in legacy
        before=state()
        assert 'deben coincidir' in post('bakery', **(recipe | {'harina':'harina_selecta'}))
        assert state() == before
        assert 'Tanda iniciada' in post('bakery', **recipe)
        assert state()['units']==0 and state()['bakery_job'] is not None
        time.sleep(1.4);post('map',action='tick')
        made=state()
        assert made['units']==10 and made['materials']['harina_basica']==0 and made['materials']['harina_selecta']==1 and made['materials']['azucar_basica']==0
        actual_page = get('?place=bakery')
        assert actual_page.index('Depreciación del horno de esta tanda') < actual_page.index('Costo total del lote')
        lot_id = re.search(r'name="lot" value="([a-f0-9]+)"', actual_page).group(1)
        actual = post('bakery', action='practice_cost', lot=lot_id, B5='=SUMA(B2:B4)', B10='=SUMA(B5:B9)', B12='=B10/B11')
        assert '¡Correcto! Las tres fórmulas' in actual
        old_actual = post('bakery', action='practice_cost', lot=lot_id, B5='=SUMA(B2:B4)', B8='=SUMA(B5:B7)+B15+B18', B10='=B8/B9')
        assert '¡Correcto! Las tres fórmulas' in old_actual and 'name="B12"' in old_actual
        invalid_actual = post('bakery', action='practice_cost', lot=lot_id, B5='=SUMA(B2:B4)', B10='=SUMA(B5:B8)', B12='=B10/B11')
        assert 'Revisá las indicaciones' in invalid_actual
        post('bakery', action='staff_update', staff='separate')
        assert 'equipo contratado debe coincidir' in post('bakery', **recipe)
        post('bakery', action='staff_update', staff='shared')
        post('costs', action='plan_update', recipe='standard', harina='harina_selecta', azucar='azucar_basica', manteca='manteca_basica', oven='basic', use_scale='1',use_spatula='1',use_mitts='1')
        assert 'Antes de cocinar' in post('bakery', **(recipe | {'harina':'harina_selecta'}))
        assert state()['units'] == 10
        post('costs', action='practice_plan', B5='=SUMA(B2:B4)', B20='=B5+B6+B7+B10+B19', B22='=B20/B21', B25='=B20+B23*B24', B26='=B25/B21', B10='=B8/B9', B19='=SUMA(B11:B18)')
        buy('market', action='materials', choice='azucar_basica')
        buy('market', action='materials', choice='manteca_basica')
        assert 'Tanda iniciada' in post('bakery', **(recipe | {'harina':'harina_selecta'}))
        assert state()['units']==10
        time.sleep(1.4);post('map',action='tick')
        assert state()['units'] == 20
        post('bakery',action='clock_speed',speed=600)
        post('equipment',action='sell_equipment',choice='scale')
        assert not state()['equipment'].get('scale'), 'la balanza se vendió después de producir'
        shop=get('?place=shop')
        lots=re.findall(r'<option value="([a-f0-9]+)">Tanda [12]',shop)
        assert len(lots)==2
        assert 'Todavía no hay una apertura' in get('?place=feedback')
        cash=state()['cash']
        zero=post('shop',action='sell',lot=lots[0],price=1000000)
        assert 'No hubo interesados' in zero and state()['cash']==cash-10000
        why_zero=get('?place=feedback')
        assert 'no atrajo interesados' in why_zero and 'no una opinión recibida' in why_zero
        post('bakery',action='clock_speed',speed=0)
        post('shop',action='sell',lot=lots[0],price=14000)
        time.sleep(.4);post('map',action='tick');assert state()['cycle']['processed']==0, 'no llegan clientes con el reloj pausado'
        post('bakery',action='clock_speed',speed=600)
        time.sleep(4.2)
        post('map',action='tick')
        current=state()
        assert current['units']==20 and current['cycle']['unattended']>=1, 'sin atención se pierde la venta'
        why_absent=get('?place=feedback')
        assert 'porque no había nadie atendiendo' in why_absent and 'no hay opiniones nuevas sobre el producto' in why_absent
        post('shop',action='close_shop')
        post('shop',action='staff_update',staff='separate')
        cash=state()['cash']
        history=post('shop',action='sell',lot=lots[1],price=18000)
        time.sleep(4.2)
        post('map',action='tick')
        current=state()
        assert current['units']==19 and current['cash']==cash+18000-20000, 'con atención se registra la llegada y la venta'
        assert current['cycle']['demand']['measured'] and current['cycle']['demand']['likes_percent']==80, 'la balanza mejora el gusto de la tanda de calidad media'
        assert current['feedback']['attention']['sad']>=1 and current['feedback']['attention']['happy']>=1
        why_sold=get('?place=feedback')
        assert 'se preparó con balanza' in why_sold
        assert 'Entre 1 persona que compró' in why_sold and 'Opiniones recibidas sobre el precio' in why_sold and 'En la apertura anterior' in why_sold
        assert 'Compará todas las aperturas' in why_sold and 'Apertura 1' in why_sold and 'Apertura 3' in why_sold
        history=get('?place=shop')
        assert 'Historial de tandas y precios' in history and 'G. 14.000' in history and 'G. 18.000' in history
        post('shop',action='close_shop')
        stock_before=state()['units'];post('shop',action='sell',lot='none',price=14000)
        time.sleep(4.2);post('map',action='tick');empty=state()
        assert empty['units']==stock_before and empty['cycle']['no_stock']>=1, 'si no se ofrece producto se van sin comprar'
        why_empty=get('?place=feedback')
        assert 'No había producto' in why_empty and 'el puesto sin producto' in why_empty
        assert 'Encuesta de clientes' in get('?place=shop')
        print('Pruebas de requisito de planilla y tandas: correctas')
    finally:
        server.terminate()
        server.wait(timeout=5)
