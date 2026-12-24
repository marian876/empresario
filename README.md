# Motor económico — Empresario SIL

Primera versión del dominio en PHP 8.2 o superior, sin dependencias externas.

```sh
php tests/economic_engine_test.php
```

El motor mantiene una empresa en memoria durante la ejecución. Registra capital,
activos, compras de insumos, producción, ventas y gastos; rechaza operaciones sin
saldo o existencias y evita repetir una operación con el mismo identificador. Los
eventos incluyen empresa, partida, ronda, actividad opcional y versión de reglas para
la futura integración con Excel. El resumen distingue caja y ganancia.

Las cantidades son unidades enteras. El costo de los insumos usa promedio ponderado:
valor disponible dividido entre cantidad disponible. Para cada consumo o venta se
redondea al guaraní más próximo (mitades hacia arriba); el residuo permanece en el
inventario y se asigna en su consumo final. El costo unitario mostrado se redondea,
pero el valor del lote se conserva completo. Los indirectos se pagan al producir y se
incorporan una sola vez al valor del lote; no son gastos del período.

La aplicación incluye persistencia de partidas, grupos y acceso mediante contraseña.
El motor conserva los identificadores y eventos para una integración futura con Excel;
todavía no procesa archivos XLSX ni valida libros reales de Excel.

## Ver la demostración

Desde esta carpeta ejecutá `php -S localhost:8080 -t public` y abrí
`http://localhost:8080` en el navegador. El progreso se conserva solo durante la
sesión del navegador mientras se juegue como invitado. Al crear una partida de alumno
en un grupo, el progreso se guarda en la base de datos del servidor. Es una prueba local
de la panadería; Excel aún no está implementado.

El recorrido visual usa W, A, S y D para desplazarse y las flechas izquierda y derecha
para girar. Al caminar hasta una puerta se abre y se ingresa automáticamente; E se usa
en el mostrador. En pantallas táctiles aparecen
botones de movimiento. Se puede recorrer el interior 3D y acercarse al mostrador para
abrir los controles de compra o producción. Para regresar al barrio, caminá hacia la
puerta o usá el botón «Salir a la calle». Desde las ventanas se ve el exterior del local.
La demanda de prueba está implementada mediante
tramos visibles de precio y clientes, no es todavía una simulación definitiva.
Las indicaciones iniciales se ocultan al comenzar a moverse y se pueden mostrar con
la tecla H o el botón «Ayuda y lugares».

El barrio exterior utiliza Three.js y WebGL, con una calle principal y una bocacalle
empedradas, jardines, vegetación, cielo con nubes en movimiento, viviendas y cuatro
locales accesibles. Las veredas se interrumpen en el cruce. Para mirar alrededor en
computadora también se puede arrastrar con el mouse. Los archivos de Three.js se sirven
localmente desde `public/vendor/`; su licencia se incluye en esa carpeta. Los peatones
circulan junto al cordón, giran en los extremos y al encontrarse; el jugador colisiona
con mobiliario, peatones y vehículos. Los vehículos y peatones se detienen ante el jugador.
Las colisiones son una aproximación horizontal, no una simulación física completa.
Cada local tiene una persona atendiendo y objetos relacionados con su actividad. Las
elecciones se hacen en un panel superpuesto; todavía no se manipulan directamente los
objetos 3D. Después de abrir el puesto, los interesados calculados se representan como
clientes que entran al local. Las ventas se registran primero en el servidor y la
animación es una representación posterior, no crea transacciones adicionales.
Los personajes, productos y edificios usan modelos 3D estilizados; los materiales de
madera y revoque se encuentran en `public/assets/tienda-madera-v1.png` y
`public/assets/tienda-revoque-v1.png`.

## Ingredientes, mercado y planilla

La receta usa un paquete de harina, uno de azúcar y uno de manteca; cada ingrediente
ofrece calidad básica o alta y precios distintos. El costo se toma de las existencias
consumidas. Un lote con todas las opciones básicas es de calidad básica; una mezcla,
media; y todas las seleccionadas, alta. Los lotes antiguos de ingredientes genéricos
conservan calidad media y el inventario anterior puede utilizarse en la cocina.

