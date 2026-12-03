# Laura · Gestiones · Laravel 13

Versión enfocada exclusivamente en el módulo de gestiones. Parte del proyecto completo `Laura_Laravel13.zip` y conserva la compatibilidad de datos con `Laura(1).zip`.

## Alcance

- Panel, listado paginado, captura, consulta, edición de expedientes, seguimiento y cierre de gestiones. El pin geográfico se selecciona en el mapa al registrar o editar y se consulta junto al expediente y su seguimiento.
- Una única tabla física operativa: `gestiones`. Se integran los registros históricos y el flujo normal; no se utiliza una vista UNION para operar.
- Archivos anuales `gestiones2024`, `gestiones2025`, etc., consultables en modo de solo lectura desde el mismo listado.
- Administración del archivo anual restringida a usuarios con acceso a circunscripciones y cargo superior a 3, siguiendo el permiso de catálogos del proyecto anterior.
- Catálogos necesarios para gestiones; los módulos aplazados y Oficios no tienen menú, rutas, vistas ni controladores operativos en esta versión. Sus tablas existentes no se eliminan de un servidor anterior.
- Se conservan convenciones técnicas de Laravel (`routes`, `config`, `app`, `vendor`, métodos de framework) y los nombres de columnas heredadas para no perder compatibilidad; los componentes de negocio nuevos, textos y documentación están en español.

## Requisitos

PHP 8.4.1 o posterior compatible con el `composer.lock` entregado, Composer 2, MySQL 8 (recomendado 8.4, versión del respaldo), extensiones PHP `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `dom`, `xml`, `xmlwriter`, `ctype`, `tokenizer`, `curl` y las restantes requeridas por Composer. Python 3 es opcional para filtrar el ZIP de respaldo. El frontend de Laura usa los recursos Bootstrap ya incluidos; Node no es necesario para iniciar estas pantallas.

**No instalar sobre la base de producción en el primer intento.** Detener el sistema antiguo durante una migración real. Hacer y comprobar un respaldo completo de las dos bases, archivos adjuntos y configuración del sistema anterior. No ejecutar `migrate:fresh`, `db:wipe`, `migrate:rollback` ni importar un dump sobre una base ya unificada.

## Instalación con los datos del respaldo suministrado

1. Descomprimir este proyecto en una carpeta nueva. Conservar el ZIP original `Laura_Laravel13.zip` fuera del directorio público.
2. Desde PowerShell, en la carpeta del proyecto, extraer exclusivamente los datos requeridos (los archivos SQL resultantes contienen información personal; mantenerlos en un lugar privado):

   ```powershell
   python .\scripts\extraer_respaldo_gestiones.py "C:\ruta\Laura_Laravel13.zip" --salida "C:\respaldos\laura_filtrado"
   ```

3. Crear dos bases nuevas y una cuenta de aplicación con permisos solo sobre ellas. Ejemplo de bases de prueba (ejecutar desde un cliente MySQL con permisos de administración):

   ```sql
   CREATE DATABASE laura_gestiones CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
   CREATE DATABASE laura_usuarios CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
   ```

   Restaurar los dos archivos filtrados **solo en bases vacías**. Desde un cliente de consola MySQL (las rutas de Windows para `SOURCE` deben usar `/`):

   ```sql
   USE laura_gestiones;
   SOURCE C:/respaldos/laura_filtrado/gestiones_origen.sql
   USE laura_usuarios;
   SOURCE C:/respaldos/laura_filtrado/usuarios_origen.sql
   ```

   Si se desea una instalación sin datos, omitir la restauración: las migraciones crean las estructuras de usuarios y catálogos, pero será necesario poblar los catálogos antes de capturar.

4. Configurar el proyecto:

   ```powershell
   Copy-Item .env.example .env
   composer install
   php artisan key:generate
   ```

   Editar `.env` y especificar `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `LAURA_DB_USUARIOS`. Las dos bases utilizan la misma conexión de servidor y cuenta configurada. La aplicación debe tener permisos de lectura/escritura y, para migrar y archivar, CREATE/ALTER/DROP sobre las bases requeridas (el archivado usa CREATE TABLE LIKE; la migración inicial renombra tablas). No utilizar el usuario root desde la aplicación.

5. Ejecutar, después de verificar que `.env` apunta a las bases de prueba correctas:

   ```powershell
   php artisan optimize:clear
   php artisan migrate
   php artisan gestiones:verificar
   php artisan route:list
   ```

   Si se necesita un usuario administrador, definir `LAURA_ADMIN_EMAIL` y `LAURA_ADMIN_PASSWORD` con valores propios antes de ejecutar `php artisan db:seed`. No hay contraseña fija en esta entrega; si el correo ya existe, el seeder conserva la contraseña y actualiza sus permisos.

6. Iniciar la aplicación:

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

   Abrir `http://127.0.0.1:8000`. En producción apuntar el servidor web exclusivamente a `public/`, usar HTTPS, `APP_DEBUG=false` y revisar los permisos y la seguridad de los datos personales.

## Si se actualiza el port previo

Usar una copia de sus bases actuales, con las tres tablas fuente y los catálogos reales. No restaurar el respaldo viejo encima de registros posteriores. Copiar únicamente los valores necesarios del `.env` anterior (no duplicar las credenciales en el repositorio). La migración nueva se aplica aunque las tres migraciones de octubre ya estén registradas: sus nombres se conservaron como marcadores de compatibilidad. Si MySQL/Linux tiene dos variantes por mayúsculas de la misma tabla, se detiene para revisión; no mezcla ni elimina tablas automáticamente. El código anterior debe permanecer detenido, porque sus escrituras en las tablas antiguas ya no se sincronizan.

## Archivo anual

En el menú **Archivo anual** se muestran los años disponibles, sus cantidades y su fecha de habilitación. El administrador verifica un respaldo, marca la confirmación y presiona **Archivar [año]**. No hay cron que ejecute esta acción automáticamente.

| Fecha del sistema | Años protegidos de archivado | Año que se habilita |
| --- | --- | --- |
| 2026 | 2025 y 2026 | 2024 |
| 1 de enero de 2027 | 2026 y 2027 | 2025 |
| 1 de enero de 2028 | 2027 y 2028 | 2026 |

La migración inicial archiva automáticamente 2024 y años anteriores si ya existen registros elegibles. No crea tablas anuales vacías. Los demás años se archivan manualmente. Las gestiones abiertas también se archivan si el administrador lo confirma; quedan de solo lectura. Las gestiones sin fecha válida permanecen en operación para revisión. Los folios nunca se reinician.

## Documentación adicional

- [Arquitectura y flujo del sistema](documentacion/ARQUITECTURA.md)
- [Migración, datos y conciliación](documentacion/MIGRACION.md)
- [Pruebas y verificación](documentacion/PRUEBAS.md)

**Estado de entrega:** código preparado y sintaxis PHP verificada. Se verificó la extracción del respaldo y la política de años en PHP. No se ejecutó una migración completa en MySQL en el entorno de generación (faltan MySQL y extensiones PHP); realizar las pruebas incluidas antes de una puesta en producción. No incluye dependencias instaladas, `.env`, contraseñas, registros de usuarios ni dumps con datos personales. La carga y descarga física de adjuntos y la edición integral de todos los formularios antiguos no están migradas en esta entrega.
