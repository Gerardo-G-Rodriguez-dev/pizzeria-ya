import $ from 'jquery';
import { bloquearPantalla } from '../compartido/cargando';
import { escaparHtml, formatearPrecio } from '../compartido/formato';

const RETRASO_MS = 250;
const CANTIDAD_MINIMA = 1;
const CANTIDAD_MAXIMA = 20;

export function iniciarPedidoManual() {
    const $formulario = $('#formulario-pedido-manual');

    if ($formulario.length === 0) {
        return;
    }

    const catalogo = JSON.parse($formulario.attr('data-catalogo'));
    const urlCotizar = $formulario.attr('data-url-cotizar');
    const cotizacionVacia = {
        subtotal: 0,
        costo_envio: 0,
        total: 0,
        cumple_minimo: true,
        pedido_minimo: catalogo.pedidoMinimo,
    };

    let contadorLineas = 0;
    let temporizador = null;
    let numeroSolicitud = 0;

    function opcionesDe(lista, seleccionado, descripcion) {
        return lista
            .map((elemento) => {
                const marcado = Number(seleccionado) === elemento.id ? 'selected' : '';

                return `<option value="${elemento.id}" ${marcado}>${escaparHtml(descripcion(elemento))}</option>`;
            })
            .join('');
    }

    function acotarCantidad(valor) {
        const numero = Number(valor) || CANTIDAD_MINIMA;

        return Math.min(Math.max(numero, CANTIDAD_MINIMA), CANTIDAD_MAXIMA);
    }

    function plantillaLineaPizza(indice, linea) {
        const pizzas = opcionesDe(
            catalogo.pizzas,
            linea.pizza_id,
            (pizza) => `${pizza.nombre} · desde ${formatearPrecio(pizza.precio)}`
        );
        const tamanos = opcionesDe(
            catalogo.tamanos,
            linea.tamano_id ?? catalogo.tamanoBaseId,
            (tamano) => tamano.nombre
        );
        const cantidad = acotarCantidad(linea.cantidad);

        return `
            <div class="linea-pedido">
                <select name="pizzas[${indice}][pizza_id]" class="form-select form-select-sm" aria-label="Pizza">${pizzas}</select>
                <select name="pizzas[${indice}][tamano_id]" class="form-select form-select-sm" aria-label="Tamaño">${tamanos}</select>
                <input type="number" name="pizzas[${indice}][cantidad]" min="${CANTIDAD_MINIMA}" max="${CANTIDAD_MAXIMA}" value="${cantidad}" class="form-control form-control-sm" aria-label="Cantidad">
                <button type="button" class="btn btn-outline-primary btn-sm quitar-linea" aria-label="Quitar">✕</button>
            </div>
        `;
    }

    function plantillaLineaArticulo(indice, linea) {
        const articulos = opcionesDe(
            catalogo.articulos,
            linea.articulo_id,
            (articulo) => `${articulo.nombre} · ${formatearPrecio(articulo.precio)}`
        );
        const cantidad = acotarCantidad(linea.cantidad);

        return `
            <div class="linea-pedido linea-pedido-articulo">
                <select name="articulos[${indice}][articulo_id]" class="form-select form-select-sm" aria-label="Artículo">${articulos}</select>
                <input type="number" name="articulos[${indice}][cantidad]" min="${CANTIDAD_MINIMA}" max="${CANTIDAD_MAXIMA}" value="${cantidad}" class="form-control form-control-sm" aria-label="Cantidad">
                <button type="button" class="btn btn-outline-primary btn-sm quitar-linea" aria-label="Quitar">✕</button>
            </div>
        `;
    }

    function agregarPizza(linea = {}) {
        contadorLineas += 1;
        $('#lineas-pizzas').append(plantillaLineaPizza(contadorLineas, linea));
    }

    function agregarArticulo(linea = {}) {
        contadorLineas += 1;
        $('#lineas-articulos').append(plantillaLineaArticulo(contadorLineas, linea));
    }

    function lineasPizza() {
        return $('#lineas-pizzas .linea-pedido')
            .toArray()
            .map((elemento) => {
                const $linea = $(elemento);

                return {
                    pizza_id: Number($linea.find('select').eq(0).val()),
                    tamano_id: Number($linea.find('select').eq(1).val()),
                    cantidad: acotarCantidad($linea.find('input').val()),
                };
            })
            .filter((linea) => linea.pizza_id > 0);
    }

    function lineasArticulo() {
        return $('#lineas-articulos .linea-pedido')
            .toArray()
            .map((elemento) => {
                const $linea = $(elemento);

                return {
                    articulo_id: Number($linea.find('select').eq(0).val()),
                    cantidad: acotarCantidad($linea.find('input').val()),
                };
            })
            .filter((linea) => linea.articulo_id > 0);
    }

    function tipoSeleccionado() {
        return $formulario.find('input[name="tipo"]:checked').val();
    }

    function mostrarTotales(datos) {
        $('#cotizacion-subtotal').text(formatearPrecio(datos.subtotal));
        $('#cotizacion-envio').text(formatearPrecio(datos.costo_envio));
        $('#cotizacion-total').text(formatearPrecio(datos.total));
        $('#monto-minimo-manual').text(formatearPrecio(datos.pedido_minimo));
        $('#aviso-minimo-manual').toggleClass('d-none', datos.cumple_minimo);
        $('#boton-crear-pedido').prop('disabled', !datos.cumple_minimo || datos.subtotal === 0);
    }

    function cotizar() {
        clearTimeout(temporizador);

        temporizador = setTimeout(() => {
            const pizzas = lineasPizza();
            const articulos = lineasArticulo();

            if (pizzas.length === 0 && articulos.length === 0) {
                mostrarTotales(cotizacionVacia);

                return;
            }

            numeroSolicitud += 1;
            const numeroActual = numeroSolicitud;

            $.ajax({
                url: urlCotizar,
                method: 'POST',
                contentType: 'application/json',
                dataType: 'json',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                },
                data: JSON.stringify({ tipo: tipoSeleccionado(), pizzas, articulos }),
            })
                .done((respuesta) => {
                    if (numeroActual === numeroSolicitud) {
                        mostrarTotales(respuesta);
                    }
                })
                .fail(() => {
                    $('#cotizacion-total').text('—');
                    $('#boton-crear-pedido').prop('disabled', true);
                });
        }, RETRASO_MS);
    }

    function actualizarTipo() {
        const esDomicilio = tipoSeleccionado() === 'domicilio';

        $('#campo-direccion-manual').toggleClass('d-none', !esDomicilio);
        $('#opcion-sucursal-vacia').text(esDomicilio ? 'Asignar automáticamente' : 'Elige una sucursal');

        cotizar();
    }

    function actualizarOrigen() {
        const esMostrador = $('#origen').val() === 'mostrador';

        $('#tipo_domicilio').prop('disabled', esMostrador);

        if (esMostrador) {
            $('#tipo_recoger').prop('checked', true);
        }

        actualizarTipo();
    }

    $formulario.on('change', '#origen', actualizarOrigen);
    $formulario.on('change', 'input[name="tipo"]', actualizarTipo);
    $formulario.on('input change', '.linea-pedido', cotizar);

    $formulario.on('click', '.quitar-linea', function () {
        $(this).closest('.linea-pedido').remove();
        cotizar();
    });

    $('#agregar-pizza').on('click', () => {
        agregarPizza();
        cotizar();
    });

    $('#agregar-articulo').on('click', () => {
        agregarArticulo();
        cotizar();
    });

    $formulario.on('submit', () => {
        bloquearPantalla();
    });

    const pizzasIniciales = Object.values(catalogo.iniciales.pizzas ?? {});
    const articulosIniciales = Object.values(catalogo.iniciales.articulos ?? {});

    if (pizzasIniciales.length === 0 && articulosIniciales.length === 0) {
        agregarPizza();
    }

    pizzasIniciales.forEach((linea) => agregarPizza(linea));
    articulosIniciales.forEach((linea) => agregarArticulo(linea));

    actualizarOrigen();
}