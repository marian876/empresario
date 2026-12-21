#!/bin/sh
# Ejecutar interactivamente en Hostinger: la administradora elige su contraseña.
set -eu
cd "$(dirname "$0")/.."
EDUMEG_DIR="../../edumeg.proyectosmeg.es/public_html"
php scripts/provision_courses.php
if [ -f config/edumeg.local.php ] && [ -f "$EDUMEG_DIR/data/empresario_link.json" ]; then
    printf '%s\n' 'El vínculo ya está configurado; se comprobará antes de importar.'
elif [ ! -e config/edumeg.local.php ] && [ ! -e "$EDUMEG_DIR/data/empresario_link.json" ]; then
    php scripts/activate_edumeg.php "$EDUMEG_DIR" https://edumeg.proyectosmeg.es
else
    printf '%s\n' 'La conexión está incompleta. No se reemplazó ninguna configuración.' >&2
    exit 1
fi
php scripts/check_edumeg.php
php scripts/import_edumeg.php
if php -r 'require "src/AdminStore.php"; exit((new BusinessTycoon\AdminStore())->staffCount()>0?0:1);'; then
    printf '%s\n' 'Ya existe un usuario del equipo; no se modifica su acceso.'
else
    php scripts/create_admin.php
fi
