import $ from 'jquery';

export function iniciarCancelacion() {
    const $formulario = $('#formulario-cancelacion');

    if ($formulario.length === 0) {
        return;
    }

    function actualizarCampoNota() {
        const motivo = $formulario.find('input[name="motivo"]:checked').val();

        $('#campo-nota').toggleClass('d-none', motivo !== 'otro');
    }

    $formulario.on('change', 'input[name="motivo"]', actualizarCampoNota);

    actualizarCampoNota();
}