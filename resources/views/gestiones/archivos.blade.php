@extends('layouts.app')
@section('title','Archivo anual')
@section('section','Gestiones · Administración del archivo anual')
@section('content')
<div class="mb-4"><h1 class="h3">Archivo anual de gestiones</h1><p class="muted">El año {{ $anioActual - 1 }} y el año {{ $anioActual }} permanecen en operación. Un año se puede archivar a partir del 1 de enero del segundo año siguiente.</p></div>
<div class="panel-card p-4 mb-4">
    <h2 class="h5">Periodos en operación</h2>
    <p class="small muted">El movimiento copia todos los campos y conserva los folios. Incluye gestiones abiertas y cerradas. Una vez archivado, el periodo queda en solo lectura; realiza y verifica un respaldo antes de continuar.</p>
    @if($sinFecha)<div class="alert alert-warning">{{ $sinFecha }} gestiones sin fecha de referencia válida se conservarán en operación hasta su revisión.</div>@endif
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Año</th><th>Registros</th><th>Disponible desde</th><th>Acción</th></tr></thead><tbody>
    @forelse($anios as $periodo)
        <tr><td>{{ $periodo->anio }}</td><td>{{ number_format($periodo->cantidad) }}</td><td>01/01/{{ $periodo->anio + 2 }}</td><td>
        @if(\App\Servicios\Gestiones\PoliticaArchivoAnual::esArchivable((int)$periodo->anio,$anioActual))
            <form action="{{ route('gestiones.archivar',$periodo->anio) }}" method="POST" onsubmit="return confirm('¿Confirmas mover todas las gestiones de {{ $periodo->anio }} al archivo de solo lectura?')">@csrf
                <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="confirmacion" value="1" id="confirmar-{{ $periodo->anio }}" required><label class="form-check-label small" for="confirmar-{{ $periodo->anio }}">Respaldo verificado</label></div>
                <button class="btn btn-sm btn-primary">Archivar {{ $periodo->anio }}</button>
            </form>
        @else <button type="button" class="btn btn-sm btn-secondary" disabled>Periodo protegido</button>@endif
        </td></tr>
    @empty<tr><td colspan="4" class="muted">No hay periodos con registros.</td></tr>@endforelse
    </tbody></table></div>
</div>
<div class="panel-card p-4"><h2 class="h5">Años archivados</h2><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Año</th><th>Tabla</th><th>Registros</th><th>Fecha de archivo</th><th>Usuario</th><th>Consulta</th></tr></thead><tbody>
    @forelse($archivos as $archivo)<tr><td>{{ $archivo->anio }}</td><td><code>gestiones{{ $archivo->anio }}</code></td><td>{{ number_format($archivo->cantidad) }}</td><td>{{ $archivo->fecha_archivado }}</td><td>{{ $archivo->id_usuario ?? 'Migración inicial' }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('gestiones.indice',['anio'=>$archivo->anio]) }}">Consultar</a></td></tr>
    @empty<tr><td colspan="6" class="muted">Todavía no hay años archivados con registros.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
