(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const $ = (id) => document.getElementById(id);
    const estado = $('imagen-estado');
    const boton = $('analizar-imagen');
    let archivo = null;
    let urlPreview = null;

    function mensaje(texto, error = false) {
        if (!estado) return;
        estado.textContent = texto;
        estado.classList.toggle('error', error);
    }

    function limpiar(nodo) {
        while (nodo.firstChild) nodo.removeChild(nodo.firstChild);
    }

    function chip(texto, clase = '') {
        const span = document.createElement('span');
        span.className = 'imagen-chip ' + clase;
        span.textContent = texto;
        return span;
    }

    function renderizar(datos) {
        const cont = $('imagen-resultado');
        limpiar(cont);

        const respuesta = document.createElement('p');
        respuesta.className = 'imagen-respuesta';
        respuesta.textContent = datos.respuesta;
        cont.append(respuesta);

        const meta = document.createElement('div');
        meta.className = 'imagen-meta';
        meta.append(chip('Tipo: ' + datos.tipo, 'tipo'));
        for (const m of datos.medidas || []) {
            meta.append(chip(`${m.valor_mm} mm${m.tipo !== 'otro' ? ' · ' + m.tipo : ''}`, m.confianza >= 0.85 ? 'alta' : ''));
        }
        cont.append(meta);

        if ((datos.propuestas || []).length) {
            const h = document.createElement('h4');
            h.textContent = 'Propuestas de planos';
            cont.append(h);
            const grid = document.createElement('div');
            grid.className = 'imagen-propuestas';
            for (const p of datos.propuestas) {
                const a = document.createElement('a');
                a.className = 'imagen-propuesta';
                a.href = '/plantilla?clave=' + encodeURIComponent(p.clave);
                a.target = '_blank';
                a.rel = 'noopener';
                const nombre = document.createElement('b');
                nombre.textContent = p.nombre;
                const detalle = document.createElement('span');
                detalle.textContent = `${p.categoria} · ${p.dimensiones.ancho_mm} × ${p.dimensiones.alto_mm} × ${p.dimensiones.fondo_mm} mm`;
                a.append(nombre, detalle);
                grid.append(a);
            }
            cont.append(grid);
        }

        if ((datos.faltantes || []).length) {
            const h = document.createElement('h4');
            h.textContent = 'Para afinar la propuesta';
            const ul = document.createElement('ul');
            ul.className = 'imagen-faltantes';
            for (const f of datos.faltantes) {
                const li = document.createElement('li');
                li.textContent = f;
                ul.append(li);
            }
            cont.append(h, ul);
        }

        if ((datos.resultados || []).length) {
            const h = document.createElement('h4');
            h.textContent = 'Referencias en los libros';
            cont.append(h);
            for (const r of datos.resultados) {
                const art = document.createElement('article');
                art.className = 'resultado';
                const fuente = document.createElement('p');
                fuente.className = 'resultado-fuente';
                fuente.textContent = r.pagina ? `${r.documento} · página ${r.pagina}` : r.documento;
                const texto = document.createElement('p');
                texto.className = 'resultado-texto';
                texto.textContent = r.texto;
                art.append(fuente, texto);
                cont.append(art);
            }
        }
    }

    async function analizar() {
        if (!archivo) {
            mensaje('Selecciona una imagen primero.', true);
            return;
        }
        if (!window.Tesseract) {
            mensaje('El OCR del navegador no cargó. Recarga la página e inténtalo otra vez.', true);
            return;
        }

        boton.disabled = true;
        mensaje('Preparando imagen…');
        try {
            mensaje('Leyendo texto de la imagen… puede tardar unos segundos.');
            const worker = await Tesseract.createWorker('spa', 1, {
                workerPath: '/assets/tesseract/worker.min.js',
                corePath: '/assets/tesseract/tesseract-core-simd.wasm.js',
                langPath: '/assets/tesseract/lang',
                logger: (m) => {
                    if (m.status === 'recognizing text') {
                        mensaje('Leyendo texto… ' + Math.round((m.progress || 0) * 100) + '%');
                    }
                },
            });
            await worker.setParameters({ tessedit_pageseg_mode: '1' });
            const resultado = await worker.recognize(archivo);
            await worker.terminate();
            const texto = (resultado?.data?.text || '').trim();
            if (texto.length < 10) {
                mensaje('No encontré texto legible. Prueba una captura más nítida o con más medidas visibles.', true);
                return;
            }

            mensaje('Buscando medidas, referencias y propuestas…');
            const datos = new FormData();
            datos.append('imagen', archivo);
            datos.append('pregunta', $('imagen-pregunta').value.trim());
            datos.append('texto_ocr', texto);
            const respuesta = await fetch('/api/v1/ia/imagen', {
                method: 'POST',
                headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
                body: datos,
            });
            const paquete = await respuesta.json().catch(() => ({}));
            if (respuesta.status === 401) {
                window.location.href = '/entrar?volver=' + encodeURIComponent('/biblioteca');
                return;
            }
            if (!respuesta.ok || !paquete.ok) {
                mensaje(paquete?.error?.mensaje || 'No se pudo analizar la imagen.', true);
                return;
            }
            mensaje('Análisis listo.');
            renderizar(paquete.datos);
        } catch (error) {
            console.error(error);
            mensaje('No se pudo procesar la imagen. Prueba con otra captura.', true);
        } finally {
            boton.disabled = false;
        }
    }

    $('imagen-captura')?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        if (!/^image\/(png|jpeg|webp)$/.test(file.type)) {
            mensaje('Usa PNG, JPG o WebP.', true);
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            mensaje('La imagen supera 10 MB.', true);
            return;
        }
        archivo = file;
        const preview = $('imagen-preview');
        const img = $('imagen-preview-img');
        if (urlPreview) URL.revokeObjectURL(urlPreview);
        urlPreview = URL.createObjectURL(file);
        img.src = urlPreview;
        preview.hidden = false;
        mensaje('Imagen lista. Pulsa «Analizar imagen».');
    });

    $('analizar-imagen')?.addEventListener('click', analizar);
})();
