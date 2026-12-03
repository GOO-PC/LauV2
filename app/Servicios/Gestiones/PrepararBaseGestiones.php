<?php

namespace App\Servicios\Gestiones;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Convierte las tres fuentes antiguas sin eliminar ningún registro original. */
class PrepararBaseGestiones
{
    private const FUENTES = [
        'gestiones' => 'respaldo_gestiones_original',
        'gestiones_historico2024' => 'respaldo_gestiones_historico2024',
        'gestionesdos' => 'respaldo_gestionesdos',
    ];

    public function ejecutar(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('La unificación requiere MySQL 8.0 o superior.');
        }

        // La aplicación anterior debe estar detenida. Las operaciones DDL no forman parte de la transacción.
        foreach (require database_path('esquemas/catalogos_gestiones.php') as $tabla => $sql) {
            $this->normalizarNombre($tabla, DB::connection());
            DB::statement($sql);
        }
        $conexionUsuarios = DB::connection('usuarios');
        foreach (['usuarios', 'cargos', 'sistemas'] as $tabla) {
            $this->normalizarNombre($tabla, $conexionUsuarios);
        }
        foreach (explode(';', file_get_contents(database_path('esquemas/usuarios.sql'))) as $sql) {
            if (trim($sql) !== '') {
                $conexionUsuarios->statement($sql);
            }
        }
        DB::statement('DROP VIEW IF EXISTS `vw_gestiones_consolidadas`');

