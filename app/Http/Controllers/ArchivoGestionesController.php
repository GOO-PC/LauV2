<?php

namespace App\Http\Controllers;

use App\Servicios\Gestiones\ArchivoAnualGestiones;
use App\Servicios\Gestiones\PoliticaArchivoAnual;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArchivoGestionesController extends Controller
{
    public function indice(Request $solicitud)
    {
        abort_unless($solicitud->user()->administraCatalogos('circunscripciones'),403);
        $anioActual = (int) now()->year;
        $anios = DB::table('gestiones')->whereNotNull('fecha_referencia')->selectRaw('YEAR(fecha_referencia) anio, COUNT(*) cantidad')->groupBy('anio')->orderBy('anio')->get();
        $archivos = DB::table('archivos_anuales_gestiones')->orderByDesc('anio')->get();
        $sinFecha = DB::table('gestiones')->whereNull('fecha_referencia')->count();
        return view('gestiones.archivos',compact('anioActual','anios','archivos','sinFecha'));
    }

    public function archivar(Request $solicitud, int $anio, ArchivoAnualGestiones $servicio)
    {
        abort_unless($solicitud->user()->administraCatalogos('circunscripciones'),403);
        abort_unless(PoliticaArchivoAnual::esArchivable($anio,(int) now()->year),403,'El año todavía está en operación.');
        $solicitud->validate(['confirmacion'=>['required','accepted']]);
        $cantidad = $servicio->archivar($anio,(int) $solicitud->user()->getAuthIdentifier());
        return redirect()->route('gestiones.archivos')->with('exito',$cantidad ? "Se archivaron {$cantidad} gestiones de {$anio}." : 'No hay registros pendientes de archivo para ese año.');
    }
}
