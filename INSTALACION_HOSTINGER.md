# Instalar Empresario SIL en Hostinger

Este paquete prepara una instalación nueva con MySQL/MariaDB. No crea una base en tu
cuenta automáticamente ni publica el sitio: esos pasos se hacen desde Hostinger.
Usá un sitio o subdominio destinado al juego para no reemplazar archivos de otro sitio.

## Despliegue desde GitHub en `public_html`

Si hPanel despliega el repositorio completo dentro de `public_html`, la raíz del
repositorio incluye `index.php`, que redirige al juego en `public/`. El archivo
`.htaccess` restringe el acceso web a `src`, `config`, `database`, `scripts`, `var`
y otras carpetas internas. Después de desplegar, comprobá que la página principal
abre el juego y que las rutas privadas devuelven 403 o 404. Estas reglas requieren
que el servidor procese `.htaccess` y `mod_rewrite`; si no lo hace, no guardes datos
reales en esa instalación hasta corregir la carpeta pública o la configuración.
La opción más aislada sigue siendo configurar `public/` como raíz web, con el resto
del proyecto fuera de ella. Git no incluye `config/database.local.php`: crealo o
configurá la conexión de base de datos en el servidor como se indica abajo.

## 1. Crear la base de datos

En hPanel, entrá al sitio, abrí **Bases de datos** y creá una base MySQL y su usuario.
Anotá el nombre completo de la base, el usuario completo, su contraseña y el servidor
de base de datos que indique Hostinger. Los nombres suelen incluir un prefijo de cuenta.
Abrí phpMyAdmin, seleccioná esa base y, en **Importar**, cargá
`database/hostinger_mysql.sql`. El archivo crea las tablas `bt_classrooms`,
`bt_students` y `bt_schema_version`; no elimina ninguna tabla ni base existente.

## 2. Ubicar los archivos

Para un dominio o subdominio cuya carpeta pública sea `public_html`, el paquete tiene
esta estructura. **Las carpetas `src`, `config`, `database` y `scripts` van al lado de
`public_html`, no dentro de ella**:

```text
carpeta-del-sitio/
├── public_html/          ← archivos públicos del juego
├── src/                  ← código PHP privado
├── config/               ← configuración privada de la base
├── database/             ← SQL para importar
├── scripts/              ← comprobación y migración por consola
└── INSTALACION_HOSTINGER.md
```

Subí o descomprimí los archivos conservando esa estructura. Si el sitio ya contiene
archivos en `public_html`, no los reemplaces: elegí otro sitio o subdominio y verificá
su carpeta pública en hPanel. El paquete no incluye partidas ni credenciales reales.

## 3. Configurar la conexión

En la carpeta privada `config`, editá `database.local.php` con los datos reales. El
paquete incluye ese archivo como plantilla con valores de ejemplo, para que una
configuración incompleta falle de forma explícita y no guarde en otra base por error.

```php
<?php
return [
    'driver' => 'mysql',
    'host' => 'localhost', // Reemplazar si hPanel indica otro servidor.
    'port' => 3306,
    'database' => 'NOMBRE_COMPLETO_DE_LA_BASE',
    'username' => 'USUARIO_COMPLETO_DE_LA_BASE',
    'password' => 'CONTRASENA_DE_LA_BASE',
];
```

No compartas ese archivo ni escribas las contraseñas en el chat. Si la contraseña
contiene una comilla simple o una barra invertida, escapala según la sintaxis de
literales de PHP. El servidor debe tener PHP 8.2 o superior, `pdo_mysql`, `mbstring` y `curl`. Para cargar modelos públicos de MakerWorld el servidor también necesita conexiones HTTPS salientes a `api.bambulab.com` y `makerworld.bblmw.com`.

## 4. Comprobar

