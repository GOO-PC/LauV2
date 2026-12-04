# Migración de datos · 03 de diciembre de 2026

Los archivos `Laura_V2_Estructura.sql`, `Laura_V2_Migracion.sql`, `Laura_V2_Verificar.sql` se entregan por separado en el paquete de base de datos. No se necesita restaurar el dump original. Se exige una base nueva y vacía. El SQL de datos guarda cada lote dentro de una transacción, comprueba todas las tablas vacías y los conteos al finalizar, y mantiene las claves foráneas habilitadas. Use el cliente MySQL en modo batch, sin `--force`.

## Reglas de equivalencia y decisiones

- `Gestiones.idcolonia/idcalle` y sus variantes `_lugar` pertenecen al catálogo `cat_*`, confirmado por `getGestiones.php` y `VerGestion.php` originales.
- `Gestionesdos.ID_Colonia` corresponde a `Colonias.ID_Colonia`, confirmado por `getGestiones.php` y `VerGestionNormal.php`. La validación V1 contra `cat_colonia` era incorrecta. Los 110 expedientes normales conservan su único domicilio; no se inventa un segundo.
- `Predios` usa dominios `Calles`, `Colonias`, `CodigosPostales` y `Secciones`. Se guardan los IDs originales en JSON. No se confunde un ID de `cat_calle` con uno de `Calles`.
- `cat_calle.NO_COLONIA` se trata como `cat_colonia.clave`, no como PK, cuando la equivalencia por clave es única. Los casos ambiguos se registran.
- Para catálogos locales de Miguel Hidalgo, `pertenece_alcaldia=1` es indicador booleano, **no** ID de alcaldía (Miguel Hidalgo tiene ID 11; el ID 1 corresponde a Álvaro Obregón). Se unifican nombres locales exactos tras normalizar mayúsculas, espacios y acentos vocálicos, conservando Ñ. No se homologa por parecido difuso; nombres iguales fuera de ubicación conocida se mantienen separados. Etiquetas vacías o UNDEFINED no se agregan como entidades válidas. Los códigos postales válidos se almacenan con cinco dígitos. Las tablas intermedias tienen clave primaria compuesta.
- `lugar` carece de relaciones declaradas. Se observó que la pareja de PK de calle/colonia concuerda 255,110 veces con el vínculo original de clave de colonia; interpretar ambos valores como claves concuerda solo 11,356 veces. El CP coincide con el PK de colonia 56,719 veces frente a 856 como clave. Se usa el dominio PK, pero la relación de cada fila solo se confirma si se corrobora mediante pares de catálogos/predios o clave local, sin conflicto explícito de CP. Si solo concuerda CP, se puede resolver colonia; si no hay evidencia, se deja NULL y se conserva el código original. Esta corroboración es interna al respaldo, no validación externa. Las esquinas se enlazan solo si existe relación con la colonia. `registros_lugar.estado_relacion` distingue `confirmada`, `parcial`, `pendiente`.
- Se comparte un domicilio solo si calle y colonia están vinculadas, el número exterior comienza con dígito y la combinación exacta de identificadores, CP, exterior e interior coincide; una dirección sin datos suficientes o libre conserva identidad individual. No se fusionan los registros especializados `predios` y `registros_lugar`; ambos apuntan a un domicilio y guardan datos propios. `S/N` no identifica una vivienda única.
- `gestiones` conserva el ID global asignado en V1: 107 colisiones se remapearon por encima de 1097, máximo final 1204. Se conservan fuente e ID original. `Alcaldia` y campos de domicilio antiguos se mantienen como JSON de auditoría en el expediente, no como columnas duplicadas. Los campos de dirección/ubicación escritos manualmente y coordenadas se mantienen como información histórica. Dos gestiones tenían área/subdirección 0: se migran como NULL y se conserva el 0 en incidencias, sin asignación inventada.
- `seguimientos_gestion`: una fila por cada seguimiento no nulo (incluye vacíos originales), fecha heredada NULL porque no se puede dividir confiablemente. Los nuevos llevan fecha y usuario.
- 83 referencias de adjuntos: 48 con origen unívoco, 35 ambiguas por colisión. Se registra el ID antiguo y se asigna el global solo si existe un único candidato. Los archivos físicos y los usuarios deben migrarse aparte. `Gestiones_Historico2024` está vacía.

## Conteos

| Entidad | Origen | V2 |
|---|---:|---:|
| Calles | 3,713 filas | 1,897 entradas |
| Colonias | 485 filas | 399 entradas |
| Códigos postales | 59 filas, además de valores en otros orígenes | 63 CP distintos |
| Predios | 40,727 | 40,727 |
| Lugares | 476,148 | 476,148 |
| Domicilios compartidos o individuales | — | 376,039 |
| Gestiones 2025 | 983 | 983 |
| Gestiones 2026 | 218 | 218 |
| Seguimientos no nulos | 1,111 | 1,111 |
| Secciones | 266 | 266 |
| Adjuntos | 83 | 83 |

Relaciones de lugar: 420,254 confirmadas por evidencia interna, 2,525 parciales y 53,369 pendientes. Las relaciones históricas de catálogos se conservan en equivalencias; las 166 incidencias individuales incluyen 77 calles libres sin equivalencia inequívoca y 4 referencias administrativas sin catálogo.

No utilizar los SQL V1 anteriores ni el extractor antiguo. La migración no refleja cambios posteriores al respaldo. Si existen registros nuevos en producción, extraerlos y conciliar antes de cambiar de versión. Conserve siempre el dump original como respaldo histórico.
