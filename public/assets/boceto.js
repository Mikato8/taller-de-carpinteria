(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const $ = (id) => document.getElementById(id);
    const canvas = $('lienzo');
    const ctx = canvas ? canvas.getContext('2d') : null;
    if (!canvas || !ctx) {
        return;
    }

    const estado = {
        id: Number(document.body.dataset.bocetoId || 0),
        nombre: '',
        anchoPx: 0,
        altoPx: 0,
        img: null,
        escala: 1,
        calibracion: null,
        trazos: [],
        espacio: null,
    };

    let modo = 'rect';
    let arrastre = null;

    const n = (v) => (Number.isFinite(Number(v)) ? Number(v) : null);
    const mmPorPx = () => {
        const m = n(estado.calibracion?.mm_por_px);
        return m && m > 0 ? m : null;
    };
    const mmACanvas = (mm) => (mm / mmPorPx()) * estado.escala;

    function aviso(mensaje, error = false) {
        const el = $('boceto-estado');
        if (el) {
            el.textContent = mensaje;
            el.classList.toggle('error', error);
        }
    }

    function escalaAviso() {
        const el = $('calibracion-estado');
        if (!el) {
            return;
        }
        const m = mmPorPx();
        el.textContent = m
            ? `Calibrado: 1 px de la foto = ${m.toFixed(2)} mm.`
            : 'Sin calibrar. Calibra antes de trazar.';
        el.classList.toggle('error', !m);
    }

    function activarModo(nuevo) {
        modo = nuevo;
        for (const boton of document.querySelectorAll('[data-modo]')) {
            boton.classList.toggle('activo', boton.dataset.modo === modo);
        }
        const nombres = { calibrar: 'Calibrar', rect: 'Rectángulo', linea: 'Línea' };
        aviso(`Herramienta: ${nombres[modo] || modo}.`);
    }

    function coordenadas(evento) {
        const rect = canvas.getBoundingClientRect();
        return {
            x: ((evento.clientX - rect.left) * (canvas.width / rect.width)) / estado.escala,
            y: ((evento.clientY - rect.top) * (canvas.height / rect.height)) / estado.escala,
        };
    }

    function redibujar() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        if (estado.img) {
            ctx.drawImage(estado.img, 0, 0, canvas.width, canvas.height);
        }

        ctx.save();
        if (estado.calibracion?.p1 && estado.calibracion?.p2) {
            const p1 = estado.calibracion.p1;
            const p2 = estado.calibracion.p2;
            ctx.strokeStyle = '#b45309';
            ctx.lineWidth = 2;
            ctx.setLineDash([6, 4]);
            ctx.beginPath();
            ctx.moveTo(p1.x * estado.escala, p1.y * estado.escala);
            ctx.lineTo(p2.x * estado.escala, p2.y * estado.escala);
            ctx.stroke();
            ctx.setLineDash([]);
            ctx.fillStyle = '#b45309';
            ctx.font = '12px ui-monospace, monospace';
            ctx.fillText(`${Math.round(estado.calibracion.mm)} mm`, p2.x * estado.escala + 6, p2.y * estado.escala - 6);
        }

        if (mmPorPx()) {
            for (const trazo of estado.trazos) {
                if (trazo.tipo === 'rect') {
                    const x = mmACanvas(trazo.x_mm);
                    const y = mmACanvas(trazo.y_mm);
                    const w = mmACanvas(trazo.w_mm);
                    const h = mmACanvas(trazo.h_mm);
                    ctx.fillStyle = 'rgba(180, 83, 9, 0.12)';
                    ctx.strokeStyle = '#241a12';
                    ctx.lineWidth = 1.6;
                    ctx.fillRect(x, y, w, h);
                    ctx.strokeRect(x, y, w, h);
                    ctx.fillStyle = '#241a12';
                    ctx.font = '12px ui-monospace, monospace';
                    ctx.fillText(`${Math.round(trazo.w_mm)} × ${Math.round(trazo.h_mm)} mm`, x + 4, Math.max(14, y - 6));
                    if (trazo.etiqueta) {
                        ctx.fillStyle = '#6f5b4a';
                        ctx.font = '11px ui-monospace, monospace';
                        ctx.fillText(trazo.etiqueta, x + 4, y + 14);
                    }
                } else if (trazo.tipo === 'linea') {
                    const x1 = mmACanvas(trazo.x1_mm);
                    const y1 = mmACanvas(trazo.y1_mm);
                    const x2 = mmACanvas(trazo.x2_mm);
                    const y2 = mmACanvas(trazo.y2_mm);
                    ctx.strokeStyle = '#241a12';
                    ctx.lineWidth = 1.6;
                    ctx.beginPath();
                    ctx.moveTo(x1, y1);
                    ctx.lineTo(x2, y2);
                    ctx.stroke();
                    ctx.fillStyle = '#241a12';
                    ctx.font = '12px ui-monospace, monospace';
                    ctx.fillText(`${Math.round(trazo.largo_mm)} mm`, (x1 + x2) / 2 + 4, (y1 + y2) / 2 - 6);
                }
            }
        }

        if (arrastre) {
            const a = arrastre.inicio;
            const b = arrastre.fin;
            ctx.strokeStyle = '#b45309';
            ctx.lineWidth = 2;
            ctx.setLineDash([5, 4]);
            if (modo === 'rect') {
                const x = Math.min(a.x, b.x) * estado.escala;
                const y = Math.min(a.y, b.y) * estado.escala;
                const w = Math.abs(b.x - a.x) * estado.escala;
                const h = Math.abs(b.y - a.y) * estado.escala;
                ctx.strokeRect(x, y, w, h);
            } else {
                ctx.beginPath();
                ctx.moveTo(a.x * estado.escala, a.y * estado.escala);
                ctx.lineTo(b.x * estado.escala, b.y * estado.escala);
                ctx.stroke();
            }
            ctx.setLineDash([]);
        }
        ctx.restore();
    }

    function ajustarCanvas() {
        if (!estado.anchoPx || !estado.altoPx) {
            return;
        }
        const caja = $('lienzo-caja');
        const maxAncho = Math.max(320, Math.min(980, (caja?.clientWidth || 980) - 2));
        const maxAlto = 700;
        estado.escala = Math.min(maxAncho / estado.anchoPx, maxAlto / estado.altoPx);
        canvas.width = Math.max(1, Math.round(estado.anchoPx * estado.escala));
        canvas.height = Math.max(1, Math.round(estado.altoPx * estado.escala));
        redibujar();
    }

    function cargarImagen(url) {
        const img = new Image();
        img.onload = () => {
            estado.img = img;
            estado.anchoPx = img.naturalWidth;
            estado.altoPx = img.naturalHeight;
            $('sin-foto').hidden = true;
            $('lienzo-caja').hidden = false;
            ajustarCanvas();
        };
        img.onerror = () => aviso('No se pudo cargar la foto del boceto.', true);
        img.src = url;
    }

    function calibrar(inicio, fin) {
        const distancia = Math.hypot(fin.x - inicio.x, fin.y - inicio.y);
        if (distancia < 5) {
            aviso('La línea es muy corta; traza una medida más larga.', true);
            return;
        }
        const respuesta = window.prompt('¿Cuántos milímetros mide esa línea en la realidad? (ej. 800)');
        if (respuesta === null) {
            return;
        }
        const mm = Number(respuesta.replace(',', '.'));
        if (!Number.isFinite(mm) || mm <= 0) {
            aviso('Escribe una medida válida en milímetros.', true);
            return;
        }
        estado.calibracion = {
            p1: { x: inicio.x, y: inicio.y },
            p2: { x: fin.x, y: fin.y },
            mm,
            mm_por_px: mm / distancia,
        };
        escalaAviso();
        activarModo('rect');
        redibujar();
    }

    function redondear(mm) {
        return Math.max(0, Math.round(mm / 5) * 5);
    }

    function agregarTrazo(inicio, fin) {
        const m = mmPorPx();
        if (!m) {
            aviso('Primero calibra una medida conocida.', true);
            return;
        }
        if (modo === 'rect') {
            const x1 = inicio.x * m;
            const y1 = inicio.y * m;
            const x2 = fin.x * m;
            const y2 = fin.y * m;
            const x = redondear(Math.min(x1, x2));
            const y = redondear(Math.min(y1, y2));
            const w = redondear(Math.abs(x2 - x1));
            const h = redondear(Math.abs(y2 - y1));
            if (w < 10 || h < 10) {
                aviso('El rectángulo es muy pequeño; arrastra un poco más.', true);
                return;
            }
            estado.trazos.push({ tipo: 'rect', x_mm: x, y_mm: y, w_mm: w, h_mm: h, etiqueta: '' });
            aviso(`Rectángulo ${w} × ${h} mm agregado.`);
        } else if (modo === 'linea') {
            const x1 = redondear(inicio.x * m);
            const y1 = redondear(inicio.y * m);
            const x2 = redondear(fin.x * m);
            const y2 = redondear(fin.y * m);
            const largo = Math.round(Math.hypot(x2 - x1, y2 - y1));
            if (largo < 10) {
                aviso('La línea es muy corta.', true);
                return;
            }
            estado.trazos.push({ tipo: 'linea', x1_mm: x1, y1_mm: y1, x2_mm: x2, y2_mm: y2, largo_mm: largo, etiqueta: '' });
            aviso(`Línea de ${largo} mm agregada.`);
        }
        redibujar();
    }

    async function guardar() {
        if (!estado.id) {
            aviso('Primero sube una foto.', true);
            return;
        }
        const espacio = {
            ancho_mm: n($('espacio-ancho').value),
            alto_mm: n($('espacio-alto').value),
            fondo_mm: n($('espacio-fondo').value),
        };
        const datos = {
            nombre: $('nombre').value.trim() || 'Boceto sin título',
            calibracion: estado.calibracion,
            trazos: estado.trazos,
            espacio: espacio.ancho_mm && espacio.alto_mm && espacio.fondo_mm ? espacio : null,
        };

        aviso('Guardando…');
        const respuesta = await fetch(`/api/v1/bocetos/${estado.id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-Token': csrf,
            },
            body: JSON.stringify(datos),
        });
        const resultado = await respuesta.json().catch(() => ({}));
        if (!respuesta.ok || !resultado.ok) {
            aviso(resultado?.error?.mensaje || 'No se pudo guardar el boceto.', true);
            return;
        }
        aviso('Boceto guardado.');
    }

    async function subir() {
        const archivo = $('foto').files[0];
        if (!archivo) {
            $('subir-estado').textContent = 'Selecciona una foto.';
            return;
        }
        const datos = new FormData();
        datos.append('imagen', archivo);
        $('subir-estado').textContent = 'Subiendo foto…';
        const respuesta = await fetch('/api/v1/bocetos/imagen', {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
            body: datos,
        });
        const resultado = await respuesta.json().catch(() => ({}));
        if (!respuesta.ok || !resultado.ok) {
            $('subir-estado').textContent = resultado?.error?.mensaje || 'No se pudo subir la foto.';
            $('subir-estado').classList.add('error');
            return;
        }
        estado.id = resultado.datos.id;
        estado.anchoPx = resultado.datos.ancho_px;
        estado.altoPx = resultado.datos.alto_px;
        history.replaceState(null, '', `/boceto?id=${estado.id}`);
        $('subir-estado').textContent = 'Foto lista. Calibra una medida.';
        $('subir-estado').classList.remove('error');
        cargarImagen(resultado.datos.imagen_url);
        activarModo('calibrar');
    }

    async function cargarBoceto() {
        if (!estado.id) {
            return;
        }
        const respuesta = await fetch(`/api/v1/bocetos/${estado.id}`, { headers: { Accept: 'application/json' } });
        if (respuesta.status === 401) {
            window.location.href = '/entrar?volver=' + encodeURIComponent('/boceto');
            return;
        }
        const datos = await respuesta.json().catch(() => ({}));
        if (!respuesta.ok || !datos.ok) {
            aviso(datos?.error?.mensaje || 'No se pudo cargar el boceto.', true);
            return;
        }
        const b = datos.datos;
        estado.nombre = b.nombre;
        estado.calibracion = b.calibracion;
        estado.trazos = Array.isArray(b.trazos) ? b.trazos : [];
        estado.espacio = b.espacio;
        $('nombre').value = b.nombre;
        if (b.espacio) {
            $('espacio-ancho').value = b.espacio.ancho_mm || '';
            $('espacio-alto').value = b.espacio.alto_mm || '';
            $('espacio-fondo').value = b.espacio.fondo_mm || '';
        }
        escalaAviso();
        cargarImagen(b.imagen_url);
    }

    canvas.addEventListener('pointerdown', (evento) => {
        if (!estado.img) {
            return;
        }
        if (!mmPorPx() && modo !== 'calibrar') {
            aviso('Primero calibra una medida conocida.', true);
            return;
        }
        evento.preventDefault();
        const punto = coordenadas(evento);
        arrastre = { inicio: punto, fin: punto };
        canvas.setPointerCapture(evento.pointerId);
        redibujar();
    });

    canvas.addEventListener('pointermove', (evento) => {
        if (!arrastre) {
            return;
        }
        arrastre.fin = coordenadas(evento);
        redibujar();
    });

    canvas.addEventListener('pointerup', (evento) => {
        if (!arrastre) {
            return;
        }
        arrastre.fin = coordenadas(evento);
        const inicio = arrastre.inicio;
        const fin = arrastre.fin;
        arrastre = null;
        if (modo === 'calibrar') {
            calibrar(inicio, fin);
        } else {
            agregarTrazo(inicio, fin);
        }
    });

    canvas.addEventListener('pointercancel', () => {
        arrastre = null;
        redibujar();
    });

    for (const boton of document.querySelectorAll('[data-modo]')) {
        boton.addEventListener('click', () => activarModo(boton.dataset.modo));
    }

    $('deshacer').addEventListener('click', () => {
        if (estado.trazos.length === 0) {
            return;
        }
        estado.trazos.pop();
        redibujar();
        aviso('Último trazo eliminado.');
    });

    $('limpiar').addEventListener('click', () => {
        if (estado.trazos.length === 0 || !window.confirm('¿Borrar todos los trazos?')) {
            return;
        }
        estado.trazos = [];
        redibujar();
        aviso('Trazos borrados.');
    });

    $('guardar').addEventListener('click', () => guardar().catch(() => aviso('Error de red al guardar.', true)));
    $('subir').addEventListener('click', () => subir().catch(() => {
        $('subir-estado').textContent = 'Error de red al subir la foto.';
    }));

    window.addEventListener('resize', () => {
        if (estado.img) {
            ajustarCanvas();
        }
    });

    escalaAviso();
    activarModo('rect');
    cargarBoceto().catch(() => aviso('Error de red al cargar el boceto.', true));
})();
