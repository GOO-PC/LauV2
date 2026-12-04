(() => {
    const configuracion = document.getElementById('domiciliosCatalogos');
    if (!configuracion) return;
    const { calles, codigos } = JSON.parse(configuracion.textContent);
    const mismo = document.getElementById('mismo');
    const contenedor = document.getElementById('domicilio-solicitante');
    const habilitadores = [];

    for (const bloque of document.querySelectorAll('[data-domicilio]')) {
        const colonia = bloque.querySelector('[data-colonia]');
        const calle = bloque.querySelector('[data-calle]');
        const cp = bloque.querySelector('[data-cp]');
        const texto = bloque.querySelector('[data-texto]');

        const habilitar = () => {
            const oculto = bloque.dataset.domicilio === 'solicitante' && mismo.value === '1';
            const libre = calle.value === 'libre';
            calle.disabled = oculto || !colonia.value;
            texto.disabled = oculto || !libre;
            texto.required = libre && !oculto;
            if (!libre) texto.value = '';
        };
        habilitadores.push(habilitar);

        const actualizar = (inicial = false) => {
            const calleAnterior = inicial ? calle.dataset.anterior : '';
            const cpAnterior = inicial ? cp.dataset.anterior : '';
            calle.replaceChildren(new Option('Seleccione...', ''), new Option('Escriba calle libre...', 'libre'));
            cp.replaceChildren(new Option('Sin confirmar', ''));
            for (const c of calles[colonia.value] || []) calle.add(new Option(c.nombre.toLocaleUpperCase('es-MX'), String(c.id_calle)));
            for (const c of codigos[colonia.value] || []) cp.add(new Option(c.codigo_postal, c.codigo_postal));
            if ([...calle.options].some(opcion => opcion.value === calleAnterior)) calle.value = calleAnterior;
            if (cpAnterior && [...cp.options].some(opcion => opcion.value === cpAnterior)) cp.value = cpAnterior;
            else if (cp.options.length === 2) cp.selectedIndex = 1;
            habilitar();
        };

        colonia.addEventListener('change', () => actualizar());
        calle.addEventListener('change', habilitar);
        actualizar(true);
    }

    const cambiar = () => {
        const ocultar = mismo.value === '1';
        contenedor.hidden = ocultar;
        for (const campo of contenedor.querySelectorAll('input,select')) campo.disabled = ocultar;
        for (const habilitar of habilitadores) habilitar();
    };
    mismo.addEventListener('change', cambiar);
    cambiar();

    for (const campo of document.querySelectorAll('#formNuevaGestion input:not([type]), #formNuevaGestion input[type="text"], #formNuevaGestion input[type="email"], #formNuevaGestion textarea')) {
        const convertir = () => {
            const inicio = campo.selectionStart;
            const fin = campo.selectionEnd;
            campo.value = campo.value.toLocaleUpperCase('es-MX');
            if (inicio !== null && fin !== null) campo.setSelectionRange(inicio, fin);
        };
        campo.addEventListener('input', convertir);
        convertir();
    }
})();
