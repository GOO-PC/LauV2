# Migración y conciliación de datos

## Evidencia del respaldo incluido en el ZIP original

El análisis local de las sentencias INSERT del dump entregado, sin conectarse a una base de datos, obtuvo:

| Fuente | Registros | Observaciones |
| --- | ---: | --- |
| `gestiones` | 1,091 | Folios entre 2 y 1,097; 878 registros de 2025 y 213 de 2026. |
| `gestionesdos` | 105 | Folios entre 1 y 109; 105 registros de 2025; el dump no tiene la columna FechaGestion. |
| `gestiones_historico2024` | 0 | Tabla histórica vacía en esta exportación. |
| **Total** | **1,196** | 983 de 2025 y 213 de 2026 según FechaCreate. |

Se identificaron 102 folios coincidentes entre las dos tablas pobladas. No es posible tener una única clave primaria global y conservar simultáneamente dos IDs iguales de registros diferentes. No se deduplican expedientes por nombre. La prioridad de conservación es `gestiones` original, `gestiones_historico2024`, `gestionesdos`; cualquier colisión recibe un folio nuevo por encima de todos los máximos y contadores de origen. Se conserva siempre la combinación de fuente e ID original. En este respaldo, se espera que los IDs remapeados sean 1098–1199 y el siguiente folio sea 1200, si no hay registros adicionales ni otros contadores en la base restaurada. El comando de verificación es la fuente real de los conteos posteriores a una migración.

La fecha de referencia del archivo es `FechaGestion` cuando existe y es válida, en caso contrario `FechaCreate` (en la sesión de base de datos configurada). Se conserva la fecha original, incluso cuando hay una fecha de referencia distinta. La sesión MySQL se configura UTC como el dump; la habilitación del botón usa `America/Mexico_City`. Si la base real usa otra convención de fecha, revisar las gestiones cercanas al cambio de año antes de migrar.

En `archivos_gestion` hay 83 referencias en el respaldo, 35 con un ID original que coincide en más de una fuente y 0 sin coincidencia en ninguna. La tabla de adjuntos no contiene una columna de origen. Los documentos no se reasignan en automático cuando la referencia es ambigua. El detalle solo muestra referencias no ambiguas; aún se requiere verificar los archivos físicos y su asociación. No se incluyen ni descargan archivos adjuntos en esta fase.

## Seguridad de la transición

1. Crear respaldo y restaurarlo en bases separadas; no ejecutar la aplicación anterior durante la migración real.
2. `php artisan migrate` crea o normaliza catálogos, preserva las tablas fuente con nombres `respaldo_...` y crea la tabla canónica y el registro de folios. Las variantes de mayúsculas simultáneas y columnas de gestión no previstas provocan un error explícito; no se descartan silenciosamente.
3. La importación se ejecuta en una transacción; verifica conteos antes de marcarla completa. Los renombrados y la creación de tablas son DDL no transaccional. Si falla, las fuentes se conservan bajo sus nombres de respaldo y se puede reintentar después de revisar el motivo. Si existe una importación parcial no reconocida, se detiene.
4. El proceso inicial separa 2024 y años anteriores únicamente cuando hay registros y el año es archivable. Si no hay datos, no crea una tabla artificial. Los periodos 2025 y posteriores requieren la acción del administrador.
5. Ejecutar `php artisan gestiones:verificar` y revisar los conteos, equivalencias de IDs y expedientes con adjuntos antes de liberar el servicio. No eliminar las tablas de respaldo hasta validar los documentos y completar la auditoría. No se incluyen dumps ni credenciales en este proyecto.

## Consultas útiles de verificación (solo lectura)

```sql
SELECT fuente_original, COUNT(*) AS cantidad
FROM registro_identificadores_gestion GROUP BY fuente_original;

SELECT fuente_original, id_original, ID_Gestion, anio_archivo
FROM registro_identificadores_gestion WHERE ID_Gestion <> id_original;

SELECT YEAR(fecha_referencia) AS anio, COUNT(*) AS cantidad
FROM gestiones GROUP BY anio;

SELECT * FROM control_gestiones;
SELECT * FROM archivos_anuales_gestiones ORDER BY anio;
```

Si se necesita recuperar una gestión por el ID anterior, se debe usar la fuente original junto con el ID anterior para localizar el folio global; un número por sí solo no identifica de manera inequívoca el registro heredado.

## Evolución de esquema

Las tablas anuales representan el esquema existente al momento de su creación. Una futura migración que añada columnas de negocio debe considerar las tablas activas y las anuales existentes, con pruebas de lectura y copia. No se recomienda cambiar el nombre de los campos heredados ni imponer llaves foráneas antes de validar catálogos y relaciones de los registros reales. En particular, el catálogo de colonias utilizado por la captura antigua no coincide en todos los listados históricos; se mantienen las columnas originales y la captura nueva consulta `cat_colonia`, como el formulario antiguo.
