(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    for (const boton of document.querySelectorAll('[data-borrar]')) {
        boton.addEventListener('click', async () => {
            if (!window.confirm('¿Borrar este boceto y su foto?')) {
                return;
            }
            const id = Number(boton.dataset.borrar);
            const respuesta = await fetch(`/api/v1/bocetos/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
            });
            if (respuesta.status === 401) {
                window.location.href = '/entrar?volver=' + encodeURIComponent('/bocetos');
                return;
            }
            const datos = await respuesta.json().catch(() => ({}));
            if (!respuesta.ok || !datos.ok) {
                window.alert(datos?.error?.mensaje || 'No se pudo borrar el boceto.');
                return;
            }
            boton.closest('.boceto-card')?.remove();
            if (document.querySelectorAll('.boceto-card').length === 0) {
                window.location.reload();
            }
        });
    }
})();
