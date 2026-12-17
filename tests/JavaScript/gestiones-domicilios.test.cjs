const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { runInNewContext } = require('node:vm');
const codigo = readFileSync('public/laura/js/gestiones-domicilios.js', 'utf8');

function campo(value = '') {
    return {
        value, dataset: {}, options: [], disabled: false, required: false, listeners: {},
        selectionStart: null, selectionEnd: null,
        addEventListener(evento, funcion) { this.listeners[evento] = funcion; },
        emitir(evento) { this.listeners[evento]?.(); },
        replaceChildren(...opciones) { this.options = opciones; this.value = opciones[0]?.value || ''; },
        add(opcion) { this.options.push(opcion); },
        set selectedIndex(indice) { this.value = this.options[indice].value; },
        setSelectionRange(inicio, fin) { this.seleccionRestaurada = [inicio, fin]; }
    };
}

function iniciar({ colonia = '1', gestionLibre = false, solicitanteLibre = false, mismoDomicilio = '1' } = {}) {
    const bloques = {};
    const textos = [];
    for (const rol of ['gestion', 'solicitante']) {
        const campos = {
            '[data-tipo-domicilio]': campo('0'),
            '[data-domicilio-catalogo]': { hidden: false },
            '[data-domicilio-foraneo]': { hidden: true },
            '[data-direccion-foranea]': campo(),
            '[data-colonia]': campo(colonia), '[data-calle]': campo(), '[data-cp]': campo(), '[data-texto]': campo()
        };
        const libre = rol === 'gestion' ? gestionLibre : solicitanteLibre;
        campos['[data-calle]'].dataset.anterior = libre ? 'libre' : '';
        campos['[data-cp]'].dataset.anterior = '';
        campos['[data-texto]'].value = libre ? 'calle libre' : '';
        textos.push(campos['[data-texto]'], campos['[data-direccion-foranea]']);
        bloques[rol] = { dataset: { domicilio: rol }, campos, querySelector: selector => campos[selector] };
    }
    const nombre = campo('María Peña');
    nombre.selectionStart = 3;
    nombre.selectionEnd = 3;
    const correo = campo('persona@example.com');
    const descripcion = campo('reparación\nmañana');
    textos.push(nombre, correo, descripcion);
    const mismo = campo(mismoDomicilio);
    const contenedor = { hidden: false, querySelectorAll: () => Object.values(bloques.solicitante.campos) };
    const elementos = {
        mismo, 'domicilio-solicitante': contenedor,
        domiciliosCatalogos: { textContent: JSON.stringify({
            calles: { 1: [{ id_calle: 10, nombre: 'calle uno' }], 2: [{ id_calle: 20, nombre: 'calle dos' }] },
            codigos: { 1: [{ codigo_postal: '11000' }], 2: [{ codigo_postal: '11200' }] }
        }) }
    };
    runInNewContext(codigo, {
        document: { getElementById: id => elementos[id], querySelectorAll: selector => selector === '[data-domicilio]' ? Object.values(bloques) : textos },
        Option: function(texto, value) { return { textContent: texto, value }; }
    });
    return { bloques, mismo, contenedor, nombre, correo, descripcion };
}

test('solo elegir la opción libre habilita y exige escribir la calle', () => {
    const app = iniciar();
    const { '[data-calle]': calle, '[data-texto]': texto } = app.bloques.gestion.campos;
    assert.equal(calle.options[0].value, '');
    assert.equal(calle.options[1].value, 'libre');
    assert.equal(texto.disabled, true);
    calle.value = '10';
    calle.emitir('change');
    assert.equal(texto.disabled, true);
    calle.value = 'libre';
    calle.emitir('change');
    assert.equal(texto.disabled, false);
    assert.equal(texto.required, true);
    texto.value = 'NUEVA';
    calle.value = '10';
    calle.emitir('change');
    assert.equal(texto.disabled, true);
    assert.equal(texto.required, false);
    assert.equal(texto.value, '');
});

test('cambiar colonia recarga sus calles y CP y restablece la selección', () => {
    const app = iniciar({ gestionLibre: true });
    const { '[data-colonia]': colonia, '[data-calle]': calle, '[data-cp]': cp, '[data-texto]': texto } = app.bloques.gestion.campos;
    colonia.value = '2';
    colonia.emitir('change');
    assert.equal(calle.value, '');
    assert.equal(calle.options.length, 3);
    assert.equal(calle.options[2].textContent, 'CALLE DOS');
    assert.equal(cp.value, '11200');
    assert.equal(texto.disabled, true);
    assert.equal(texto.value, '');
});

test('mostrar el domicilio del solicitante respeta el modo libre o catálogo', () => {
    const app = iniciar({ solicitanteLibre: true });
    const { '[data-calle]': calle, '[data-texto]': texto } = app.bloques.solicitante.campos;
    assert.equal(app.contenedor.hidden, true);
    assert.equal(texto.disabled, true);
    assert.equal(texto.value, 'CALLE LIBRE');
    app.mismo.value = '0';
    app.mismo.emitir('change');
    assert.equal(app.contenedor.hidden, false);
    assert.equal(texto.disabled, false);
    calle.value = '10';
    calle.emitir('change');
    app.mismo.value = '1';
    app.mismo.emitir('change');
    app.mismo.value = '0';
    app.mismo.emitir('change');
    assert.equal(texto.disabled, true);
});

test('restaura la calle libre después de una validación fallida', () => {
    const app = iniciar({ gestionLibre: true });
    assert.equal(app.bloques.gestion.campos['[data-calle]'].value, 'libre');
    assert.equal(app.bloques.gestion.campos['[data-texto]'].disabled, false);
    assert.equal(app.bloques.gestion.campos['[data-texto]'].value, 'CALLE LIBRE');
});

test('convierte los textos capturados a mayúsculas conservando acentos, Ñ y renglones', () => {
    const app = iniciar();
    assert.equal(app.nombre.value, 'MARÍA PEÑA');
    assert.equal(app.correo.value, 'PERSONA@EXAMPLE.COM');
    assert.equal(app.descripcion.value, 'REPARACIÓN\nMAÑANA');
    assert.deepEqual(app.nombre.seleccionRestaurada, [3, 3]);
    app.nombre.value = 'niño';
    app.nombre.emitir('input');
    assert.equal(app.nombre.value, 'NIÑO');
});

test('sin colonia seleccionada mantiene deshabilitada la selección de calle', () => {
    const app = iniciar({ colonia: '' });
    assert.equal(app.bloques.gestion.campos['[data-calle]'].disabled, true);
    assert.equal(app.bloques.gestion.campos['[data-texto]'].disabled, true);
});

test('el modo foráneo habilita la dirección manual y desactiva los catálogos', () => {
    const app = iniciar();
    const campos = app.bloques.gestion.campos;
    campos['[data-tipo-domicilio]'].value = '1';
    campos['[data-tipo-domicilio]'].emitir('change');
    assert.equal(campos['[data-domicilio-catalogo]'].hidden, true);
    assert.equal(campos['[data-domicilio-foraneo]'].hidden, false);
    assert.equal(campos['[data-colonia]'].disabled, true);
    assert.equal(campos['[data-direccion-foranea]'].disabled, false);
    assert.equal(campos['[data-direccion-foranea]'].required, true);
    campos['[data-direccion-foranea]'].value = 'Calle 5, Puebla';
    campos['[data-direccion-foranea]'].emitir('input');
    assert.equal(campos['[data-direccion-foranea]'].value, 'CALLE 5, PUEBLA');
});