Para actualizar una instalación anterior, ejecutá también
`database/004_school_accounts.sql`, `database/005_administracion.sql` y
`database/007_cuentas_compartidas.sql` en su base MySQL. En instalaciones con la
versión anterior de EduMeg ejecutá también `database/006_reunir_modalidades.sql`.
La estructura admite varios cursos de origen, pero actualmente la importación se
limita a BATAN. Estas migraciones no borran partidas.
Con `php scripts/provision_courses.php` se crean los cursos solicitados, incluido Docente, sin
alterar alumnos. Para crear la primera administradora de forma privada, ejecutá
`php scripts/create_admin.php` en la terminal del servidor y completá los datos allí;
solo funciona si todavía no existe ningún usuario del equipo. Luego el panel está en
`public/admin.php`; la administración puede dar acceso a docentes y asignar cursos.
El alumno crea su cuenta compartida con apellidos, nombres, correo institucional,
curso y contraseña; la misma cuenta sirve para el juego y EduMeg. Una cuenta local
antigua y otra de EduMeg preexistentes no se fusionan automáticamente.
El alumno solicita acceso temporal y el equipo autorizado genera un código de un
solo uso, válido durante 15 minutos y limitado a cinco intentos. En las cuentas
compartidas, la nueva contraseña se aplica a EduMeg y al juego sin reemplazar la partida.

Si tenés acceso SSH, desde la carpeta que contiene `src` ejecutá:

```sh
php scripts/check_database.php
```

Debe indicar que la conexión y el esquema son correctos. Después abrí el dominio con
HTTPS, entrá en **R**, creá un grupo docente y registrá un alumno de prueba. Desde
otro navegador, ingresá con ese alumno y comprobá que se recupera su partida. Creá un
segundo alumno para comprobar el ranking y revisá su avance desde la vista docente.
Solo esas pruebas en el sitio publicado confirman que tu instalación funciona.

Si falla, revisá que el SQL esté importado en la base correcta, que el nombre y el
usuario incluyan el prefijo completo, que la contraseña y el host sean correctos y
que `config` y `src` estén junto a la carpeta pública. No compartas las credenciales.

## Partidas locales anteriores

Las partidas de invitado viven en la sesión del navegador y no se migran automáticamente.
Los alumnos registrados localmente están en la base SQLite local, si existe. Para
conservarlos, primero respaldá esa base correctamente y detené el juego local. Configurá
MySQL como destino en un entorno desde el que se pueda acceder a ambas bases y ejecutá:

```sh
php scripts/migrate_sqlite.php /ruta/a/partidas.sqlite
php scripts/migrate_sqlite.php /ruta/a/partidas.sqlite --confirmar
```

El primer comando solo muestra cuántos grupos y alumnos copiaría. El segundo copia
en una transacción y se cancela si un código de grupo ya existe en el destino; no
sobrescribe datos ni borra la base local. Hacé copias de seguridad antes de migrar.

## Uso con alumnos

El guardado y las cuentas están preparados, pero siguen siendo un prototipo: no hay
recuperación de contraseñas ni revisión de seguridad de producción completa. Antes de
usar datos reales, configurá HTTPS, copias de seguridad y verificá los accesos y la
política de uso del centro educativo. Guardá la contraseña docente y evitá usar datos
personales innecesarios en los nombres de alumno.

## Actualizar una instalación anterior para los niveles

La versión con niveles necesita la tabla `bt_class_settings`. Para una base MySQL ya existente, importá una vez `database/002_level_settings.sql`; crea solo esa tabla si no existe y conserva grupos y partidas. En una instalación nueva, `database/hostinger_mysql.sql` ya la incluye. La configuración docente se copia también desde SQLite cuando existe en el origen.

Al actualizar archivos de una instalación existente, conservá su `config/database.local.php`: el archivo del paquete es una plantilla y no contiene tus credenciales. Verificá la base con `php scripts/check_database.php`, ingresá como docente en **R → Niveles y panadería**, habilitá el segundo nivel y comprobá el acceso con un alumno. Los cambios no quedan publicados hasta actualizar y verificar el hosting.

Para que el docente pueda desactivar «Reiniciar panadería» en una base MySQL ya existente, importá una vez `database/008_reiniciar_panaderia.sql`. Sin ese paso el juego funciona igual y el reinicio queda activo.

Para que los alumnos de un curso se vean en la ciudad y hagan fila en las tiendas, importá una vez `database/009_ciudad_compartida.sql`. Sin ese paso cada alumno juega como antes, sin ver a sus compañeros. El docente puede apagar la ciudad compartida de su curso en **Niveles y panadería**.

