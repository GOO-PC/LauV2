# Laura · Gestiones · Laravel 13 V2 — esquema normalizado

Este parche se aplica sobre **Laura_Gestiones_Laravel13.zip**, la versión enfocada en gestiones entregada anteriormente; no sobre el port original de octubre. Incluye solamente archivos nuevos o corregidos. No requiere eliminar archivos: los recursos de esquema V1 que no deben volver a utilizarse se sustituyen por avisos de obsolescencia.

## Instalación segura

1. Detenga Laravel durante el cambio (por ejemplo, `php artisan down` en la aplicación anterior). Respalde el código, `.env`, bases, y archivos adjuntos. Si existen nuevas gestiones posteriores al respaldo del 03/12/2026, no cambie a esta base sin migrarlas también.
2. Descomprima el ZIP del parche **en la raíz del proyecto Laravel V1** (donde están `artisan`, `app`, `database`, `resources`), acepte reemplazar archivos. No copie una carpeta contenedora adicional. No sobrescriba `.env`; se actualiza manualmente. No ejecute aún `migrate` ni `db:seed`.
3. Descomprima `Laura_V2_Base_Datos.zip` en una carpeta privada. Cree la estructura nueva e importe los datos con un usuario MySQL que tenga permisos adecuados. Los SQL incluyen `USE laura_gestiones_v2`; no deben ejecutarse con `--force` ni en modo de ignorar errores. Ejemplo desde **CMD de Windows** o shell Linux, situado en el directorio de los SQL:

   ```cmd
   mysql --default-character-set=utf8mb4 -u root -p < Laura_V2_Estructura.sql
   mysql --default-character-set=utf8mb4 --max-allowed-packet=64M -u root -p < Laura_V2_Migracion.sql
   mysql --default-character-set=utf8mb4 -u root -p < Laura_V2_Verificar.sql
   ```

   MySQL 8.0.16+ (preferiblemente 8.4). La migración requiere una base V2 vacía. Si un proceso falla, no continúe: cierre la conexión (revierte la transacción no confirmada) y revise el error. No reimporte sobre una base V2 con datos. El SQL de estructura crea también `laura_usuarios` si no existe, sin poblarla ni modificar tablas existentes. La información de usuarios no está en `Laura0312V1.sql`; conserve la base de usuarios válida del sistema anterior o migre ese respaldo por separado. No cree usuarios de sustitución con IDs arbitrarios que puedan coincidir con usuarios históricos.
4. Actualice el `.env` existente, conservando `APP_KEY`, credenciales y demás parámetros propios:

   ```dotenv
   DB_CONNECTION=mysql
   DB_DATABASE=laura_gestiones_v2
   LAURA_DB_USUARIOS=laura_usuarios
   APP_TIMEZONE=America/Mexico_City
   ```

   Si el sistema ya tiene una base de usuarios con otro nombre, conserve ese nombre real en `LAURA_DB_USUARIOS`. El usuario MySQL de la app necesita permisos de lectura/escritura, CREATE/ALTER/REFERENCES para el archivo anual y las migraciones, y acceso a la base de usuarios. No utilice root en Laravel. Compruebe permisos y que la conexión apunta a V2 antes de seguir. Si ejecuta el servidor en Linux, respete los nombres de tablas en minúsculas.
5. Desde la raíz de Laravel:

   ```bash
   composer install
   php artisan optimize:clear
   php artisan migrate
   php artisan gestiones:verificar
   php artisan route:list
   php artisan up
   ```

   En producción `php artisan migrate --force` solo después de validar el entorno y las copias. `migrate` prepara las tablas técnicas de Laravel y verifica/crea el esquema V2 sin volver a importar datos; el contador se habilita únicamente por el SQL de datos. No ejecutar `migrate:fresh`, `db:wipe`, el antiguo extractor ni la migración V1 de datos. Si usaba `SESSION_DRIVER=database`, se crearán las tablas correspondientes mediante las migraciones técnicas, pero no se importan sesiones anteriores.
6. Pruebe acceso, captura, consulta, seguimiento y cierre con una copia de prueba antes de liberar producción. Compruebe 1,201 expedientes y siguiente folio 1205 inmediatamente después de migrar. El respaldo tiene datos de carácter personal: mantenga SQL y respaldos fuera de `public/`, con acceso restringido y HTTPS en producción.

## Qué cambia

