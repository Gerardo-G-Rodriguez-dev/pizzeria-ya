const DURACION_PULSACION_MS = 500;
const DISTANCIA_MAXIMA_PX = 10;
const MARGEN_PANTALLA_PX = 8;
const DESPLAZAMIENTO_MENU_PX = 12;
const ESPERA_CLIC_MS = 350;
const VIBRACION_MS = 15;
const SELECTOR_INTERACTIVOS = 'a, button, input, select, textarea, label, form, [data-copiar]';

function accionesDe(fila) {
    const contenedor = fila.querySelector('.accion-fila');
    const acciones = [];

    contenedor.querySelectorAll(':scope > a, :scope > form').forEach((elemento) => {
        if (elemento.tagName === 'A') {
            acciones.push({
                texto: elemento.textContent.trim(),
                href: elemento.href,
                destructiva: false,
            });

            return;
        }

        const boton = elemento.querySelector('button[type="submit"]');

        if (boton === null) {
            return;
        }

        acciones.push({
            texto: boton.textContent.trim(),
            formulario: elemento,
            boton,
            destructiva: elemento.hasAttribute('data-confirmar'),
        });
    });

    return acciones;
}

function crearOpcion(accion, alElegir) {
    const opcion = document.createElement(accion.href ? 'a' : 'button');

    opcion.className = 'menu-fila-opcion';
    opcion.setAttribute('role', 'menuitem');
    opcion.textContent = accion.texto;

    if (accion.destructiva) {
        opcion.classList.add('destructiva');
    }

    if (accion.href) {
        opcion.href = accion.href;

        return opcion;
    }

    opcion.type = 'button';
    opcion.addEventListener('click', () => {
        alElegir();
        accion.formulario.requestSubmit(accion.boton);
    });

    return opcion;
}

export function iniciarMenuFila() {
    const filas = Array.from(document.querySelectorAll('tbody tr'))
        .filter((fila) => fila.querySelector('.accion-fila') !== null);

    if (filas.length === 0) {
        return;
    }

    filas.forEach((fila) => fila.classList.add('fila-con-menu'));

    let temporizador = null;
    let temporizadorClic = null;
    let punto = null;
    let filaPulsada = null;
    let filaActiva = null;
    let menu = null;
    let suprimirClic = false;

    function cancelarPulsacion() {
        clearTimeout(temporizador);

        temporizador = null;
        punto = null;
        filaPulsada = null;
    }

    function programarFinDeSupresion() {
        clearTimeout(temporizadorClic);

        temporizadorClic = setTimeout(() => {
            suprimirClic = false;
        }, ESPERA_CLIC_MS);
    }

    function cerrarMenu() {
        if (menu === null) {
            return;
        }

        menu.remove();
        menu = null;

        if (filaActiva !== null) {
            filaActiva.classList.remove('fila-activa');
            filaActiva = null;
        }
    }

    function abrirMenu(fila, x, y) {
        const acciones = accionesDe(fila);

        if (acciones.length === 0) {
            return;
        }

        cerrarMenu();

        menu = document.createElement('div');
        menu.className = 'menu-fila';
        menu.setAttribute('role', 'menu');

        const nombre = fila.querySelector('td')?.textContent.trim() ?? '';

        if (nombre !== '') {
            const titulo = document.createElement('div');

            titulo.className = 'menu-fila-titulo';
            titulo.textContent = nombre;
            menu.appendChild(titulo);
        }

        acciones.forEach((accion) => menu.appendChild(crearOpcion(accion, cerrarMenu)));

        document.body.appendChild(menu);

        const caja = menu.getBoundingClientRect();
        const maximoIzquierda = window.innerWidth - caja.width - MARGEN_PANTALLA_PX;
        const maximoArriba = window.innerHeight - caja.height - MARGEN_PANTALLA_PX;

        menu.style.left = `${Math.max(MARGEN_PANTALLA_PX, Math.min(x + DESPLAZAMIENTO_MENU_PX, maximoIzquierda))}px`;
        menu.style.top = `${Math.max(MARGEN_PANTALLA_PX, Math.min(y + DESPLAZAMIENTO_MENU_PX, maximoArriba))}px`;

        filaActiva = fila;
        filaActiva.classList.add('fila-activa');

        menu.querySelector('.menu-fila-opcion')?.focus({ preventScroll: true });
    }

    function iniciarPulsacion(evento) {
        const fila = evento.target.closest('tr.fila-con-menu');

        if (fila === null || evento.target.closest(SELECTOR_INTERACTIVOS) !== null) {
            return;
        }

        punto = { x: evento.clientX, y: evento.clientY };
        filaPulsada = fila;

        temporizador = setTimeout(() => {
            const origen = punto;
            const objetivo = filaPulsada;

            cancelarPulsacion();

            if (origen === null || objetivo === null) {
                return;
            }

            suprimirClic = true;

            if (navigator.vibrate) {
                navigator.vibrate(VIBRACION_MS);
            }

            abrirMenu(objetivo, origen.x, origen.y);
        }, DURACION_PULSACION_MS);
    }

    document.addEventListener('pointerdown', (evento) => {
        const esTactil = evento.pointerType !== 'mouse';

        if (menu !== null && !menu.contains(evento.target)) {
            cerrarMenu();

            if (esTactil) {
                suprimirClic = true;
            }
        }

        if (!esTactil || !evento.isPrimary) {
            return;
        }

        iniciarPulsacion(evento);
    }, true);

    document.addEventListener('pointermove', (evento) => {
        if (punto === null) {
            return;
        }

        const distancia = Math.hypot(evento.clientX - punto.x, evento.clientY - punto.y);

        if (distancia > DISTANCIA_MAXIMA_PX) {
            cancelarPulsacion();
        }
    });

    ['pointerup', 'pointercancel'].forEach((nombre) => {
        document.addEventListener(nombre, () => {
            cancelarPulsacion();

            if (suprimirClic) {
                programarFinDeSupresion();
            }
        });
    });

    document.addEventListener('click', (evento) => {
        if (!suprimirClic) {
            return;
        }

        evento.preventDefault();
        evento.stopPropagation();
        suprimirClic = false;
    }, true);

    document.addEventListener('contextmenu', (evento) => {
        const enFilaConMenu = evento.target.closest('tr.fila-con-menu') !== null;
        const enElementoPropio = evento.target.closest(SELECTOR_INTERACTIVOS) !== null;

        if (enFilaConMenu && !enElementoPropio && window.matchMedia('(hover: none)').matches) {
            evento.preventDefault();
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape' || menu === null) {
            return;
        }

        const fila = filaActiva;

        cerrarMenu();

        if (fila !== null) {
            fila.focus({ preventScroll: true });
        }
    });

    window.addEventListener('scroll', cerrarMenu, { capture: true, passive: true });
    window.addEventListener('resize', cerrarMenu);
    window.addEventListener('pageshow', cerrarMenu);
}