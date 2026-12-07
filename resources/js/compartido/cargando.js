const RETRASO_MS = 300;
const SEGURIDAD_MS = 20000;

let temporizadorMostrar = null;
let temporizadorSeguridad = null;

function obtenerPantalla() {
    return document.getElementById('pantalla-carga');
}

function activar() {
    const pantalla = obtenerPantalla();

    if (pantalla === null) {
        return;
    }

    pantalla.classList.add('visible');
    pantalla.setAttribute('aria-hidden', 'false');

    clearTimeout(temporizadorSeguridad);
    temporizadorSeguridad = setTimeout(ocultarCarga, SEGURIDAD_MS);
}

export function programarCarga() {
    clearTimeout(temporizadorMostrar);
    temporizadorMostrar = setTimeout(activar, RETRASO_MS);
}

export function bloquearPantalla() {
    clearTimeout(temporizadorMostrar);
    activar();
}

export function ocultarCarga() {
    clearTimeout(temporizadorMostrar);
    clearTimeout(temporizadorSeguridad);

    const pantalla = obtenerPantalla();

    if (pantalla === null) {
        return;
    }

    pantalla.classList.remove('visible');
    pantalla.setAttribute('aria-hidden', 'true');
}

export function esEnlaceDeNavegacion(evento, enlace) {    

    if (evento.defaultPrevented || evento.button !== 0) {
        return false;
    }

    if (evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) {
        return false;
    }

    if (enlace.target && enlace.target !== '_self') {
        return false;
    }

    const atributosQueNoNavegan = ['download', 'data-bs-toggle', 'data-sin-carga'];

    if (atributosQueNoNavegan.some((atributo) => enlace.hasAttribute(atributo))) {
        return false;
    }

    if (enlace.getAttribute('href').startsWith('#')) {
        return false;
    }

    if (!['http:', 'https:'].includes(enlace.protocol)) {
        return false;
    }

    if (enlace.origin !== window.location.origin) {
        return false;
    }

    const mismaPagina = enlace.pathname === window.location.pathname
        && enlace.search === window.location.search;

    return !(mismaPagina && enlace.hash !== '');
}

function alHacerClic(evento) {
    const enlace = evento.target.closest('a[href]');

    if (enlace !== null && esEnlaceDeNavegacion(evento, enlace)) {
        programarCarga();
    }
}

function alEnviarFormulario(evento) {
    if (evento.defaultPrevented) {
        return;
    }

    const formulario = evento.target;

    if (formulario.target && formulario.target !== '_self') {
        return;
    }

    programarCarga();
}

export function iniciarCarga() {
    document.addEventListener('click', alHacerClic);
    document.addEventListener('submit', alEnviarFormulario);
    window.addEventListener('pageshow', ocultarCarga);
}