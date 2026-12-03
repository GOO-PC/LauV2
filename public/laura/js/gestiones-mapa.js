(() => {
    const contenedor = document.getElementById('mapaUbicacion');
    if (!contenedor) return;

    const estado = document.getElementById('mapaUbicacionEstado');
    if (!window.L) {
        estado.textContent = 'No se pudo cargar el mapa. Puedes ingresar las coordenadas manualmente.';
        return;
    }

    const editable = contenedor.dataset.editable === 'true';
    const latitudInput = editable ? document.getElementById('latitud') : null;
    const longitudInput = editable ? document.getElementById('longitud') : null;
    const latitudInicial = contenedor.dataset.latitud.trim();
    const longitudInicial = contenedor.dataset.longitud.trim();
    const tienePin = latitudInicial !== '' && longitudInicial !== ''
        && Number.isFinite(Number(latitudInicial)) && Number.isFinite(Number(longitudInicial));
    const centroInicial = tienePin
        ? [Number(latitudInicial), Number(longitudInicial)]
        : [19.43, -99.17];
    const mapa = L.map(contenedor, { scrollWheelZoom: false })
        .setView(centroInicial, tienePin ? 16 : 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(mapa);

    let marcador = null;

    function colocarMarcador(punto) {
        if (!marcador) {
            marcador = L.marker(punto, { draggable: editable }).addTo(mapa);
            if (editable) {
                marcador.on('dragend', evento => guardarCoordenadas(evento.target.getLatLng(), false));
            }
        } else {
            marcador.setLatLng(punto);
        }
    }

    function guardarCoordenadas(punto, centrar = true) {
        latitudInput.value = punto.lat.toFixed(7);
        longitudInput.value = punto.lng.toFixed(7);
        colocarMarcador(punto);
        if (centrar) mapa.setView(punto, Math.max(mapa.getZoom(), 16));
        estado.textContent = `Ubicación seleccionada: ${latitudInput.value}, ${longitudInput.value}.`;
    }

    if (tienePin) colocarMarcador(centroInicial);

    if (editable) {
        mapa.on('click', evento => guardarCoordenadas(evento.latlng));

        const actualizarDesdeCampos = () => {
            const latitud = latitudInput.value.trim();
            const longitud = longitudInput.value.trim();
            if (latitud === '' || longitud === '') {
                if (marcador) {
                    mapa.removeLayer(marcador);
                    marcador = null;
                }
                estado.textContent = 'Haz clic en el mapa o arrastra el pin para seleccionar la ubicación.';
                return;
            }

            const lat = Number(latitud);
            const lng = Number(longitud);
            if (!Number.isFinite(lat) || lat < -90 || lat > 90 || !Number.isFinite(lng) || lng < -180 || lng > 180) {
                estado.textContent = 'Las coordenadas deben estar dentro de los rangos válidos.';
                return;
            }

            const punto = L.latLng(lat, lng);
            colocarMarcador(punto);
            mapa.setView(punto, Math.max(mapa.getZoom(), 16));
            estado.textContent = `Ubicación seleccionada: ${latitud}, ${longitud}.`;
        };

        latitudInput.addEventListener('change', actualizarDesdeCampos);
        longitudInput.addEventListener('change', actualizarDesdeCampos);
    }

    window.requestAnimationFrame(() => mapa.invalidateSize());
})();
