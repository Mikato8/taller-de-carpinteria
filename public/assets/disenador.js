const VERSION = document.querySelector('meta[name="app-version"]')?.content || '0';
let crearVisor = () => null;
try {
    const moduloVisor = await import(`./visor3d.js?v=${VERSION}`);
    crearVisor = moduloVisor.crearVisor;
} catch (error) {
    console.warn('El visor 3D no está disponible; el plano 2D sigue funcionando.', error);
}

const qs = (id) => document.getElementById(id);
const num = (id) => Number(qs(id).value || 0);

const estado = (texto, esError = false) => {
    const el = qs('estado');
    el.textContent = texto;
    el.classList.toggle('error', esError);
};

const dinero = (valor, decimales = 2) => new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
    minimumFractionDigits: decimales,
    maximumFractionDigits: decimales,
}).format(Number(valor || 0));

const esc = (texto) => String(texto ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
}[c]));

let catalogo = null;
let nombres = {};
let temporizador = null;
let disenoId = Number(new URLSearchParams(location.search).get('id') || 0);
let ultimo = null;
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
const visor = crearVisor(qs('visor3d'));

function especificacion() {
    return {
        tipo: qs('tipo').value,
        espacio: {
            ancho_mm: num('ancho'),
            alto_mm: num('alto'),
            fondo_mm: num('fondo'),
        },
        parametros: {
            modulos: num('modulos'),
            puertas: num('puertas'),
            entrepanos: num('entrepanos'),
            cajones: num('cajones'),
            zocalo_mm: num('zocalo'),
            holgura_mm: 2,
        },
        materiales: {
            cuerpo: qs('material_cuerpo').value,
            fondo: qs('material_fondo').value,
            canto: 'canto-pvc-1',
        },
        acabado: { clave: qs('acabado').value },
        uso: { infantil: qs('infantil').checked, carga: 'ropa' },
        costos: {
            margen: num('margen') / 100,
            tarifa_hora: num('tarifa'),
            instalacion_mxn: num('instalacion'),
            traslado_mxn: 0,
            iva_pct: 16,
            presupuesto_mxn: num('presupuesto'),
        },
        corte: { kerf_mm: 3.2, orilla_mm: 10 },
    };
}

function nombreCorto(material) {
    return String(material.nombre || material.sku)
        .replace(/,.*/, '')
        .replace(/\s*\(.*\)$/, '')
        .replace(/\s+blanco$/, '')
        .replace(/\s+blanca$/, '');
}

function llenarSelect(select, materiales) {
    if (!materiales.length || !select) {
        return;
    }
    const actual = select.value;
    select.innerHTML = materiales
        .map((m) => `<option value="${esc(m.sku)}" title="${esc(m.nombre)}">${esc(nombreCorto(m))}</option>`)
        .join('');
    if ([...select.options].some((o) => o.value === actual)) {
        select.value = actual;
    }
}

function actualizarPistas() {
    const porSku = new Map((catalogo?.materiales || []).map((m) => [m.sku, m]));
    [['material_cuerpo', 'pista_cuerpo'], ['material_fondo', 'pista_fondo']].forEach(([selectId, pistaId]) => {
        const material = porSku.get(qs(selectId).value);
        const pista = qs(pistaId);
        if (!material || !pista) {
            return;
        }
        const precio = material.precio_m2_mxn ? `${dinero(material.precio_m2_mxn, 0)}/m²` : 'precio por metro';
        const aviso = material.declara_emision_formaldehido === false ? ' · sin declaración de emisión' : '';
        pista.textContent = `${precio}${aviso}`;
    });
}

