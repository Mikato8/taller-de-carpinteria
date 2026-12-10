(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const $ = (id) => document.getElementById(id);
    let ultimo = null;
    let archivoImagen = null;
    let textoOcr = '';
    let ocrIntentado = false;
    let textoVision = '';
    let visionIntentado = false;
    const estadoOcr = (texto) => { const el = $('razonar-ocr-estado'); if (el) el.textContent = texto; };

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

    function renderizarPreguntas(d) {
        const cont = $('razonar-resultado');
        limpiar(cont);
        const caja = bloque(d.titulo || 'Antes de proponer');
        const mensaje = document.createElement('p');
        mensaje.className = 'razonar-sub';
        mensaje.textContent = d.mensaje || '';
        caja.append(mensaje);

        const form = document.createElement('form');
        form.className = 'razonar-preguntas';
        for (const pregunta of d.preguntas || []) {
            const grupo = document.createElement('div');
            grupo.className = 'razonar-pregunta';
            const label = document.createElement('label');
            label.textContent = pregunta.pregunta || pregunta.clave;
            label.htmlFor = 'pregunta-' + pregunta.clave;
            const select = document.createElement('select');
            select.id = 'pregunta-' + pregunta.clave;
            select.name = pregunta.clave;
            select.required = true;
            for (const opcion of pregunta.opciones || []) {
                const opt = document.createElement('option');
                opt.value = opcion.valor;
                opt.textContent = opcion.etiqueta || opcion.valor;
                select.append(opt);
            }
            grupo.append(label, select);
            if (pregunta.ayuda) {
                const ayuda = document.createElement('p');
                ayuda.className = 'proveedor-ayuda';
                ayuda.textContent = pregunta.ayuda;
                grupo.append(ayuda);
            }
            form.append(grupo);
        }

        const acciones = document.createElement('div');
        acciones.className = 'razonar-botones';
        const generar = document.createElement('button');
        generar.type = 'submit';
        generar.className = 'boton';
        generar.textContent = 'Generar propuesta con estos datos';
        const rapida = document.createElement('button');
        rapida.type = 'button';
        rapida.className = 'boton secundario';
        rapida.textContent = 'Propuesta rápida sin preguntas';
        acciones.append(generar, rapida);
        form.append(acciones);
        caja.append(form);
        cont.append(caja);

        form.addEventListener('submit', (evento) => {
            evento.preventDefault();
            const respuestas = {};
            for (const pregunta of d.preguntas || []) {
                const select = document.getElementById('pregunta-' + pregunta.clave);
                if (select) respuestas[pregunta.clave] = select.value;
            }
            enviar(d.peticion || $('peticion').value.trim(), respuestas, false);
        });
        rapida.addEventListener('click', () => enviar(d.peticion || $('peticion').value.trim(), {}, true));
    }

    async function prepararImagen() {
        if (!archivoImagen || ocrIntentado) return textoOcr;
        ocrIntentado = true;
        if (!window.Tesseract) {
            estadoOcr('La imagen se adjuntó, pero el OCR no está disponible.');
            return '';
        }
        estadoOcr('Leyendo texto de la imagen…');
        try {
            const worker = await Tesseract.createWorker('spa', 1, {
                workerPath: '/assets/tesseract/worker.min.js',
                corePath: '/assets/tesseract/tesseract-core-simd.wasm.js',
                langPath: '/assets/tesseract/lang',
                logger: (m) => {
                    if (m.status === 'recognizing text') {
                        estadoOcr('Leyendo texto… ' + Math.round((m.progress || 0) * 100) + '%');
                    }
                },
            });
            await worker.setParameters({ tessedit_pageseg_mode: '1' });
            const resultado = await worker.recognize(archivoImagen);
            await worker.terminate();
            textoOcr = (resultado?.data?.text || '').trim().slice(0, 6000);
            estadoOcr(textoOcr.length >= 10
                ? 'Texto de la imagen leído. Se usará como contexto.'
                : 'No encontré texto claro; usaré tu descripción y la imagen como referencia.');
        } catch (e) {
            estadoOcr('No pude leer la imagen; seguiré con tu descripción.');
        }
        return textoOcr;
    }

    async function prepararVision() {
        if (!archivoImagen || visionIntentado) return textoVision;
        visionIntentado = true;
        try {
            estadoOcr('Analizando la imagen con el modelo de visión local…');
            const datos = new FormData();
            datos.append('imagen', archivoImagen);
            const r = await fetch('/api/v1/razonar/vision', {
                method: 'POST',
                headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
                body: datos,
            });
            const paquete = await r.json().catch(() => ({}));
            if (r.ok && paquete.ok) {
                textoVision = (paquete.datos?.descripcion || '').trim();
                if (textoVision !== '') {
                    estadoOcr('Imagen descrita por el modelo visual. Se usará como contexto.');
                }
            } else {
                estadoOcr('El modelo de visión local no está disponible; usaré el OCR y tu descripción.');
            }
        } catch (e) {
            estadoOcr('No se pudo consultar el modelo visual; seguiré con OCR y tu descripción.');
        }
        return textoVision;
    }

    async function enviar(peticion, respuestas = {}, omitir = false) {
        if (archivoImagen && !ocrIntentado) {
            await prepararImagen();
        }
        if (archivoImagen && !visionIntentado) {
            await prepararVision();
        }
        estado(omitir ? 'Generando propuesta rápida…' : 'Interpretando respuestas y generando piezas…');
        $('razonar-resultado').replaceChildren();
        try {
            const r = await fetch('/api/v1/razonar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ peticion, respuestas, omitir_preguntas: omitir, texto_ocr: textoOcr, contexto_vision: textoVision }),
            });
            const datos = await r.json().catch(() => ({}));
            if (!r.ok || !datos.ok) {
                estado(datos?.error?.mensaje || 'No se pudo razonar la petición.', true);
                return;
            }
            if (datos.datos.modo === 'preguntas') {
                estado('Necesito 2 o 3 datos para no inventar.');
            } else if (datos.datos.modo === 'aprendizaje') {
                estado('No tengo conocimiento suficiente; necesito un libro o manual.');
            } else {
                estado('Propuesta generada. Abre el plano 3D editable para ver el ensamble y el proceso.');
            }
            renderizar(datos.datos);
        } catch (e) {
            estado('Error de red al razonar.', true);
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
        if (d.modo === 'preguntas') {
            renderizarPreguntas(d);
            return;
        }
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

        if ((d.paneles_3d || []).length) {
            const visorCaja = bloque('Vista 3D del ensamble');
            const visor = document.createElement('div');
            visor.id = 'visor-razonar';
            visor.className = 'visor-razonar';
            visor.setAttribute('aria-label', 'Vista 3D del ensamble propuesto');
            visorCaja.append(visor);
            const pista = document.createElement('p');
            pista.className = 'razonar-aviso';
            pista.textContent = 'Así se vería armado. Pasa el cursor o toca una pieza para verla.';
            visorCaja.append(pista);
            cont.append(visorCaja);
            import('./visor3d.js').then((modulo) => {
                const v = modulo.crearVisor(visor);
                if (v) v.actualizar({ paneles: d.paneles_3d, spec: d.spec || { ensamble_3d: true } });
            }).catch(() => {
                pista.textContent = 'La vista 3D no cargó en este navegador; el plano y los pasos siguen disponibles.';
            });
        }

        const botones = document.createElement('div');
        botones.className = 'razonar-botones';
        const crear = document.createElement('button');
        crear.type = 'button';
        crear.className = 'boton';
        crear.textContent = 'Abrir plano 3D editable';
        crear.addEventListener('click', () => guardar(d.definicion));
        const planes = document.createElement('a');
        planes.className = 'boton secundario';
        planes.href = '/plantillas';
        planes.textContent = 'Ver otros planos';
        botones.append(crear, planes);
        const notaPlano = document.createElement('p');
        notaPlano.className = 'razonar-aviso';
        notaPlano.textContent = 'En el editor verás el ensamble 3D (no solo una fila de tablas), podrás ajustar medidas y revisar los pasos de fabricación.';
        principal.append(botones, notaPlano);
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

        if ((d.skill_libros || []).length) {
            const skillCaja = bloque('Skill-libros · material de estudio');
            const intro = document.createElement('p');
            intro.className = 'razonar-sub';
            intro.textContent = 'Fragmentos cortos de tus libros ingeridos; se usan solo para razonar.';
            skillCaja.append(intro);
            const lista = document.createElement('div');
            lista.className = 'razonar-citas';
            for (const s of d.skill_libros) {
                const art = document.createElement('article');
                art.className = 'razonar-cita';
                const b = document.createElement('b');
                b.textContent = s.documento + (s.capitulo ? ' · ' + s.capitulo : '') + (s.pagina ? ' · p. ' + s.pagina : '');
                const p = document.createElement('p');
                p.textContent = s.texto;
                art.append(b, p);
                lista.append(art);
            }
            skillCaja.append(lista);
            cont.append(skillCaja);
        }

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
        await enviar(peticion);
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

    $('razonar-imagen')?.addEventListener('change', (evento) => {
        const file = evento.target.files?.[0];
        if (!file) return;
        if (!/^image\/(png|jpeg|webp)$/.test(file.type)) {
            estadoOcr('Usa PNG, JPG o WebP.', true);
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            estadoOcr('La imagen supera 10 MB.', true);
            return;
        }
        archivoImagen = file;
        textoOcr = '';
        ocrIntentado = false;
        textoVision = '';
        visionIntentado = false;
        const preview = $('razonar-preview');
        const img = $('razonar-preview-img');
        img.src = URL.createObjectURL(file);
        preview.hidden = false;
        estadoOcr('Imagen lista. Se leerá al razonar.');
    });

    $('razonar-form').addEventListener('submit', razonar);
    document.querySelectorAll('.ejemplo').forEach((boton) => {
        boton.addEventListener('click', () => {
            $('peticion').value = boton.dataset.texto || '';
            $('razonar-form').requestSubmit();
        });
    });
})();
