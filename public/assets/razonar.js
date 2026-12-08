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

    async function solicitarLibro(d) {
        estado('Registrando solicitud de conocimiento…');
        try {
            const r = await fetch('/api/v1/razonar/solicitar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify({ peticion: d.peticion || '', objeto: d.brief?.objeto || '', temas: d.temas || [] }),
            });
            const datos = await r.json().catch(() => ({}));
            if (!r.ok || !datos.ok) {
                estado(datos?.error?.mensaje || 'No se pudo registrar la solicitud.', true);
                return;
            }
            estado(datos.datos.mensaje);
        } catch (e) {
            estado('Error de red al registrar la solicitud.', true);
        }
    }

    function renderizarAprendizaje(d) {
        const cont = $('razonar-resultado');
        limpiar(cont);
        const caja = bloque(d.titulo || 'Necesito aprender');
        caja.classList.add('razonar-aprendizaje');

        const mensaje = document.createElement('p');
        mensaje.className = 'razonar-sub';
        mensaje.textContent = d.mensaje || '';
        caja.append(mensaje);

        const hTemas = document.createElement('h3');
        hTemas.textContent = 'Lo que necesitaría aprender';
        const ul = document.createElement('ul');
        ul.className = 'razonar-pasos';
        for (const tema of d.temas || []) {
            const li = document.createElement('li');
            li.textContent = tema;
            ul.append(li);
        }
        caja.append(hTemas, ul);

        if (d.orientacion_externa) {
            const extra = document.createElement('div');
            extra.className = 'razonar-orientacion-externa';
            const titulo = document.createElement('h3');
            titulo.textContent = 'Refuerzo externo' + (d.proveedor_externo ? ': ' + d.proveedor_externo : '');
            const texto = document.createElement('p');
            texto.className = 'razonar-explicacion';
            texto.textContent = d.orientacion_externa;
            extra.append(titulo, texto);
            caja.append(extra);
        }
        if (d.externo_error) {
            const error = document.createElement('p');
            error.className = 'razonar-aviso';
            error.textContent = d.externo_error;
            caja.append(error);
        }

        const acciones = document.createElement('div');
        acciones.className = 'razonar-botones';
        const botonSolicitar = document.createElement('button');
        botonSolicitar.type = 'button';
        botonSolicitar.className = 'boton';
        botonSolicitar.textContent = 'Solicitar que se agregue un libro';
        botonSolicitar.addEventListener('click', () => solicitarLibro(d));
        const subir = document.createElement('a');
        subir.className = 'boton secundario';
        subir.href = '/biblioteca';
        subir.textContent = 'Subir un libro o manual';
        acciones.append(botonSolicitar, subir);
        caja.append(acciones);

        const nota = document.createElement('p');
        nota.className = 'razonar-aviso';
        nota.textContent = 'Cuando el libro esté en tu biblioteca o en el conocimiento compartido, vuelve a pedir el diseño y el razonador usará ese contenido.';
        caja.append(nota);
        cont.append(caja);
    }

    function renderizar(d) {
        if (d.modo === 'aprendizaje') {
            renderizarAprendizaje(d);
            return;
        }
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

        if (d.explicacion) {
            const titulo = d.proveedor_externo && !d.modelo_local
                ? 'Razonamiento externo: ' + d.proveedor_externo
                : 'Explicación del modelo local';
            const extra = bloque(titulo);
            const p = document.createElement('p');
            p.className = 'razonar-explicacion';
            p.textContent = d.explicacion;
            extra.append(p);
            cont.append(extra);
        }
        if (d.explicacion_externa && d.explicacion_externa !== d.explicacion) {
            const extra = bloque('Refuerzo externo: ' + (d.proveedor_externo || 'proveedor'));
            const p = document.createElement('p');
            p.className = 'razonar-explicacion';
            p.textContent = d.explicacion_externa;
            extra.append(p);
            cont.append(extra);
        }
        if (d.externo_error) {
            const error = document.createElement('p');
            error.className = 'razonar-aviso';
            error.textContent = d.externo_error;
            cont.append(error);
        }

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
