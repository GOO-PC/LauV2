# Pruebas

## Verificaciones realizadas en la preparación de esta entrega

- Se descomprimieron y examinaron los dos proyectos originales.
- Se inspeccionaron las definiciones SQL y los registros de las tres tablas de gestiones, y se cuantificaron las colisiones y referencias a adjuntos.
- Se ejecutó `php -l` sobre 61 archivos PHP, incluidas las vistas PHP/Blade (esta comprobación no sustituye la compilación de Blade). Sin errores de sintaxis PHP.
- Se ejecutaron 7 comprobaciones independientes de la política de archivo (años 2024–2028 y nombre de tabla). Todas correctas.
- Se ejecutó la extracción selectiva del ZIP original: 19 tablas de gestiones y catálogos y 3 tablas de autenticación. Se verificaron los nombres de tablas y el cierre de sesión del dump.
- No se ejecutó PHPUnit ni MySQL: el intérprete de este entorno no dispone de pdo_mysql, pdo_sqlite, mbstring, DOM o XMLWriter, y no se dispone de servidor MySQL. No se certifica funcionamiento en producción ni se afirma una migración de datos realizada.

## Ejecutar pruebas de Laravel localmente

```powershell
composer install
php artisan test
```

Las pruebas unitarias incluyen la política anual y los permisos heredados. La prueba de MySQL se omite de forma predeterminada. Las pruebas de seeder existentes requieren SQLite en memoria (`pdo_sqlite`), no alteran la base configurada para producción.

### Prueba de integración MySQL optativa

Crear dos bases **vacías**, de uso exclusivamente temporal, con sufijo `_pruebas`, por ejemplo `laura_gestiones_pruebas` y `laura_usuarios_pruebas`. Usar credenciales de prueba con permisos sobre ambas. Desde PowerShell (ajustar los valores):

```powershell
$env:LAURA_PRUEBAS_MYSQL = '1'
$env:DB_CONNECTION = 'mysql'
$env:DB_DATABASE = 'laura_gestiones_pruebas'
$env:LAURA_DB_USUARIOS = 'laura_usuarios_pruebas'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3306'
$env:DB_USERNAME = 'usuario_pruebas'
$env:DB_PASSWORD = 'contraseña_de_pruebas'
php artisan test --filter=ArchivoAnualMysqlTest
```

Esta prueba construye tablas de origen con registros sintéticos, valida la conservación de folios, el remapeo, la protección del año 2025 durante 2026, el archivado al cambiar a 2027, la igualdad de campos de origen/destino, la idempotencia y el folio siguiente. No usa información real. No borra automáticamente las bases: deben estar vacías para repetirla. Cerrar la sesión de PowerShell o limpiar las variables de entorno antes de usar el sistema habitual.

## Lista de aceptación con copia del respaldo real

1. Instalar en una base separada siguiendo el README y comprobar que `php artisan gestiones:verificar` concluye correctamente.
2. Verificar que no aparecen los módulos aplazados; entrar con un administrador y un usuario ordinario. Confirmar que el usuario ordinario no puede acceder a la ruta administrativa de archivo.
3. Consultar la tabla operativa y cotejar sus 1,196 registros con el respaldo suministrado (o las cantidades reales si se usa una base más reciente). Revisar expedientes y folios de las dos fuentes, y adjuntos ambiguos.
4. Capturar una gestión de prueba con todos los campos requeridos. Verificar que su ID es mayor que todos los folios previos. Registrar un seguimiento y cerrar la gestión.
5. Validar que en diciembre de 2026 no está habilitado el botón de 2025 y que el POST directo también se rechaza. Usar la prueba sintética de fechas; no cambiar el reloj de producción.
6. En un entorno de pruebas con fecha 2027, archivar 2025: comparar los datos de la tabla antes y después, la cantidad movida, el listado de 2026/2027 y el contador global. Comprobar que las consultas de 2025 y el detalle por folio siguen disponibles y que no permiten modificar expedientes archivados.
7. Antes de liberar producción, resolver los documentos físicos, revisar el acceso de los usuarios, los datos personales y la recuperación desde respaldo.
