(() => {
    let limpiar = null;

    function mostrar(src) {
        if (!src) return;
        if (limpiar) limpiar();

        const overlay = document.createElement('div');
        overlay.className = 'visor-imagen-overlay';

        const panel = document.createElement('section');
        panel.className = 'visor-imagen-panel';
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-modal', 'true');
        panel.setAttribute('aria-labelledby', 'visor-imagen-titulo');

        const cab = document.createElement('div');
        cab.className = 'visor-imagen-cab';
        const titulo = document.createElement('h2');
        titulo.id = 'visor-imagen-titulo';
        titulo.textContent = 'Vista 3D del despiece';
        const cerrar = document.createElement('button');
        cerrar.type = 'button';
        cerrar.className = 'visor-imagen-cerrar';
        cerrar.setAttribute('aria-label', 'Cerrar vista de imagen');
        cerrar.textContent = 'Cerrar';
        cab.append(titulo, cerrar);

        const img = document.createElement('img');
        img.className = 'visor-imagen-img';
        img.src = src;
        img.alt = 'Vista 3D del despiece de las piezas';

        const acciones = document.createElement('div');
        acciones.className = 'visor-imagen-acciones';
        const descargar = document.createElement('a');
        descargar.className = 'boton';
        descargar.href = src;
        descargar.download = 'tallerabierto-vista-3d.png';
        descargar.textContent = 'Descargar PNG';
        const cerrar2 = document.createElement('button');
        cerrar2.type = 'button';
        cerrar2.className = 'boton secundario';
        cerrar2.textContent = 'Volver';
        acciones.append(descargar, cerrar2);

        panel.append(cab, img, acciones);
        overlay.append(panel);
        document.body.append(overlay);
        document.body.classList.add('visor-imagen-abierto');

        const cerrarTodo = () => {
            overlay.remove();
            document.body.classList.remove('visor-imagen-abierto');
            document.removeEventListener('keydown', alEscape);
            limpiar = null;
        };
        const alEscape = (evento) => {
            if (evento.key === 'Escape') cerrarTodo();
        };
        cerrar.addEventListener('click', cerrarTodo);
        cerrar2.addEventListener('click', cerrarTodo);
        overlay.addEventListener('click', (evento) => {
            if (evento.target === overlay) cerrarTodo();
        });
        document.addEventListener('keydown', alEscape);
        limpiar = cerrarTodo;
        cerrar.focus();
    }

    window.VisorImagen = { mostrar };
})();