async function cargarCatalogo() {
    try {
        const respuesta = await fetch('/api/v1/catalogo', { headers: { Accept: 'application/json' } });
        const datos = await respuesta.json();
        if (!datos.ok) {
            return;
        }
        catalogo = datos.datos;
        catalogo.materiales.forEach((m) => { nombres[m.sku] = m.nombre; });

        const cuerpos = catalogo.materiales.filter((m) => m.categoria !== 'canto' && (m.espesor_mm || 0) >= 12);
        const fondos = catalogo.materiales.filter((m) => m.categoria !== 'canto' && ((m.espesor_mm || 0) <= 10 || m.categoria === 'triplay'));
        llenarSelect(qs('material_cuerpo'), cuerpos);
        llenarSelect(qs('material_fondo'), fondos);
        actualizarPistas();
    } catch (error) {
        // El formulario conserva sus opciones estáticas.
        console.warn('catálogo no disponible', error);
    }
}

async function calcular() {
    estado('Calculando…');
    try {
        const respuesta = await fetch('/api/v1/calcular', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(especificacion()),
        });
        const datos = await respuesta.json();
        if (!respuesta.ok || !datos.ok) {
            throw new Error(datos?.error?.mensaje || 'No se pudo calcular el diseño.');
        }
        render(datos.datos);
        estado('Calculado.');
    } catch (error) {
        estado(error.message, true);
    }
}

function render(datos) {
    ultimo = datos;
    renderKpis(datos);
    renderAvisos(datos.avisos);
    qs('alzado').innerHTML = datos.planos.alzado;
    renderMetricas(datos);
    renderPaneles(datos);
    renderTableros(datos);
    renderEnsamble(datos.ensamble);
    renderCostos(datos.costos);
    visor?.actualizar(datos);
}

function renderEnsamble(ensamble) {
    qs('ensamble-nota').textContent = `${ensamble.pasos.length} pasos · ${ensamble.minutos} min estimados`;
    qs('ensamble').innerHTML = `
        <ol class="pasos">
            ${ensamble.pasos.map((p) => `
                <li>
                    <div class="paso-cab"><b>${esc(p.titulo)}</b><span>${p.minutos} min</span></div>
                    <p>${esc(p.descripcion)}</p>
                    <p class="paso-meta"><b>Herramienta:</b> ${esc(p.herramienta)} · <b>Fijación:</b> ${esc(p.fijacion)}</p>
                    <p class="paso-seg">Seguridad: ${(p.seguridad || []).map(esc).join(' · ')}</p>
                </li>
            `).join('')}
        </ol>
    `;
}

function renderKpis(datos) {
    const c = datos.costos;
    const r = datos.corte.resumen;
    const m = datos.metricas;
    const tarjetas = [
        ['Piezas', m.piezas],
        ['Tableros', r.tableros],
        ['Merma', `${r.desperdicio_pct} %`],
        ['Precio con IVA', dinero(c.precio_redondeado_con_iva_mxn, 0)],
    ];
    qs('kpis').innerHTML = tarjetas.map(([etiqueta, valor]) => `
        <div class="kpi"><span>${etiqueta}</span><b>${valor}</b></div>
    `).join('');
}

function renderAvisos(avisos) {
    if (!avisos.length) {
        qs('avisos').innerHTML = '<p class="vacio">Sin avisos para este diseño.</p>';
        return;
    }
    qs('avisos').innerHTML = avisos.map((a) => `
        <article class="aviso ${esc(a.severidad)}">
            <h3>${esc(a.titulo)}</h3>
            <p>${esc(a.mensaje)}</p>
            <p class="aviso-ref">${esc(a.referencia)}${a.url ? ` · <a href="${esc(a.url)}" target="_blank" rel="noopener">fuente oficial</a>` : ''}</p>
            <p class="aviso-accion">${esc(a.accion)}</p>
        </article>
    `).join('');
}

function renderMetricas(datos) {
    const m = datos.metricas;
    const r = datos.corte.resumen;
    qs('metricas').innerHTML = `
        <span><b>${m.paneles}</b> filas de despiece</span>
        <span><b>${m.piezas}</b> piezas</span>
        <span><b>${m.area_piezas_m2}</b> m² de tablero</span>
        <span><b>${m.canto_m}</b> m de canto</span>
        <span><b>${r.metros_corte}</b> m de corte</span>
    `;
}

