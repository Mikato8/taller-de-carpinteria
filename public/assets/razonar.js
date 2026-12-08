(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const $ = (id) => document.getElementById(id);
    let ultimo = null;

    const estado = (texto, error = false) => {
        const el = $('razonar-estado');
        el.textContent = texto;
        el.classList.toggle('error', error);
    };

    function limpiar(nodo) { while (nodo.firstChild) nodo.removeChild(nodo.firstChild); }

    function tabla(cabeceras, filas) {
        const t = document.createElement('table');
        t.className = 'razonar-tabla';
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

    function bloque(titulo) {
        const caja = document.createElement('section');
        caja.className = 'razonar-caja';
        if (titulo) {
            const h = document.createElement('h2');
            h.textContent = titulo;
            caja.append(h);
        }
        return caja;
    }

    function renderizar(d) {
        const cont = $('razonar-resultado');
        limpiar(cont);

        const principal = bloque(d.titulo);
        const brief = document.createElement('div');
        brief.className = 'razonar-brief';
        [['Tipo', d.brief.tipo], ['Medida', d.brief.medida_texto], ['Edad', d.brief.edad + ' años']].forEach(([k, v]) => {
            const chip = document.createElement('span');
            chip.className = 'razonar-chip';
            chip.textContent = k + ': ' + v;
            brief.append(chip);
        });
        principal.append(brief);

        const hR = document.createElement('h3');
        hR.textContent = 'Cómo lo razoné';
        const ol = document.createElement('ol');
        ol.className = 'razonar-pasos';
        for (const paso of d.razonamiento) {
            const li = document.createElement('li');
            li.textContent = paso;
            ol.append(li);
        }
        principal.append(hR, ol);

        const kpis = document.createElement('div');
        kpis.className = 'razonar-kpis';
        [['Piezas', d.resumen.piezas], ['Paneles', d.resumen.paneles], ['Tableros', d.resumen.tableros], ['Precio con IVA', new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 }).format(d.resumen.precio_con_iva_mxn)]].forEach(([k, v]) => {
            const caja = document.createElement('div');
            const b = document.createElement('b'); b.textContent = String(v);
            const s = document.createElement('span'); s.textContent = k;
            caja.append(b, s); kpis.append(caja);
        });
        principal.append(kpis);

        const hP = document.createElement('h3');
        hP.textContent = 'Componentes generados';
        principal.append(hP);
        principal.append(tabla(['Pieza', 'Cant.', 'Largo', 'Ancho', 'Espesor'], d.paneles.map((p) => [p.etiqueta, String(p.cantidad), p.largo_mm + ' mm', p.ancho_mm + ' mm', p.espesor_mm + ' mm'])));

        const botones = document.createElement('div');
        botones.className = 'razonar-botones';
        const crear = document.createElement('button');
        crear.type = 'button';
        crear.className = 'boton';
        crear.textContent = 'Crear plano editable';
        crear.addEventListener('click', () => guardar(d.definicion));
        const planes = document.createElement('a');
        planes.className = 'boton secundario';
        planes.href = '/plantillas';
        planes.textContent = 'Ver otros planos';
        botones.append(crear, planes);
        principal.append(botones);
        cont.append(principal);

        const pasosCaja = bloque('Pasos propuestos');
        const pasos = document.createElement('ol');
        pasos.className = 'razonar-pasos';
        for (const p of d.definicion.pasos || []) {
            const li = document.createElement('li');
            const b = document.createElement('b'); b.textContent = p.titulo;
            const s = document.createElement('span'); s.textContent = p.descripcion;
            li.append(b, document.createElement('br'), s);
            pasos.append(li);
        }
        pasosCaja.append(pasos);
        cont.append(pasosCaja);

        if ((d.citas || []).length) {
            const citas = bloque('Del conocimiento de los libros');
            const wrap = document.createElement('div');
            wrap.className = 'razonar-citas';
            for (const c of d.citas) {
                const art = document.createElement('article');
                art.className = 'razonar-cita';
                const b = document.createElement('b');
                b.textContent = c.documento + (c.pagina ? ' · p. ' + c.pagina : '');
                const p = document.createElement('p'); p.textContent = c.texto;
                art.append(b, p); wrap.append(art);
            }
            citas.append(wrap);
            cont.append(citas);
        }

        ultimo = d;
    }

    async function razonar(evento) {
        evento.preventDefault();
        const peticion = $('peticion').value.trim();
        if (peticion.length < 8) {
            estado('Describe un poco más: uso, personas o medidas.', true);
            return;
        }
        estado('Interpretando y generando componentes…');
        $('razonar-resultado').replaceChildren();
        try {
            const r = await fetch('/api/v1/razonar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ peticion }),
            });
            const datos = await r.json().catch(() => ({}));
            if (!r.ok || !datos.ok) {
                estado(datos?.error?.mensaje || 'No se pudo razonar la petición.', true);
                return;
            }
            estado('Propuesta generada. Revísala y crea el plano si te sirve.');
            renderizar(datos.datos);
        } catch (e) {
            estado('Error de red al razonar.', true);
        }
    }

    async function guardar(definicion) {
        estado('Guardando plano…');
        try {
            const r = await fetch('/api/v1/razonar/crear', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify({ definicion }),
            });
            if (r.status === 401) {
                window.location.href = '/entrar?volver=' + encodeURIComponent('/razonar');
                return;
            }
            const datos = await r.json().catch(() => ({}));
            if (!r.ok || !datos.ok) {
                estado(datos?.error?.mensaje || 'No se pudo guardar el plano.', true);
                return;
            }
            window.location.href = datos.datos.url;
        } catch (e) {
            estado('Error de red al guardar.', true);
        }
    }

    $('razonar-form').addEventListener('submit', razonar);
    document.querySelectorAll('.ejemplo').forEach((boton) => {
        boton.addEventListener('click', () => {
            $('peticion').value = boton.dataset.texto || '';
            $('razonar-form').requestSubmit();
        });
    });
})();
