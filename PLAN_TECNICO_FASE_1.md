# EMPRESARIO SIL — Plan técnico de Fase 1

**Estado:** análisis inicial; no se implementó el juego ni el motor.

## 1. Diagnóstico del entorno

La carpeta del proyecto se encuentra vacía: no contiene código fuente, repositorio Git,
archivo de dependencias, configuración ni esquema de base de datos. Por ello todavía no
es posible identificar componentes existentes ni conservar una arquitectura previa.

El entorno local disponible sí permite comenzar con la tecnología indicada por la
especificación:

- PHP 8.5 con `PDO`, `pdo_mysql`, `zip`, `xml` y `mbstring`.
- Composer disponible (debe actualizarse antes de iniciar el proyecto: emite avisos de
  deprecación con PHP 8.5).
- Cliente MySQL disponible.
- Node.js disponible para una interfaz posterior, pero no es necesario para Fase 1.

## 2. Alcance exacto de Fase 1

La primera entrega será una biblioteca PHP de dominio y una API mínima, probadas sin
gráficos, usuarios ni pantallas. Debe poder registrar de forma consistente:

1. capital inicial y saldo disponible;
2. compra de activos reutilizables;
3. compra y consumo de insumos;
4. clasificación y asignación de costos de un lote;
5. producción, inventario y costo unitario de referencia;
6. gastos del período;
7. ventas, ingresos, costo de productos vendidos y ganancia;
8. un historial inmutable y auditable de cada movimiento.

No se incluirán todavía autenticación, equipos, panel docente, carga de archivos XLSX,
demanda automática ni diseño visual. La demanda será un módulo posterior; por ahora las
ventas de prueba recibirán explícitamente la cantidad vendida.

## 3. Arquitectura propuesta

Usar PHP con Composer, MySQL y una API REST pequeña. La estructura recomendada evita que
las reglas económicas dependan de HTTP, HTML o Excel:

```text
src/
  Domain/           reglas puras: dinero, inventario, producción, resultados
  Application/      casos de uso y transacciones: comprar, producir, vender
  Infrastructure/   repositorios PDO/MySQL, migraciones, reloj e IDs
  Http/             controladores REST y conversión de solicitudes
tests/
  Unit/             reglas económicas sin base de datos
  Integration/      persistencia, bloqueo y atomicidad MySQL
docs/
```

- El **dominio** calcula; no consulta `$_POST`, no modifica sesiones ni procesa XLSX.
- La **aplicación** abre una transacción de base de datos, carga el agregado de empresa,
  aplica una única operación y guarda todos los cambios o ninguno.
- La **infraestructura** implementa persistencia y genera IDs; no decide fórmulas.
- La **API** sólo valida formato/autorización y llama a los casos de uso.

Se recomienda iniciar sin framework PHP para mantener el núcleo pequeño y comprobable.
Un framework puede añadirse para autenticación y paneles en Fase 3, sin reescribir el
dominio. Si el equipo decide iniciar directamente con Laravel, esta separación debe
mantenerse (acciones/controladores fuera de `Domain`).

## 4. Reglas económicas no negociables

| Regla | Tratamiento en el motor |
|---|---|
| Moneda | Guaraníes como enteros; nunca `float`. |
| Saldo | Sólo varía mediante transacciones registradas. No se acepta un saldo enviado por el navegador. |
| Activo reutilizable | Reduce caja y queda como activo; no integra automáticamente el costo del lote ni el gasto del período. |
| Insumo | Al comprarlo disminuye caja y aumenta inventario de materiales. Sólo pasa al costo al consumirse en una orden de producción. |
| Costo de lote | `directos consumidos + indirectos asignados`. |
| Costo unitario | `costo de lote / unidades buenas`. Conservar el total del lote y la regla de redondeo. |
| Venta | No puede superar el inventario de terminados. Aumenta caja por el ingreso y reconoce costo de productos vendidos. |
| Ganancia del período | `ingresos - costo de productos vendidos - gastos del período`. |
| Inversión inicial | Se registra como aporte/caja y compra de activo; nunca se vuelve a restar como gasto del período. |
| Auditoría | Cada operación tiene ID de idempotencia, fecha, actor, partida/empresa y referencia de origen. |

