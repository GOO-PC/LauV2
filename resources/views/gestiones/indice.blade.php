@extends('layouts.app')
@section('title','Gestiones')
@section('section','Consulta de gestiones')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h1 class="h3 mb-1">{{ $esArchivo ? 'Gestiones archivadas · '.$anio : 'Gestiones en operación' }}</h1>
    <p class="muted mb-0">{{ $esArchivo ? 'Consulta de solo lectura. Los folios y los datos se conservan.' : 'Consulta unificada de registros históricos y del flujo normal.' }}</p></div>
    <a class="btn btn-primary" href="{{ route('gestiones.nueva') }}"><i class="bi bi-plus-circle"></i> Nueva gestión</a>
</div>
<div class="panel-card p-3 p-md-4">
    <form class="row g-2 mb-4 align-items-end" method="GET">
        <div class="col-md-5"><label class="form-label" for="buscar">Buscar</label><input class="form-control" id="buscar" name="buscar" value="{{ $buscar }}" placeholder="Folio, nombre o SUAC/CESAC"></div>
        <div class="col-md-3"><label class="form-label" for="anio">Año</label><select class="form-select" id="anio" name="anio">
            <option value="">Todos los años en operación</option>
            @foreach($aniosActivos as $periodo)<option value="{{ $periodo }}" @selected($anio===(int)$periodo)>{{ $periodo }} · Operación</option>@endforeach
            @foreach($archivos as $archivo)<option value="{{ $archivo->anio }}" @selected($anio===(int)$archivo->anio)>{{ $archivo->anio }} · Archivo</option>@endforeach
        </select></div>
        <div class="col-md-2"><label class="form-label" for="estatus">Estado</label><select class="form-select" name="estatus" id="estatus"><option value="">Todos</option>@foreach([1=>'Registrada',2=>'Seguimiento',3=>'Cerrada'] as $valor=>$etiqueta)<option value="{{ $valor }}" @selected((string)($filtros['estatus']??'')===(string)$valor)>{{ $etiqueta }}</option>@endforeach</select></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Consultar</button></div>
    </form>
    <p class="small muted">{{ number_format($gestiones->total()) }} registros encontrados.</p>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Folio</th><th>Nombre</th><th>Fecha</th><th>Tipo</th><th>Área</th><th>Estado</th><th>Urgencia</th><th>Acciones</th></tr></thead>
        <tbody>
        @forelse($gestiones as $gestion)
            <tr><td>{{ $gestion->ID_Gestion }}</td><td>{{ trim($gestion->Nombre.' '.$gestion->ApellidoP.' '.$gestion->ApellidoM) }}</td><td>{{ $gestion->fecha_referencia ?? 'Sin fecha' }}</td><td>{{ $gestion->TipoGestion ?? 'Sin catálogo' }}</td><td>{{ $gestion->AreaResponsable ?? 'Sin catálogo' }}</td>
            <td>@if((int)$gestion->Activo===0) Inactiva · @endif{{ [1=>'Registrada',2=>'Seguimiento',3=>'Cerrada'][(int)$gestion->Estatus] ?? 'Código '.$gestion->Estatus }}</td>
            <td>{{ [0=>'Sin urgencia',1=>'Normal',2=>'Urgente'][(int)$gestion->Urgencia] ?? 'Código '.$gestion->Urgencia }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('gestiones.detalle',$gestion->ID_Gestion) }}">Ver</a></td></tr>
        @empty<tr><td colspan="8" class="text-center text-muted py-5">No se encontraron gestiones.</td></tr>@endforelse
        </tbody>
    </table></div>
    {{ $gestiones->links() }}
</div>
@endsection
