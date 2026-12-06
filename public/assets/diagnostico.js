(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const $ = (id) => document.getElementById(id);
    let eventoId = 0;

    function limpiarNodo(nodo) {
        while (nodo.firstChild) {
            nodo.removeChild(nodo.firstChild);
        }
    }

    function titulo(texto) {
        const h = document.createElement('h3');
        h.textContent = texto;
        return h;
    }

    function parrafo(texto, clase = '') {
        const p = document.createElement('p');
        if (clase) {
            p.className = clase;
        }
        p.textContent = texto;
        return p;
    }

    function lista(items, clase = 'diag-lista') {
        const ul = document.createElement('ul');
        ul.className = clase;
        for (const item of items) {
            const li = document.createElement('li');
            li.textContent = item;
            ul.append(li);
        }
        return ul;
    }

    function evidencia(e) {
        const bloque = document.createElement('blockquote');
        bloque.className = 'diag-evidencia';
        bloque.textContent = e.texto;
        const fuente = document.createElement('cite');
        fuente.textContent = e.pagina ? `${e.documento} · pág. ${e.pagina}` : e.documento;
        bloque.append(fuente);
        return bloque;
    }

    function estado(mensaje, error = false) {
        const el = $('diag-estado');
        el.textContent = mensaje;
        el.classList.toggle('error', error);
    }

    function renderizar(d) {
        eventoId = Number(d.evento_id || 0);

        const ent = $('diag-entendido');
        limpiarNodo(ent);
        const e = d.entendido;
        ent.append(
            titulo('Lo que entendí'),
            parrafo(e.idea, 'diag-idea'),
            parrafo(`Tipo: ${e.tipo} · Medidas: ${e.medidas} · Material: ${e.material} · Acabado: ${e.acabado}${e.infantil ? ' · uso infantil' : ''}`, 'diag-meta')
        );

        const pre = $('diag-preguntas');
        limpiarNodo(pre);
        pre.append(titulo('Para afinar el diagnóstico'), lista(d.preguntas));

        const riesgos = $('diag-riesgos');
        limpiarNodo(riesgos);
        riesgos.append(titulo('Riesgos y decisiones'));
        if (d.riesgos.length === 0) {
            riesgos.append(parrafo('Sin alertas automáticas con los datos dados; revisa igual el checklist.'));
        } else {
            for (const r of d.riesgos) {
                const caja = document.createElement('article');
                caja.className = 'diag-riesgo';
                caja.append(titulo(r.titulo), parrafo(r.detalle));
                riesgos.append(caja);
            }
        }

        const cats = $('diag-categorias');
        limpiarNodo(cats);
        cats.append(titulo('Cómo lo revisaría'));
        for (const cat of d.categorias) {
            const caja = document.createElement('article');
            caja.className = 'diag-categoria';
            caja.append(titulo(cat.titulo), parrafo(cat.recomendacion, 'diag-reco'));
            for (const ev of cat.evidencias) {
                caja.append(evidencia(ev));
            }
            cats.append(caja);
        }

        const general = $('diag-general');
        limpiarNodo(general);
        if (d.general.length > 0) {
            general.append(titulo('Evidencia relacionada con tu idea'));
            for (const ev of d.general) {
                general.append(evidencia(ev));
            }
        }

        const check = $('diag-checklist');
        limpiarNodo(check);
        check.append(titulo('Checklist antes de comprar material'), lista(d.checklist, 'diag-checklist-lista'));

        const fuentes = $('diag-fuentes');
        limpiarNodo(fuentes);
        fuentes.append(titulo('Fuentes'));
        const ul = document.createElement('ul');
        ul.className = 'diag-fuentes-lista';
        for (const f of d.fuentes) {
            const li = document.createElement('li');
            li.textContent = f.pagina ? `${f.documento} · pág. ${f.pagina}` : f.documento;
            ul.append(li);
        }
        fuentes.append(ul);

        $('diag-feedback').hidden = false;
        $('diag-feedback-estado').textContent = '';
        $('diag-panel-resultado').hidden = false;
        $('diag-panel-resultado').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    async function diagnosticar(evento) {
        evento.preventDefault();
        const idea = $('idea').value.trim();
        if (idea.length < 10) {
            estado('Describe la idea con un poco más de detalle.', true);
            return;
        }

        const numero = (id) => {
            const v = $(id).value.trim();
            return v === '' ? null : Number(v);
        };

        const datos = {
            idea,
            tipo: $('tipo').value,
            material: $('material').value,
            acabado: $('acabado').value,
            ancho_mm: numero('ancho_mm'),
            alto_mm: numero('alto_mm'),
            fondo_mm: numero('fondo_mm'),
            infantil: $('infantil').checked,
        };

        estado('Cruzando la idea con libros, catálogo y reglas…');
        try {
            const respuesta = await fetch('/api/v1/diagnostico', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-Token': csrf,
                },
                body: JSON.stringify(datos),
            });
            if (respuesta.status === 401) {
                window.location.href = '/entrar?volver=' + encodeURIComponent('/diagnostico');
                return;
            }
            const resultado = await respuesta.json().catch(() => ({}));
            if (!respuesta.ok || !resultado.ok) {
                estado(resultado?.error?.mensaje || 'No se pudo diagnosticar el proyecto.', true);
                return;
            }
            estado('Diagnóstico listo.');
            renderizar(resultado.datos);
        } catch (error) {
            estado('Error de red al diagnosticar.', true);
        }
    }

    async function feedback(util) {
        if (!eventoId) {
            return;
        }
        let correccion = '';
        if (!util) {
            correccion = window.prompt('¿Qué faltó o qué está mal en el diagnóstico? (opcional)') || '';
        }
        $('diag-util').disabled = true;
        $('diag-no-util').disabled = true;
        const respuesta = await fetch('/api/v1/ia/feedback', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-Token': csrf,
            },
            body: JSON.stringify({ evento_id: eventoId, util, correccion }),
        });
        const datos = await respuesta.json().catch(() => ({}));
        $('diag-feedback-estado').textContent = datos?.datos?.mensaje || (respuesta.ok ? 'Gracias.' : 'No se pudo guardar.');
        $('diag-util').disabled = false;
        $('diag-no-util').disabled = false;
    }

    $('diag-form').addEventListener('submit', diagnosticar);
    $('diag-util').addEventListener('click', () => feedback(true));
    $('diag-no-util').addEventListener('click', () => feedback(false));
    $('diag-nuevo').addEventListener('click', () => {
        $('diag-panel-resultado').hidden = true;
        $('diag-feedback').hidden = true;
        $('idea').focus();
    });
})();
