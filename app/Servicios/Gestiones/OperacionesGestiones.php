<?php

namespace App\Servicios\Gestiones;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OperacionesGestiones
{
    private const CAMPOS_EDITABLES = [
        'Nombre', 'ApellidoP', 'ApellidoM', 'Calle', 'Exterior', 'Interior', 'ID_Colonia',
        'ID_TipoGestion', 'ID_AreaResponsable', 'ID_Subdireccion', 'Celular', 'Correo',
        'Descripcion', 'Urgencia', 'FechaGestion', 'FSUAC', 'FCESAC', 'Latitud', 'Longitud',
    ];

    public function crear(array $datos, int $usuario): int
    {
        return DB::transaction(function () use ($datos, $usuario): int {
            $control = $this->bloquearControl();
            $fecha = $datos['FechaGestion'];
            // No se puede reabrir un año archivado creando una gestión retroactiva.
            $this->validarFechaOperativa($fecha);
            $id = (int) $control->ultimo_id + 1;
            $datos['ID_Gestion'] = $id;
            $datos['ID_Usuario'] = $usuario;
            $datos['fuente_original'] = 'nueva';
            $datos['id_original'] = $id;
            $datos['fecha_referencia'] = $fecha;
            $datos['codigo_postal'] = DB::table('cat_colonia')->where('idcolonia', $datos['ID_Colonia'])->value('codigo_postal');
            $datos['Estatus'] = 1;
            $datos['Activo'] = 1;
            DB::table('gestiones')->insert($datos);
            DB::table('registro_identificadores_gestion')->insert([
                'ID_Gestion' => $id, 'fuente_original' => 'nueva', 'id_original' => $id,
            ]);
            DB::table('control_gestiones')->where('id', 1)->update(['ultimo_id' => $id]);
            return $id;
        }, 3);
    }

    public function actualizar(int $id, array $datos): void
    {
        DB::transaction(function () use ($id, $datos): void {
            $this->bloquearControl();
            $referencia = DB::table('registro_identificadores_gestion')
                ->where('ID_Gestion', $id)->lockForUpdate()->first();
            abort_if(!$referencia, 404, 'La gestión no existe.');
            abort_if($referencia->anio_archivo !== null, 409, 'El expediente archivado es de solo lectura.');

            $gestion = DB::table('gestiones')->where('ID_Gestion', $id)->lockForUpdate()->first();
            abort_if(!$gestion, 404, 'La gestión no está en operación.');
            abort_if((int) $gestion->Estatus >= 3 || (int) $gestion->Activo === 0, 409, 'La gestión ya no se puede editar.');

            $fecha = $datos['FechaGestion'];
            $this->validarFechaOperativa($fecha);
            $datos = array_intersect_key($datos, array_flip(self::CAMPOS_EDITABLES));
            $datos['codigo_postal'] = DB::table('cat_colonia')
                ->where('idcolonia', $datos['ID_Colonia'])->value('codigo_postal');
            $datos['fecha_referencia'] = $fecha;

            DB::table('gestiones')->where('ID_Gestion', $id)->update($datos);
        }, 3);
    }

    public function cerrar(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $this->bloquearControl();
            $gestion = DB::table('gestiones')->where('ID_Gestion', $id)->lockForUpdate()->first();
            abort_if(!$gestion, 404, 'La gestión no está en operación.');
            abort_if((int) $gestion->Estatus >= 3 || (int) $gestion->Activo === 0, 409, 'La gestión no puede cerrarse.');
            DB::table('gestiones')->where('ID_Gestion', $id)->update(['Estatus' => 3, 'Urgencia' => 0]);
        }, 3);
    }

    public function registrarSeguimiento(int $id, string $seguimiento): void
    {
        DB::transaction(function () use ($id, $seguimiento): void {
            $this->bloquearControl();
            $gestion = DB::table('gestiones')->where('ID_Gestion', $id)->lockForUpdate()->first();
            abort_if(!$gestion, 404, 'La gestión no está en operación.');
            abort_if((int) $gestion->Estatus >= 3 || (int) $gestion->Activo === 0, 409, 'La gestión no puede actualizarse.');
            $texto = trim((string) $gestion->Seguimiento);
            $nuevo = ($texto === '' ? '' : $texto."\n\n").now()->format('Y-m-d H:i').': '.$seguimiento;
            if (strlen($nuevo) > 65535) {
                throw ValidationException::withMessages(['seguimiento' => 'El seguimiento excede el espacio disponible.']);
            }
            DB::table('gestiones')->where('ID_Gestion', $id)->update(['Seguimiento' => $nuevo, 'Estatus' => 2]);
        }, 3);
    }

    private function bloquearControl(): object
    {
        $control = DB::table('control_gestiones')->where('id', 1)->lockForUpdate()->first();
        if (!$control?->importacion_completa) {
            throw new RuntimeException('La base de gestiones no ha terminado de migrar.');
        }
        return $control;
    }

    private function validarFechaOperativa(string $fecha): void
    {
        $anio = (int) substr($fecha, 0, 4);
        if (PoliticaArchivoAnual::esArchivable($anio, (int) now()->year) || $fecha > now()->toDateString()
            || DB::table('archivos_anuales_gestiones')->where('anio', $anio)->exists()) {
            throw ValidationException::withMessages(['FechaGestion' => 'La fecha debe pertenecer al año actual o al anterior, sin ser futura ni estar archivada.']);
        }
    }
}
