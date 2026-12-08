(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const $ = (id) => document.getElementById(id);
    const body = document.body;
    const clave = body.dataset.clave || '';
    const nombre = body.dataset.nombre || 'Mueble';
    let ultimoSpec = null;
    let ultimoPaquete = null;
    let visor = null;

    const mxn = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });

    function estado(mensaje, error = false) {
        const el = $('plantilla-estado');
        if (el) {
            el.textContent = mensaje;
            el.classList.toggle('error', error);
        }
    }

    function limpiar(nodo) {
        while (nodo.firstChild) {
            nodo.removeChild(nodo.firstChild);
        }
    }

    function tabla(cabeceras, filas) {
        const table = document.createElement('table');
        const thead = document.createElement('thead');
        const tr = document.createElement('tr');
        for (const c of cabeceras) {
            const th = document.createElement('th');
            th.textContent = c;
            tr.append(th);
        }
        thead.append(tr);
        table.append(thead);
        const tbody = document.createElement('tbody');
        for (const fila of filas) {
            const trf = document.createElement('tr');
            for (const valor of fila) {
                const td = document.createElement('td');
                td.textContent = valor;
                trf.append(td);
            }
            tbody.append(trf);
        }
        table.append(tbody);
        return table;
    }

    function especificacion() {
        return {
            tipo: 'plantilla',
            plantilla_clave: clave,
            espacio: {
                ancho_mm: Number(body.dataset.ancho),
                alto_mm: Number(body.dataset.alto),
                fondo_mm: Number(body.dataset.fondo),
            },
            materiales: {
                cuerpo: $('material').value,
                fondo: 'mdf-5-blanco',
                canto: 'canto-pvc-1',
            },
            acabado: { clave: $('acabado').value },
            costos: {
                margen: Math.max(0, Math.min(90, Number($('margen').value))) / 100,
                tarifa_hora: 180,
                instalacion_mxn: 850,
                traslado_mxn: 0,
                iva_pct: 16,
                presupuesto_mxn: 0,
            },
        };
    }

    function renderizar(d) {
        const kpis = $('kpis');
        limpiar(kpis);
        const datos = [
            ['Piezas', String(d.metricas.piezas)],
            ['Tableros', String(d.corte.resumen.tableros)],
            ['Merma de tablero', `${d.corte.resumen.desperdicio_pct} %`],
            ['Precio con IVA', mxn.format(d.costos.precio_redondeado_con_iva_mxn)],
        ];
        for (const [etiqueta, valor] of datos) {
            const caja = document.createElement('div');
            caja.className = 'kpi';
            const b = document.createElement('b');
            b.textContent = valor;
            const s = document.createElement('span');
            s.textContent = etiqueta;
            caja.append(b, s);
            kpis.append(caja);
        }

        $('alzado').innerHTML = d.planos.alzado;
        $('alzado').setAttribute('aria-label', `Alzado de ${nombre}`);
        ultimoPaquete = d;
        if (visor) {
            visor.actualizar(d);
        }
        const botonArmado = $('v3d-armado');
        const pistaVisor = $('visor-pista');
        if (botonArmado && d.spec?.ensamble_3d) {
            botonArmado.textContent = 'Armado';
        }
        if (pistaVisor) {
            pistaVisor.textContent = d.spec?.ensamble_3d
                ? 'Vista de ensamble 3D: pasa el cursor o toca una pieza para ver su nombre y medidas.'
                : 'Vista de despiece: pasa el cursor o toca una pieza para ver su nombre y medidas.';
        }

        const paneles = $('paneles');
        limpiar(paneles);
        const hPaneles = document.createElement('h3');
        hPaneles.textContent = 'Despiece';
        paneles.append(hPaneles);
        paneles.append(tabla(
            ['Pieza', 'Material', 'L × A × E (mm)', 'Cant.', 'Canto (mm)'],
            d.paneles.map((p) => [
                p.etiqueta,
                p.material_sku,
                `${p.largo_mm} × ${p.ancho_mm} × ${p.espesor_mm}`,
                String(p.cantidad),
                String(p.cantos_mm),
            ])
        ));

        const corte = $('corte');
        limpiar(corte);
        const hCorte = document.createElement('h3');
        hCorte.textContent = 'Resumen de corte';
        corte.append(hCorte);
        corte.append(tabla(
            ['Tableros', 'Área piezas', 'Área comprada', 'Merma', 'Cortes', 'Sobrantes'],
            [[
                String(d.corte.resumen.tableros),
                `${d.corte.resumen.area_piezas_m2} m²`,
                `${d.corte.resumen.area_tableros_m2} m²`,
                `${d.corte.resumen.desperdicio_pct} %`,
                String(d.corte.resumen.cortes),
                `${d.corte.resumen.sobrantes_m2 ?? 0} m²`,
            ]]
        ));

        const costos = $('costos');
        limpiar(costos);
        const hCostos = document.createElement('h3');
        hCostos.textContent = 'Costos';
        costos.append(hCostos);
        costos.append(tabla(
            ['Partida', 'Importe'],
            d.costos.partidas.map((p) => [p.concepto, mxn.format(p.mxn)])
        ));
        const total = document.createElement('p');
        total.className = 'plantilla-total';
        total.textContent = `Costo directo ${mxn.format(d.costos.costo_directo_mxn)} · Precio con IVA ${mxn.format(d.costos.precio_redondeado_con_iva_mxn)}`;
        costos.append(total);

        $('plantilla-resultado').hidden = false;
    }

    async function calcular(evento) {
        evento.preventDefault();
        const spec = especificacion();
        estado('Calculando despiece, corte y costos…');
        try {
            const respuesta = await fetch('/api/v1/calcular', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(spec),
            });
            const datos = await respuesta.json().catch(() => ({}));
            if (!respuesta.ok || !datos.ok) {
                estado(datos?.error?.mensaje || 'No se pudo calcular la plantilla.', true);
                return;
            }
            ultimoSpec = datos.datos.spec;
            estado('Cálculo listo.');
            renderizar(datos.datos);
        } catch (error) {
            estado('Error de red al calcular la plantilla.', true);
        }
    }

    async function pdf() {
        if (!ultimoSpec) {
            return;
        }
        estado('Generando PDF…');
        try {
            const respuesta = await fetch('/api/v1/pdf', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ spec: ultimoSpec, nombre: `Plantilla ${nombre}`, imagen_3d: visor?.capturar?.('jpeg') || undefined }),
            });
            if (!respuesta.ok) {
                const datos = await respuesta.json().catch(() => ({}));
                estado(datos?.error?.mensaje || 'No se pudo generar el PDF.', true);
                return;
            }
            const blob = await respuesta.blob();
            const enlace = document.createElement('a');
            enlace.href = URL.createObjectURL(blob);
            enlace.download = `tallerabierto-plantilla-${clave}.pdf`;
            enlace.click();
            URL.revokeObjectURL(enlace.href);
            estado('PDF descargado.');
        } catch (error) {
            estado('Error de red al generar el PDF.', true);
        }
    }

    const formulario = $('plantilla-form');
    formulario.addEventListener('submit', calcular);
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
    formulario.requestSubmit();
})();