Para que los compañeros vean las acciones de cada personaje (saludar, aplaudir, festejar, bailar), importá una vez `database/010_acciones.sql`. Sin ese paso todo lo demás funciona igual. El avatar que elige cada alumno se guarda en su partida y no necesita ninguna importación.

## Consulta de modelos MakerWorld

El enlace carga los datos públicos del perfil. Para que el modelo 3D se descargue automáticamente, el administrador debe vincular una cuenta Bambu Cloud **una vez** en el servidor. Conectate por SSH, entrá en la carpeta privada que contiene `scripts/` y ejecutá:

```bash
php scripts/conectar_makerworld.php
```

El asistente solicita el correo y contraseña de Bambu y, si corresponde, un código de verificación. La contraseña no se guarda. El token se guarda en `config/makerworld.local.php`, fuera de `public_html`, y habilita a los alumnos a solicitar modelos usando esa cuenta. Ese archivo no se incluye en el ZIP: conservalo al actualizar y volvé a ejecutar el asistente si Bambu invalida el acceso. También se puede configurar la variable privada `BUSINESS_TYCOON_BAMBU_TOKEN` mediante el servidor. No compartas el token ni coloques el archivo de configuración en una carpeta pública.

MakerWorld puede cambiar sus servicios no documentados o rechazar la conexión. La vista automática admite perfiles de una sola placa para evitar mostrar una placa equivocada; otros perfiles y archivos 3MF pueden no ser compatibles. Si la conexión no está disponible, la ficha conserva una carga manual opcional. El juego no verifica la licencia comercial ni el tamaño real del modelo; comprobalo en MakerWorld y Bambu Studio. La animación es una simulación por altura.

Los archivos 3D se guardan en `var/print_models`, fuera de `public_html`: creá la carpeta con permisos de escritura para PHP y respaldala junto con la base de datos. Activá las extensiones PHP `zip`, `curl` y `mbstring`, y permití conexiones HTTPS salientes a `api.bambulab.com` y al almacenamiento S3 autorizado que indique Bambu. La descarga automática acepta hasta 20 MB; la carga manual opcional admite hasta 8 MB y requiere `upload_max_filesize` de 8 MB y `post_max_size` de 9 MB. El contenido 3MF descomprimido está limitado a 48 MB.

## Conectar con EduMeg

Si ambos sitios están en la misma cuenta de hosting y ya están actualizados, la
administración puede activar el vínculo sin copiar ni mostrar la clave ejecutando:

```sh
php scripts/activate_edumeg.php /ruta/privada/de/edumeg https://edumeg.proyectosmeg.es
php scripts/check_edumeg.php
```

El primer comando no sobrescribe una conexión existente. Se debe ejecutar únicamente
con autorización, porque concede al juego acceso de lectura a los cursos y sus alumnos.
Después, la administradora puede consultar la clave en EduMeg para autorizar el curso.

También se puede configurar manualmente. La conexión necesita actualizar ambos sitios. En EduMeg, una administradora puede abrir
su perfil → **Empresario SIL → Ver conexión** y crear una clave exclusiva. En el juego,
copiá `config/edumeg.example.php` a `config/edumeg.local.php` y completá la dirección
HTTPS de EduMeg y esa clave. Ambos archivos privados de conexión se excluyen de Git;
no envíes claves por chat. Confirmá que `/config/edumeg.local.php` responde 403 o 404.

En una instalación MySQL existente, ejecutá `php scripts/install_edumeg.php` desde la
carpeta que contiene `src`; también se puede importar `database/003_edumeg_link.sql`.
La migración solo añade tablas. La administradora ingresa al grupo docente del juego,
autoriza la conexión con la clave y elige el curso de EduMeg. Reimportar actualiza
nombres y correos sin borrar alumnos ni reemplazar partidas; un cambio de curso o una
coincidencia conflictiva se detiene para su revisión. Los alumnos entran en **R →
Ingresar con EduMeg**, usando su cuenta habitual. El juego no recibe la contraseña.

No se asocian automáticamente cuentas anteriores del juego por nombre o correo: si hay
partidas previas, deben conservarse y verificarse antes de cualquier vinculación manual.
Si una cuenta cambia de curso, la transferencia de su partida requiere revisión; no se
mueve ni se borra de manera automática. La clave concede al juego acceso de lectura a
los cursos y listas de EduMeg: solo la administración debe conocerla.