Para el MVP, la asignación de indirectos será un importe explícito por lote configurado
por actividad. No se incorporarán depreciación, impuestos, préstamos ni prorrateos
automáticos hasta que se defina una actividad que los requiera.

## 5. Modelo mínimo de datos

Las columnas monetarias son `BIGINT` en guaraníes y las cantidades usan `DECIMAL` sólo
si un rubro necesita fracciones. No se almacenarán totales económicos editables sin su
origen.

| Tabla | Responsabilidad principal |
|---|---|
| `companies` | Empresa, partida y estado operativo. |
| `company_accounts` | Cuenta de caja por empresa; saldo actualizado dentro de transacción. |
| `financial_transactions` | Libro mayor inmutable: aporte, compra de activo, compra de insumo, gasto, cobro de venta. |
| `assets` / `company_assets` | Catálogo y activos reutilizables adquiridos. |
| `materials` / `material_inventory_lots` | Catálogo, cantidades y costo de insumos disponibles. |
| `production_orders` | Lote producido, cantidades, costos directos, indirectos y costo total. |
| `production_material_consumptions` | Insumos y cantidades realmente consumidos por lote. |
| `finished_goods_inventory` | Unidades disponibles y costo rastreable por lote. |
| `sales` / `sale_lines` | Venta, precio, unidades, ingreso y costo de productos vendidos. |
| `period_expenses` | Gastos que afectan el resultado, separados de inventario y activos. |
| `economic_events` | Bitácora de dominio para auditoría y futura conexión con progreso/Excel. |

El saldo de caja puede almacenarse para consultas rápidas, pero se reconstruirá y
verificará contra `financial_transactions` en pruebas de integridad. Las ventas y lotes
guardan una instantánea del costo aplicado para que un cambio posterior de catálogo no
altere el historial.

## 6. Casos de uso iniciales y contratos

1. `CreateCompanyWithCapital(companyId, amount, requestId)`
2. `PurchaseAsset(companyId, assetId, quantity, requestId)`
3. `PurchaseMaterial(companyId, materialId, quantity, unitCost, requestId)`
4. `RecordPeriodExpense(companyId, concept, amount, requestId)`
5. `CreateProductionOrder(companyId, productId, outputQty, consumptions, indirectCost, requestId)`
6. `RecordSale(companyId, productId, quantity, unitPrice, requestId)`
7. `GetEconomicSummary(companyId, period)`

Cada comando se ejecuta en una transacción MySQL, bloquea el inventario y cuenta de la
empresa necesarios, y rechaza saldo o existencias insuficientes. `requestId` será único
por empresa y operación: repetir una solicitud debe devolver el resultado original, no
duplicar una compra o venta.

La API inicial sólo expondrá equivalentes REST de estos casos de uso y consultas de
resumen/historial. La autenticación se añadirá en Fase 3; mientras tanto, el actor de
prueba se registrará explícitamente sin presentar esto como control de acceso final.

## 7. Preparación para Excel (sin implementar XLSX aún)

El motor será la autoridad del cálculo. Por ello se incorporarán desde Fase 1 estos
datos, aunque la plantilla llegue en Fase 2:

- `activity_id`, `company_id`, `game_id` y `round_id` en los eventos económicos;
- una versión de reglas y parámetros económicos por actividad;
- una instantánea de entradas permitidas (cantidades, costos y criterio indirecto);
- resultados calculados por el servidor que la futura validación comparará;
- códigos estables de conceptos y celdas, no textos libres como claves de negocio.

La validación XLSX futura deberá comprobar identidad, estructura, fórmulas requeridas y
valores recalculados en servidor. Nunca habilitará una operación basándose sólo en el
valor cacheado del archivo.

## 8. Pruebas obligatorias antes de Excel

Pruebas unitarias de dominio:

- aporte de capital; compra válida e inválida de activo;
- consumo parcial y total de insumos;
- costo de lote y costo unitario con redondeo definido;
- activos excluidos del costo de producción;
- venta parcial, venta de todo el inventario e intento de sobreventa;
- cálculo separado de caja, ingresos, costo de vendidos, gastos y ganancia;
- idempotencia de cada comando;
- rechazo de saldos o cantidades negativos.

