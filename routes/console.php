<?php

use App\Servicios\Gestiones\PoliticaArchivoAnual;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

Artisan::command('gestiones:verificar', function (): int {
    app(\App\Servicios\Gestiones\PrepararBaseGestiones::class)->verificarCompatibilidad();
    $control = DB::table('control_gestiones')->where('id',1)->first();
    if (!$control?->importacion_completa) {
        $this->error('La unificación no está completa.');
        return 1;
    }
    $problemas = 0;
    $tablas = [null => 'gestiones'];
    foreach (DB::table('archivos_anuales_gestiones')->orderBy('anio')->get() as $archivo) {
        $tablas[(int) $archivo->anio] = PoliticaArchivoAnual::tabla((int) $archivo->anio);
    }
    $total = 0;
    foreach ($tablas as $anio => $tabla) {
        if (!Schema::hasTable($tabla)) {
            $this->error('Falta la tabla '.$tabla);
            $problemas++;
            continue;
        }
        $cantidad = DB::table($tabla)->count();
        $total += $cantidad;
        $referencias = DB::table('registro_identificadores_gestion')->where('anio_archivo',$anio === '' ? null : $anio);
        $faltan = (clone $referencias)->whereNotIn('ID_Gestion',DB::table($tabla)->select('ID_Gestion'))->count();
        $sinReferencia = DB::table($tabla)->whereNotIn('ID_Gestion',(clone $referencias)->select('ID_Gestion'))->count();
        $this->line("{$tabla}: {$cantidad} registros, {$faltan} faltantes, {$sinReferencia} sin referencia.");
        $problemas += $faltan + $sinReferencia;
        foreach (['id_domicilio_gestion','id_domicilio_solicitante'] as $campo) {
            $sinDomicilio = DB::table($tabla.' as g')->leftJoin('domicilios as d','g.'.$campo,'=','d.id_domicilio')->whereNotNull('g.'.$campo)->whereNull('d.id_domicilio')->count();
            if ($sinDomicilio) { $problemas += $sinDomicilio; $this->error("{$tabla}: {$sinDomicilio} referencias de domicilio inexistentes."); }
        }
        if ($anio !== '') {
            $esperados = (int) DB::table('archivos_anuales_gestiones')->where('anio',$anio)->value('cantidad');
            if ($cantidad !== $esperados) {$problemas++; $this->error('No coincide el conteo del archivo anual.');}
        }
    }
    $mapeados = DB::table('registro_identificadores_gestion')->count();
    $maximo = (int) DB::table('registro_identificadores_gestion')->max('ID_Gestion');
    $this->info("Total: {$total}; folios registrados: {$mapeados}; último folio reservado: {$control->ultimo_id}.");
    $this->line('Equivalencias de ID por colisiones: '.DB::table('registro_identificadores_gestion')->whereColumn('ID_Gestion','!=','id_original')->count());
    $this->line('Gestiones operativas sin fecha de referencia: '.DB::table('gestiones')->whereNull('fecha_referencia')->count());
    $this->line('Referencias de adjuntos ambiguas: '.DB::table('archivos_gestion')->where('estado_relacion','ambigua')->count());
    if ($total !== $mapeados || $maximo > (int) $control->ultimo_id || $problemas) {
        $this->error('Se encontraron inconsistencias. No archive hasta revisarlas.');
        return 1;
    }
    $this->info('Verificación de conteos y referencias completada sin inconsistencias detectadas.');
    return 0;
})->purpose('Verifica los conteos y folios de gestiones sin modificar datos.');
