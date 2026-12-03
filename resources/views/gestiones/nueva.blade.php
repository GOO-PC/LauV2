@extends('layouts.app')
@php
    $editando = $registro !== null;
    $valor = fn ($campo, $defecto = null) => old($campo, $registro ? ($registro->{$campo} ?? $defecto) : $defecto);
@endphp
@section('title', $editando ? 'Editar gestión '.$registro->ID_Gestion : 'Nueva gestión')
@section('section', $editando ? 'Gestiones · Editar gestión' : 'Gestiones · Nueva gestión')
@section('content')
<div class="mb-4">
    <h1 class="h3">{{ $editando ? 'Editar gestión #'.$registro->ID_Gestion : 'Nueva gestión' }}</h1>
    <p class="muted">{{ $editando ? 'Actualiza los datos del expediente. El folio y el historial de seguimiento se conservan.' : 'La gestión se guardará con un folio único, compartido por todos los años.' }}</p>
</div>
<form method="POST" action="{{ $editando ? route('gestiones.actualizar',$registro->ID_Gestion) : route('gestiones.guardar') }}" class="panel-card p-4">
    @csrf
    @if($editando) @method('PUT') @endif
    <h2 class="h5 mb-3">Datos de contacto</h2>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label" for="nombre">Nombre *</label><input id="nombre" class="form-control" name="Nombre" value="{{ $valor('Nombre') }}" maxlength="75" required></div>
        <div class="col-md-4"><label class="form-label" for="apellidop">Apellido paterno</label><input id="apellidop" class="form-control" name="ApellidoP" value="{{ $valor('ApellidoP') }}"></div>
        <div class="col-md-4"><label class="form-label" for="apellidom">Apellido materno</label><input id="apellidom" class="form-control" name="ApellidoM" value="{{ $valor('ApellidoM') }}"></div>
        <div class="col-md-6"><label class="form-label" for="celular">Teléfono celular</label><input type="tel" id="celular" class="form-control" name="Celular" value="{{ $valor('Celular') }}"></div>
        <div class="col-md-6"><label class="form-label" for="correo">Correo electrónico</label><input type="email" id="correo" class="form-control" name="Correo" value="{{ $valor('Correo') }}"></div>
    </div>

    <hr class="my-4">
    <h2 class="h5 mb-3">Ubicación</h2>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="colonia">Colonia *</label><select id="colonia" class="form-select" name="ID_Colonia" required><option value="">Seleccione...</option>@foreach($colonias as $c)<option value="{{ $c->idcolonia }}" @selected($valor('ID_Colonia')==$c->idcolonia)>{{ $c->nombre }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="calle">Calle *</label><input id="calle" class="form-control" name="Calle" value="{{ $valor('Calle') }}" required></div>
        <div class="col-md-6"><label class="form-label" for="exterior">Número exterior</label><input id="exterior" class="form-control" name="Exterior" value="{{ $valor('Exterior') }}"></div>
        <div class="col-md-6"><label class="form-label" for="interior">Número interior</label><input id="interior" class="form-control" name="Interior" value="{{ $valor('Interior') }}"></div>
        <div class="col-12">
            @include('gestiones.partials.mapa-ubicacion', ['editable' => true, 'latitud' => $valor('Latitud'), 'longitud' => $valor('Longitud')])
        </div>
        <div class="col-md-6"><label class="form-label" for="latitud">Latitud (opcional)</label><input class="form-control" id="latitud" name="Latitud" type="number" step="0.0000001" min="-90" max="90" value="{{ $valor('Latitud') }}"></div>
        <div class="col-md-6"><label class="form-label" for="longitud">Longitud (opcional)</label><input class="form-control" id="longitud" name="Longitud" type="number" step="0.0000001" min="-180" max="180" value="{{ $valor('Longitud') }}"></div>
    </div>

    <hr class="my-4">
    <h2 class="h5 mb-3">Seguimiento</h2>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="tipo">Tipo de gestión *</label><select id="tipo" class="form-select" name="ID_TipoGestion" required><option value="">Seleccione...</option>@foreach($tipos as $t)<option value="{{ $t->ID_TipoGestion }}" @selected($valor('ID_TipoGestion')==$t->ID_TipoGestion)>{{ $t->TipoGestion }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="area">Área responsable *</label><select id="area" class="form-select" name="ID_AreaResponsable" required><option value="">Seleccione...</option>@foreach($areas as $a)<option value="{{ $a->ID_AreaResponsable }}" @selected($valor('ID_AreaResponsable')==$a->ID_AreaResponsable)>{{ $a->AreaResponsable }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="subdir">Subdirección *</label><select id="subdir" class="form-select" name="ID_Subdireccion" required><option value="">Seleccione...</option>@foreach($subdirecciones as $sd)<option value="{{ $sd->ID_Subdireccion }}" @selected($valor('ID_Subdireccion')==$sd->ID_Subdireccion)>{{ $sd->Subdireccion }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="fecha">Fecha de gestión *</label><input id="fecha" type="date" class="form-control" name="FechaGestion" min="{{ now()->subYear()->startOfYear()->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ $valor('FechaGestion',date('Y-m-d')) }}" required></div>
        <div class="col-md-6"><label class="form-label" for="urgencia">Urgencia *</label><select id="urgencia" name="Urgencia" class="form-select" required><option value="1" @selected((string)$valor('Urgencia','1')==='1')>Normal</option><option value="2" @selected((string)$valor('Urgencia')==='2')>Urgente</option></select></div>
        <div class="col-12"><label class="form-label" for="descripcion">Descripción *</label><textarea id="descripcion" class="form-control" name="Descripcion" rows="4" required>{{ $valor('Descripcion') }}</textarea></div>
        <div class="col-md-6"><label class="form-label" for="fsuac">Folio SUAC</label><input class="form-control" id="fsuac" name="FSUAC" value="{{ $valor('FSUAC') }}"></div>
        <div class="col-md-6"><label class="form-label" for="fcesac">Folio CESAC</label><input class="form-control" id="fcesac" name="FCESAC" value="{{ $valor('FCESAC') }}"></div>
    </div>
    <div class="mt-4 d-flex justify-content-end gap-2">
        <a class="btn btn-outline-secondary" href="{{ $editando ? route('gestiones.detalle',$registro->ID_Gestion) : route('gestiones.indice') }}">Cancelar</a>
        <button class="btn btn-primary" type="submit"><i class="bi bi-check-circle me-1"></i> {{ $editando ? 'Guardar cambios' : 'Guardar gestión' }}</button>
    </div>
</form>
@endsection
