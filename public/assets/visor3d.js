import * as THREE from './three/three.module.js';

const COLORES = {
    estructura: 0xd8b48c,
    puerta: 0xc07a4e,
    fondo: 0xe7dccb,
    entrepano: 0xdec09a,
    cajon: 0xb5794f,
    zocalo: 0xc9a578,
};

export function crearVisor(contenedor) {
    if (!contenedor) {
        return null;
    }

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, preserveDrawingBuffer: true });
    } catch (error) {
        contenedor.innerHTML = '<p class="visor-error">Tu navegador no pudo iniciar WebGL. El plano 2D sigue disponible.</p>';
        return null;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setClearColor(0x000000, 0);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    contenedor.append(renderer.domElement);

    const tooltip = document.createElement('div');
    tooltip.className = 'visor-tooltip';
    tooltip.hidden = true;
    contenedor.append(tooltip);
    const raycaster = new THREE.Raycaster();
    const puntero = new THREE.Vector2();

    const escena = new THREE.Scene();
    const camara = new THREE.PerspectiveCamera(35, 1, 0.05, 100);

    escena.add(new THREE.HemisphereLight(0xffffff, 0x6b5b4b, 2.1));
    const sol = new THREE.DirectionalLight(0xffffff, 2.2);
    sol.position.set(3, 5, 4);
    escena.add(sol);
    const relleno = new THREE.DirectionalLight(0xffe2c4, 0.8);
    relleno.position.set(-4, 2, -2);
    escena.add(relleno);

    const base = new THREE.Group();
    escena.add(base);

    let grupo = null;
    let radio = 3.2;
    let theta = 0.7;
    let phi = 1.15;
    let explotado = false;
    let mallas = [];

    function medir() {
        const w = contenedor.clientWidth || 640;
        const h = contenedor.clientHeight || 420;
        renderer.setSize(w, h, false);
        camara.aspect = w / h;
        camara.updateProjectionMatrix();
    }

    function aplicarCamara() {
        camara.position.set(
            radio * Math.sin(phi) * Math.cos(theta),
            radio * Math.cos(phi),
            radio * Math.sin(phi) * Math.sin(theta)
        );
        camara.lookAt(0, 0, 0);
    }

    function render() {
        renderer.render(escena, camara);
    }

    function ejeMenor(dx, dy, dz) {
        if (dx <= dy && dx <= dz) {
            return new THREE.Vector3(1, 0, 0);
        }
        if (dy <= dz) {
            return new THREE.Vector3(0, 1, 0);
        }
        return new THREE.Vector3(0, 0, 1);
    }

    function limpiar() {
        if (grupo) {
            base.remove(grupo);
            grupo.traverse((objeto) => {
                if (objeto.geometry) {
                    objeto.geometry.dispose();
                }
                if (objeto.material) {
                    if (Array.isArray(objeto.material)) {
                        objeto.material.forEach((m) => m.dispose());
                    } else {
                        objeto.material.dispose();
                    }
                }
            });
        }
        grupo = new THREE.Group();
        base.add(grupo);
        mallas = [];
    }

    function actualizar(datos) {
        if (!datos || !datos.paneles || !datos.spec) {
            return;
        }
        limpiar();

        const linea = new THREE.LineBasicMaterial({ color: 0x3a2a1c, transparent: true, opacity: 0.32 });
        let minX = Infinity, minY = Infinity, minZ = Infinity;
        let maxX = -Infinity, maxY = -Infinity, maxZ = -Infinity;

        datos.paneles.forEach((panel) => {
            const { dx, dy, dz } = panel.dim || { dx: 18, dy: 500, dz: 500 };
            const geometria = new THREE.BoxGeometry(
                Math.max(dx, 1) / 1000,
                Math.max(dy, 1) / 1000,
                Math.max(dz, 1) / 1000
            );
            const material = new THREE.MeshStandardMaterial({
                color: COLORES[panel.rol] || COLORES.estructura,
                roughness: 0.82,
                metalness: 0.02,
            });
            const aristas = new THREE.EdgesGeometry(geometria);
            const ejeBase = ejeMenor(dx, dy, dz);

            (panel.posiciones || []).forEach((q) => {
                minX = Math.min(minX, q.x); maxX = Math.max(maxX, q.x + dx);
                minY = Math.min(minY, q.y); maxY = Math.max(maxY, q.y + dy);
                minZ = Math.min(minZ, q.z); maxZ = Math.max(maxZ, q.z + dz);
                const malla = new THREE.Mesh(geometria, material);
                malla.position.set(
                    (q.x + dx / 2) / 1000,
                    (q.y + dy / 2) / 1000,
                    (q.z + dz / 2) / 1000
                );
                malla.add(new THREE.LineSegments(aristas, linea));
                malla.userData.panel = panel;
                malla.userData.eje = ejeBase.clone();
                malla.userData.explode = panel.rol === 'puerta' ? 0.4 : (panel.rol === 'entrepano' ? 0.22 : 0.3);
                grupo.add(malla);
                mallas.push(malla);
            });
        });

        if (mallas.length === 0) {
            radio = 3.2;
            aplicarCamara();
            medir();
            render();
            return;
        }

        const centro = new THREE.Vector3(
            ((minX + maxX) / 2) / 1000,
            ((minY + maxY) / 2) / 1000,
            ((minZ + maxZ) / 2) / 1000
        );
        mallas.forEach((malla) => {
            malla.position.sub(centro);
            malla.userData.base = malla.position.clone();
            const signo = Math.sign(malla.position.dot(malla.userData.eje)) || 1;
            malla.userData.eje.multiplyScalar(signo);
        });

        radio = Math.max(0.7, Math.max(maxX - minX, maxY - minY, maxZ - minZ) / 1000 * 1.15);
        const estabaExplotado = explotado;
        explotado = false;
        aplicarCamara();
        medir();
        if (estabaExplotado) {
            setExplotado(true);
        } else {
            render();
        }
    }

    function setExplotado(valor) {
        explotado = Boolean(valor);
        mallas.forEach((malla) => {
            const destino = malla.userData.base.clone();
            if (explotado) {
                destino.addScaledVector(malla.userData.eje, malla.userData.explode || 0.3);
            }
            malla.position.copy(destino);
        });
        render();
    }

    function vistaFrente() {
        theta = Math.PI / 2;
        phi = Math.PI / 2;
        aplicarCamara();
        render();
    }

    function arrastrar(evento) {
        if (evento.buttons !== 1) {
            return;
        }
        const inicioX = evento.clientX;
        const inicioY = evento.clientY;
        const mover = (e) => {
            theta -= (e.clientX - inicioX) * 0.01;
            phi = Math.min(Math.PI - 0.12, Math.max(0.12, phi - (e.clientY - inicioY) * 0.01));
            aplicarCamara();
            render();
        };
        const soltar = () => {
            window.removeEventListener('pointermove', mover);
            window.removeEventListener('pointerup', soltar);
        };
        window.addEventListener('pointermove', mover);
        window.addEventListener('pointerup', soltar);
    }

    renderer.domElement.addEventListener('pointerdown', arrastrar);
    renderer.domElement.addEventListener('wheel', (e) => {
        e.preventDefault();
        radio = Math.min(12, Math.max(1.5, radio * (e.deltaY > 0 ? 1.08 : 0.92)));
        aplicarCamara();
        render();
    }, { passive: false });

    function mostrarTooltip(evento) {
        if (mallas.length === 0) {
            return;
        }
        const rect = renderer.domElement.getBoundingClientRect();
        puntero.x = ((evento.clientX - rect.left) / rect.width) * 2 - 1;
        puntero.y = -((evento.clientY - rect.top) / rect.height) * 2 + 1;
        raycaster.setFromCamera(puntero, camara);
        const impactos = raycaster.intersectObjects(mallas, false);
        if (impactos.length === 0) {
            tooltip.hidden = true;
            return;
        }
        const panel = impactos[0].object.userData.panel || {};
        const dim = panel.dim || { dx: 0, dy: 0, dz: 0 };
        const nombre = panel.etiqueta || 'Pieza';
        const numero = panel.numero ? '#' + panel.numero + ' · ' : '';
        const largo = Math.round(panel.largo_mm || dim.dx || 0);
        const ancho = Math.round(panel.ancho_mm || dim.dz || 0);
        const espesor = Math.round(panel.espesor_mm || dim.dy || 0);
        tooltip.textContent = `${numero}${nombre} · ${largo} × ${ancho} × ${espesor} mm`;
        const x = Math.min(rect.width - 220, Math.max(8, evento.clientX - rect.left + 12));
        const y = Math.max(8, evento.clientY - rect.top - 36);
        tooltip.style.left = `${x}px`;
        tooltip.style.top = `${y}px`;
        tooltip.hidden = false;
    }

    renderer.domElement.addEventListener('pointermove', mostrarTooltip);
    renderer.domElement.addEventListener('pointerdown', mostrarTooltip);
    renderer.domElement.addEventListener('pointerleave', () => { tooltip.hidden = true; });

    if ('ResizeObserver' in window) {
        new ResizeObserver(() => {
            medir();
            render();
        }).observe(contenedor);
    }

    medir();
    aplicarCamara();

    function capturar(formato = 'png') {
        try {
            tooltip.hidden = true;
            render();
            if (formato === 'jpeg') {
                return renderer.domElement.toDataURL('image/jpeg', 0.88);
            }
            return renderer.domElement.toDataURL('image/png');
        } catch (error) {
            return null;
        }
    }

    return {
        actualizar,
        setExplotado,
        vistaFrente,
        capturar,
    };
}