- Catálogos geográficos únicos `calles`, `colonias`, `codigos_postales`; eliminados como tablas operativas `cat_calle`, `cat_colonia`, `codigospostales` y `lugar`.
- Relaciones únicas `calles_colonias`, `colonias_codigos_postales`, `colonias_circunscripciones` y claves foráneas. `secciones` restaurada.
- Domicilios compartidos únicamente si se puede establecer la identidad por calle, colonia, CP, número exterior/interior; los incompletos tienen identidad individual. `predios` y `registros_lugar` guardan datos especializados distintos sin repetir campos operativos de dirección. Se preservan todos los registros de origen, incluso los ambiguos.
- `gestiones` enlaza dos domicilios; el usuario indica si son el mismo. En las gestiones antiguas del flujo normal solo había un domicilio: se registra como lugar de la gestión y el del solicitante queda sin dato. Calle libre cuando no exista relación válida, sin crear automáticamente una entrada duplicada en el catálogo.
- `seguimientos_gestion` contiene el texto heredado sin intentar dividirlo artificialmente, y los nuevos seguimientos con fecha y usuario. `archivos_gestion` usa folio global cuando es inequívoco y conserva las referencias ambiguas por separado.
- Las tablas anuales se crean a partir de `gestiones` cuando se habilita el año, con iguales columnas y claves foráneas recreadas. Los domicilios, seguimientos, referencias de adjuntos y folios globales permanecen compartidos. 2025 queda protegida hasta 01/01/2027. Los expedientes archivados quedan de solo lectura incluso si estaban abiertos.
- Nombres nuevos y documentación en español; nombres de columnas administrativas históricas conservados donde sostienen el contrato del código anterior. No se agregan módulos de Bitácoras, Minutas, Simpatizantes, Presupuestos ni Oficios.

## Mapa de ubicación

La captura de gestiones ofrece únicamente colonias activas de Miguel Hidalgo en ambos domicilios. Para agregar una calle, elija «Escriba calle libre» en el selector: solo entonces se habilita el campo de calle no catalogada. Al guardar la gestión se crea la calle (o se reutiliza la existente en la alcaldía), se vincula a la colonia y se usa su identificador en el domicilio, dentro de la misma transacción. Los textos de nuevas capturas y seguimientos se guardan en mayúsculas; los nombres de calles también homologan espacios y comparan acentos vocálicos sin confundir Ñ con N para evitar duplicados.

El formulario de nueva gestión muestra un mapa al final. «Usar mi ubicación GPS» solicita permiso al navegador y llena latitud/longitud; requiere HTTPS o localhost (en un celular que acceda por una IP de la red, use HTTPS). «Ubicar dirección» consulta la calle del catálogo o libre, número exterior, colonia, alcaldía y CP del lugar de la gestión. El resultado es aproximado y el pin puede ajustarse con un clic o arrastrándolo. Si hay varias coincidencias, permite seleccionar otra.

La búsqueda utiliza Nominatim mediante el servidor, solo al pulsar el botón, con resultados en caché durante un día y al menos dos segundos entre consultas nuevas para toda la aplicación. Debe respetarse la [política de uso de Nominatim](https://operations.osmfoundation.org/policies/nominatim/), que establece un máximo de una petición por segundo y prohíbe el autocompletado. Se puede cambiar el proveedor compatible mediante `GEOCODIFICACION_URL` y la identificación mediante `GEOCODIFICACION_USER_AGENT`. Si PHP carece de certificados raíz configurados, `GEOCODIFICACION_CA_BUNDLE` permite indicar la ruta a un archivo PEM de autoridades certificadoras; se mantiene la validación TLS.

Las pruebas del formulario y del mapa se ejecutan con `node --test tests/JavaScript/*.test.cjs`; las pruebas del servidor y de la vista se incluyen en `php artisan test`.

## Límites y revisión

No se ha ejecutado MySQL ni PHPUnit en el entorno de preparación. Se realizó comprobación de sintaxis PHP de los archivos corregidos, y carga relacional adaptada a SQLite del contenido exacto de los INSERT con comprobaciones de PK/UNIQUE/FK, longitudes, JSON y conteos; no sustituye MySQL. Las reglas semánticas geográficas son inferencias respaldadas por el propio dump, no certificación cartográfica externa. Los registros sin evidencia no se vinculan automáticamente. Los adjuntos físicos y la migración de usuarios quedan pendientes. Consulte `documentacion/MIGRACION.md` y `documentacion/PRUEBAS.md`.
