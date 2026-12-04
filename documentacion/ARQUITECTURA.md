# Arquitectura V2

## Geografía

```mermaid
erDiagram
 ALCALDIAS ||--o{ COLONIAS : ubica
 ALCALDIAS ||--o{ CALLES : ubica
 COLONIAS ||--o{ CALLES_COLONIAS : contiene
 CALLES ||--o{ CALLES_COLONIAS : atraviesa
 COLONIAS ||--o{ COLONIAS_CODIGOS_POSTALES : tiene
 CODIGOS_POSTALES ||--o{ COLONIAS_CODIGOS_POSTALES : identifica
 COLONIAS ||--o{ COLONIAS_CIRCUNSCRIPCIONES : asigna
 CIRCUNSCRIPCIONES ||--o{ COLONIAS_CIRCUNSCRIPCIONES : abarca
 CALLES |o--o{ DOMICILIOS : calle
 COLONIAS |o--o{ DOMICILIOS : colonia
 CODIGOS_POSTALES |o--o{ DOMICILIOS : cp
 DOMICILIOS ||--o{ PREDIOS : localiza
 DOMICILIOS ||--o{ REGISTROS_LUGAR : localiza
 DOMICILIOS |o--o{ GESTIONES : solicitante
 DOMICILIOS |o--o{ GESTIONES : lugar_gestion
 REGISTRO_IDENTIFICADORES_GESTION ||--o{ SEGUIMIENTOS_GESTION : conserva
 REGISTRO_IDENTIFICADORES_GESTION ||--o{ ARCHIVOS_GESTION : conserva
 REGISTRO_IDENTIFICADORES_GESTION ||--o| GESTIONES : ubica
```

`equivalencias_calles`, `equivalencias_colonias` y `equivalencias_codigos_postales` son tablas de trazabilidad, no catálogos de operación. Conservan cada fila de origen en JSON. `incidencias_migracion` almacena los valores sin equivalencia y los motivos de revisión; en `registros_lugar` el estado y las referencias originales se conservan en cada registro, evitando otra copia masiva de la misma información.

## Gestión, control y archivo

`GuardarGestion` valida la captura. `OperacionesGestiones` bloquea el contador global, obtiene domicilios mediante `DomiciliosGestiones`, crea el registro de folio, inserta la gestión y actualiza el contador en una transacción. Las calles y CP se seleccionan por colonia. Un seguimiento nuevo se agrega como fila con usuario/fecha. El registro global conserva la identidad de todo expediente; los adjuntos y seguimientos lo referencian aun después del archivo.

`ArchivoAnualGestiones` aplica la política año actual menos dos. Crea `gestionesAAAA` con `CREATE TABLE LIKE`, reconstruye claves foráneas (MySQL no las copia), comprueba estructura, copia filas, valida conteo, actualiza ubicación de folios y elimina solo las filas transferidas dentro de la transacción. El DDL se ejecuta fuera de la transacción; no se reinicia el contador.

## Asignación administrativa

Las áreas asignadas a gestiones y las configuradas en subdirecciones no son equivalentes (1,050 discrepancias en 1,201 gestiones). No inferir ni sobrescribir la asignación histórica. `tiposgestion.ID_Direccion` no tenía ningún valor en las 170 filas y se elimina; su área responsable opcional se conserva. `Activo` y `Estatus` representan conceptos distintos (hay gestiones inactivas con estatus 1 y 2). No se fuerzan nuevas jerarquías sin reglas de negocio confirmadas.

Referencias: https://laravel.com/docs/13.x/migrations y https://laravel.com/docs/13.x/database.
