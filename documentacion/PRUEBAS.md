# Pruebas V2

## Verificado durante la preparación

- Revisión de las definiciones del dump `Laura0312V1.sql`, de los controladores PHP anteriores y del proyecto Laravel 13 V1.
- Comprobación sintáctica con `php -l` en cada archivo PHP nuevo o modificado (excluye compilación Blade).
- Carga de los INSERT exactos generados en un esquema equivalente adaptado a SQLite, con PK, UNIQUE, FK, longitudes, no nulos y JSON. 28 tablas, 906,623 filas, `PRAGMA foreign_key_check` sin infracciones. Se corrigió `Subdireccion` a VARCHAR(255) porque V1 era VARCHAR(50) y el nuevo respaldo tenía VARCHAR(85). Conteo de gestiones por año: 983 y 218. Máximo ID 1204, 107 remapeos. 48 referencias de adjuntos confirmadas, 35 ambiguas. No es una ejecución MySQL ni una prueba de collation o tipos temporales de MySQL.
- No hay servidor MySQL, PDO MySQL ni dependencias de Laravel instaladas en el entorno de generación. Por ello no se ha ejecutado PHPUnit, Blade, la aplicación web o la carga SQL real. Las pruebas siguientes son necesarias antes de producción.

## Prueba de integración Laravel/MySQL

Crear dos bases vacías de uso temporal con nombres terminados en `_pruebas` y configurar conexión para ambas. Ejemplo PowerShell:

```powershell
$env:LAURA_PRUEBAS_MYSQL = '1'
$env:DB_CONNECTION = 'mysql'
$env:DB_DATABASE = 'laura_gestiones_pruebas'
$env:LAURA_DB_USUARIOS = 'laura_usuarios_pruebas'
php artisan optimize:clear
php artisan test --filter=ArchivoAnualMysqlTest
```

Usar credenciales válidas sobre las bases de prueba. La prueba se omite si no está habilitada explícitamente; no utiliza datos reales. Crea dos gestiones con el mismo domicilio y verifica que lo comparten, registra un seguimiento, protege el periodo 2025 hasta 2027, comprueba igualdad de filas después de archivo, continuidad del folio y conservación de seguimientos. No borra las tablas al finalizar; crear bases vacías para repetir. Limpiar variables de entorno antes de volver al sistema habitual.

## Aceptación con el respaldo real

1. Cargar SQL de estructura/datos/verificación en una instancia nueva MySQL 8.0.16+. Revisar todos los conteos y los estados de las relaciones geográficas.
2. `php artisan migrate`, `php artisan gestiones:verificar`, `php artisan route:list`. Confirmar inicio de sesión con usuarios reales y permisos.
3. Comparar expedientes de ambas fuentes con el respaldo, especialmente `Gestionesdos` y los casos sin área/subdirección. Revisar 35 adjuntos ambiguos y relaciones pendientes.
4. Capturar con domicilio igual y distinto, probar calle libre, bloquear calle/CP que no pertenezcan a colonia, agregar seguimiento, cerrar. Comprobar que 1205 es el primer folio nuevo. La base de prueba cambia al capturar.
5. Ejecutar prueba sintética de archivado anual; no modificar reloj de producción. Validar que en 2027 las gestiones 2025 pasan a `gestiones2025` con los mismos folios y que los seguimientos siguen consultables.
6. Comprobar recuperación de respaldos, permisos y archivos físicos antes de liberar producción.
