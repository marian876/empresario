#!/usr/bin/env python3
"""Activa dos instalaciones ficticias, sin tocar credenciales existentes."""
import json,os,pathlib,shutil,subprocess,tempfile
root=pathlib.Path(__file__).resolve().parent.parent
with tempfile.TemporaryDirectory() as tmp:
 p=pathlib.Path(tmp);game=p/'game';edu=p/'edumeg'
 for d in [game/'scripts',game/'config',edu/'src',edu/'public',edu/'data']:d.mkdir(parents=True,exist_ok=True)
 shutil.copy(root/'scripts/activate_edumeg.php',game/'scripts/activate_edumeg.php')
 for f in [game/'.htaccess',edu/'src/EmpresarioLink.php',edu/'public/empresario_api.php',edu/'data/.htaccess']:f.write_text('test')
 cmd=['php',str(game/'scripts/activate_edumeg.php'),str(edu),'https://edumeg.example.test']
 first=subprocess.run(cmd,capture_output=True,text=True);assert first.returncode==0
 source=edu/'data/empresario_link.json';target=game/'config/edumeg.local.php'
 key=json.loads(source.read_text())['key'];assert len(key)==64 and key in target.read_text()
 assert (source.stat().st_mode&0o777)==0o600 and (target.stat().st_mode&0o777)==0o600
 again=subprocess.run(cmd,capture_output=True,text=True);assert again.returncode!=0 and json.loads(source.read_text())['key']==key
 # No reemplaza un archivo ya presente en ninguna instalación.
 assert key not in first.stdout and key not in first.stderr
 print('Activación privada, permisos y protección contra reemplazos: correctos')