Pruebas de integración MySQL:

- rollback completo si falla una operación;
- dos intentos simultáneos de vender las últimas unidades;
- lectura de saldo contra libro mayor;
- persistencia de la instantánea de costo de un lote y de una venta.

Escenario de aceptación inicial:

1. se aporta capital, se compra un horno y materiales;
2. el horno sólo reduce caja y aparece como activo;
3. se produce un lote consumiendo materiales e indirectos asignados;
4. se vende parte del lote;
5. el resumen informa inventario restante, ingresos, costo de vendidos, gastos,
   ganancia y caja con valores coherentes y auditables.

## 9. Secuencia de implementación propuesta

1. **Decisiones de negocio y contrato (antes de código):** cerrar reglas de redondeo,
   unidad de medida, método de consumo de inventario y catálogo inicial de un único
   rubro de prueba.
2. **Esqueleto técnico:** inicializar Composer, autoload, PHPUnit, variables de entorno,
   migraciones y configuración local no versionada.
3. **Núcleo de dinero y eventos:** objetos de valor, excepciones de dominio, IDs e
   historial inmutable con pruebas unitarias.
4. **Caja, activos e insumos:** comandos de aporte y compra; inventario de materiales;
   persistencia y atomicidad.
5. **Producción y costos:** consumo trazable, indirectos por lote, productos terminados
   y redondeo documentado.
6. **Ventas y resultados:** validación de stock, cobro, costo de vendidos, gasto y
   resumen por período.
7. **API de prueba y verificación:** endpoints mínimos, pruebas de integración y un
   conjunto de datos reproducible para preparar la plantilla Excel.
8. **Puerta de salida:** sólo al pasar los escenarios económicos se inicia Fase 2 con
   PhpSpreadsheet y la plantilla `.xlsx`.

## 10. Decisiones que requieren confirmación antes de programar

1. ¿Los importes se manejan exclusivamente en guaraníes enteros? Se recomienda que sí.
2. Para los insumos, ¿se usará costo promedio ponderado o FIFO? Para principiantes se
   recomienda costo promedio ponderado, documentado y visible.
3. ¿Cómo se distribuye un costo indirecto si se producen varios productos en una ronda?
   La propuesta inicial es asignarlo explícitamente a cada lote para evitar una regla
   oculta.
4. ¿Qué regla de redondeo se enseña para el costo unitario? Propuesta: conservar totales
   exactos en guaraníes y redondear al guaraní más cercano sólo al mostrar o comparar.
5. ¿Las compras de materiales deben requerir una actividad Excel aprobada desde la
   primera versión, o sólo precio/apertura de ventas? Esto define los bloqueos de Fase 2.
6. ¿Se confirma iniciar con PHP modular sin framework, o existe un proyecto base que debe
   copiarse a esta carpeta antes de crear la estructura?

## 11. Riesgos y controles

- **Doble conteo de inversión:** se evita separando activos, gastos e insumos en tipos
  de evento distintos y con pruebas específicas.
- **Manipulación desde navegador/XLSX:** el cliente y Excel sólo proponen datos; el
  servidor recalcula y autoriza movimientos.
- **Valores duplicados:** catálogo y parámetros se versionan; lotes y ventas guardan
  instantáneas históricas justificadas.
- **Concurrencia:** transacciones, bloqueos de fila e idempotencia antes de incorporar
  varios estudiantes.
- **Fórmulas de Excel no compatibles:** Fase 2 se probará con archivos reales de Excel
  de escritorio; no se asumirá que una librería PHP recalcule todas las fórmulas.

## Resultado de esta etapa

No hay código de aplicación creado. La siguiente acción autorizada debería ser cerrar
las seis decisiones anteriores y, una vez confirmadas, crear únicamente el esqueleto y
las pruebas del motor económico. La interfaz de juego y los gráficos permanecen fuera de
alcance hasta verificar esos cálculos y la posterior entrega Excel.
