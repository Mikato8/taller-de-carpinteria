(() => {
    const botones = document.querySelectorAll('[data-ver-password]');
    for (const boton of botones) {
        const input = document.getElementById(boton.getAttribute('aria-controls'));
        if (!input) {
            continue;
        }
        boton.hidden = false;
        boton.addEventListener('click', () => {
            const mostrar = input.type === 'password';
            input.type = mostrar ? 'text' : 'password';
            input.spellcheck = false;
            boton.textContent = mostrar ? 'Ocultar' : 'Ver';
            boton.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
            const etiqueta = mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña';
            boton.setAttribute('aria-label', etiqueta);
            boton.setAttribute('title', etiqueta);
            input.focus({ preventScroll: true });
        });
    }
})();
