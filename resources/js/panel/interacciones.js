import $ from 'jquery';
import { programarCarga } from '../compartido/cargando';

const ELEMENTOS_INTERACTIVOS = 'a, button, form, input, select, textarea, label, [data-copiar]';

function abrirFila($fila) {
    programarCarga();
    window.location.href = $fila.data('url');
}

export function iniciarFilasEnlazadas() {
    $('tr[data-url]').attr('tabindex', '0');

    $(document).on('click', 'tr[data-url]', function (evento) {
        if ($(evento.target).closest(ELEMENTOS_INTERACTIVOS).length > 0) {
            return;
        }

        abrirFila($(this));
    });

    $(document).on('keydown', 'tr[data-url]', function (evento) {
        if (evento.key !== 'Enter' || evento.target !== this) {
            return;
        }

        evento.preventDefault();
        abrirFila($(this));
    });
}

export function iniciarSelectoresAutomaticos() {
    $(document).on('change', '[data-enviar-al-cambiar]', function () {
        this.form.requestSubmit();
    });
}