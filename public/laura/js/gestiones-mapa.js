(() => {
    const contenedor = document.getElementById('mapaUbicacion');
    if (!contenedor) return;

    const estado = document.getElementById('mapaUbicacionEstado');
    const editable = contenedor.dataset.editable === 'true';
    const botonGps = document.getElementById('mapaUsarGps');
    const botonDireccion = document.getElementById('mapaBuscarDireccion');
    const botonCoordenadas = document.getElementById('mapaUsarCoordenadas');
    if (!window.L) {
        estado.textContent = editable
            ? 'No se pudo cargar el mapa. Puedes ingresar las coordenadas manualmente.'
            : 'No se pudo cargar el mapa. Revisa la conexión y vuelve a cargar la página.';
        if (botonGps) botonGps.disabled = true;
        if (botonDireccion) botonDireccion.disabled = true;
        if (botonCoordenadas) botonCoordenadas.disabled = true;
        return;
    }

    const latitudInput = editable ? document.getElementById('latitud') : null;
    const longitudInput = editable ? document.getElementById('longitud') : null;
    const latitudInicial = contenedor.dataset.latitud.trim();
    const longitudInicial = contenedor.dataset.longitud.trim();
    const tienePin = latitudInicial !== '' && longitudInicial !== ''
        && coordenadasValidas(Number(latitudInicial), Number(longitudInicial));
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
    let revision = 0;

    function coordenadasValidas(lat, lng) {
        return Number.isFinite(lat) && lat >= -90 && lat <= 90
            && Number.isFinite(lng) && lng >= -180 && lng <= 180;
    }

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
        revision++;
        latitudInput.value = punto.lat.toFixed(7);
        longitudInput.value = punto.lng.toFixed(7);
        colocarMarcador(punto);
        if (centrar) mapa.setView(punto, Math.max(mapa.getZoom(), 16));
        estado.textContent = `Ubicación seleccionada: ${latitudInput.value}, ${longitudInput.value}.`;
    }

    if (tienePin) colocarMarcador(centroInicial);
    if (!editable) {
        estado.textContent = tienePin
            ? 'Pin de ubicación registrado. El mapa es de consulta.'
            : 'Esta gestión no tiene coordenadas válidas registradas. Se muestra un mapa de referencia sin pin.';
    }

    if (editable) {
        mapa.on('click', evento => guardarCoordenadas(evento.latlng));

        const actualizarDesdeCampos = () => {
            revision++;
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
            if (!coordenadasValidas(lat, lng)) {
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
        botonCoordenadas?.addEventListener('click', actualizarDesdeCampos);

        // Invalidar respuestas pendientes en cuanto el usuario escriba coordenadas.
        latitudInput.addEventListener('input', () => revision++);
        longitudInput.addEventListener('input', () => revision++);

        botonGps?.addEventListener('click', () => {
            const actual = ++revision;
            if (!window.isSecureContext || !navigator.geolocation) {
                estado.textContent = 'El GPS requiere HTTPS o localhost y un navegador con acceso a la ubicación. Puedes usar la dirección o marcar el mapa.';
                return;
            }

            botonGps.disabled = true;
            estado.textContent = 'Obteniendo la ubicación del dispositivo… Acepta el permiso de ubicación del navegador.';
            navigator.geolocation.getCurrentPosition(posicion => {
                botonGps.disabled = false;
                if (actual !== revision) return;
                const { latitude, longitude, accuracy } = posicion.coords;
                if (!coordenadasValidas(latitude, longitude)) {
                    estado.textContent = 'El dispositivo no devolvió coordenadas válidas. Intenta de nuevo o marca el mapa.';
                    return;
                }
                guardarCoordenadas(L.latLng(latitude, longitude));
                estado.textContent = `Ubicación GPS seleccionada (precisión aproximada: ${Math.round(accuracy)} m). Revisa el pin y ajústalo si hace falta.`;
            }, error => {
                botonGps.disabled = false;
                if (actual !== revision) return;
                const mensajes = {
                    1: 'No se autorizó el acceso a la ubicación. Habilita el permiso del navegador o usa la dirección o el mapa.',
                    2: 'El dispositivo no pudo determinar su ubicación. Comprueba que la ubicación esté activada o usa la dirección o el mapa.',
                    3: 'Se agotó el tiempo para obtener la ubicación. Intenta de nuevo o usa la dirección o el mapa.'
                };
                estado.textContent = mensajes[error.code] || 'No se pudo obtener la ubicación del dispositivo.';
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
        });

        const domicilio = document.querySelector('[data-domicilio="gestion"]');
        const resultadosContenedor = document.getElementById('mapaResultados');
        const resultadosSelect = document.getElementById('mapaDireccionEncontrada');
        let resultados = [];

        function leerDireccion() {
            if (!domicilio) return '';
            if (domicilio.querySelector('[data-tipo-domicilio]')?.value === '1') {
                return domicilio.querySelector('[data-direccion-foranea]').value.trim();
            }
            const colonia = domicilio.querySelector('[data-colonia]').selectedOptions[0];
            const calle = domicilio.querySelector('[data-calle]');
            const calleTexto = calle.value === 'libre'
                ? domicilio.querySelector('[data-texto]').value.trim()
                : (calle.value ? calle.selectedOptions[0].textContent.trim() : '');
            if (!colonia?.value || !calleTexto) return '';
            const exterior = domicilio.querySelector('[name="numero_exterior_gestion"]').value.trim();
            const cp = domicilio.querySelector('[data-cp]').value;
            return [
                [calleTexto, exterior].filter(Boolean).join(' '),
                colonia.dataset.nombre, colonia.dataset.alcaldia, cp, 'Ciudad de México', 'México'
            ].filter(Boolean).join(', ');
        }

        function elegirResultado() {
            const lugar = resultados[Number(resultadosSelect.value)];
            if (!lugar || !coordenadasValidas(lugar.latitud, lugar.longitud)) return;
            guardarCoordenadas(L.latLng(lugar.latitud, lugar.longitud));
            estado.textContent = `Ubicación aproximada de la dirección: ${lugar.nombre}. Revisa el pin y arrástralo si hace falta.`;
        }

        resultadosSelect?.addEventListener('change', elegirResultado);
        domicilio?.addEventListener('input', direccionCambiada);
        domicilio?.addEventListener('change', direccionCambiada);

        function direccionCambiada() {
            revision++;
            if (resultadosContenedor) resultadosContenedor.hidden = true;
            if (marcador) estado.textContent = 'La dirección cambió. Pulsa «Ubicar dirección» para actualizar el pin o conserva la ubicación seleccionada.';
        }

        botonDireccion?.addEventListener('click', async () => {
            const actual = ++revision;
            const direccion = leerDireccion();
            if (!direccion) {
                estado.textContent = 'Selecciona la colonia e indica la calle del lugar de la gestión. Agrega número exterior y código postal para mejorar la búsqueda.';
                return;
            }

            botonDireccion.disabled = true;
            resultadosContenedor.hidden = true;
            estado.textContent = 'Buscando la dirección. La ubicación automática puede ser aproximada; revisa el pin y arrástralo hasta el punto correcto si hace falta.';
            try {
                const respuesta = await fetch(contenedor.dataset.geocodificarUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ direccion })
                });
                const datos = await respuesta.json();
                if (actual !== revision) return;
                if (!respuesta.ok) {
                    estado.textContent = datos.message || 'No se pudo buscar la dirección. Intenta de nuevo.';
                    return;
                }
                resultados = datos.resultados || [];
                if (!resultados.length) {
                    estado.textContent = 'No se encontró la dirección. Revisa calle, número, colonia y código postal, o usa el GPS o marca el mapa.';
                    return;
                }
                resultadosSelect.replaceChildren(...resultados.map((lugar, indice) => new Option(lugar.nombre, String(indice))));
                resultadosContenedor.hidden = resultados.length < 2;
                elegirResultado();
            } catch {
                if (actual === revision) estado.textContent = 'No se pudo consultar la dirección. Comprueba la conexión e intenta de nuevo, o usa el GPS o el mapa.';
            } finally {
                botonDireccion.disabled = false;
            }
        });
    }

    window.requestAnimationFrame(() => mapa.invalidateSize());
})();
