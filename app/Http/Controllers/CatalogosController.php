<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogosController extends Controller
{
    public function indice(Request $solicitud, string $recurso)
    {
        abort_unless($solicitud->user()->administraCatalogos('circunscripciones'),403);
        $config = config('laura.catalogos.'.$recurso);
        abort_unless(is_array($config),404);
        $busqueda = trim($solicitud->validate(['buscar'=>['nullable','string','max:150']])['buscar'] ?? '');
        $columnas = $config['columnas'];
        $consulta = DB::table($config['tabla'])->select($columnas);
        if ($busqueda !== '') {
            $consulta->where($config['nombre'],'like','%'.$busqueda.'%');
        }
        $filas = $consulta->orderBy($config['pk'])->paginate(25)->withQueryString();
        return view('catalogos.indice',compact('filas','columnas','recurso','busqueda','config'));
    }
}
