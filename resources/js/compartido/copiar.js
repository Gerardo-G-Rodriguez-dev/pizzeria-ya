import { mostrarAviso } from './alertas';
import { copiarTexto } from './portapapeles';

const DURACION_TEXTO_BOTON_MS = 2000;
const TEXTO_BOTON_COPIADO = '¡Copiado!';
const MENSAJE_PREDETERMINADO = 'Copiado.';
const MENSAJE_ERROR = 'No se pudo copiar. Selecciona el texto y cópialo manualmente.';

function marcarBoton(elemento) {
    if (!elemento.classList.contains('boton-copiar')) {
        return;
    }

    clearTimeout(Number(elemento.dataset.temporizador));

    const icono = elemento.querySelector('i.bi');

    if (icono !== null) {
        icono.classList.replace('bi-clipboard', 'bi-clipboard-check');

        const temporizadorIcono = setTimeout(() => {
            icono.classList.replace('bi-clipboard-check', 'bi-clipboard');
        }, DURACION_TEXTO_BOTON_MS);

        elemento.dataset.temporizador = String(temporizadorIcono);

        return;
    }

    const original = elemento.dataset.textoOriginal ?? elemento.textContent;

    elemento.dataset.textoOriginal = original;
    elemento.textContent = TEXTO_BOTON_COPIADO;

    const temporizador = setTimeout(() => {
        elemento.textContent = original;
    }, DURACION_TEXTO_BOTON_MS);

    elemento.dataset.temporizador = String(temporizador);
}

async function copiarElemento(elemento) {
    const valor = elemento.dataset.copiar;

    if (!valor) {
        return;
    }

    const copiado = await copiarTexto(valor);

    if (!copiado) {
        mostrarAviso(MENSAJE_ERROR, 'error');

        return;
    }

    marcarBoton(elemento);
    mostrarAviso(elemento.dataset.copiarMensaje ?? MENSAJE_PREDETERMINADO, 'exito');
}

export function iniciarCopiado() {
    document.addEventListener('click', (evento) => {
        const elemento = evento.target.closest('[data-copiar]');

        if (elemento !== null) {
            copiarElemento(elemento);
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Enter' && evento.key !== ' ') {
            return;
        }

        const elemento = evento.target.closest('[data-copiar][role="button"]');

        if (elemento === null) {
            return;
        }

        evento.preventDefault();
        copiarElemento(elemento);
    });
}