        foreach (self::FUENTES as $fuente => $respaldo) {
            $this->normalizarNombre($fuente, DB::connection());
            $this->normalizarNombre($respaldo, DB::connection());
            if (!Schema::hasTable($fuente)) {
                continue;
            }
            if ($fuente === 'gestiones' && Schema::hasColumn($fuente, 'fuente_original')) {
                continue; // Reintento: la tabla nueva ya fue creada.
            }
            if (Schema::hasTable($respaldo)) {
                throw new RuntimeException("Existen simultáneamente {$fuente} y {$respaldo}; se requiere revisión manual.");
            }
            DB::statement("RENAME TABLE `{$fuente}` TO `{$respaldo}`");
        }
        DB::unprepared(file_get_contents(database_path('esquemas/gestiones.sql')));
        DB::statement('CREATE TABLE IF NOT EXISTS `control_gestiones` (
            `id` tinyint unsigned NOT NULL PRIMARY KEY,
            `ultimo_id` bigint unsigned NOT NULL DEFAULT 0,
            `importacion_completa` tinyint(1) NOT NULL DEFAULT 0
        ) ENGINE=InnoDB');
        DB::statement('CREATE TABLE IF NOT EXISTS `registro_identificadores_gestion` (
            `ID_Gestion` bigint unsigned NOT NULL PRIMARY KEY,
            `fuente_original` varchar(40) NOT NULL,
            `id_original` bigint unsigned NOT NULL,
            `anio_archivo` smallint unsigned DEFAULT NULL,
            UNIQUE KEY `origen_original` (`fuente_original`,`id_original`),
            KEY `id_original` (`id_original`), KEY `anio_archivo` (`anio_archivo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci');
        DB::statement('CREATE TABLE IF NOT EXISTS `archivos_anuales_gestiones` (
            `anio` smallint unsigned NOT NULL PRIMARY KEY,
            `cantidad` bigint unsigned NOT NULL,
            `id_usuario` bigint unsigned DEFAULT NULL,
            `fecha_archivado` datetime NOT NULL
        ) ENGINE=InnoDB');
        DB::table('control_gestiones')->insertOrIgnore(['id' => 1]);
        $this->importar();

        // En la transición inicial se separan 2024 y anteriores, no 2025 ni posteriores.
        $anios = DB::table('gestiones')->where('fecha_referencia', '<', '2025-01-01')
            ->selectRaw('YEAR(fecha_referencia) as anio')->distinct()->pluck('anio');
        foreach ($anios as $anio) {
            if (PoliticaArchivoAnual::esArchivable((int) $anio, (int) now()->year)) {
                app(ArchivoAnualGestiones::class)->archivar((int) $anio, null);
            }
        }
    }

    private function importar(): void
    {
        DB::transaction(function (): void {
            $control = DB::table('control_gestiones')->where('id', 1)->lockForUpdate()->first();
            if ($control->importacion_completa) {
                return;
            }
            if (DB::table('gestiones')->exists() || DB::table('registro_identificadores_gestion')->exists()) {
                throw new RuntimeException('La unificación está incompleta y contiene datos no reconocidos. Revise antes de continuar.');
            }
            $columnasDestino = Schema::getColumnListing('gestiones');
            $ultimoId = 0;
            $cantidadEsperada = 0;
            $fuentes = [];
            foreach (self::FUENTES as $fuente => $tabla) {
                if (!Schema::hasTable($tabla)) {
                    continue;
                }
                $llave = $fuente === 'gestiones_historico2024' ? 'ID_GestionH24' : 'ID_Gestion';
                $columnas = Schema::getColumnListing($tabla);
                $desconocidas = array_diff($columnas, $columnasDestino, [$llave]);
                if ($desconocidas || !in_array($llave, $columnas, true)) {
                    throw new RuntimeException("Estructura de {$tabla} no reconocida: ".implode(', ', $desconocidas));
                }
                $consulta = DB::table($tabla);
                if ((clone $consulta)->where($llave, '<', 0)->exists()) {
                    throw new RuntimeException("Hay IDs negativos en {$tabla}.");
                }
                $siguiente = DB::table('information_schema.TABLES')->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
                    ->where('TABLE_NAME', $tabla)->value('AUTO_INCREMENT');
                $ultimoId = max($ultimoId, (int) $consulta->max($llave), max(0, (int) $siguiente - 1));
                $cantidadEsperada += $consulta->count();
                $fuentes[] = [$fuente, $tabla, $llave];
            }
            foreach ($fuentes as [$fuente, $tabla, $llave]) {
                DB::table($tabla)->orderBy($llave)->chunkById(500, function ($filas) use ($fuente, $llave, &$ultimoId): void {
                    foreach ($filas as $fila) {
                        $datos = (array) $fila;
                        $idOriginal = (int) $datos[$llave];
                        $id = $idOriginal;
                        if (DB::table('registro_identificadores_gestion')->where('ID_Gestion', $id)->exists()) {
                            $id = ++$ultimoId;
                        }
                        unset($datos[$llave]);
                        $datos['ID_Gestion'] = $id;
                        $datos['fuente_original'] = $fuente;
                        $datos['id_original'] = $idOriginal;
                        $datos['fecha_referencia'] = $this->fechaReferencia($datos['FechaGestion'] ?? null, $datos['FechaCreate'] ?? null);
                        DB::table('gestiones')->insert($datos);
                        DB::table('registro_identificadores_gestion')->insert([
                            'ID_Gestion' => $id, 'fuente_original' => $fuente, 'id_original' => $idOriginal,
                        ]);
                    }
                }, $llave);
            }
            if (DB::table('gestiones')->count() !== $cantidadEsperada || DB::table('registro_identificadores_gestion')->count() !== $cantidadEsperada) {
                throw new RuntimeException('Los conteos de la unificación no coinciden. Se cancela la importación.');
            }
            DB::table('control_gestiones')->where('id', 1)->update(['ultimo_id' => $ultimoId, 'importacion_completa' => 1]);
        });
    }

    private function fechaReferencia(?string $fechaGestion, ?string $fechaCreacion): ?string
    {
        foreach ([$fechaGestion, $fechaCreacion] as $valor) {
            if ($valor && preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})/', $valor, $partes)
                && (int) $partes[1] >= 1000 && checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
                return substr($valor, 0, 10);
            }
        }
        return null;
    }

    /** Linux distingue mayúsculas en nombres de tablas; Windows normalmente no. */
    private function normalizarNombre(string $tabla, $conexion): void
    {
        $nombres = $conexion->table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', $conexion->getDatabaseName())->where('TABLE_TYPE', 'BASE TABLE')
            ->whereRaw('LOWER(TABLE_NAME) = ?', [$tabla])->pluck('TABLE_NAME')->all();
        if (count($nombres) > 1) {
            throw new RuntimeException("Hay variantes de mayúsculas de {$tabla}; resuelva las duplicadas antes de migrar.");
        }
        if (count($nombres) === 1 && $nombres[0] !== $tabla) {
            $anterior = $nombres[0];
            if (!preg_match('/^[a-zA-Z0-9_]+$/D', $anterior)) {
                throw new RuntimeException('Nombre de tabla inválido.');
            }
            $modo = (int) $conexion->selectOne('SELECT @@lower_case_table_names AS modo')->modo;
            if ($modo === 0) {
                $conexion->statement("RENAME TABLE `{$anterior}` TO `{$tabla}`");
            }
        }
    }
}
