<?php

namespace App\Servicios\Gestiones;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OperacionesGestiones
{
    public function crear(array $datos, int $usuario): int
    {
        $datos = NormalizarCaptura::datos($datos);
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
            $domicilios = app(DomiciliosGestiones::class);
            $ubicacion = $domicilios->obtener($datos, 'gestion', $id);
            if (!$ubicacion) { throw ValidationException::withMessages(['id_colonia_gestion'=>'Captura el domicilio de la gestión.']); }
            $mismo = (bool) ($datos['domicilio_solicitante_mismo'] ?? false);
            $solicitante = $mismo ? $ubicacion : $domicilios->obtener($datos, 'solicitante', $id);
            if (!$solicitante) { throw ValidationException::withMessages(['id_colonia_solicitante'=>'Captura el domicilio del solicitante.']); }
            foreach (['gestion','solicitante'] as $rol) {
                foreach (['id_colonia','id_calle','calle_texto','direccion_foranea','domicilio_foraneo','codigo_postal','numero_exterior','numero_interior'] as $campo) {
                    unset($datos[$campo.'_'.$rol]);
                }
            }
            unset($datos['domicilio_solicitante_mismo']);
            $datos['id_domicilio_gestion'] = $ubicacion;
            $datos['id_domicilio_solicitante'] = $solicitante;
            $datos['Estatus'] = 1;
            $datos['Activo'] = 1;
            DB::table('registro_identificadores_gestion')->insert([
                'ID_Gestion' => $id, 'fuente_original' => 'nueva', 'id_original' => $id,
            ]);
            DB::table('gestiones')->insert($datos);
            DB::table('control_gestiones')->where('id', 1)->update(['ultimo_id' => $id]);
            return $id;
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

    public function registrarSeguimiento(int $id, string $seguimiento, int $usuario): void
    {
        $seguimiento = NormalizarCaptura::texto($seguimiento);
        DB::transaction(function () use ($id, $seguimiento, $usuario): void {
            $this->bloquearControl();
            $gestion = DB::table('gestiones')->where('ID_Gestion', $id)->lockForUpdate()->first();
            abort_if(!$gestion, 404, 'La gestión no está en operación.');
            abort_if((int) $gestion->Estatus >= 3 || (int) $gestion->Activo === 0, 409, 'La gestión no puede actualizarse.');
            DB::table('seguimientos_gestion')->insert([
                'ID_Gestion'=>$id,'texto'=>$seguimiento,'fecha'=>now(),'id_usuario'=>$usuario,'heredado'=>0,
            ]);
            DB::table('gestiones')->where('ID_Gestion', $id)->update(['Estatus' => 2]);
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
