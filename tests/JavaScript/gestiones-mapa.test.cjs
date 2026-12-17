const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { runInNewContext } = require('node:vm');
const codigo = readFileSync('public/laura/js/gestiones-mapa.js', 'utf8');

function iniciar({ gps = true, editable = true, latitud = '', longitud = '', leaflet = true } = {}) {
    function campo(value = '') {
        return {
            value, dataset: {}, listeners: {}, hidden: false, disabled: false, textContent: '',
            addEventListener(evento, funcion) { this.listeners[evento] = funcion; },
            emitir(evento) { return this.listeners[evento]?.(); },
            replaceChildren(...opciones) { this.options = opciones; this.value = opciones[0]?.value ?? ''; }
        };
    }
    const elementos = Object.fromEntries(['mapaUbicacion', 'mapaUbicacionEstado', 'latitud', 'longitud', 'mapaUsarGps', 'mapaBuscarDireccion', 'mapaUsarCoordenadas', 'mapaResultados', 'mapaDireccionEncontrada'].map(id => [id, campo()]));
    elementos.mapaUbicacion.dataset = { editable: String(editable), latitud, longitud, geocodificarUrl: '/gestiones/ubicar-direccion' };
    elementos.latitud.value = latitud;
    elementos.longitud.value = longitud;
    const colonia = campo('1');
    colonia.selectedOptions = [{ value: '1', dataset: { nombre: 'Centro', alcaldia: 'Cuauhtémoc' } }];
    const calle = campo('2');
    calle.selectedOptions = [{ textContent: 'Avenida Juárez' }];
    const tipoDomicilio = campo('0');
    const direccionForanea = campo();
    const libre = campo();
    const camposDomicilio = {
        '[data-tipo-domicilio]': tipoDomicilio, '[data-direccion-foranea]': direccionForanea,
        '[data-colonia]': colonia, '[data-calle]': calle, '[data-texto]': libre, '[data-cp]': campo('06050'),
        '[name="numero_exterior_gestion"]': campo('1')
    };
    const domicilio = campo();
    domicilio.querySelector = selector => camposDomicilio[selector];
    const mapa = { listeners: {}, zoom: 11, setView(punto, zoom) { this.centro = punto; this.zoom = zoom; return this; }, getZoom() { return this.zoom; }, on(evento, funcion) { this.listeners[evento] = funcion; }, removeLayer() {}, invalidateSize() {} };
    let marcador;
    let consultaGps;
    const peticiones = [];
    const contexto = {
        document: {
            getElementById: id => elementos[id],
            querySelector: selector => selector === '[data-domicilio="gestion"]' ? domicilio : { content: 'csrf-prueba' }
        },
        navigator: { geolocation: gps ? { getCurrentPosition(exito, error, opciones) { consultaGps = { exito, error, opciones }; } } : undefined },
        fetch(url, opciones) { return new Promise(resolve => peticiones.push({ url, opciones, resolve })); },
        Option: function(nombre, value) { return { textContent: nombre, value }; },
        window: { isSecureContext: true, requestAnimationFrame: fn => fn() }
    };
    if (leaflet) contexto.window.L = contexto.L = {
        map: () => mapa, tileLayer: () => ({ addTo() {} }), latLng: (lat, lng) => ({ lat, lng }),
        marker(punto, opciones) {
            marcador = { punto, opciones, listeners: {}, addTo() { return this; }, on(evento, funcion) { this.listeners[evento] = funcion; }, setLatLng(nuevo) { this.punto = nuevo; } };
            return marcador;
        }
    };
    runInNewContext(codigo, contexto);
    return { elementos, mapa, domicilio, camposDomicilio, peticiones, get marcador() { return marcador; }, get gps() { return consultaGps; } };
}

test('GPS llena coordenadas y permite arrastrar el pin', () => {
    const app = iniciar();
    app.elementos.mapaUsarGps.emitir('click');
    assert.equal(app.elementos.mapaUsarGps.disabled, true);
    assert.equal(app.gps.opciones.enableHighAccuracy, true);
    app.gps.exito({ coords: { latitude: 19.43, longitude: -99.17, accuracy: 12 } });
    assert.equal(app.elementos.latitud.value, '19.4300000');
    assert.equal(app.elementos.longitud.value, '-99.1700000');
    assert.equal(app.marcador.opciones.draggable, true);
    app.marcador.listeners.dragend({ target: { getLatLng: () => ({ lat: 19.44, lng: -99.18 }) } });
    assert.equal(app.elementos.latitud.value, '19.4400000');
});

test('GPS denegado no cambia coordenadas y permite reintentar', () => {
    const app = iniciar({ latitud: '19.43', longitud: '-99.17' });
    app.elementos.mapaUsarGps.emitir('click');
    app.gps.error({ code: 1 });
    assert.match(app.elementos.mapaUbicacionEstado.textContent, /No se autorizó/);
    assert.equal(app.elementos.mapaUsarGps.disabled, false);
    assert.equal(app.elementos.latitud.value, '19.43');
});

test('una respuesta GPS tardía respeta el pin colocado manualmente', () => {
    const app = iniciar();
    app.elementos.mapaUsarGps.emitir('click');
    app.mapa.listeners.click({ latlng: { lat: 20, lng: -100 } });
    app.gps.exito({ coords: { latitude: 19.43, longitude: -99.17, accuracy: 12 } });
    assert.equal(app.elementos.latitud.value, '20.0000000');
});