El mercado es determinista y configurable en `src/MarketRules.php`. La preferencia
estimada sin balanza es 50 %, 70 % o 90 %, respectivamente; al usar balanza se suman 10 puntos porcentuales. No representa una encuesta real. El
precio se compara con una referencia según la calidad. Llegan dos tipos de
clientes (máximo 15): los que buscan precio miran solo el importe y los que buscan calidad
pagan más hasta un límite; desde una vez y media la referencia no compra nadie. Las ventas
están limitadas por el inventario y la capacidad del equipo contratado. El último resultado se conserva en la sesión.

El botón P permite abrir «Mi planilla» y simular combinaciones para consultar costos
antes de comprar sin modificar saldo ni inventario. Usa precios de catálogo, que pueden
diferir del costo real del inventario. También se puede abrir desde los paneles de los
locales. Antes de cocinar es obligatorio completar y revisar correctamente la estimación
para la receta, el horno y el equipo elegido; además debe contratarse ese equipo en la cocina o el puesto. La cocina incluye una planilla interactiva del último lote. En la estimación se calculan B5, B15, B18, B8, B10, B13 y B14; B15 divide la base del horno B16 por la vida útil B17, y B18 suma las depreciaciones de los equipos de B19 a B26. En el lote real se calculan B5, B8 y B10 usando la depreciación registrada del horno en B15 y de los equipos en B18. La celda muestra el resultado al terminar la edición, la barra conserva la fórmula y los errores se señalan en rojo; se pueden elegir celdas y rangos con el mouse y autocompletar SUMA o SUM mientras se escribe; el servidor comprueba las referencias y los resultados al pulsar «Guardar».

Para cocinar hacen falta un horno, un bol, una bandeja y un batidor manual o una batidora eléctrica. La espátula, los guantes y la balanza son opcionales y se seleccionan en la planilla. Con espátula y guantes, la preparación manual dura 75 minutos y cuesta G. 30.000 de mano de obra; con batidora, 45 minutos y G. 18.000. Sin espátula se suman 15 minutos y sin guantes se esperan 20 minutos a que la bandeja se enfríe antes de manipularla. La mano de obra se calcula con una tarifa simulada de G. 24.000 por hora. La balanza suma 10 puntos porcentuales al gusto estimado y un cliente potencial; es una regla educativa, no una predicción real. La decisión queda guardada en cada tanda y explica las opiniones posteriores.

El equipo es una inversión reutilizable. Para el horno se supone una vida útil educativa de 1.000 tandas y valor residual cero. Cada tanda incorpora la depreciación al inventario sin volver a descontar efectivo; al vender los productos se reconoce proporcionalmente en el costo de lo vendido. El juego redondea en guaraníes, limita la depreciación al valor pagado y ajusta la última tanda si es necesario. Los utensilios y la batidora también tienen vidas útiles supuestas (de 500 a 2.000 tandas). Para comparar decisiones, la planilla proyecta el equipamiento necesario y seleccionado; al producir se asigna la depreciación de todos los equipos comprados, incluso disponibles sin uso, como simplificación de capacidad por tanda. El detalle muestra el costo y la vida estimada de cada uno. En partidas anteriores los utensilios empiezan a depreciarse a partir de esta actualización sin cambiar costos históricos; las planillas deben volver a validarse. El equipo usado se vende al 80 % del precio pagado; el resultado compara ese ingreso con el valor pendiente de depreciación. Cada tanda también incluye ingredientes, electricidad, G. 5.000 de envases, G. 1.000 de limpieza y mano de obra. Los envases y la limpieza se cobran automáticamente y son supuestos, no inventario comprado; la receta simplifica los paquetes y no representa gramajes reales. La atención cuesta G. 10.000 por apertura con una persona o G. 20.000 con dos, incluso si no hay ventas.

