#!/usr/bin/env python3
"""Comprueba el asistente interactivo con un servicio Bambu simulado."""
import os, pty, select, subprocess, tempfile, time
from pathlib import Path
root=Path(__file__).resolve().parent.parent
with tempfile.TemporaryDirectory(prefix='tycoon-bambu-connect-') as folder:
    target=Path(folder);(target/'scripts').mkdir();(target/'config').mkdir()
    source=(root/'scripts/conectar_makerworld.php').read_text()
    needle="function requestLogin(string $url,array $body,array $headers=[]):array{"
    stub=needle+"\n    if(getenv('TYCOON_FAKE_LOGIN')==='1')return isset($body['password'])?['loginType'=>'verifyCode']:['accessToken'=>'token-de-prueba'];"
    assert needle in source
    script=target/'scripts/conectar_makerworld.php';script.write_text(source.replace(needle,stub,1))
    master,slave=pty.openpty();env=os.environ.copy();env['TYCOON_FAKE_LOGIN']='1'
    proc=subprocess.Popen(['php',str(script)],stdin=slave,stdout=slave,stderr=slave,env=env,close_fds=True);os.close(slave);output=b''
    def until(prompt):
        global output
        end=time.monotonic()+8
        while prompt not in output and time.monotonic()<end:
            ready,_,_=select.select([master],[],[],.3)
            if ready:
                try:output+=os.read(master,4096)
                except OSError:break
        assert prompt in output,output.decode(errors='replace')
    try:
        until(b'Correo de la cuenta Bambu: ');os.write(master,b'docente@example.test\n')
        until(b'Bambu Cloud: ');os.write(master,b'clave-temporal-prueba\n')
        until(b'correo: ');os.write(master,b'123456\n')
        until(b'Conexion guardada' if False else 'Conexión guardada'.encode())
        assert proc.wait(timeout=5)==0
        target_file=target/'config/makerworld.local.php';data=target_file.read_text()
        assert 'token-de-prueba' in data and 'clave-temporal-prueba' not in data
        assert b'clave-temporal-prueba' not in output,'la contraseña no debe mostrarse en la terminal'
        assert target_file.stat().st_mode & 0o777==0o600
        print('Vinculación interactiva simulada: contraseña oculta y token privado correctos')
    finally:
        if proc.poll() is None:proc.terminate();proc.wait(timeout=5)
        os.close(master)
