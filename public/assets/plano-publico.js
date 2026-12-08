(() => {
    const body = document.body;
    const $ = (id) => document.getElementById(id);
    const plan = JSON.parse($('plan-data').value || '{}');
    const mxn = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    let ultimoSpec = null;
    let ultimoPaquete = null;
    let visor = null;
    let temporizador = null;

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function limpiar(nodo) { while (nodo.firstChild) nodo.removeChild(nodo.firstChild); }

    function tabla(cabeceras, filas) {
        const t = document.createElement('table');
        const thead = document.createElement('thead'); const tr = document.createElement('tr');
        cabeceras.forEach((c) => { const th = document.createElement('th'); th.textContent = c; tr.append(th); });
        thead.append(tr); t.append(thead);
        const tbody = document.createElement('tbody');
        filas.forEach((fila) => {
            const trf = document.createElement('tr');
            fila.forEach((v) => { const td = document.createElement('td'); td.textContent = v; trf.append(td); });
            tbody.append(trf);
        });
        t.append(tbody); return t;
    }

    function sliders() {
        const cont = $('sliders'); limpiar(cont);
        (plan.parametros || []).forEach((p) => {
            const wrap = document.createElement('div'); wrap.className = 'slider-caja';
            const valor = document.createElement('span'); valor.className = 'slider-valor'; valor.textContent = `${p.default} mm`;
            const label = document.createElement('label'); label.textContent = p.etiqueta || p.clave;
            const input = document.createElement('input');
            input.type = 'range'; input.min = String(p.min); input.max = String(p.max);
            input.step = String(p.paso || 1); input.value = String(p.default);
            input.dataset.param = p.clave;
            input.addEventListener('input', () => {
                valor.textContent = `${input.value} mm`;
                clearTimeout(temporizador);
                temporizador = setTimeout(calcular, 250);
            });
            label.append(valor); wrap.append(label, input); cont.append(wrap);
        });
    }

    function valores() {
        const v = {};
        document.querySelectorAll('#sliders input[data-param]').forEach((i) => { v[i.dataset.param] = Number(i.value); });
        return v;
    }

    function renderizar(d) {
        const kpis = $('preview-kpis'); limpiar(kpis);
        [['Piezas', d.metricas.piezas], ['Tableros', d.corte.resumen.tableros], ['Merma', `${d.corte.resumen.desperdicio_pct} %`], ['Precio con IVA', mxn.format(d.costos.precio_redondeado_con_iva_mxn)]]
            .forEach(([etiqueta, valor]) => {
                const caja = document.createElement('div'); caja.className = 'kpi';
                const b = document.createElement('b'); b.textContent = String(valor);
                const s = document.createElement('span'); s.textContent = etiqueta;
                caja.append(b, s); kpis.append(caja);
            });

        $('preview-alzado').innerHTML = d.planos.alzado;
        ultimoPaquete = d;
        if (visor) {
            visor.actualizar(d);
        }

        const paneles = $('preview-paneles'); limpiar(paneles);
        const h1 = document.createElement('h3'); h1.textContent = 'Despiece'; paneles.append(h1);
        paneles.append(tabla(['Pieza', 'L × A × E (mm)', 'Cant.', 'Material'], d.paneles.map((p) => [p.etiqueta, `${p.largo_mm} × ${p.ancho_mm} × ${p.espesor_mm}`, String(p.cantidad), p.material_sku])));

        const corte = $('preview-corte'); limpiar(corte);
        const h2 = document.createElement('h3'); h2.textContent = 'Corte'; corte.append(h2);
        corte.append(tabla(['Tableros', 'Merma', 'Cortes'], [[String(d.corte.resumen.tableros), `${d.corte.resumen.desperdicio_pct} %`, String(d.corte.resumen.cortes)]]));

        const costos = $('preview-costos'); limpiar(costos);
        const h3 = document.createElement('h3'); h3.textContent = 'Costos'; costos.append(h3);
        costos.append(tabla(['Partida', 'Importe'], d.costos.partidas.map((p) => [p.concepto, mxn.format(p.mxn)])));
        const total = document.createElement('p'); total.className = 'plano-total';
        total.textContent = `Costo directo ${mxn.format(d.costos.costo_directo_mxn)} · Precio con IVA ${mxn.format(d.costos.precio_redondeado_con_iva_mxn)}`;
        costos.append(total);

        const pasos = $('pasos-lista'); limpiar(pasos);
        (d.ensamble.pasos || []).forEach((p) => {
            const li = document.createElement('li');
            const b = document.createElement('b'); b.textContent = p.titulo;
            const s = document.createElement('span'); s.textContent = p.descripcion;
            li.append(b, s); pasos.append(li);
        });

        ultimoSpec = d.spec;
        $('preview-estado').textContent = 'Cálculo actualizado.';
        $('preview-estado').classList.remove('error');
    }

    async function calcular() {
        $('preview-estado').textContent = 'Calculando…';
        try {
            const r = await fetch('/api/v1/planes/preview', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ definicion: plan, parametros: valores() }),
            });
            const datos = await r.json().catch(() => ({}));
            if (!r.ok || !datos.ok) {
                $('preview-estado').textContent = datos?.error?.mensaje || 'No se pudo calcular el plano.';
                $('preview-estado').classList.add('error');
                return;
            }
            renderizar(datos.datos);
        } catch (e) {
            $('preview-estado').textContent = 'Error de red al calcular.';
            $('preview-estado').classList.add('error');
        }
    }

    async function pdf() {
        if (!ultimoSpec) return;
        try {
            const r = await fetch('/api/v1/pdf', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ spec: ultimoSpec, nombre: body.dataset.nombre, imagen_3d: visor?.capturar?.('jpeg') || undefined }),
            });
            if (!r.ok) { $('preview-estado').textContent = 'No se pudo generar el PDF.'; return; }
            const blob = await r.blob();
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = `tallerabierto-${body.dataset.clave}.pdf`;
            a.click();
            URL.revokeObjectURL(a.href);
        } catch (e) {
            $('preview-estado').textContent = 'Error de red al generar el PDF.';
        }
    }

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
    sliders();
    calcular();
})();
