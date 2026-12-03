$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
if (!(Test-Path '.env')) { throw 'Configura .env siguiendo README.md antes de iniciar.' }
if (!(Test-Path 'vendor/autoload.php')) { throw 'Ejecuta composer install antes de iniciar.' }
php artisan serve --host=127.0.0.1 --port=8000
