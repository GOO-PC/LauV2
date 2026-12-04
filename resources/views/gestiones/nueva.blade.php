@extends('layouts.app')
@section('title','Nueva gestión')
@section('section','Gestiones · Nueva gestión')
@section('content')
<div class="mb-4"><h1 class="h3">Nueva gestión</h1><p class="muted">La gestión se guardará con un folio único, compartido por todos los años.</p></div>
<form id="formNuevaGestion" method="POST" action="{{ route('gestiones.guardar') }}" class="panel-card p-4">@csrf
 <h2 class="h5 mb-3">Datos de contacto</h2>
 <div class="row g-3">
  <div class="col-md-4"><label class="form-label" for="nombre">Nombre *</label><input id="nombre" class="form-control" name="Nombre" value="{{ old('Nombre') }}" maxlength="75" required></div>
  <div class="col-md-4"><label class="form-label" for="apellidop">Apellido paterno</label><input id="apellidop" class="form-control" name="ApellidoP" value="{{ old('ApellidoP') }}"></div>
  <div class="col-md-4"><label class="form-label" for="apellidom">Apellido materno</label><input id="apellidom" class="form-control" name="ApellidoM" value="{{ old('ApellidoM') }}"></div>
  <div class="col-md-6"><label class="form-label" for="celular">Teléfono celular</label><input type="tel" id="celular" class="form-control" name="Celular" value="{{ old('Celular') }}"></div>
  <div class="col-md-6"><label class="form-label" for="correo">Correo electrónico</label><input type="email" id="correo" class="form-control" name="Correo" value="{{ old('Correo') }}"></div>
 </div>
 <hr class="my-4"><h2 class="h5 mb-3">Lugar de la gestión</h2>
 @include('gestiones.partes.domicilio',['rol'=>'gestion'])
 <div class="mb-3"><label class="form-label" for="mismo">Domicilio del solicitante</label>
 <select class="form-select" id="mismo" name="domicilio_solicitante_mismo"><option value="1" @selected(old('domicilio_solicitante_mismo','1')=='1')>Es el mismo lugar de la gestión</option><option value="0" @selected(old('domicilio_solicitante_mismo')=='0')>Es otro domicilio</option></select></div>
 <div id="domicilio-solicitante">@include('gestiones.partes.domicilio',['rol'=>'solicitante'])</div>
 <hr class="my-4"><h2 class="h5 mb-3">Seguimiento</h2>
 <div class="row g-3">
  <div class="col-md-6"><label class="form-label" for="tipo">Tipo de gestión *</label><select id="tipo" class="form-select" name="ID_TipoGestion" required><option value="">Seleccione...</option>@foreach($tipos as $t)<option value="{{ $t->ID_TipoGestion }}" @selected(old('ID_TipoGestion')==$t->ID_TipoGestion)>{{ $t->TipoGestion }}</option>@endforeach</select></div>
  <div class="col-md-6"><label class="form-label" for="area">Área responsable *</label><select id="area" class="form-select" name="ID_AreaResponsable" required><option value="">Seleccione...</option>@foreach($areas as $a)<option value="{{ $a->ID_AreaResponsable }}" @selected(old('ID_AreaResponsable')==$a->ID_AreaResponsable)>{{ $a->AreaResponsable }}</option>@endforeach</select></div>
  <div class="col-md-6"><label class="form-label" for="subdir">Subdirección *</label><select id="subdir" class="form-select" name="ID_Subdireccion" required><option value="">Seleccione...</option>@foreach($subdirecciones as $sd)<option value="{{ $sd->ID_Subdireccion }}" @selected(old('ID_Subdireccion')==$sd->ID_Subdireccion)>{{ $sd->Subdireccion }}</option>@endforeach</select></div>
  <div class="col-md-6"><label class="form-label" for="fecha">Fecha de gestión *</label><input id="fecha" type="date" class="form-control" name="FechaGestion" min="{{ now()->subYear()->startOfYear()->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ old('FechaGestion',date('Y-m-d')) }}" required></div>
  <div class="col-md-6"><label class="form-label" for="urgencia">Urgencia *</label><select id="urgencia" name="Urgencia" class="form-select" required><option value="1" @selected(old('Urgencia','1')==='1')>Normal</option><option value="2" @selected(old('Urgencia')==='2')>Urgente</option></select></div>
  <div class="col-12"><label class="form-label" for="descripcion">Descripción *</label><textarea id="descripcion" class="form-control" name="Descripcion" rows="4" required>{{ old('Descripcion') }}</textarea></div>
  <div class="col-md-6"><label class="form-label" for="fsuac">Folio SUAC</label><input class="form-control" id="fsuac" name="FSUAC" value="{{ old('FSUAC') }}"></div>
  <div class="col-md-6"><label class="form-label" for="fcesac">Folio CESAC</label><input class="form-control" id="fcesac" name="FCESAC" value="{{ old('FCESAC') }}"></div>
 </div>
 <hr class="my-4"><h2 class="h5 mb-3">Ubicación en el mapa</h2>
 <p class="muted">Usa el GPS del dispositivo o ubica la dirección del lugar de la gestión. Revisa el pin y, si hace falta, arrástralo hasta el punto correcto.</p>
 <div class="row g-3 mb-3">
  <div class="col-md-6"><label class="form-label" for="latitud">Latitud (opcional)</label><input class="form-control" id="latitud" name="Latitud" type="number" step="0.0000001" min="-90" max="90" value="{{ old('Latitud') }}"></div>
  <div class="col-md-6"><label class="form-label" for="longitud">Longitud (opcional)</label><input class="form-control" id="longitud" name="Longitud" type="number" step="0.0000001" min="-180" max="180" value="{{ old('Longitud') }}"></div>
 </div>
 @include('gestiones.partials.mapa-ubicacion', ['editable' => true, 'latitud' => old('Latitud'), 'longitud' => old('Longitud')])
 <div class="mt-4 d-flex justify-content-end gap-2"><a class="btn btn-outline-secondary" href="{{ route('gestiones.indice') }}">Cancelar</a><button class="btn btn-primary" type="submit"><i class="bi bi-check-circle me-1"></i> Guardar gestión</button></div>
</form>
@endsection

@push('scripts')
<script type="application/json" id="domiciliosCatalogos">{!! Illuminate\Support\Js::encode(['calles' => $callesPorColonia, 'codigos' => $codigosPorColonia]) !!}</script>
<script src="{{ asset('laura/js/gestiones-domicilios.js') }}?v=1"></script>
@endpush
