<?php

namespace App\Servicios\Gestiones;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Prepara exclusivamente una base V2 nueva. Los datos se cargan con Laura_V2_Migracion.sql. */
class PrepararBaseGestiones
{
    public function ejecutar(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('La estructura V2 requiere MySQL 8.0.16 o superior.');
        }
        $this->verificarCompatibilidad();
        foreach (explode(';', file_get_contents(database_path('esquemas/estructura_v2.sql'))) as $sentencia) {
            if (trim($sentencia) !== '') {
                DB::statement($sentencia);
            }
        }
        $conexionUsuarios = DB::connection('usuarios');
        foreach (explode(';', file_get_contents(database_path('esquemas/usuarios.sql'))) as $sentencia) {
            if (trim($sentencia) !== '') {
                $conexionUsuarios->statement($sentencia);
            }
        }
        // No inicializar el contador: solo la carga verificada de datos lo habilita.
    }

    public function verificarCompatibilidad(): void
    {
        $tablas = DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
            ->pluck('TABLE_NAME')->map(fn ($nombre) => strtolower($nombre))->all();
        foreach (['cat_calle','cat_colonia','codigospostales','lugar','gestionesdos','gestiones_historico2024','respaldo_gestiones_original'] as $tabla) {
            if (in_array($tabla, $tablas, true)) {
                throw new RuntimeException('Base anterior detectada. Configure una base V2 nueva; no se alteraron datos.');
            }
        }
        foreach (['gestiones'=>'id_domicilio_gestion','colonias'=>'id_colonia','calles'=>'id_calle','predios'=>'id_domicilio'] as $tabla=>$columna) {
            if (Schema::hasTable($tabla) && !Schema::hasColumn($tabla, $columna)) {
                throw new RuntimeException('La tabla '.$tabla.' no pertenece a V2. No se permite actualizar en sitio.');
            }
        }
    }
}
