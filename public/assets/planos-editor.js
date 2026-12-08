(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const body = document.body;
    const $ = (id) => document.getElementById(id);
    let planId = Number(body.dataset.planId || 0);
    let ultimoSpec = null;
    let ultimoPaquete = null;
    let visor = null;
    let ensambleCargado = null;

    const mxn = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function estado(texto, error = false) {
        const el = $('editor-estado');
        el.textContent = texto;
        el.classList.toggle('error', error);
    }

    function limpiar(nodo) {
        while (nodo.firstChild) nodo.removeChild(nodo.firstChild);
    }

    function tabla(cabeceras, filas) {
        const t = document.createElement('table');
        const thead = document.createElement('thead');
        const tr = document.createElement('tr');
        cabeceras.forEach((c) => { const th = document.createElement('th'); th.textContent = c; tr.append(th); });
        thead.append(tr); t.append(thead);
        const tbody = document.createElement('tbody');
        filas.forEach((fila) => {
            const trf = document.createElement('tr');
            fila.forEach((valor) => { const td = document.createElement('td'); td.textContent = valor; trf.append(td); });
            tbody.append(trf);
        });
        t.append(tbody);
        return t;
    }

    const predeterminado = {
        clave: 'banco-2x4',
        nombre: 'Banco 2×4',
        categoria: 'Taller',
        descripcion: 'Banco de trabajo con medidas ajustables.',
        advertencia: '',
        parametros: [
            { clave: 'ancho', etiqueta: 'Largo', min: 600, max: 1800, default: 1200, paso: 50 },
            { clave: 'alto', etiqueta: 'Alto', min: 400, max: 900, default: 450, paso: 10 },
            { clave: 'fondo', etiqueta: 'Fondo', min: 300, max: 600, default: 400, paso: 10 },
        ],
        piezas: [
            { etiqueta: 'pata', cantidad: '4', largo: 'alto - 18', ancho: '90', espesor: '90', material: 'cuerpo', cantos: '0' },
            { etiqueta: 'tapa', cantidad: '1', largo: 'ancho', ancho: 'fondo', espesor: '18', material: 'cuerpo', cantos: '2 * (ancho + fondo)' },
            { etiqueta: 'travesaño', cantidad: '2', largo: 'ancho - 180', ancho: '90', espesor: '38', material: 'cuerpo', cantos: '0' },
        ],
        pasos: [
            { titulo: 'Cortar', descripcion: 'Corta patas, tapa y travesaños.', minutos: 20 },
            { titulo: 'Armar', descripcion: 'Une las patas y fija la tapa.', minutos: 30 },
        ],
    };

    function filaParametro(p = {}) {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input class="p-clave" type="text" value="${esc(p.clave || '')}" placeholder="ancho" maxlength="30"></td>
            <td><input class="p-etiqueta" type="text" value="${esc(p.etiqueta || '')}" placeholder="Largo" maxlength="80"></td>
            <td><input class="p-min" type="number" value="${esc(p.min ?? 0)}" step="1"></td>
            <td><input class="p-max" type="number" value="${esc(p.max ?? 1000)}" step="1"></td>
            <td><input class="p-default" type="number" value="${esc(p.default ?? 0)}" step="1"></td>
            <td><input class="p-paso" type="number" value="${esc(p.paso ?? 1)}" min="1" step="1"></td>
            <td><button type="button" class="quitar" data-quitar title="Quitar">×</button></td>`;
        return tr;
    }

    function formulaPieza(p, campo) {
        return p[campo] ?? p.formulas?.[campo] ?? '';
    }

    function filaPieza(p = {}) {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input class="z-etiqueta" type="text" value="${esc(p.etiqueta || '')}" placeholder="pata" maxlength="80"></td>
            <td><input class="z-cantidad" type="text" value="${esc(formulaPieza(p, 'cantidad') || '1')}" placeholder="4" size="5"></td>
            <td><input class="z-largo" type="text" value="${esc(formulaPieza(p, 'largo'))}" placeholder="alto - 18"></td>
            <td><input class="z-ancho" type="text" value="${esc(formulaPieza(p, 'ancho'))}" placeholder="90"></td>
            <td><input class="z-espesor" type="text" value="${esc(formulaPieza(p, 'espesor'))}" placeholder="18"></td>
            <td><input class="z-cantos" type="text" value="${esc(formulaPieza(p, 'cantos') || '0')}" placeholder="0"></td>
            <td><select class="z-material">
                <option value="cuerpo"${(p.material || 'cuerpo') === 'cuerpo' ? ' selected' : ''}>Cuerpo</option>
                <option value="fondo"${p.material === 'fondo' ? ' selected' : ''}>Fondo</option>
            </select></td>
            <td><button type="button" class="quitar" data-quitar title="Quitar">×</button></td>`;
        return tr;
    }

    function filaPaso(p = {}) {
        const div = document.createElement('div');
        div.className = 'paso-editor';
        div.innerHTML = `
            <div class="paso-fila">
                <input class="s-titulo" type="text" value="${esc(p.titulo || '')}" placeholder="Cortar piezas" maxlength="160">
                <input class="s-minutos" type="number" value="${esc(p.minutos ?? 15)}" min="1" max="600" step="1">
                <button type="button" class="quitar" data-quitar title="Quitar">×</button>
            </div>
            <textarea class="s-descripcion" rows="2" placeholder="Describe el paso, herramientas y comprobaciones" maxlength="1000">${esc(p.descripcion || '')}</textarea>`;
        return div;
    }

    function llenar(def) {
        ensambleCargado = def?.ensamble?.piezas ? def.ensamble : null;
        $('nombre').value = def.nombre || '';
        $('clave').value = def.clave || '';
        $('categoria').value = def.categoria || 'Taller';
        $('descripcion').value = def.descripcion || '';
        $('advertencia').value = def.advertencia || '';
        const params = $('params'); const piezas = $('piezas'); const pasos = $('pasos');
        limpiar(params); limpiar(piezas); limpiar(pasos);
        (def.parametros || []).forEach((p) => params.append(filaParametro(p)));
        (def.piezas || []).forEach((p) => piezas.append(filaPieza(p)));
        (def.pasos || []).forEach((p) => pasos.append(filaPaso(p)));
        pintarPreviewParams(def.parametros || []);
    }

    function leerDefinicion() {
        const parametros = [...document.querySelectorAll('#params tr')].map((tr) => ({
            clave: tr.querySelector('.p-clave').value.trim().toLowerCase().replace(/[^a-z0-9_]/g, ''),
            etiqueta: tr.querySelector('.p-etiqueta').value.trim(),
            min: Number(tr.querySelector('.p-min').value),
            max: Number(tr.querySelector('.p-max').value),
            default: Number(tr.querySelector('.p-default').value),
            paso: Number(tr.querySelector('.p-paso').value) || 1,
        }));
        const piezas = [...document.querySelectorAll('#piezas tr')].map((tr) => ({
            etiqueta: tr.querySelector('.z-etiqueta').value.trim(),
            cantidad: tr.querySelector('.z-cantidad').value.trim(),
            largo: tr.querySelector('.z-largo').value.trim(),
            ancho: tr.querySelector('.z-ancho').value.trim(),
            espesor: tr.querySelector('.z-espesor').value.trim(),
            cantos: tr.querySelector('.z-cantos').value.trim(),
            material: tr.querySelector('.z-material').value,
        }));
        const pasos = [...document.querySelectorAll('#pasos .paso-editor')].map((div) => ({
            titulo: div.querySelector('.s-titulo').value.trim(),
            descripcion: div.querySelector('.s-descripcion').value.trim(),
            minutos: Number(div.querySelector('.s-minutos').value),
        }));
        return {
            clave: $('clave').value.trim().toLowerCase().replace(/[^a-z0-9-]/g, '-'),
            nombre: $('nombre').value.trim(),
            categoria: $('categoria').value.trim(),
            descripcion: $('descripcion').value.trim(),
            advertencia: $('advertencia').value.trim(),
            parametros, piezas, pasos,
            ...(ensambleCargado ? { ensamble: ensambleCargado } : {}),
        };
    }

    function pintarPreviewParams(parametros) {
        const cont = $('preview-params');
        limpiar(cont);
        parametros.forEach((p) => {
            const label = document.createElement('label');
            label.textContent = p.etiqueta || p.clave;
            const input = document.createElement('input');
            input.type = 'number';
            input.min = String(p.min);
            input.max = String(p.max);
            input.step = String(p.paso || 1);
            input.value = String(p.default);
            input.dataset.param = p.clave;
            label.append(input);
            cont.append(label);
        });
    }

    function renderizar(d) {
        const kpis = $('preview-kpis');
        limpiar(kpis);
        [['Piezas', d.metricas.piezas], ['Tableros', d.corte.resumen.tableros], ['Merma', `${d.corte.resumen.desperdicio_pct} %`], ['Costo directo', mxn.format(d.costos.costo_directo_mxn)]]
            .forEach(([etiqueta, valor]) => {
                const caja = document.createElement('div'); caja.className = 'kpi';
                const b = document.createElement('b'); b.textContent = String(valor);
                const s = document.createElement('span'); s.textContent = etiqueta;
                caja.append(b, s); kpis.append(caja);
            });

        $('preview-alzado').innerHTML = d.planos.alzado;
        document.getElementById('visor3d-placeholder')?.remove();
        const pistaVisor = document.getElementById('visor-pista');
        if (pistaVisor) {
            pistaVisor.textContent = d.spec?.ensamble_3d
                ? 'Vista de ensamble 3D: pasa el cursor o toca una pieza para ver su nombre y medidas.'
                : 'Vista de despiece: pasa el cursor o toca una pieza para ver su nombre y medidas.';
        }
        const botonArmado = document.getElementById('v3d-armado');
        if (botonArmado && d.spec?.ensamble_3d) botonArmado.textContent = 'Armado';
        ultimoPaquete = d;
        if (visor) {
            visor.actualizar(d);
        }
        const paneles = $('preview-paneles'); limpiar(paneles);
        const h1 = document.createElement('h3'); h1.textContent = 'Despiece'; paneles.append(h1);
        paneles.append(tabla(['Pieza', 'L × A × E', 'Cant.', 'Material'], d.paneles.map((p) => [p.etiqueta, `${p.largo_mm} × ${p.ancho_mm} × ${p.espesor_mm}`, String(p.cantidad), p.material_sku])));

        const corte = $('preview-corte'); limpiar(corte);
        const h2 = document.createElement('h3'); h2.textContent = 'Corte'; corte.append(h2);
        corte.append(tabla(['Tableros', 'Merma', 'Cortes'], [[String(d.corte.resumen.tableros), `${d.corte.resumen.desperdicio_pct} %`, String(d.corte.resumen.cortes)]]));

        const costos = $('preview-costos'); limpiar(costos);
        const h3 = document.createElement('h3'); h3.textContent = 'Costos'; costos.append(h3);
        costos.append(tabla(['Partida', 'Importe'], d.costos.partidas.map((p) => [p.concepto, mxn.format(p.mxn)])));
        const total = document.createElement('p'); total.className = 'plano-total';
        total.textContent = `Costo directo ${mxn.format(d.costos.costo_directo_mxn)} · Precio con IVA ${mxn.format(d.costos.precio_redondeado_con_iva_mxn)}`;
        costos.append(total);

        const pdf = $('pdf'); pdf.hidden = false;
        ultimoSpec = d.spec;
        $('preview-estado').textContent = 'Cálculo listo.';
        $('preview-estado').classList.remove('error');
    }

    function valoresPreview() {
        const valores = {};
        document.querySelectorAll('#preview-params input[data-param]').forEach((input) => {
            valores[input.dataset.param] = Number(input.value);
        });
        return valores;
    }

    async function probar() {
        const def = leerDefinicion();
        $('preview-estado').textContent = 'Validando y calculando…';
        $('preview-estado').classList.remove('error');
        try {
            const r = await fetch('/api/v1/planes/preview', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ definicion: def, parametros: valoresPreview() }),
            });
            const datos = await r.json().catch(() => ({}));
            if (!r.ok || !datos.ok) {
                $('preview-estado').textContent = datos?.error?.mensaje || 'Revisa los datos del plano.';
                $('preview-estado').classList.add('error');
                return;
            }
            renderizar(datos.datos);
        } catch (e) {
            $('preview-estado').textContent = 'Error de red al probar el plano.';
            $('preview-estado').classList.add('error');
        }
    }

    async function guardar() {
        const def = leerDefinicion();
        estado('Guardando…');
        try {
            const r = await fetch('/api/v1/planes', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify({ id: planId || null, definicion: def, publico: $('publico').checked }),
            });
            const datos = await r.json().catch(() => ({}));
            if (!r.ok || !datos.ok) {
                estado(datos?.error?.mensaje || 'No se pudo guardar el plano.', true);
                return;
            }
            planId = Number(datos.datos.id);
            body.dataset.planId = String(planId);
            const url = new URL(window.location.href);
            url.searchParams.set('id', String(planId));
            history.replaceState(null, '', url);
            estado(`Plano guardado (id ${planId}).`);
        } catch (e) {
            estado('Error de red al guardar.', true);
        }
    }

    async function pdf() {
        if (!ultimoSpec) return;
        try {
            const r = await fetch('/api/v1/pdf', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ spec: ultimoSpec, nombre: planId ? `Plano ${$('nombre').value}` : $('nombre').value, imagen_3d: visor?.capturar?.('jpeg') || undefined }),
            });
            if (!r.ok) { estado('No se pudo generar el PDF.', true); return; }
            const blob = await r.blob();
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = `tallerabierto-plano-${$('clave').value || 'plano'}.pdf`;
            a.click();
            URL.revokeObjectURL(a.href);
        } catch (e) {
            estado('Error de red al generar el PDF.', true);
        }
    }

    function calcularAlAbrir() {
        window.setTimeout(() => {
            if (!document.getElementById('preview-kpis')?.childElementCount) {
                probar();
            }
        }, 250);
    }

    function cargarExistente() {
        if (!planId) { llenar(predeterminado); calcularAlAbrir(); return; }
        fetch(`/api/v1/planes/${planId}`, { headers: { Accept: 'application/json' } })
            .then((r) => r.json())
            .then((datos) => {
                if (!datos.ok) { estado(datos?.error?.mensaje || 'No se pudo cargar el plano.', true); return; }
                $('publico').checked = !!datos.datos.publico;
                llenar(datos.datos.definicion);
                estado('Plano cargado. Calculando vista previa…');
                calcularAlAbrir();
            })
            .catch(() => estado('Error de red al cargar.', true));
    }

    document.addEventListener('click', (e) => {
        const quitar = e.target.closest('[data-quitar]');
        if (quitar) quitar.closest('tr, .paso-editor').remove();
    });
    $('add-param').addEventListener('click', () => $('params').append(filaParametro()));
    $('add-pieza').addEventListener('click', () => $('piezas').append(filaPieza()));
    $('add-paso').addEventListener('click', () => $('pasos').append(filaPaso()));
    $('probar').addEventListener('click', () => { pintarPreviewParams(leerDefinicion().parametros); probar(); });
    $('guardar').addEventListener('click', guardar);
    $('guardar-abajo').addEventListener('click', guardar);
    $('pdf').addEventListener('click', pdf);
    (async () => {
        try {
            const modulo = await import('./visor3d.js');
            visor = modulo.crearVisor($('visor3d'));
            if (visor && ultimoPaquete) visor.actualizar(ultimoPaquete);
        } catch (error) {
            console.warn('Visor 3D no disponible; el plano 2D sigue funcionando.', error);
        }
    })();
    $('v3d-armado')?.addEventListener('click', () => visor?.setExplotado(false));
    $('v3d-explotado')?.addEventListener('click', () => visor?.setExplotado(true));
    $('v3d-frente')?.addEventListener('click', () => visor?.vistaFrente());
    $('v3d-captura')?.addEventListener('click', () => {
        const imagen = visor?.capturar?.();
        if (!imagen) {
            return;
        }
        if (window.VisorImagen?.mostrar) {
            window.VisorImagen.mostrar(imagen);
            return;
        }
        const enlace = document.createElement('a');
        enlace.href = imagen;
        enlace.download = 'tallerabierto-vista-3d.png';
        enlace.click();
    });
    cargarExistente();
})();
