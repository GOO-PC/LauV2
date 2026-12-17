@extends('layouts.app')
@section('title','Gestión '.$registro->ID_Gestion)
@section('section','Gestiones · Expediente')
@section('content')
<div class="d-flex justify-content-between flex-wrap align-items-center gap-2 mb-4"><div><h1 class="h3">Gestión #{{ $registro->ID_Gestion }}</h1><p class="muted mb-0">{{ trim($registro->Nombre.' '.$registro->ApellidoP.' '.$registro->ApellidoM) }} · {{ $registro->fecha_referencia ?? 'Fecha sin clasificar' }}</p></div><a class="btn btn-outline-secondary" href="{{ route('gestiones.indice',$esArchivo ? ['anio'=>substr($registro->fecha_referencia,0,4)] : []) }}">Regresar</a></div>
@if($esArchivo)<div class="alert alert-info">Expediente archivado: consulta de solo lectura.</div>@endif
<div class="panel-card p-4 mb-4">
    <h2 class="h5">Descripción y seguimiento</h2><p style="white-space:pre-wrap">{{ $registro->Descripcion ?? 'Sin descripción' }}</p><hr>@forelse($seguimientos as $seguimiento)
    <div class="mb-3"><small class="muted">{{ $seguimiento->heredado ? 'Seguimiento heredado (fecha no desglosada)' : $seguimiento->fecha.' · Usuario #'.$seguimiento->id_usuario }}</small><p style="white-space:pre-wrap">{{ $seguimiento->texto }}</p></div>
    @empty<p>Sin seguimiento registrado.</p>@endforelse
    @if(!$esArchivo && (int)$registro->Estatus<3 && (int)$registro->Activo!==0)
    <form method="POST" action="{{ route('gestiones.seguimiento',$registro->ID_Gestion) }}" class="mb-3">@csrf<label class="form-label" for="seguimiento">Agregar seguimiento</label><textarea id="seguimiento" name="seguimiento" rows="3" maxlength="10000" class="form-control" required>{{ old('seguimiento') }}</textarea><button class="btn btn-primary mt-2">Guardar seguimiento</button></form>
    <form method="POST" action="{{ route('gestiones.cerrar',$registro->ID_Gestion) }}" onsubmit="return confirm('¿Confirmas cerrar esta gestión?')">@csrf<button class="btn btn-outline-primary">Cerrar gestión</button></form>
    @endif
</div>
<div class="panel-card p-4 mb-4"><h2 class="h5">Domicilios del expediente</h2>
 <div class="row g-3">@foreach(['Lugar de la gestión'=>$ubicacion,'Domicilio del solicitante'=>$solicitante] as $titulo=>$domicilio)
 <div class="col-md-6"><h3 class="h6">{{ $titulo }}</h3>@if($domicilio)
 @if(!$domicilio->id_colonia && $domicilio->calle_texto)
  <p>{{ $domicilio->calle_texto }}</p>
 @else
  <p>{{ $domicilio->calle ?? $domicilio->calle_texto ?? 'Calle por confirmar' }} {{ $domicilio->numero_exterior }} @if($domicilio->numero_interior) Int. {{ $domicilio->numero_interior }} @endif<br>{{ $domicilio->colonia ?? 'Colonia por confirmar' }} · {{ $domicilio->codigo_postal ?? 'CP por confirmar' }}<br>{{ $domicilio->alcaldia ?? 'Alcaldía por confirmar' }}</p>
 @endif
 @else<p class="muted">Sin domicilio identificado.</p>@endif</div>@endforeach</div>
</div>
<div class="panel-card p-4 mb-4">
    <h2 class="h5 mb-3">Ubicación en el mapa</h2>
    @include('gestiones.partials.mapa-ubicacion', ['editable' => false, 'latitud' => $registro->Latitud ?? null, 'longitud' => $registro->Longitud ?? null])
</div>
<div class="panel-card p-4 mb-4"><h2 class="h5">Datos completos del expediente</h2><p class="small muted">Se muestran también los campos heredados para conservar la trazabilidad. Los campos no aplicables aparecen vacíos.</p>
    <div class="row g-3">@foreach((array)$registro as $campo=>$valor) @continue(in_array($campo,['Descripcion','datos_geograficos_originales'],true))<div class="col-md-4"><small class="muted">{{ str_replace('_',' ',$campo) }}</small><div class="text-break">{{ $valor === null || $valor === '' ? '—' : $valor }}</div></div>@endforeach</div>
@if($registro->datos_geograficos_originales)<details class="mt-3"><summary>Valores geográficos originales (auditoría)</summary><dl class="row">@foreach(json_decode($registro->datos_geograficos_originales,true) ?? [] as $campo=>$valor)<dt class="col-md-4">{{ $campo }}</dt><dd class="col-md-8">{{ $valor ?? '—' }}</dd>@endforeach</dl></details>@endif
</div>
<div class="panel-card p-4"><h2 class="h5">Referencias de adjuntos heredados</h2>
    @if($adjuntosAmbiguos)<p class="text-warning mb-0">El ID original coincide en más de una tabla antigua. Los adjuntos no se asignan automáticamente para evitar mezclar expedientes; requieren conciliación.</p>
    @elseif($adjuntos->isEmpty())<p class="muted mb-0">Sin referencias identificadas.</p>
    @else <ul class="mb-0">@foreach($adjuntos as $adjunto)<li>{{ $adjunto->Archivo }} · {{ $adjunto->Fecha }}</li>@endforeach</ul>@endif
    <p class="small muted mt-3 mb-0">La descarga y carga física de archivos requiere trasladar y verificar el repositorio de documentos original.</p>
</div>
@endsection
