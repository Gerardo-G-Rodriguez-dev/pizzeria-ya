import $ from 'jquery';
import { formatearPrecio } from '../compartido/formato';
import { bloquearPantalla } from '../compartido/cargando';

export function iniciarFormularioPedido() {
    const $formulario = $('#formulario-pedido');

    if ($formulario.length === 0) {
        return;
    }

    const subtotal = Number($formulario.data('subtotal'));
    const costoEnvio = Number($formulario.data('costoEnvio'));
    const pedidoMinimo = Number($formulario.data('pedidoMinimo'));
        const pausado = Number($formulario.data('pausado')) === 1;

    function tipoSeleccionado() {
        return $formulario.find('input[name="tipo"]:checked').val();
    }

    function actualizarTipo() {
        const esDomicilio = tipoSeleccionado() === 'domicilio';
        const envio = esDomicilio ? costoEnvio : 0;
        const bajoElMinimo = esDomicilio && subtotal < pedidoMinimo;

        $('#campo-direccion').toggleClass('d-none', !esDomicilio);
        $('#campo-sucursal').toggleClass('d-none', esDomicilio);
        $('#monto-envio').text(formatearPrecio(envio));
        $('#monto-total').text(formatearPrecio(subtotal + envio));
        $('#aviso-minimo').toggleClass('d-none', !bajoElMinimo);
        $('#boton-realizar-pedido').prop('disabled', bajoElMinimo || pausado);
    }

    function actualizarMetodoPago() {
        const esTransferencia = $('#metodo-pago').val() === 'transferencia';

        $('#datos-transferencia').toggleClass('d-none', !esTransferencia);
    }

    $formulario.on('change', 'input[name="tipo"]', actualizarTipo);
    $formulario.on('change', '#metodo-pago', actualizarMetodoPago);

    $formulario.on('submit', () => {
        bloquearPantalla();
    });

    actualizarTipo();
    actualizarMetodoPago();
}