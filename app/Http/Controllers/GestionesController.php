<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarGestion;
use App\Servicios\Gestiones\OperacionesGestiones;
use App\Servicios\Gestiones\PoliticaArchivoAnual;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GestionesController extends Controller
{
    public function indice(Request $solicitud)
    {
        $filtros = $solicitud->validate(['buscar'=>['nullable','string','max:150'],'anio'=>['nullable','integer','between:1000,9998'],'estatus'=>['nullable','integer','min:0']]);
        $anio = isset($filtros['anio']) ? (int) $filtros['anio'] : null;
        $archivos = DB::table('archivos_anuales_gestiones')->orderByDesc('anio')->get();
        $esArchivo = $anio !== null && $archivos->contains(fn ($archivo) => (int) $archivo->anio === $anio);
        $tabla = $esArchivo ? PoliticaArchivoAnual::tabla($anio) : 'gestiones';
        $consulta = DB::table($tabla.' as g')->leftJoin('tiposgestion as t','g.ID_TipoGestion','=','t.ID_TipoGestion')
            ->leftJoin('areasresponsables as a','g.ID_AreaResponsable','=','a.ID_AreaResponsable')
            ->select('g.ID_Gestion','g.Nombre','g.ApellidoP','g.ApellidoM','g.fecha_referencia','g.Estatus','g.Urgencia','g.Activo','t.TipoGestion','a.AreaResponsable');
        if ($anio !== null && !$esArchivo) {
            $consulta->where('g.fecha_referencia','>=',sprintf('%04d-01-01',$anio))->where('g.fecha_referencia','<',sprintf('%04d-01-01',$anio+1));
        }
        $buscar = trim($filtros['buscar'] ?? '');
        if ($buscar !== '') {
            $consulta->where(function ($subconsulta) use ($buscar): void {
                if (ctype_digit($buscar) && strlen($buscar) <= 18) {
                    $subconsulta->orWhere('g.ID_Gestion', $buscar);
                }
                $subconsulta->orWhereRaw("CONCAT_WS(' ',g.Nombre,g.ApellidoP,g.ApellidoM) LIKE ?", ['%'.$buscar.'%'])
                    ->orWhere('g.FSUAC','like','%'.$buscar.'%')->orWhere('g.FCESAC','like','%'.$buscar.'%');
            });
        }
        if (isset($filtros['estatus'])) {
            $consulta->where('g.Estatus', $filtros['estatus']);
        }
        $gestiones = $consulta->orderByDesc('g.ID_Gestion')->paginate(25)->withQueryString();
        $aniosActivos = DB::table('gestiones')->whereNotNull('fecha_referencia')->selectRaw('YEAR(fecha_referencia) anio')->distinct()->orderByDesc('anio')->pluck('anio');
        return view('gestiones.indice', compact('gestiones','anio','archivos','esArchivo','aniosActivos','buscar','filtros'));
    }

    public function nueva()
    {
        return view('gestiones.nueva', $this->opcionesFormulario() + ['registro' => null]);
    }

    public function editar(int $gestion)
    {
        $referencia = DB::table('registro_identificadores_gestion')->where('ID_Gestion', $gestion)->first();
        abort_if(!$referencia, 404);
        abort_if($referencia->anio_archivo !== null, 409, 'El expediente archivado es de solo lectura.');

        $registro = DB::table('gestiones')->where('ID_Gestion', $gestion)->first();
        abort_if(!$registro, 404);
        abort_if((int) $registro->Estatus >= 3 || (int) $registro->Activo === 0, 409, 'La gestión ya no se puede editar.');

        return view('gestiones.nueva', $this->opcionesFormulario() + ['registro' => $registro]);
    }

    public function guardar(GuardarGestion $solicitud, OperacionesGestiones $operaciones)
    {
        $id = $operaciones->crear($solicitud->validated(), (int) $solicitud->user()->getAuthIdentifier());
        return redirect()->route('gestiones.detalle', $id)->with('exito', 'Gestión registrada con folio '.$id.'.');
    }

    public function actualizar(GuardarGestion $solicitud, int $gestion, OperacionesGestiones $operaciones)
    {
        $operaciones->actualizar($gestion, $solicitud->validated());
        return redirect()->route('gestiones.detalle', $gestion)->with('exito', 'Gestión actualizada.');
    }

    public function detalle(int $gestion)
    {
        // El registro compacto permite localizar el folio sin recorrer todos los archivos anuales.
        $referencia = DB::table('registro_identificadores_gestion')->where('ID_Gestion',$gestion)->first();
        abort_if(!$referencia, 404);
        $esArchivo = $referencia->anio_archivo !== null;
        $tabla = $esArchivo ? PoliticaArchivoAnual::tabla((int) $referencia->anio_archivo) : 'gestiones';
        $registro = DB::table($tabla)->where('ID_Gestion', $gestion)->first();
        // Si el archivado coincidió con la lectura, volver a resolver una vez.
        if (!$registro && !$esArchivo) {
            $referencia = DB::table('registro_identificadores_gestion')->where('ID_Gestion',$gestion)->first();
            if ($referencia?->anio_archivo !== null) {
                $esArchivo = true;
                $registro = DB::table(PoliticaArchivoAnual::tabla((int) $referencia->anio_archivo))->where('ID_Gestion',$gestion)->first();
            }
        }
        abort_if(!$registro, 404);
        $adjuntos = collect();
        $adjuntosAmbiguos = false;
        if ($registro->fuente_original !== 'nueva') {
            $cantidadOrigenes = DB::table('registro_identificadores_gestion')->where('id_original',$registro->id_original)->where('fuente_original','!=','nueva')->count();
            $consulta = DB::table('archivos_gestion')->where('ID_Gestion',$registro->id_original)->where('Estatus',1);
            $adjuntosAmbiguos = $cantidadOrigenes > 1 && $consulta->exists();
            if (!$adjuntosAmbiguos) {
                $adjuntos = $consulta->select('Archivo','Fecha')->get();
            }
        }
        return view('gestiones.detalle',compact('registro','esArchivo','adjuntos','adjuntosAmbiguos'));
    }

    private function opcionesFormulario(): array
    {
        return [
            'colonias' => DB::table('cat_colonia')->where('activo','1')->select('idcolonia','nombre')->orderBy('nombre')->get(),
            'tipos' => DB::table('tiposgestion')->where('Activo',1)->where('Estatus',1)->select('ID_TipoGestion','TipoGestion')->orderBy('TipoGestion')->get(),
            'areas' => DB::table('areasresponsables')->where('Activo',1)->where('Estatus',1)->select('ID_AreaResponsable','AreaResponsable')->orderBy('AreaResponsable')->get(),
            'subdirecciones' => DB::table('subdirecciones')->where('Activo',1)->where('Estatus',1)->select('ID_Subdireccion','Subdireccion')->orderBy('Subdireccion')->get(),
        ];
    }

    public function cerrar(int $gestion, OperacionesGestiones $operaciones)
    {
        $operaciones->cerrar($gestion);
        return back()->with('exito','Gestión cerrada.');
    }

    public function seguimiento(Request $solicitud, int $gestion, OperacionesGestiones $operaciones)
    {
        $datos = $solicitud->validate(['seguimiento'=>['required','string','max:10000']]);
        $operaciones->registrarSeguimiento($gestion, $datos['seguimiento']);
        return back()->with('exito','Seguimiento registrado.');
    }
}