El reloj de la ciudad puede pausarse o acelerarse; 600× es la velocidad inicial de una partida nueva. Preparación, impresiones, recorridos, clientes y gerente se sincronizan con ese tiempo. Al iniciar, los ingredientes y costos se reservan y el lote solo puede venderse cuando termina. La tanda en curso se guarda en la partida y se recupera entre dispositivos; si el docente pausa la panadería al pasar al nivel 2, se congela su actividad mientras la ciudad sigue. Ambos negocios comparten el mismo reloj y la velocidad se cambia para toda la ciudad. Si el docente pausa la panadería, su producción queda congelada mientras el reloj, el taller y sus vencimientos siguen avanzando. Las compras previas se conservan con sus importes reales, pero las planillas anteriores deben revisarse cuando cambian precios o reglas.

Precios de referencia consultados en diciembre de 2026: [hornos](https://www.shoppingchina.com.py/site/search?query=horno+electrico), [batidoras](https://www.shoppingchina.com.py/electrodomesticos/batidora), [balanzas](https://www.shoppingchina.com.py/electrodomesticos/balanza-digital-de-cocina), [bandejas](https://www.centralshop.com.py/categoria/bazar/asaderas-y-moldes), [utensilios](https://www.centralshop.com.py/categoria/bazar/utensilios-de-cocina?pagina=10), [olla](https://www.centralshop.com.py/categoria/bazar/ollas), [harina y azúcar](https://nuevo.salemma.com.py/almacen/productos-basicos/productos-basicos?page=17&sort=BRAND_ASC) y [manteca](https://nuevo.salemma.com.py/lacteos/butter). Son referencias comerciales sujetas a variación; los tiempos, demanda, costos de servicios, limpieza, envases y sueldos son supuestos del juego.

Se admiten SUMA, SUM, rangos de la columna B, operaciones aritméticas y
paréntesis. Los datos del lote son de solo lectura y las fórmulas y observaciones se
guardan durante la sesión. Es un simulador básico, no Microsoft Excel y no procesa XLSX.
Para comprobar las reglas: `php tests/worksheet_test.php`,
`php tests/market_rules_test.php` y `node tests/physics_test.mjs`.

## Carrito de compras

El botón C abre el carrito del nivel activo desde el barrio; también se puede abrir desde las tiendas. Agregar productos no gasta dinero ni modifica el inventario. El alumno puede cambiar cantidades, quitar artículos y pagar al final. Cada negocio mantiene su propio carrito y usa su propia caja; el gerente de panadería sigue haciendo automáticamente las compras que le autorizó el alumno. El pago se confirma completo o no se aplica y no se duplica si se repite la solicitud. El carrito se guarda con la partida del alumno y los precios se comprueban de nuevo al pagar.

## Grupos, ranking y seguimiento docente

«Grupo y ranking» se abre desde el perfil del alumno (atajo: tecla R). El docente crea un grupo con nombre y contraseña,
y comparte con sus alumnos el código generado. Cada alumno crea su partida con ese
código, un nombre y una contraseña; luego puede continuarla desde otro dispositivo
accediendo al mismo servidor. Al unirse por primera vez se conserva el avance de la
partida de invitado. El ranking ordena por ganancia; quienes todavía no vendieron
quedan al final. La vista docente, accesible con la contraseña del grupo, muestra el estado
de la planilla, tandas, ingredientes, ventas y resultados. El ranking se actualiza
cada cinco segundos; el detalle docente se actualiza al recargar el panel.

Para pruebas locales se requiere PHP con `pdo_sqlite` y una carpeta escribible fuera de `public`: por
defecto la base se crea en `var/partidas.sqlite`; la variable `BUSINESS_TYCOON_DB`
permite elegir otra ruta. La base debe respaldarse junto con sus archivos SQLite WAL
usando un procedimiento adecuado para SQLite. Los datos no se comparten entre copias
del juego instaladas en servidores distintos. `localhost` solo permite acceder desde
la propia computadora; para usarlo con alumnos se necesita un servidor común y HTTPS.
No hay recuperación de contraseñas en este prototipo. Antes del uso real con alumnos
hay que configurar alojamiento, copias de seguridad y revisar la seguridad del acceso.

Para Hostinger, el juego también admite MySQL/MariaDB con `pdo_mysql`. El esquema,
la plantilla de configuración privada y los pasos de instalación están en
`database/hostinger_mysql.sql`, `config/database.example.php` e
`INSTALACION_HOSTINGER.md`. No se hace una conexión de respaldo a SQLite si MySQL
está configurado y falla. El script de migración permite copiar datos locales sin
sobrescribir grupos existentes; primero ofrece una vista previa.

Las pruebas de integración `python3 tests/production_gate_test.py` y
`python3 tests/shared_game_test.py` usan servidores y bases temporales; verifican el
requisito de la planilla, tandas con precios diferentes, grupos separados, acceso
docente y recuperación de una partida desde otra sesión.

## Niveles en el mismo barrio

«Elegir nivel» está en el perfil del alumno (atajo: tecla **N**). Los locales del otro nivel se ven en la ciudad pero no se pueden visitar hasta seleccionar el nivel correspondiente. En grupos, el docente habilita el nivel 2 en **R → Niveles y panadería** y decide si la panadería continúa activa o se pausa al estar en el nivel 2. Como invitado ambos niveles están habilitados. La panadería comienza con G. 1.000.000 como regalo de egreso. El taller comienza sin dinero nuevo: el alumno puede transferir fondos entre sus negocios y solicitar un crédito simulado. Las partidas anteriores conservan su saldo y sus bienes; el nuevo alquiler comienza a contar cuando se recuperan, sin cobro retroactivo.

En la panadería, el personal compartido camina entre cocina y puesto. Una apertura recibe clientes gradualmente; si falta atención o producto se registran las oportunidades perdidas. Las opiniones de atención y precio se registran por cliente y la del producto solo cuando se compra. La encuesta es simulada; los porcentajes expresan caritas felices sobre respuestas del aspecto. La persona contratada como gerente repone los ingredientes de la receta seleccionada, con un presupuesto de compras y un costo de gestión de G. 10.000 por reposición; coordina la producción con el equipo contratado y abre el puesto al precio elegido. Necesita horno y planilla revisada; la elaboración y atención se pagan normalmente. La actividad progresa mientras el juego está abierto o al recuperar la partida; no requiere un proceso residente en el servidor.

El nivel 2 incluye locales de impresoras, filamentos, accesorios y taller. Los volúmenes de A1 mini, A1 y A2L se basan en la documentación de Bambu Lab; los importes, consumo eléctrico medio, sueldos, vida útil, demanda e incidentes son supuestos de la simulación. Al pegar un enlace público de MakerWorld, el juego consulta los perfiles compatibles y carga el tiempo y los gramos publicados. Con la cuenta Bambu vinculada al servidor también intenta descargar y mostrar automáticamente el modelo 3D del perfil seleccionado. El alumno confirma cuántas piezas contiene la placa y su licencia; el juego ya no solicita ancho, profundidad ni alto para calcular. La compatibilidad física y las medidas se revisan en Bambu Studio, no se verifican en esta calculadora. La vista automática admite perfiles de una sola placa y no todos los archivos 3MF; el movimiento es una simulación por altura, no la trayectoria real de la boquilla. Si un dato no está publicado, se puede completar manualmente. La venta requiere declarar que la licencia permite uso comercial. La calculadora distingue la compra de los equipos de la depreciación imputada a cada pieza, suma materiales, mano de obra, energía, accesorios y embalaje, y estima la comisión de venta. El tiempo se puede pausar o acelerar; el progreso y las incidencias se conservan con la partida. Hay nueve actividades originales sobre temas públicos de Bambu Lab Academy; no son el curso oficial ni una certificación.

En el taller, el alquiler simulado es de G. 120.000 por mes de 30 días de juego. Se registra como gasto al vencer y se paga aunque no haya ventas. El crédito opcional tiene 12 cuotas y 12 % de interés simple total sobre el capital; cada cuota separa capital e interés. Al vencer, solo el interés es gasto, mientras la devolución del capital reduce la deuda. Si falta dinero, queda pendiente y se paga al recibir fondos: primero el alquiler, luego las cuotas vencidas. El reloj puede avanzar aun fuera del taller o al recuperar una partida; al pausarlo no transcurre tiempo simulado. La planilla muestra inversión, costos por pieza y gastos mensuales por separado. La ganancia descontará la depreciación asignada a cada pieza vendida, el alquiler y los intereses vencidos, sin volver a restar el precio completo de la impresora. Las cuotas, transferencias y alquiler forman parte de la partida guardada; no requieren cambiar la estructura de la base de datos.

Pruebas adicionales: `php tests/business_finance_test.php`, `php tests/city_clock_test.php`, `php tests/shopping_cart_test.php`, `php tests/quality_tools_test.php`, `python3 tests/shopping_cart_flow_test.py`, `php tests/bakery_clock_test.php`, `node tests/food_inventory_test.mjs`, `python3 tests/bakery_equipment_flow_test.py`, `php tests/shop_simulation_test.php`, `php tests/bakery_manager_test.php`, `php tests/print_level_test.php` y `python3 tests/level2_flow_test.py`.

La consulta utiliza datos públicos de MakerWorld que pueden cambiar o dejar de estar disponibles. El servidor necesita PHP cURL, HTTPS saliente a api.bambulab.com y makerworld.bblmw.com y la extensión mbstring. `php tests/makerworld_test.php` comprueba extracción, selección de impresora, seguridad de URL y costos por placa.

Los modelos 3D se guardan fuera de la carpeta pública, en `var/print_models`, y deben incluirse en las copias de seguridad junto con la base de datos. El servidor necesita PHP ZIP para archivos 3MF y permisos de escritura en esa carpeta. La importación automática admite archivos de hasta 20 MB; la carga manual de respaldo admite hasta 8 MB. El límite de contenido 3MF descomprimido es de 48 MB. No todos los archivos 3MF o sus colores son compatibles; si uno no se muestra, exportá la geometría como STL. Las partidas de invitado permanecen ligadas a su sesión.

En el taller, el alumno contrata a la persona que prepara las impresiones; se la ve allí mientras esté contratada y es necesaria para iniciar un trabajo nuevo. El pago se descuenta al empezar y ya está incluido en la mano de obra de la planilla: G. 7.500 por pieza estándar o G. 22.500 por pieza personalizada. Acercarse a la computadora del taller abre la selección y calculadora del modelo.

El cartel de opiniones del puesto se puede pulsar para revisar el acumulado y las causas registradas de la última apertura. Las opiniones detalladas se conservan por apertura desde esta versión; las anteriores pueden no tener ese detalle. El taller visualiza solo la impresora comprada, el filamento y los accesorios disponibles y los productos terminados sin vender; el menú del taller muestra el inventario completo. Para piezas antiguas sin geometría se usa una caja identificada.

Para habilitar la descarga automática en el servidor, conectá una cuenta Bambu Cloud una vez mediante `php scripts/conectar_makerworld.php` desde una terminal SSH, en la carpeta privada del juego. El asistente solicita el acceso y la verificación de Bambu; guarda un token en `config/makerworld.local.php`, fuera de `public_html`, y no guarda la contraseña. Este archivo es privado, se excluye de Git y del ZIP, y permite que los alumnos usen esa cuenta para solicitar los modelos. Conservá el archivo al actualizar el juego y repetí la vinculación si Bambu invalida el token. También puede configurarse `BUSINESS_TYCOON_BAMBU_TOKEN` como variable privada del servidor. Los alumnos no deben enviar credenciales al juego. Los enlaces firmados se consultan sin enviarles el token de Bambu. La consulta depende de servicios de Bambu no documentados y puede fallar o cambiar; los perfiles con varias placas no se importan automáticamente para evitar mostrar una pieza equivocada. La carga manual queda como alternativa opcional.

## Puntajes para GAPI

En Administración → «Conexión con GAPI», una administradora crea la clave y la copia, junto con la dirección, en GAPI → Sistema → Datos del sistema. `public/gapi.php` entrega (solo lectura) el avance de la panadería, el avance del taller 3D y las lecciones respondidas; los alumnos se reconocen por el correo y quien no empezó va sin puntaje. La clave se guarda en `bt_settings`, que se crea sola. Se comprueba con `php tests/gapi_link_test.php`.
