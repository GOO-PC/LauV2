# Arquitectura del sistema de gestiones

## Estructura de negocio

```text
app/
  Http/Controllers/Autenticacion/SesionController.php
  Http/Controllers/GestionesController.php
  Http/Controllers/PanelGestionesController.php
  Http/Controllers/ArchivoGestionesController.php
  Http/Controllers/CatalogosController.php
  Http/Requests/GuardarGestion.php
  Http/Middleware/AccesoModulo.php
  Servicios/Gestiones/
    PrepararBaseGestiones.php
    OperacionesGestiones.php
    ArchivoAnualGestiones.php
    PoliticaArchivoAnual.php
  Models/Circunscripciones/Gestion.php
  Models/Usuario.php
database/esquemas/
  gestiones.sql
  catalogos_gestiones.php
  usuarios.sql
database/migrations/
  2026_12_03_000001_unificar_gestiones_y_preparar_archivos.php
resources/views/gestiones/
  panel.blade.php
  indice.blade.php
  nueva.blade.php
  detalle.blade.php
  archivos.blade.php
  partials/mapa-ubicacion.blade.php
public/laura/js/
  gestiones-mapa.js
```

## Tablas

| Tabla | Función |
| --- | --- |
| `gestiones` | Registros operativos de todos los orígenes. Identificador único `ID_Gestion`. |
| `gestionesAAAA` | Copia anual con exactamente las columnas de la tabla operativa al archivarse. |
| `control_gestiones` | Una sola fila: último folio global reservado y marca de importación completa. |
| `registro_identificadores_gestion` | Índice compacto de folios, equivalencias de ID de origen y ubicación anual. No contiene datos personales del expediente. |
| `archivos_anuales_gestiones` | Historial de movimientos: año, cantidad, fecha, usuario. |
| `archivos_gestion` | Referencias heredadas a adjuntos. Se mantienen intactas por posibles colisiones. |
| `respaldo_gestiones_original`, `respaldo_gestionesdos`, `respaldo_gestiones_historico2024` | Tablas fuente preservadas tras la importación. No las consulta el flujo operativo. |

Los datos de las tres tablas fuente se integran mediante la unión de todas sus columnas. Las columnas no aplicables se dejan nulas. Se agregan `fuente_original`, `id_original` y `fecha_referencia`; la tabla histórica usaba `ID_GestionH24`, cuyo valor se conserva en `id_original` y se usa como folio si no colisiona.

Los nombres de columnas originales se mantienen, incluyendo sus variantes de direcciones (`idcolonia`, `idcolonia_lugar`, `ID_Colonia`): no son equivalentes de manera demostrada, por lo que no se fusionan ni sobreescriben. Las tablas y los componentes de negocio nuevos se nombran en español. El modelo `Gestion` representa solo la tabla operativa y no expone escrituras sin pasar por el servicio.

## Flujo de alta

`POST /gestiones` → autorización de usuario → `GuardarGestion` → `GestionesController` → `OperacionesGestiones` → bloqueo `SELECT ... FOR UPDATE` de la fila de control → validar que la fecha corresponde al año actual o anterior → reservar el folio siguiente → insertar datos y referencia global → actualizar contador → COMMIT. Se bloquea toda escritura del módulo con la misma fila de control para evitar conflictos con el archivo anual.

Se reserva el contador desde el máximo de todas las tablas originales y sus contadores AUTO_INCREMENT. Las colisiones se remapean por encima de dicho máximo. No se usa MAX(ID_Gestion) + 1 en cada captura ni AUTO_INCREMENT independientes en las tablas anuales. No se permiten escrituras directas externas al servicio, pues deben respetar el registro de identificadores y el contador global.

## Ubicación y edición

En alta y edición, Leaflet permite seleccionar o arrastrar un pin; las coordenadas se sincronizan con `Latitud` y `Longitud` y siguen siendo editables manualmente. OpenStreetMap provee los mosaicos del mapa. El detalle muestra el pin en modo de consulta junto al formulario de seguimiento.

`GET /gestiones/{gestion}/editar` y `PUT /gestiones/{gestion}` permiten actualizar los campos operativos de una gestión activa. El servicio conserva el folio, el origen y el historial de seguimiento; bloquea la edición de expedientes cerrados, inactivos o archivados.

## Flujo de archivo

`POST /gestiones/archivos/{anio}` → autenticación, permiso administrativo y confirmación → regla de año en servidor → candado MySQL para serializar DDL → creación de tabla `gestionesAAAA` con `CREATE TABLE ... LIKE gestiones` fuera de la transacción → comprobar estructura y motor InnoDB → transacción de datos con bloqueo global → copiar todas las columnas mediante `INSERT ... SELECT` → comprobar cantidades → actualizar ubicación de los folios → eliminar solo los registros del año de la tabla operativa → registrar movimiento → COMMIT.

La creación de la tabla se hace fuera de la transacción porque MySQL realiza confirmaciones implícitas con DDL. Si falla el movimiento de datos, la transacción se revierte; puede quedar una tabla anual vacía, que se reutiliza al reintentar. Si existe una tabla anual con datos y sin historial, el proceso se detiene para revisión. Un año ya archivado no vuelve a moverse. No se rebaja el último folio global.

La lista y el panel ordinarios consultan solo `gestiones`, sin UNION. Para revisar un año archivado, se selecciona en el filtro de año; el detalle resuelve la ubicación mediante el índice compacto. No se admiten actualizaciones de expedientes archivados.

## Rutas y permisos

| Acción | Método y ruta | Permiso |
| --- | --- | --- |
| Panel | GET `/` | Circunscripciones |
| Lista operativa / anual | GET `/gestiones?anio=2025` | Circunscripciones |
| Alta | GET `/gestiones/nueva`, POST `/gestiones` | Circunscripciones |
| Edición | GET `/gestiones/{gestion}/editar`, PUT `/gestiones/{gestion}` | Circunscripciones; solo gestiones activas y abiertas |
| Detalle | GET `/gestiones/{gestion}` | Circunscripciones |
| Seguimiento / cierre | POST `/gestiones/{gestion}/seguimiento`, `/cerrar` | Circunscripciones; solo gestiones activas y abiertas |
| Archivo anual | GET `/gestiones/archivos`, POST `/gestiones/archivos/{anio}` | Cargo > 3 y acceso a circunscripciones |
| Catálogos | GET `/catalogos/{recurso}` | Cargo > 3 y acceso a circunscripciones |

Se conserva la semántica heredada de `ID_Sistema` 1 o 3 para circunscripciones. `Estatus` del usuario debe ser 1. Los formularios mutables requieren CSRF. Los catálogos del port continúan en consulta; no se añade mantenimiento CRUD completo en esta fase.

## Módulos futuros

No hay rutas activas, vistas, controladores ni nuevas migraciones de Bitácoras, Minutas, Simpatizantes, Presupuestos u Oficios. Cada futuro módulo debe tener su propio controlador, solicitudes, servicio, modelos, migraciones y permisos; debe reutilizar autenticación y diseño compartido, sin acceder a las tablas de respaldo ni depender del contador de gestiones. Los valores heredados de permisos de otros sistemas no se borran. No se importan esos módulos en la herramienta de extracción selectiva. Si ya existen sus tablas en una instalación anterior, no se destruyen.

Referencias: documentación oficial de Laravel 13, [transacciones](https://laravel.com/docs/13.x/database#database-transactions), [migraciones](https://laravel.com/docs/13.x/migrations), [autorización](https://laravel.com/docs/13.x/authorization).
