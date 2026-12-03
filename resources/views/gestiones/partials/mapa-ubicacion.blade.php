@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

<div
    id="mapaUbicacion"
    class="mapa-ubicacion"
    data-editable="{{ $editable ? 'true' : 'false' }}"
    data-latitud="{{ $latitud ?? '' }}"
    data-longitud="{{ $longitud ?? '' }}"
    role="region"
    aria-label="Mapa de ubicación de la gestión">
</div>
<p id="mapaUbicacionEstado" class="small muted mt-2 mb-0" role="status">
    {{ $editable ? 'Haz clic en el mapa o arrastra el pin para seleccionar la ubicación. También puedes escribir las coordenadas.' : 'Pin de ubicación registrado. El mapa es de consulta.' }}
</p>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('laura/js/gestiones-mapa.js') }}?v=1"></script>
@endpush
