<div class="row g-3 mb-3" data-domicilio="{{ $rol }}">
 <div class="col-12"><label class="form-label" for="tipo_domicilio_{{ $rol }}">Tipo de domicilio *</label>
 <select id="tipo_domicilio_{{ $rol }}" name="domicilio_foraneo_{{ $rol }}" class="form-select" data-tipo-domicilio>
 <option value="0" @selected(old('domicilio_foraneo_'.$rol, '0') == '0')>Miguel Hidalgo · usar catálogos</option>
 <option value="1" @selected(old('domicilio_foraneo_'.$rol) == '1')>Foráneo · capturar dirección manualmente</option>
 </select></div>
 <div class="row g-3" data-domicilio-catalogo>
 <div class="col-md-6"><label class="form-label" for="colonia_{{ $rol }}">Colonia *</label>
 <select id="colonia_{{ $rol }}" name="id_colonia_{{ $rol }}" class="form-select" data-colonia>
 <option value="">Seleccione...</option>
 @foreach($colonias as $c)<option value="{{ $c->id_colonia }}" data-nombre="{{ $c->nombre }}" data-alcaldia="{{ $c->alcaldia ?? '' }}" @selected(old('id_colonia_'.$rol)==$c->id_colonia)>{{ $c->nombre }} · {{ $c->alcaldia ?? 'Alcaldía por confirmar' }}</option>@endforeach
 </select></div>
 <div class="col-md-6"><label class="form-label" for="calle_{{ $rol }}">Calle del catálogo</label>
 <select id="calle_{{ $rol }}" name="id_calle_{{ $rol }}" class="form-select" data-calle data-anterior="{{ old('id_calle_'.$rol) }}" required><option value="">Seleccione...</option><option value="libre">Escriba calle libre...</option></select></div>
 <div class="col-md-6"><label class="form-label" for="texto_{{ $rol }}">Calle no catalogada</label><input id="texto_{{ $rol }}" name="calle_texto_{{ $rol }}" class="form-control" maxlength="255" value="{{ old('calle_texto_'.$rol) }}" data-texto @disabled(old('id_calle_'.$rol) !== 'libre') aria-describedby="ayuda_calle_{{ $rol }}"><div id="ayuda_calle_{{ $rol }}" class="form-text">Se habilita al elegir «Escriba calle libre». Al guardar, la calle quedará vinculada a esta colonia.</div></div>
 <div class="col-md-6"><label class="form-label" for="cp_{{ $rol }}">Código postal</label><select id="cp_{{ $rol }}" name="codigo_postal_{{ $rol }}" class="form-select" data-cp data-anterior="{{ old('codigo_postal_'.$rol) }}"><option value="">Sin confirmar</option></select></div>
 <div class="col-md-6"><label class="form-label" for="ext_{{ $rol }}">Número exterior</label><input id="ext_{{ $rol }}" name="numero_exterior_{{ $rol }}" class="form-control" maxlength="100" value="{{ old('numero_exterior_'.$rol) }}"></div>
 <div class="col-md-6"><label class="form-label" for="int_{{ $rol }}">Número interior</label><input id="int_{{ $rol }}" name="numero_interior_{{ $rol }}" class="form-control" maxlength="100" value="{{ old('numero_interior_'.$rol) }}"></div>
 </div>
 <div class="col-12" data-domicilio-foraneo hidden>
  <label class="form-label" for="direccion_foranea_{{ $rol }}">Dirección completa *</label>
  <textarea id="direccion_foranea_{{ $rol }}" name="direccion_foranea_{{ $rol }}" class="form-control" rows="3" maxlength="255" data-direccion-foranea aria-describedby="ayuda_foranea_{{ $rol }}">{{ old('direccion_foranea_'.$rol) }}</textarea>
  <div id="ayuda_foranea_{{ $rol }}" class="form-text">Escribe calle y número, colonia, alcaldía o municipio, estado y código postal. No se consultarán ni modificarán catálogos.</div>
 </div>
</div>
