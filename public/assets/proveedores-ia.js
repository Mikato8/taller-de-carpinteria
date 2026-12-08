(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const $ = (id) => document.getElementById(id);
    const estado = (texto, error = false) => {
        const el = $('proveedor-estado');
        el.textContent = texto;
        el.classList.toggle('error', error);
    };
    $('proveedor')?.addEventListener('change', () => {
        const opcion = $('proveedor').selectedOptions[0];
        if (opcion) {
            $('modelo').value = opcion.dataset.modelo || '';
            $('proveedor-ayuda').textContent = opcion.dataset.nota || '';
            const custom = $('proveedor').value === 'custom';
            $('base-url-grupo').hidden = !custom;
            $('base_url').required = custom;
            $('api_key').required = !custom;
            if (custom) {
                $('modelo').placeholder = 'Ej. gpt-oss-120b';
            }
        }
    });

    $('proveedor-form')?.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        estado('Guardando…');
        try {
            const r = await fetch('/api/v1/ia/proveedores', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify({
                    proveedor: $('proveedor').value,
                    etiqueta: $('etiqueta').value,
                    modelo: $('modelo').value,
                    base_url: $('base_url').value,
                    api_key: $('api_key').value,
                    activo: $('activo').checked,
                }),
            });
            const datos = await r.json().catch(() => ({}));
            if (!r.ok || !datos.ok) {
                estado(datos?.error?.mensaje || 'No se pudo guardar.', true);
                return;
            }
            estado('Guardado. Recargando…');
            window.location.reload();
        } catch (e) {
            estado('Error de red al guardar.', true);
        }
    });

    async function accion(id, ruta, metodo = 'POST') {
        const r = await fetch(ruta, { method: metodo, headers: { Accept: 'application/json', 'X-CSRF-Token': csrf } });
        const datos = await r.json().catch(() => ({}));
        if (!r.ok || !datos.ok) {
            throw new Error(datos?.error?.mensaje || 'No se pudo completar la acción.');
        }
        return datos.datos;
    }

    document.querySelectorAll('.proveedor-item').forEach((item) => {
        const id = item.dataset.id;
        const resultado = item.querySelector('.proveedor-resultado');
        item.querySelector('[data-probar]')?.addEventListener('click', async () => {
            resultado.textContent = 'Probando…';
            try {
                const datos = await accion(id, `/api/v1/ia/proveedores/${id}/probar`);
                resultado.textContent = 'Respuesta: ' + (datos?.respuesta || 'OK');
            } catch (e) {
                resultado.textContent = e.message;
            }
        });
        item.querySelector('[data-activar]')?.addEventListener('click', async () => {
            try {
                await accion(id, `/api/v1/ia/proveedores/${id}/activar`);
                window.location.reload();
            } catch (e) {
                resultado.textContent = e.message;
            }
        });
        item.querySelector('[data-eliminar]')?.addEventListener('click', async () => {
            if (!window.confirm('¿Eliminar este proveedor y su clave?')) return;
            try {
                await accion(id, `/api/v1/ia/proveedores/${id}`, 'DELETE');
                item.remove();
            } catch (e) {
                resultado.textContent = e.message;
            }
        });
    });
})();
