import { esEnlaceDeNavegacion } from '../compartido/cargando';

const UMBRAL_OCULTAR_PX = 120;
const DELTA_MINIMO_PX = 8;
const DURACION_SALIDA_MS = 180;
const RETRASO_ESCALONADO_MS = 80;
const RETRASO_MAXIMO_MS = 320;
const LIMPIEZA_REVELADO_MS = 1200;
const UMBRAL_VISIBILIDAD = 0.12;
const SELECTOR_REVELAR = [
    '#menu h2',
    '#menu .nav-pills',
    '#menu .card',
    '#promociones h2',
    '#promociones .card',
    '#nosotros h2',
    '#nosotros .imagen-redondeada',
    '#nosotros .card',
    '#resenas h2',
    '#resenas .card',
    '#ubicacion h2',
    '#ubicacion .mapa',
    '#ubicacion .card',
].join(', ');

function prefiereMenosMovimiento() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function iniciarBarra() {
    const barra = document.querySelector('.barra-vidrio');

    if (barra === null) {
        return;
    }

    let ultimaPosicion = window.scrollY;
    let pendiente = false;

    function actualizar() {
        pendiente = false;

        const posicion = Math.max(0, window.scrollY);
        const diferencia = posicion - ultimaPosicion;
        const menuAbierto = document.querySelector('#menu-navegacion.show') !== null;

        barra.classList.toggle('barra-sombra', posicion > 8);

        if (menuAbierto || barra.matches(':focus-within') || posicion < UMBRAL_OCULTAR_PX) {
            barra.classList.remove('barra-oculta');
        } else if (Math.abs(diferencia) >= DELTA_MINIMO_PX) {
            barra.classList.toggle('barra-oculta', diferencia > 0);
        }

        if (Math.abs(diferencia) >= DELTA_MINIMO_PX) {
            ultimaPosicion = posicion;
        }
    }

    window.addEventListener('scroll', () => {
        if (!pendiente) {
            pendiente = true;
            requestAnimationFrame(actualizar);
        }
    }, { passive: true });

    actualizar();
}

function iniciarSalidaDePagina() {
    if (prefiereMenosMovimiento()) {
        return;
    }

    document.addEventListener('click', (evento) => {
        const enlace = evento.target.closest('a[href]');

        if (enlace === null || !esEnlaceDeNavegacion(evento, enlace)) {
            return;
        }

        evento.preventDefault();
        document.body.classList.add('pagina-saliendo');

        setTimeout(() => {
            window.location.href = enlace.href;
        }, DURACION_SALIDA_MS);
    });

    window.addEventListener('pageshow', () => {
        document.body.classList.remove('pagina-saliendo');
    });
}

function iniciarRevelado() {
    if (prefiereMenosMovimiento() || !('IntersectionObserver' in window)) {
        return;
    }

    const observador = new IntersectionObserver((entradas) => {
        entradas.forEach((entrada) => {
            if (!entrada.isIntersecting) {
                return;
            }

            const elemento = entrada.target;

            elemento.classList.add('revelado');
            observador.unobserve(elemento);

            setTimeout(() => {
                elemento.classList.remove('revelar', 'revelado');
                elemento.style.transitionDelay = '';
            }, LIMPIEZA_REVELADO_MS);
        });
    }, { threshold: UMBRAL_VISIBILIDAD });

    document.querySelectorAll(SELECTOR_REVELAR).forEach((elemento) => {
        if (elemento.getBoundingClientRect().top < window.innerHeight) {
            return;
        }

        const posicion = Array.from(elemento.parentElement.children).indexOf(elemento);
        const retraso = Math.min(posicion * RETRASO_ESCALONADO_MS, RETRASO_MAXIMO_MS);

        elemento.style.transitionDelay = `${retraso}ms`;
        elemento.classList.add('revelar');
        observador.observe(elemento);
    });
}

export function animarContador() {
    const contador = document.getElementById('contador-carrito');

    if (contador === null) {
        return;
    }

    contador.classList.remove('animar-pulso');
    void contador.offsetWidth;
    contador.classList.add('animar-pulso');
}

export function iniciarAnimaciones() {
    iniciarBarra();
    iniciarSalidaDePagina();
    iniciarRevelado();
}