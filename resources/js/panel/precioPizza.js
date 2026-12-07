import $ from 'jquery';
import { formatearPrecio } from '../compartido/formato';

const RETRASO_MS = 200;

export function iniciarPrecioPizza() {
    const $formulario = $('#formulario-pizza');

    if ($formulario.length === 0) {
        return;
    }

    const url = $formulario.data('urlPrecio');
    let temporizador = null;
    let numeroSolicitud = 0;

    function identificadoresMarcados() {
        return $formulario
            .find('input[name="ingredientes[]"]:checked')
            .map(function () {
                return Number(this.value);
            })
            .get();
    }

    function solicitarPrecio() {
        numeroSolicitud += 1;
        const numeroActual = numeroSolicitud;

        $.ajax({
            url,
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            },
            data: JSON.stringify({ ingredientes: identificadoresMarcados() }),
        })
            .done((respuesta) => {
                if (numeroActual === numeroSolicitud) {
                    $('#precio-calculado').text(formatearPrecio(respuesta.precio));
                }
            })
            .fail(() => {
                $('#precio-calculado').text('—');
            });
    }

    function programarActualizacion() {
        clearTimeout(temporizador);
        temporizador = setTimeout(solicitarPrecio, RETRASO_MS);
    }

    $formulario.on('change', 'input[name="ingredientes[]"]', programarActualizacion);

    programarActualizacion();
}