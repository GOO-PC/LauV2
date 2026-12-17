@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@if($editable)
<div class="d-flex flex-wrap gap-2 mb-3">
    <button type="button" id="mapaUsarGps" class="btn btn-outline-primary"><i class="bi bi-crosshair me-1" aria-hidden="true"></i> Usar mi ubicación GPS</button>
    <button type="button" id="mapaBuscarDireccion" class="btn btn-outline-primary">Ubicar dirección</button>
    <button type="button" id="mapaUsarCoordenadas" class="btn btn-outline-primary">Ubicar coordenadas</button>
</div>
<div id="mapaResultados" class="mb-3" hidden>
    <label for="mapaDireccionEncontrada" class="form-label">Coincidencias de la dirección: selecciona la correcta</label>
    <select id="mapaDireccionEncontrada" class="form-select"></select>
</div>
@endif
<div
    id="mapaUbicacion"
    class="mapa-ubicacion"
    data-editable="{{ $editable ? 'true' : 'false' }}"
    data-latitud="{{ $latitud ?? '' }}"
    data-longitud="{{ $longitud ?? '' }}"
    @if($editable) data-geocodificar-url="{{ route('gestiones.geocodificar') }}" @endif
    role="region"
    aria-label="Mapa de ubicación de la gestión">
</div>
<p id="mapaUbicacionEstado" class="small muted mt-2 mb-0" role="status">
    {{ $editable ? 'Haz clic en el mapa o arrastra el pin para seleccionar la ubicación. También puedes escribir las coordenadas.' : 'Mapa de consulta de la ubicación guardada en la gestión.' }}
</p>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('laura/js/gestiones-mapa.js') }}?v=5"></script>
@endpush
