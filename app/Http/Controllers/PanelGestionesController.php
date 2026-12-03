<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PanelGestionesController extends Controller
{
    public function indice(Request $solicitud)
    {
        $filtros = $solicitud->validate(['desde'=>['nullable','date_format:Y-m-d'],'hasta'=>['nullable','date_format:Y-m-d','after_or_equal:desde']]);
        $fechaDesde = $filtros['desde'] ?? null;
        $fechaHasta = $filtros['hasta'] ?? null;
        $base = DB::table('gestiones');
        if ($fechaDesde) {$base->where('fecha_referencia','>=',$fechaDesde);}
        if ($fechaHasta) {$base->where('fecha_referencia','<=',$fechaHasta);}
        $total = (clone $base)->count();
        $estados = (clone $base)->selectRaw('Estatus estatus, COUNT(*) cantidad')->groupBy('Estatus')->orderBy('Estatus')->get();
        $origenes = (clone $base)->selectRaw('YEAR(fecha_referencia) fuente, COUNT(*) cantidad')->groupBy('fuente')->orderBy('fuente')->get();
        $meses = (clone $base)->selectRaw("DATE_FORMAT(fecha_referencia,'%Y-%m') periodo, COUNT(*) cantidad")->whereNotNull('fecha_referencia')->groupBy('periodo')->orderBy('periodo')->get();
        $areas = (clone $base)->selectRaw('ID_AreaResponsable area_responsable_id, COUNT(*) cantidad')->groupBy('ID_AreaResponsable')->orderByDesc('cantidad')->limit(12)->get();
        $calor = [];
        if ((int) $solicitud->user()->ID_Cargo > 3) {
            $calor = (clone $base)->whereBetween('Latitud',[19.0,20.0])->whereBetween('Longitud',[-100.0,-98.0])
                ->selectRaw('ROUND(Latitud,2) lat, ROUND(Longitud,2) lon, COUNT(*) cantidad')->groupBy('lat','lon')->havingRaw('COUNT(*)>=3')->limit(1500)->get();
        }
        return view('gestiones.panel',compact('total','estados','origenes','meses','areas','calor','fechaDesde','fechaHasta'));
    }
}