function renderPaneles(datos) {
    qs('despiece-nota').textContent = `${datos.metricas.piezas} piezas · ${datos.metricas.area_piezas_m2} m²`;
    const filas = datos.paneles.map((p) => `
        <tr>
            <td><strong>${esc(p.etiqueta)}</strong></td>
            <td>${esc(p.rol)}</td>
            <td>${esc(nombres[p.material_sku] || p.material_sku)}</td>
            <td class="num">${p.largo_mm} × ${p.ancho_mm} × ${p.espesor_mm}</td>
            <td class="num">${p.cantidad}</td>
            <td>${esc(p.veta)}</td>
            <td class="num">${(p.cantos_mm / 1000).toFixed(2)}</td>
        </tr>
    `).join('');
    qs('tabla-paneles').innerHTML = `
        <div class="tabla-scroll">
            <table class="tabla">
                <thead><tr><th>Pieza</th><th>Rol</th><th>Material</th><th>L × A × E (mm)</th><th>Cant.</th><th>Veta</th><th>Canto (m)</th></tr></thead>
                <tbody>${filas}</tbody>
            </table>
        </div>
    `;
}

function renderTableros(datos) {
    const r = datos.corte.resumen;
    qs('corte-nota').textContent = `${r.tableros} tableros · ${r.desperdicio_pct} % merma · ${r.cortes} cortes · ${r.sobrantes_m2} m² de sobrantes`;
    qs('tableros').innerHTML = datos.corte.tableros.map((t, i) => `
        <div class="tablero">
            <div class="tablero-cab">
                <h3>Tablero ${t.indice}</h3>
                <span>${esc(nombres[t.material_sku] || t.material_sku)} · merma ${t.desperdicio_pct} %</span>
            </div>
            <div class="plano-svg">${datos.planos.corte[i] || ''}</div>
            <table class="tabla tabla-compacta">
                <thead><tr><th>Pieza</th><th>Posición (mm)</th><th>Medidas (mm)</th><th>Rotada</th></tr></thead>
                <tbody>
                    ${t.piezas.map((p) => `
                        <tr>
                            <td>${esc(p.etiqueta)}</td>
                            <td class="num">${p.x_mm} , ${p.y_mm}</td>
                            <td class="num">${p.largo_mm} × ${p.ancho_mm}</td>
                            <td>${p.rotada ? 'sí' : 'no'}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>

            ${(t.cortes || []).length ? `
                <h4 class="sub">Orden de corte</h4>
                <table class="tabla tabla-compacta">
                    <thead><tr><th>#</th><th>Pasada</th><th>Guía (mm)</th><th>Largo (mm)</th></tr></thead>
                    <tbody>
                        ${t.cortes.map((c) => `
                            <tr>
                                <td class="num">${c.orden}</td>
                                <td>${esc(c.tipo)}</td>
                                <td class="num">${c.guia_mm ?? c.posicion_mm}</td>
                                <td class="num">${c.largo_mm}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            ` : ''}

            ${(t.sobrantes || []).length ? `
                <h4 class="sub">Sobrantes reutilizables</h4>
                <table class="tabla tabla-compacta">
                    <thead><tr><th>Medidas (mm)</th><th>Posición (mm)</th><th>Área (m²)</th></tr></thead>
                    <tbody>
                        ${t.sobrantes.map((s) => `
                            <tr>
                                <td class="num">${s.largo_mm} × ${s.ancho_mm}</td>
                                <td class="num">${s.x_mm} , ${s.y_mm}</td>
                                <td class="num">${s.area_m2}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            ` : '<p class="vacio">Sin sobrantes mayores a 200 × 200 mm.</p>'}
        </div>
    `).join('');
}

function renderCostos(c) {
    const partidas = c.partidas.map((p) => `
        <tr><td>${esc(p.concepto)}</td><td class="num">${dinero(p.mxn)}</td></tr>
    `).join('');

    const herrajes = c.detalle_herrajes.map((h) => `
        <tr><td>${esc(h.nombre)}</td><td class="num">${h.cantidad}</td><td class="num">${dinero(h.precio_mxn)}</td><td class="num">${dinero(h.subtotal_mxn)}</td></tr>
    `).join('');

    qs('tabla-costos').innerHTML = `
        <div class="costos-grid">
            <div>
                <table class="tabla">
                    <thead><tr><th>Partida</th><th class="num">MXN</th></tr></thead>
                    <tbody>${partidas}</tbody>
                    <tfoot>
                        <tr class="total"><td>Costo directo</td><td class="num">${dinero(c.costo_directo_mxn)}</td></tr>
                        <tr><td>Margen (${c.margen_pct} %)</td><td class="num">—</td></tr>
                        <tr><td>Precio sin IVA</td><td class="num">${dinero(c.precio_sin_iva_mxn)}</td></tr>
                        <tr><td>IVA (${c.iva_pct} %)</td><td class="num">${dinero(c.precio_con_iva_mxn - c.precio_sin_iva_mxn)}</td></tr>
                        <tr class="total"><td>Precio con IVA</td><td class="num">${dinero(c.precio_con_iva_mxn)}</td></tr>
                        <tr><td>Sugerido para vender</td><td class="num">${dinero(c.precio_redondeado_con_iva_mxn, 0)}</td></tr>
                        <tr><td>Utilidad estimada</td><td class="num">${dinero(c.utilidad_mxn)}</td></tr>
                    </tfoot>
                </table>
            </div>
            <div>
                <h3 class="sub">Herrajes</h3>
                <table class="tabla tabla-compacta">
                    <thead><tr><th>Herraje</th><th class="num">Cant.</th><th class="num">Unitario</th><th class="num">Subtotal</th></tr></thead>
                    <tbody>${herrajes}</tbody>
                </table>
                <p class="supuestos">${esc(c.supuestos.mano_obra)} ${esc(c.supuestos.precios)}</p>
            </div>
        </div>
    `;
}

qs('formulario').addEventListener('submit', (evento) => {
    evento.preventDefault();
    calcular();
});

qs('formulario').addEventListener('input', () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(calcular, 400);
});

qs('formulario').addEventListener('change', () => {
    actualizarPistas();
    clearTimeout(temporizador);
    temporizador = setTimeout(calcular, 200);
});

function setSelect(id, valor) {
    const select = qs(id);
    if (!select || valor === undefined || valor === null) {
        return;
    }
    if (![...select.options].some((o) => o.value === String(valor))) {
        const opcion = document.createElement('option');
        opcion.value = String(valor);
        opcion.textContent = String(valor);
        select.append(opcion);
    }
    select.value = String(valor);
}

function aplicarSpec(spec) {
    if (!spec) {
        return;
    }
    qs('tipo').value = spec.tipo || 'closet';
    qs('ancho').value = spec.espacio.ancho_mm;
    qs('alto').value = spec.espacio.alto_mm;
    qs('fondo').value = spec.espacio.fondo_mm;
    qs('zocalo').value = spec.parametros.zocalo_mm;
    qs('modulos').value = spec.parametros.modulos;
    qs('puertas').value = spec.parametros.puertas;
    qs('entrepanos').value = spec.parametros.entrepanos;
    qs('cajones').value = spec.parametros.cajones;
    setSelect('material_cuerpo', spec.materiales.cuerpo);
    setSelect('material_fondo', spec.materiales.fondo);
    setSelect('acabado', spec.acabado.clave);
    qs('infantil').checked = Boolean(spec.uso?.infantil);
    qs('margen').value = Math.round(Number(spec.costos.margen) * 100);
    qs('tarifa').value = spec.costos.tarifa_hora;
    qs('instalacion').value = spec.costos.instalacion_mxn;
    qs('presupuesto').value = spec.costos.presupuesto_mxn;
    actualizarPistas();
    actualizarNotaTipo();
}

const DEFAULTS = {
    closet: { ancho: 1800, alto: 2200, fondo: 600, zocalo: 100, modulos: 3, puertas: 3, entrepanos: 2, cajones: 0, nota: 'Clóset: módulos, puertas, entrepaños y cajones.' },
    librero: { ancho: 900, alto: 2000, fondo: 300, zocalo: 0, modulos: 2, puertas: 0, entrepanos: 4, cajones: 0, nota: 'Librero: entrepaños abiertos; puedes agregar puertas.' },
    escritorio: { ancho: 1200, alto: 750, fondo: 600, zocalo: 0, modulos: 1, puertas: 0, entrepanos: 0, cajones: 1, nota: 'Escritorio: solo se usan ancho, alto, fondo y cajones.' },
};

function actualizarNotaTipo() {
    const tipo = qs('tipo').value;
    const datos = DEFAULTS[tipo];
    qs('nota-tipo').textContent = datos ? datos.nota : '';
    ['modulos', 'puertas', 'entrepanos', 'zocalo'].forEach((id) => {
        const campo = qs(id);
        if (campo) {
            campo.disabled = tipo === 'escritorio';
        }
    });
}

function aplicarTipo() {
    const tipo = qs('tipo').value;
    const datos = DEFAULTS[tipo];
    if (!datos) {
        return;
    }
    ['ancho', 'alto', 'fondo', 'zocalo', 'modulos', 'puertas', 'entrepanos', 'cajones'].forEach((id) => {
        qs(id).value = datos[id];
    });
    qs('hueco_ancho').value = datos.ancho;
    qs('hueco_alto').value = datos.alto;
    actualizarNotaTipo();
    calcular();
}

qs('tipo').addEventListener('change', aplicarTipo);

function poblar(datos) {
    qs('nombre_diseno').value = datos.nombre || '';
    aplicarSpec(datos.spec);
}

async function cargarDiseno() {
    if (!disenoId) {
        return;
    }
    try {
        const respuesta = await fetch(`/api/v1/disenos/${disenoId}`, { headers: { Accept: 'application/json' } });
        if (respuesta.status === 401) {
            location.href = '/entrar?volver=' + encodeURIComponent(location.pathname + location.search);
            return;
        }
        const datos = await respuesta.json();
        if (!respuesta.ok || !datos.ok) {
            throw new Error(datos?.error?.mensaje || 'No se pudo abrir el diseño.');
        }
        poblar(datos.datos);
    } catch (error) {
        estado(error.message, true);
    }
}

async function guardar() {
    if (!csrf) {
        location.href = '/entrar?volver=' + encodeURIComponent(location.pathname + location.search);
        return;
    }

    const nota = qs('estado-guardado');
    const nombre = qs('nombre_diseno').value.trim() || `Clóset ${num('ancho')}×${num('alto')}`;
    nota.textContent = 'Guardando…';

    try {
        const respuesta = await fetch('/api/v1/disenos', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-Token': csrf,
            },
            body: JSON.stringify({ id: disenoId || null, nombre, spec: especificacion() }),
        });
        const datos = await respuesta.json();
        if (respuesta.status === 401) {
            location.href = '/entrar?volver=' + encodeURIComponent(location.pathname + location.search);
            return;
        }
        if (!respuesta.ok || !datos.ok) {
            throw new Error(datos?.error?.mensaje || 'No se pudo guardar.');
        }
        disenoId = datos.datos.id;
        history.replaceState(null, '', `/disenador?id=${disenoId}`);
        nota.textContent = `Guardado · versión ${datos.datos.version}`;
    } catch (error) {
        nota.textContent = error.message;
    }
}

function descargarCsv() {
    if (!ultimo) {
        return;
    }
    const espesores = new Map((ultimo.paneles || []).map((p) => [p.etiqueta, p.espesor_mm]));
    const filas = [['tipo', 'tablero', 'etiqueta', 'material', 'largo_mm', 'ancho_mm', 'espesor_mm', 'x_mm', 'y_mm']];
    (ultimo.corte.tableros || []).forEach((t) => {
        (t.piezas || []).forEach((p) => {
            filas.push(['pieza', t.indice, p.etiqueta, t.material_sku, p.largo_mm, p.ancho_mm, espesores.get(p.etiqueta) || '', p.x_mm, p.y_mm]);
        });
        (t.sobrantes || []).forEach((s) => {
            filas.push(['sobrante', t.indice, 'sobrante', t.material_sku, s.largo_mm, s.ancho_mm, '', s.x_mm, s.y_mm]);
        });
    });
    const csv = filas.map((f) => f.map((v) => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')).join('\r\n');
    const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' });
    const enlace = document.createElement('a');
    enlace.href = URL.createObjectURL(blob);
    enlace.download = 'tallerabierto-despiece.csv';
    enlace.click();
    URL.revokeObjectURL(enlace.href);
}

async function ajustarAlHueco() {
    const ancho = num('hueco_ancho');
    const alto = num('hueco_alto');
    const nota = qs('estado-ajuste');
    if (!ancho || !alto) {
        nota.textContent = 'Escribe el ancho y el alto del hueco.';
        return;
    }
    nota.textContent = 'Ajustando…';
    try {
        const respuesta = await fetch('/api/v1/ajustar', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ spec: especificacion(), hueco: { ancho_mm: ancho, alto_mm: alto } }),
        });
        const datos = await respuesta.json();
        if (!respuesta.ok || !datos.ok) {
            throw new Error(datos?.error?.mensaje || 'No se pudo ajustar.');
        }
        aplicarSpec(datos.datos.spec);
        nota.textContent = datos.datos.ajuste.join(' · ');
        render(datos.datos);
    } catch (error) {
        nota.textContent = error.message;
    }
}

document.querySelectorAll('.pasos-medida button').forEach((boton) => {
    boton.addEventListener('click', () => {
        const entrada = qs(boton.dataset.campo);
        if (!entrada) {
            return;
        }
        const delta = Number(boton.dataset.delta || 0);
        const minimo = Number(entrada.min || 0);
        const maximo = Number(entrada.max || 99999);
        entrada.value = Math.max(minimo, Math.min(maximo, Number(entrada.value || 0) + delta));
        entrada.dispatchEvent(new Event('input', { bubbles: true }));
    });
});

qs('ajustar').addEventListener('click', ajustarAlHueco);
qs('imprimir').addEventListener('click', () => window.print());
qs('guardar').addEventListener('click', guardar);
qs('csv').addEventListener('click', descargarCsv);

async function descargarPdf() {
    const nombre = qs('nombre_diseno').value.trim() || 'Mueble TallerAbierto';
    estado('Generando PDF…');
    try {
        const respuesta = await fetch('/api/v1/pdf', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ spec: especificacion(), nombre }),
        });
        if (!respuesta.ok) {
            const datos = await respuesta.json().catch(() => ({}));
            throw new Error(datos?.error?.mensaje || 'No se pudo generar el PDF.');
        }
        const blob = await respuesta.blob();
        const enlace = document.createElement('a');
        const slug = nombre.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'mueble';
        enlace.href = URL.createObjectURL(blob);
        enlace.download = `tallerabierto-${slug}.pdf`;
        enlace.click();
        URL.revokeObjectURL(enlace.href);
        estado('PDF descargado.');
    } catch (error) {
        estado(error.message, true);
    }
}

qs('pdf').addEventListener('click', descargarPdf);

function marcarVista(id) {
    ['v3d-armado', 'v3d-explotado', 'v3d-frente'].forEach((boton) => {
        qs(boton)?.classList.toggle('activo', boton === id);
    });
}

qs('v3d-armado')?.addEventListener('click', () => {
    visor?.setExplotado(false);
    marcarVista('v3d-armado');
});
qs('v3d-explotado')?.addEventListener('click', () => {
    visor?.setExplotado(true);
    marcarVista('v3d-explotado');
});
qs('v3d-frente')?.addEventListener('click', () => {
    visor?.vistaFrente();
    marcarVista('v3d-frente');
});

(async () => {
    await cargarCatalogo();
    if (disenoId) {
        await cargarDiseno();
    }
    await calcular();
})();
