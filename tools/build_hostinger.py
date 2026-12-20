#!/usr/bin/env python3
"""Crea un paquete de instalación sin partidas ni credenciales locales."""
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile

root=Path(__file__).resolve().parent.parent
output=root/'dist'/'business-tycoon-hostinger.zip'
output.parent.mkdir(exist_ok=True)
with ZipFile(output,'w',ZIP_DEFLATED,compresslevel=6) as archive:
    for directory in ('public','src','database','scripts'):
        base=root/directory
        for file in sorted(base.rglob('*')):
            if file.is_file():
                relative=file.relative_to(base)
                target=Path('public_html' if directory=='public' else directory)/relative
                archive.write(file,target.as_posix())
    example=root/'config/database.example.php'
    archive.write(example,'config/database.example.php')
    # Es una plantilla, nunca una copia de credenciales de la máquina.
    archive.write(example,'config/database.local.php')
    archive.write(root/'config/edumeg.example.php','config/edumeg.example.php')
    for name in ('INSTALACION_HOSTINGER.md','README.md'):
        archive.write(root/name,name)
with ZipFile(output) as archive:
    if archive.testzip() is not None:raise RuntimeError('El paquete está dañado.')
    names=set(archive.namelist())
    required={'public_html/index.php','public_html/city.js','public_html/assets/cielo-barrio-v2.png','public_html/assets/cesped-barrio-v1.png','src/GameStore.php','src/Database.php','src/EdumegClient.php','src/EdumegStore.php','database/003_edumeg_link.sql','scripts/install_edumeg.php','scripts/activate_edumeg.php','scripts/check_edumeg.php','config/edumeg.example.php','public_html/edumeg_start.php','public_html/edumeg_callback.php','src/BakeryClock.php','src/CityClock.php','src/OvenDepreciation.php','src/ShoppingCart.php','public_html/shopping_cart.php','public_html/worksheet-calc.mjs','public_html/worksheet-interaction.mjs','public_html/food_inventory.mjs','public_html/bakery-clock.js','src/MakerWorld.php','public_html/makerworld.php','public_html/makerworld.js','public_html/model3d.php','public_html/model3d_auto.php','src/MakerWorldAuto.php','scripts/conectar_makerworld.php','public_html/model3d.mjs','public_html/model3d-upload.mjs','public_html/print_inventory.mjs','public_html/customer_feedback.php','public_html/vendor/loaders/3MFLoader.js','public_html/vendor/loaders/STLLoader.js','public_html/.user.ini','config/database.local.php','database/hostinger_mysql.sql','INSTALACION_HOSTINGER.md'}
    if not required.issubset(names):raise RuntimeError('Faltan archivos en el paquete.')
    if 'config/makerworld.local.php' in names:raise RuntimeError('El paquete no debe contener la conexión privada de Bambu.')
    if any(name.endswith(('.sqlite','-wal','-shm')) for name in names):raise RuntimeError('El paquete contiene una base local.')
print(f'Paquete verificado: {output} ({output.stat().st_size/1024/1024:.1f} MB, {len(names)} archivos)')
