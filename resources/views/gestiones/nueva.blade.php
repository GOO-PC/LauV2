@extends('layouts.app')
@section('title','Nueva gestión')
@section('section','Gestiones · Nueva gestión')
@section('content')
<div class="mb-4"><h1 class="h3">Nueva gestión</h1><p class="muted">La gestión se guardará con un folio único, compartido por todos los años.</p></div>
<form method="POST" action="{{ route('gestiones.guardar') }}" class="panel-card p-4">@csrf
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
  <div class="col-md-6"><label class="form-label" for="latitud">Latitud (opcional)</label><input class="form-control" id="latitud" name="Latitud" type="number" step="0.0000001" min="-90" max="90" value="{{ old('Latitud') }}"></div>
  <div class="col-md-6"><label class="form-label" for="longitud">Longitud (opcional)</label><input class="form-control" id="longitud" name="Longitud" type="number" step="0.0000001" min="-180" max="180" value="{{ old('Longitud') }}"></div>
 </div>
 <div class="mt-4 d-flex justify-content-end gap-2"><a class="btn btn-outline-secondary" href="{{ route('gestiones.indice') }}">Cancelar</a><button class="btn btn-primary" type="submit"><i class="bi bi-check-circle me-1"></i> Guardar gestión</button></div>
</form>
@endsection

@push('scripts')
<script>
(() => {
 const calles = {{ Illuminate\Support\Js::from($callesPorColonia) }};
 const codigos = {{ Illuminate\Support\Js::from($codigosPorColonia) }};
 for (const bloque of document.querySelectorAll('[data-domicilio]')) {
   const colonia=bloque.querySelector('[data-colonia]'), calle=bloque.querySelector('[data-calle]'), cp=bloque.querySelector('[data-cp]'), texto=bloque.querySelector('[data-texto]');
   const actualizar=(inicial=false)=>{
     const calleAnterior=inicial?calle.dataset.anterior:calle.value, cpAnterior=inicial?cp.dataset.anterior:cp.value;
     calle.replaceChildren(new Option('Seleccione o escriba calle libre...',''));
     cp.replaceChildren(new Option('Sin confirmar',''));
     for(const c of calles[colonia.value]||[]) calle.add(new Option(c.nombre,String(c.id_calle)));
     for(const c of codigos[colonia.value]||[]) cp.add(new Option(c.codigo_postal,c.codigo_postal));
     if([...calle.options].some(o=>o.value===calleAnterior)) calle.value=calleAnterior;
     if([...cp.options].some(o=>o.value===cpAnterior)) cp.value=cpAnterior;
     else if(cp.options.length===2) cp.selectedIndex=1;
   };
   colonia.addEventListener('change',()=>actualizar()); calle.addEventListener('change',()=>{if(calle.value) texto.value='';});
   texto.addEventListener('input',()=>{if(texto.value) calle.value='';}); actualizar(true);
 }
 const mismo=document.getElementById('mismo'), contenedor=document.getElementById('domicilio-solicitante');
 const cambiar=()=>{const ocultar=mismo.value==='1';contenedor.hidden=ocultar;for(const campo of contenedor.querySelectorAll('input,select')) campo.disabled=ocultar;};
 mismo.addEventListener('change',cambiar);cambiar();
})();
</script>
@endpush
