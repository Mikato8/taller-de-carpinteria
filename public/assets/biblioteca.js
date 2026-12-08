(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const $ = (id) => document.getElementById(id);

    function estado(id, mensaje, error = false) {
        const el = $(id);
        if (!el) {
            return;
        }
        el.textContent = mensaje;
        el.classList.toggle('error', error);
    }

    function formatoBytes(bytes) {
        if (bytes >= 1048576) {
            return (bytes / 1048576).toFixed(1) + ' MB';
        }
        if (bytes >= 1024) {
            return Math.round(bytes / 1024) + ' KB';
        }
        return bytes + ' B';
    }

    function mensajeDe(datos, defecto) {
        return datos?.error?.mensaje || defecto;
    }

    function aLogin() {
        window.location.href = '/entrar?volver=' + encodeURIComponent('/biblioteca');
    }

    function tarjetaDocumento(doc) {
        const articulo = document.createElement('article');
        articulo.className = 'doc-item';
        articulo.dataset.id = doc.id;

        const info = document.createElement('div');
        info.className = 'doc-info';
        const nombre = document.createElement('strong');
        nombre.textContent = doc.nombre;
        const meta = document.createElement('span');
        meta.textContent = `${doc.paginas} pág. · ${doc.fragmentos} fragmentos · ${formatoBytes(doc.bytes)}`;
        info.append(nombre, meta);

        const borrar = document.createElement('button');
        borrar.type = 'button';
        borrar.className = 'doc-borrar';
        borrar.dataset.borrar = doc.id;
        borrar.textContent = 'Borrar';
        borrar.setAttribute('aria-label', `Borrar ${doc.nombre}`);

        articulo.append(info, borrar);
        return articulo;
    }

    async function cargarDocumentos() {
        const respuesta = await fetch('/api/v1/biblioteca', { headers: { Accept: 'application/json' } });
        if (respuesta.status === 401) {
            aLogin();
            return;
        }
        const datos = await respuesta.json();
        if (!respuesta.ok || !datos.ok) {
            estado('subir-estado', mensajeDe(datos, 'No se pudo cargar la biblioteca.'), true);
            return;
        }

        const contenedor = $('documentos');
        contenedor.replaceChildren();
        if (datos.datos.length === 0) {
            const vacio = document.createElement('p');
            vacio.className = 'biblio-vacio';
            vacio.textContent = 'Todavía no hay manuales. Sube el primero para que el asistente pueda citarlo.';
            contenedor.append(vacio);
            return;
        }
        for (const doc of datos.datos) {
            contenedor.append(tarjetaDocumento(doc));
        }
    }

    async function borrarDocumento(id) {
        if (!window.confirm('¿Borrar este documento y sus fragmentos de la biblioteca?')) {
            return;
        }
        const respuesta = await fetch(`/api/v1/biblioteca/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
        });
        const datos = await respuesta.json().catch(() => ({}));
        if (respuesta.status === 401) {
            aLogin();
            return;
        }
        if (!respuesta.ok || !datos.ok) {
            estado('subir-estado', mensajeDe(datos, 'No se pudo borrar el documento.'), true);
            return;
        }
        estado('subir-estado', 'Documento borrado.');
        cargarDocumentos();
    }

    async function subir(evento) {
        evento.preventDefault();
        const archivo = $('archivo').files[0];
        if (!archivo) {
            estado('subir-estado', 'Selecciona un archivo.', true);
            return;
        }

        const datos = new FormData();
        datos.append('archivo', archivo);
        estado('subir-estado', 'Subiendo y extrayendo texto…');

        try {
            const respuesta = await fetch('/api/v1/biblioteca/subir', {
                method: 'POST',
                headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
                body: datos,
            });
            if (respuesta.status === 401) {
                aLogin();
                return;
            }
            const resultado = await respuesta.json().catch(() => ({}));
            if (!respuesta.ok || !resultado.ok) {
                estado('subir-estado', mensajeDe(resultado, 'No se pudo subir el documento.'), true);
                return;
            }
            const doc = resultado.datos;
            estado('subir-estado', doc.duplicado
                ? 'Ese documento ya estaba en tu biblioteca.'
                : `Listo: ${doc.paginas} páginas y ${doc.fragmentos} fragmentos indexados.`);
            $('archivo').value = '';
            cargarDocumentos();
        } catch (error) {
            estado('subir-estado', 'Error de red al subir el documento.', true);
        }
    }

    function crearResultado(resultado, eventoId) {
        const articulo = document.createElement('article');
        articulo.className = 'resultado';

        const titulo = document.createElement('h3');
        titulo.textContent = resultado.titulo;
        const fuente = document.createElement('p');
        fuente.className = 'resultado-fuente';
        fuente.textContent = resultado.pagina
            ? `${resultado.documento} · página ${resultado.pagina}`
            : resultado.documento;
        const texto = document.createElement('p');
        texto.className = 'resultado-texto';
        texto.textContent = resultado.texto;

        const acciones = document.createElement('div');
        acciones.className = 'resultado-acciones';
        const util = document.createElement('button');
        util.type = 'button';
        util.className = 'boton secundario pequeno';
        util.textContent = 'Útil';
        const noUtil = document.createElement('button');
        noUtil.type = 'button';
        noUtil.className = 'boton secundario pequeno';
        noUtil.textContent = 'No útil / corregir';
        const aviso = document.createElement('span');
        aviso.className = 'resultado-aviso';
        acciones.append(util, noUtil, aviso);

        const enviar = async (esUtil) => {
            let correccion = '';
            if (!esUtil) {
                correccion = window.prompt('¿Qué faltó o qué está mal? (opcional)') || '';
            }
            util.disabled = true;
            noUtil.disabled = true;
            const respuesta = await fetch('/api/v1/ia/feedback', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-Token': csrf,
                },
                body: JSON.stringify({ evento_id: eventoId, util: esUtil, correccion }),
            });
            const datos = await respuesta.json().catch(() => ({}));
            if (!respuesta.ok || !datos.ok) {
                aviso.textContent = mensajeDe(datos, 'No se pudo guardar el feedback.');
                util.disabled = false;
                noUtil.disabled = false;
                return;
            }
            aviso.textContent = datos.datos.mensaje;
        };

        util.addEventListener('click', () => enviar(true));
        noUtil.addEventListener('click', () => enviar(false));

        articulo.append(titulo, fuente, texto, acciones);
        return articulo;
    }

    function crearPropuesta(p) {
        const card = document.createElement('article');
        card.className = 'propuesta-card';

        const eyebrow = document.createElement('p');
        eyebrow.className = 'propuesta-eyebrow';
        eyebrow.textContent = 'Propuesta de taller · ' + (p.categoria || 'Taller');
        const titulo = document.createElement('h2');
        titulo.textContent = p.titulo || 'Propuesta de trabajo';
        const intro = document.createElement('p');
        intro.className = 'propuesta-intro';
        intro.textContent = p.intro || '';
        card.append(eyebrow, titulo, intro);

        if ((p.propuestas || []).length) {
            const h = document.createElement('h3');
            h.textContent = 'Qué puedes construir';
            const grid = document.createElement('div');
            grid.className = 'propuesta-opciones';
            for (const op of p.propuestas) {
                const item = document.createElement('div');
                item.className = 'propuesta-opcion';
                const b = document.createElement('b');
                b.textContent = op.nombre;
                const d = document.createElement('span');
                d.textContent = op.descripcion;
                const nivel = document.createElement('small');
                nivel.textContent = op.dificultad || '';
                item.append(b, d, nivel);
                if (op.clave) {
                    const a = document.createElement('a');
                    a.href = '/plantilla?clave=' + encodeURIComponent(op.clave);
                    a.textContent = 'Abrir plano →';
                    a.target = '_blank';
                    a.rel = 'noopener';
                    item.append(a);
                }
                grid.append(item);
            }
            card.append(h, grid);
        }

        if ((p.materiales || []).length || (p.herramientas || []).length) {
            const grid = document.createElement('div');
            grid.className = 'propuesta-doble';
            for (const [tituloLista, lista] of [['Materiales', p.materiales || []], ['Herramientas', p.herramientas || []]]) {
                const bloque = document.createElement('div');
                const h = document.createElement('h3');
                h.textContent = tituloLista;
                const ul = document.createElement('ul');
                for (const item of lista) {
                    const li = document.createElement('li');
                    li.textContent = item;
                    ul.append(li);
                }
                bloque.append(h, ul);
                grid.append(bloque);
            }
            card.append(grid);
        }

        if ((p.pasos || []).length) {
            const h = document.createElement('h3');
            h.textContent = 'Pasos propuestos';
            const ol = document.createElement('ol');
            ol.className = 'propuesta-pasos';
            for (const paso of p.pasos) {
                const li = document.createElement('li');
                li.textContent = paso;
                ol.append(li);
            }
            card.append(h, ol);
        }

        if ((p.plantillas || []).length) {
            const h = document.createElement('h3');
            h.textContent = 'Planos recomendados';
            const grid = document.createElement('div');
            grid.className = 'propuesta-planos';
            for (const plan of p.plantillas) {
                const a = document.createElement('a');
                a.href = '/plantilla?clave=' + encodeURIComponent(plan.clave);
                a.target = '_blank';
                a.rel = 'noopener';
                const b = document.createElement('b');
                b.textContent = plan.nombre;
                const s = document.createElement('span');
                s.textContent = plan.dimensiones.ancho_mm + ' × ' + plan.dimensiones.alto_mm + ' × ' + plan.dimensiones.fondo_mm + ' mm';
                a.append(b, s);
                grid.append(a);
            }
            card.append(h, grid);
        }

        if ((p.seguridad || []).length) {
            const aviso = document.createElement('div');
            aviso.className = 'propuesta-seguridad';
            const h = document.createElement('b');
            h.textContent = 'Seguridad';
            const ul = document.createElement('ul');
            for (const item of p.seguridad) {
                const li = document.createElement('li');
                li.textContent = item;
                ul.append(li);
            }
            aviso.append(h, ul);
            card.append(aviso);
        }

        if ((p.medidas || []).length) {
            const pista = document.createElement('p');
            pista.className = 'propuesta-medidas';
            pista.textContent = 'Medidas de referencia: ' + p.medidas.join(' · ');
            card.append(pista);
        }

        const acciones = document.createElement('p');
        acciones.className = 'propuesta-acciones';
        const plan = document.createElement('a');
        plan.className = 'boton secundario pequeno';
        plan.href = '/plantillas';
        plan.textContent = 'Ver biblioteca de planos';
        const crear = document.createElement('a');
        crear.className = 'boton pequeno';
        crear.href = '/planes/editor';
        crear.textContent = 'Crear mi plano';
        acciones.append(plan, crear);
        card.append(acciones);

        return card;
    }

    async function consultar(evento) {
        evento.preventDefault();
        const pregunta = $('pregunta').value.trim();
        if (pregunta.length < 3) {
            estado('consulta-estado', 'Escribe una pregunta un poco más larga.', true);
            return;
        }

        estado('consulta-estado', 'Buscando en tu biblioteca…');
        $('resultados').replaceChildren();

        try {
            const respuesta = await fetch('/api/v1/ia/consultar', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ pregunta }),
            });
            if (respuesta.status === 401) {
                aLogin();
                return;
            }
            const datos = await respuesta.json().catch(() => ({}));
            if (!respuesta.ok || !datos.ok) {
                estado('consulta-estado', mensajeDe(datos, 'No se pudo consultar la biblioteca.'), true);
                return;
            }

            const resultado = datos.datos;
            estado('consulta-estado', resultado.respuesta);
            const contenedor = $('resultados');
            if (resultado.propuesta) {
                contenedor.append(crearPropuesta(resultado.propuesta));
            }
            if ((resultado.resultados || []).length) {
                const detalles = document.createElement('details');
                detalles.className = 'resultados-fuentes';
                const resumen = document.createElement('summary');
                resumen.textContent = 'Ver fragmentos y fuentes (' + resultado.resultados.length + ')';
                detalles.append(resumen);
                for (const fragmento of resultado.resultados) {
                    detalles.append(crearResultado(fragmento, resultado.evento_id));
                }
                contenedor.append(detalles);
            }
        } catch (error) {
            estado('consulta-estado', 'Error de red al consultar la biblioteca.', true);
        }
    }

    $('subir-form').addEventListener('submit', subir);
    $('consulta-form').addEventListener('submit', consultar);
    $('documentos').addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-borrar]');
        if (boton) {
            borrarDocumento(Number(boton.dataset.borrar));
        }
    });

    cargarDocumentos().catch(() => estado('subir-estado', 'No se pudo cargar la biblioteca.', true));
})();