test('busca dirección del catálogo, permite elegir coincidencia y llena coordenadas', async () => {
    const app = iniciar();
    const pendiente = app.elementos.mapaBuscarDireccion.emitir('click');
    assert.equal(app.peticiones.length, 1);
    assert.equal(JSON.parse(app.peticiones[0].opciones.body).direccion, 'Avenida Juárez 1, Centro, Cuauhtémoc, 06050, Ciudad de México, México');
    app.peticiones[0].resolve({ ok: true, json: async () => ({ resultados: [{ latitud: 19.43, longitud: -99.17, nombre: 'Primera' }, { latitud: 19.44, longitud: -99.18, nombre: 'Segunda' }] }) });
    await pendiente;
    assert.equal(app.elementos.latitud.value, '19.4300000');
    assert.equal(app.elementos.mapaResultados.hidden, false);
    app.elementos.mapaDireccionEncontrada.value = '1';
    app.elementos.mapaDireccionEncontrada.emitir('change');
    assert.equal(app.elementos.latitud.value, '19.4400000');
});

test('busca domicilio foráneo con la dirección manual completa', async () => {
    const app = iniciar();
    app.camposDomicilio['[data-tipo-domicilio]'].value = '1';
    app.camposDomicilio['[data-direccion-foranea]'].value = 'Calle 5 123, Colonia Centro, Puebla, Puebla, 72000';
    const pendiente = app.elementos.mapaBuscarDireccion.emitir('click');
    assert.equal(JSON.parse(app.peticiones[0].opciones.body).direccion, 'Calle 5 123, Colonia Centro, Puebla, Puebla, 72000');
    app.peticiones[0].resolve({ ok: true, json: async () => ({ resultados: [{ latitud: 19.04, longitud: -98.2, nombre: 'Dirección completa' }] }) });
    await pendiente;
    assert.equal(app.elementos.latitud.value, '19.0400000');
});

test('dirección incompleta no consulta y calle libre se usa en la búsqueda', async () => {
    const app = iniciar();
    app.camposDomicilio['[data-calle]'].value = '';
    await app.elementos.mapaBuscarDireccion.emitir('click');
    assert.equal(app.peticiones.length, 0);
    app.camposDomicilio['[data-calle]'].value = 'libre';
    app.camposDomicilio['[data-texto]'].value = 'Calle libre';
    const pendiente = app.elementos.mapaBuscarDireccion.emitir('click');
    assert.match(JSON.parse(app.peticiones[0].opciones.body).direccion, /^Calle libre 1,/);
    app.peticiones[0].resolve({ ok: true, json: async () => ({ resultados: [] }) });
    await pendiente;
    assert.match(app.elementos.mapaUbicacionEstado.textContent, /No se encontró/);
});

test('cambiar la dirección o ajustar el pin descarta una búsqueda pendiente', async () => {
    const app = iniciar();
    const pendiente = app.elementos.mapaBuscarDireccion.emitir('click');
    app.domicilio.emitir('input');
    app.mapa.listeners.click({ latlng: { lat: 20, lng: -100 } });
    app.peticiones[0].resolve({ ok: true, json: async () => ({ resultados: [{ latitud: 19.43, longitud: -99.17, nombre: 'Anterior' }] }) });
    await pendiente;
    assert.equal(app.elementos.latitud.value, '20.0000000');
    assert.equal(app.elementos.mapaBuscarDireccion.disabled, false);
});

test('coordenadas capturadas manualmente actualizan el pin y las vacías lo retiran', () => {
    const app = iniciar();
    app.elementos.latitud.value = '19.4';
    app.elementos.longitud.value = '-99.1';
    app.elementos.longitud.emitir('change');
    assert.equal(app.marcador.punto.lat, 19.4);
    app.elementos.latitud.value = '100';
    app.elementos.latitud.emitir('change');
    assert.match(app.elementos.mapaUbicacionEstado.textContent, /rangos válidos/);
    app.elementos.latitud.value = '';
    app.elementos.latitud.emitir('change');
    assert.match(app.elementos.mapaUbicacionEstado.textContent, /Haz clic/);
});

test('el botón ubicar coordenadas centra y marca la ubicación capturada', () => {
    const app = iniciar();
    app.elementos.latitud.value = '19.4';
    app.elementos.longitud.value = '-99.1';
    app.elementos.mapaUsarCoordenadas.emitir('click');
    assert.equal(app.marcador.punto.lat, 19.4);
    assert.equal(app.mapa.centro.lat, 19.4);
});

test('sin Leaflet permite capturar coordenadas manualmente y muestra el error', () => {
    const app = iniciar({ leaflet: false });
    assert.equal(app.elementos.mapaUsarGps.disabled, true);
    assert.equal(app.elementos.mapaBuscarDireccion.disabled, true);
    assert.match(app.elementos.mapaUbicacionEstado.textContent, /No se pudo cargar/);
});

test('el mapa de consulta conserva un pin sin hacerlo editable', () => {
    const app = iniciar({ editable: false, latitud: '19.43', longitud: '-99.17' });
    assert.equal(app.marcador.opciones.draggable, false);
    assert.equal(app.mapa.listeners.click, undefined);
});
