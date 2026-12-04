<?php

namespace App\Servicios\Gestiones;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ArchivoAnualGestiones
{
    public function archivar(int $anio, ?int $usuario): int
    {
        if (!PoliticaArchivoAnual::esArchivable($anio, (int) now()->year)) {
            throw ValidationException::withMessages(['anio' => 'El año todavía está en operación. Se permite archivar desde el 1 de enero de '.($anio + 2).'.']);
        }
        $tabla = PoliticaArchivoAnual::tabla($anio);
        $conexion = DB::connection();
        $candado = 'laura_archivo_'.substr(hash('sha256', $conexion->getDatabaseName()), 0, 32);
        if ((int) $conexion->selectOne('SELECT GET_LOCK(?, 10) AS obtenido', [$candado])->obtenido !== 1) {
            throw ValidationException::withMessages(['anio' => 'Hay otro proceso de archivo en curso.']);
        }
        try {
            if (DB::table('archivos_anuales_gestiones')->where('anio', $anio)->exists()) {
                return 0; // Reintento seguro: no vuelve a copiar ni eliminar registros.
            }
            $desde = sprintf('%04d-01-01', $anio);
            $hasta = sprintf('%04d-01-01', $anio + 1);
            if (!DB::table('gestiones')->where('fecha_referencia', '>=', $desde)->where('fecha_referencia', '<', $hasta)->exists()) {
                return 0;
            }
            // MySQL realiza COMMIT implícito para DDL. Crear la tabla ANTES de iniciar la transacción.
            DB::statement("CREATE TABLE IF NOT EXISTS `{$tabla}` LIKE `gestiones`");
            // CREATE TABLE LIKE copia índices pero no claves foráneas. Recrearlas sin alterar la tabla operativa.
            $relaciones = [
                'id_domicilio_solicitante'=>['domicilios','id_domicilio','solicitante'],
                'id_domicilio_gestion'=>['domicilios','id_domicilio','gestion'],
                'ID_Gestion'=>['registro_identificadores_gestion','ID_Gestion','folio'],
                'ID_TipoGestion'=>['tiposgestion','ID_TipoGestion','tipo'],
                'ID_AreaResponsable'=>['areasresponsables','ID_AreaResponsable','area'],
                'ID_Subdireccion'=>['subdirecciones','ID_Subdireccion','subdireccion'],
                'ID_Origen'=>['origen','ID_Origen','origen'],
            ];
            foreach ($relaciones as $campo=>[$destino,$llave,$sufijo]) {
                $existe = DB::table('information_schema.KEY_COLUMN_USAGE')->where('TABLE_SCHEMA',$conexion->getDatabaseName())
                    ->where('TABLE_NAME',$tabla)->where('COLUMN_NAME',$campo)->where('REFERENCED_TABLE_NAME',$destino)
                    ->where('REFERENCED_COLUMN_NAME',$llave)->exists();
                if (!$existe) {
                    DB::statement("ALTER TABLE `{$tabla}` ADD CONSTRAINT `fk_{$tabla}_{$sufijo}` FOREIGN KEY (`{$campo}`) REFERENCES `{$destino}` (`{$llave}`)");
                }
            }
            $columnas = Schema::getColumnListing('gestiones');
            if (Schema::getColumns($tabla) !== Schema::getColumns('gestiones')) {
                // Las estructuras deben ser iguales; ante una modificación manual se detiene el archivo.
                throw new RuntimeException('La estructura del archivo anual no coincide con gestiones.');
            }
            $motor = DB::table('information_schema.TABLES')->where('TABLE_SCHEMA', $conexion->getDatabaseName())
                ->where('TABLE_NAME', $tabla)->value('ENGINE');
            if (strtolower((string) $motor) !== 'innodb') {
                throw new RuntimeException('La tabla anual debe utilizar InnoDB.');
            }
            return DB::transaction(function () use ($anio, $usuario, $tabla, $desde, $hasta, $columnas): int {
                $control = DB::table('control_gestiones')->where('id', 1)->lockForUpdate()->first();
                if (!$control?->importacion_completa) {
                    throw new RuntimeException('La unificación todavía no está completa.');
                }
                if (!PoliticaArchivoAnual::esArchivable($anio, (int) now()->year)) {
                    throw ValidationException::withMessages(['anio' => 'El año no puede archivarse.']);
                }
                if (DB::table('archivos_anuales_gestiones')->where('anio', $anio)->exists()) {
                    return 0;
                }
                if (DB::table($tabla)->exists()) {
                    throw new RuntimeException('La tabla anual ya tiene registros sin una operación de archivo registrada. No se modificaron.');
                }
                $origen = DB::table('gestiones')->where('fecha_referencia', '>=', $desde)->where('fecha_referencia', '<', $hasta);
                $cantidad = (clone $origen)->count();
                if ($cantidad === 0) {
                    return 0;
                }
                $insertados = DB::table($tabla)->insertUsing($columnas, (clone $origen)->select($columnas));
                if ($insertados !== $cantidad || DB::table($tabla)->count() !== $cantidad) {
                    throw new RuntimeException('La copia anual no coincide con los registros de origen.');
                }
                $ubicados = DB::table('registro_identificadores_gestion')->whereNull('anio_archivo')
                    ->whereIn('ID_Gestion', DB::table($tabla)->select('ID_Gestion'))->update(['anio_archivo' => $anio]);
                if ($ubicados !== $cantidad || $origen->delete() !== $cantidad) {
                    throw new RuntimeException('No coinciden los identificadores o los registros eliminados. Se revierte el proceso.');
                }
                DB::table('archivos_anuales_gestiones')->insert([
                    'anio' => $anio, 'cantidad' => $cantidad, 'id_usuario' => $usuario,
                    'fecha_archivado' => now(),
                ]);
                // No se reduce ultimo_id: los IDs de archivos nunca vuelven a utilizarse.
                return $cantidad;
            }, 3);
        } finally {
            $conexion->selectOne('SELECT RELEASE_LOCK(?) AS liberado', [$candado]);
        }
    }
}
