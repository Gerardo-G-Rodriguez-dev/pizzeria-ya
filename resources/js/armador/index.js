import $ from 'jquery';
import * as bootstrap from 'bootstrap';
import { formatearPrecio } from '../compartido/formato';
import { cargarCatalogo, guardarPizza, solicitarPrecio } from './api';
import {
    NIVEL_NORMAL,
    NOMBRES_PASOS,
    PASO_ESTILO,
    PASO_INGREDIENTES,
    PASO_MASA,
    PASO_QUESO,
    PASO_RESUMEN,
    PASO_TAMANO,
    RETRASO_AVANCE_MS,
    RETRASO_PRECIO_MS,
} from './constantes';
import {
    plantillaBotonAgregarIngrediente,
    plantillaEstilo,
    plantillaFilaIngrediente,
    plantillaIngredienteModal,
    plantillaOpcion,
    plantillaResumen,
    plantillaSinPizzas,
} from './plantillas';
import { animarContador } from '../modulos/animaciones';

export async function iniciarArmador() {
    const base = window.datosArmador;

    $('#contenido-paso').html('<p class="text-muted">Cargando el menú...</p>');

    let catalogo;

    try {
        catalogo = await cargarCatalogo(base.urlsApi);
    } catch (error) {
        $('#contenido-paso').empty();
        $('#mensaje-error')
            .text('No pudimos cargar el menú. Recarga la página para intentarlo de nuevo.')
            .removeClass('d-none');

        return;
    }

    const datos = { ...base, ...catalogo };
    const edicion = datos.edicion;

    const modalIngredientes = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalIngredientes'));
    const modalOtraPizza = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalOtraPizza'));

    const composicion = edicion
        ? {
            pizza_id: edicion.pizza_id,
            tamano_id: edicion.tamano_id,
            masa_id: edicion.masa_id,
            queso_id: edicion.queso_id,
            ingredientes: edicion.ingredientes.map((entrada) => ({ ...entrada })),
        }
        : {
            pizza_id: null,
            tamano_id: datos.opcionesBase.tamano_id,
            masa_id: datos.opcionesBase.masa_id,
            queso_id: datos.opcionesBase.queso_id,
            ingredientes: [],
        };

    let paso = edicion ? PASO_RESUMEN : PASO_ESTILO;
    let temporizadorPrecio = null;
    let numeroSolicitudPrecio = 0;
    let ingredientesPorAgregar = [];
    const idsSeleccionados = new Set();

    function buscarPorId(lista, id) {
        return lista.find((elemento) => elemento.id === Number(id)) ?? null;
    }

    function ordenarIngredientes() {
        composicion.ingredientes.sort((primero, segundo) => {
            const nombrePrimero = buscarPorId(datos.ingredientes, primero.ingrediente_id)?.nombre ?? '';
            const nombreSegundo = buscarPorId(datos.ingredientes, segundo.ingrediente_id)?.nombre ?? '';

            return nombrePrimero.localeCompare(nombreSegundo, 'es');
        });
    }

    function plantillaOpciones(clave, lista) {
        return lista
            .map((opcion) => plantillaOpcion(clave, opcion, opcion.id === composicion[clave]))
            .join('');
    }

    function contenidoIngredientes() {
        const filas = composicion.ingredientes
            .map((entrada, posicion) => {
                const ingrediente = buscarPorId(datos.ingredientes, entrada.ingrediente_id);

                return plantillaFilaIngrediente(ingrediente, entrada.nivel, posicion, datos.niveles);
            })
            .join('');

        return filas + plantillaBotonAgregarIngrediente();
    }

    function contenidoResumen() {
        const pizza = buscarPorId(datos.pizzas, composicion.pizza_id);
        const tamano = buscarPorId(datos.tamanos, composicion.tamano_id);
        const masa = buscarPorId(datos.masas, composicion.masa_id);
        const queso = buscarPorId(datos.quesos, composicion.queso_id);

        const ingredientes = composicion.ingredientes
            .map((entrada) => {
                const ingrediente = buscarPorId(datos.ingredientes, entrada.ingrediente_id);

                return `${ingrediente.nombre} (${datos.niveles[entrada.nivel]})`;
            })
            .join(', ');

        return plantillaResumen(
            pizza ? pizza.nombre : '',
            `${tamano.nombre} · ${masa.nombre} · ${queso.nombre}`,
            ingredientes === '' ? 'Sin ingredientes' : ingredientes
        );
    }

    function contenidoDelPaso() {
        if (paso === PASO_ESTILO) {
            if (datos.pizzas.length === 0) {
                return plantillaSinPizzas();
            }

            return datos.pizzas
                .map((pizza) => plantillaEstilo(pizza, pizza.id === composicion.pizza_id))
                .join('');
        }

        if (paso === PASO_TAMANO) {
            return plantillaOpciones('tamano_id', datos.tamanos);
        }

        if (paso === PASO_MASA) {
            return plantillaOpciones('masa_id', datos.masas);
        }

        if (paso === PASO_QUESO) {
            return plantillaOpciones('queso_id', datos.quesos);
        }

        if (paso === PASO_INGREDIENTES) {
            return contenidoIngredientes();
        }

        return contenidoResumen();
    }

    function textoBotonSiguiente() {
        if (paso !== PASO_RESUMEN) {
            return 'Siguiente';
        }

        return edicion ? 'Guardar' : 'Agregar al carrito';
    }

    function actualizarPrecio() {
        clearTimeout(temporizadorPrecio);

        if (composicion.pizza_id === null) {
            $('#resumen-precio').text(formatearPrecio(0));

            return;
        }

        temporizadorPrecio = setTimeout(() => {
            numeroSolicitudPrecio += 1;
            const numeroActual = numeroSolicitudPrecio;

            solicitarPrecio(datos.urlPrecio, composicion)
                .done((respuesta) => {
                    if (numeroActual === numeroSolicitudPrecio) {
                        $('#resumen-precio').text(formatearPrecio(respuesta.data.precio));
                    }
                })
                .fail(() => {
                    $('#resumen-precio').text('—');
                });
        }, RETRASO_PRECIO_MS);
    }

    function renderizar() {
        ordenarIngredientes();

        const pizza = buscarPorId(datos.pizzas, composicion.pizza_id);

        $('#texto-paso').text(`Paso ${paso + 1} de ${NOMBRES_PASOS.length}`);
        $('#barra-progreso').css('width', `${((paso + 1) / NOMBRES_PASOS.length) * 100}%`);
        $('#titulo-paso').text(NOMBRES_PASOS[paso]);
        $('#contenido-paso').html(contenidoDelPaso());
        $('#boton-atras').prop('disabled', paso === PASO_ESTILO);
        $('#boton-siguiente').prop('disabled', composicion.pizza_id === null).text(textoBotonSiguiente());
        $('#resumen-nombre').text(pizza ? pizza.nombre : 'Elige un estilo');

        actualizarPrecio();
    }

    function mostrarError(respuesta) {
        const errores = respuesta.responseJSON?.errors;
        let mensaje = 'No pudimos guardar tu pizza. Inténtalo de nuevo.';

        if (errores) {
            mensaje = Object.values(errores).flat()[0];
        }

        $('#mensaje-error').text(mensaje).removeClass('d-none');
    }

    function enviarPizza() {
        $('#mensaje-error').addClass('d-none');
        $('#boton-siguiente').prop('disabled', true);

        const solicitud = {
            ...composicion,
            indice: edicion ? edicion.indice : null,
        };

        guardarPizza(datos.urlGuardar, solicitud)
            .done((respuesta) => {
                $('#contador-carrito').text(respuesta.cantidad);
                animarContador();
                if (edicion) {
                    window.location.href = datos.urlCarrito;

                    return;
                }

                modalOtraPizza.show();
            })
            .fail((respuesta) => {
                mostrarError(respuesta);
                $('#boton-siguiente').prop('disabled', false);
            });
    }

    function textoBotonConfirmarIngredientes() {
        $('#boton-confirmar-ingredientes').text(`Agregar (${idsSeleccionados.size})`);
    }

    function mostrarListaIngredientes() {
        const texto = $('#buscador-ingredientes').val().toLowerCase();

        const visibles = ingredientesPorAgregar.filter((ingrediente) =>
            ingrediente.nombre.toLowerCase().includes(texto)
        );

        $('#lista-ingredientes').html(
            visibles
                .map((ingrediente) => plantillaIngredienteModal(ingrediente, idsSeleccionados.has(ingrediente.id)))
                .join('')
        );

        textoBotonConfirmarIngredientes();
    }

    function abrirModalIngredientes() {
        const usados = composicion.ingredientes.map((entrada) => entrada.ingrediente_id);

        ingredientesPorAgregar = datos.ingredientes.filter((ingrediente) => !usados.includes(ingrediente.id));
        idsSeleccionados.clear();

        $('#buscador-ingredientes').val('');
        mostrarListaIngredientes();
        modalIngredientes.show();
    }

    $('#contenido-paso').on('click', '.opcion', function () {
        const clave = $(this).data('clave');
        const valor = Number($(this).data('valor'));

        composicion[clave] = valor;

        if (clave === 'pizza_id') {
            const pizza = buscarPorId(datos.pizzas, valor);

            composicion.ingredientes = pizza.ingredientes.map((ingredienteId) => ({
                ingrediente_id: ingredienteId,
                nivel: NIVEL_NORMAL,
            }));
        }

        renderizar();

        if (paso < PASO_INGREDIENTES) {
            setTimeout(() => {
                paso += 1;
                renderizar();
            }, RETRASO_AVANCE_MS);
        }
    });

    $('#contenido-paso').on('click', '.boton-nivel', function () {
        const posicion = Number($(this).data('posicion'));

        composicion.ingredientes[posicion].nivel += Number($(this).data('cambio'));
        renderizar();
    });

    $('#contenido-paso').on('click', '.boton-quitar', function () {
        composicion.ingredientes.splice(Number($(this).data('posicion')), 1);
        renderizar();
    });

    $('#contenido-paso').on('click', '#boton-agregar-ingrediente', abrirModalIngredientes);

    $('#buscador-ingredientes').on('input', mostrarListaIngredientes);

    $('#lista-ingredientes').on('change', '.casilla-ingrediente', function () {
        const identificador = Number(this.value);

        if (this.checked) {
            idsSeleccionados.add(identificador);
        } else {
            idsSeleccionados.delete(identificador);
        }

        textoBotonConfirmarIngredientes();
    });

    $('#boton-confirmar-ingredientes').on('click', () => {
        idsSeleccionados.forEach((identificador) => {
            composicion.ingredientes.push({
                ingrediente_id: identificador,
                nivel: NIVEL_NORMAL,
            });
        });

        modalIngredientes.hide();
        renderizar();
    });

    $('#boton-atras').on('click', () => {
        paso -= 1;
        renderizar();
    });

    $('#boton-siguiente').on('click', () => {
        if (paso < PASO_RESUMEN) {
            paso += 1;
            renderizar();

            return;
        }

        enviarPizza();
    });

    renderizar();
}