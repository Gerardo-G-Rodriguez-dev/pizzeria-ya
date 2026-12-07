import { escaparHtml, formatearAjuste, formatearPrecio } from '../compartido/formato';

function claseOpcion(seleccionada) {
    return seleccionada ? 'opcion seleccionada' : 'opcion';
}

export function plantillaEstilo(pizza, seleccionada) {
    return `
        <button type="button" class="${claseOpcion(seleccionada)}" data-clave="pizza_id" data-valor="${pizza.id}">
            <span>
                <strong>${escaparHtml(pizza.nombre)}</strong><br>
                <small>${escaparHtml(pizza.descripcion)}</small>
            </span>
            <span class="precio">${formatearPrecio(pizza.precio)}</span>
        </button>
    `;
}

export function plantillaOpcion(clave, opcion, seleccionada) {
    return `
        <button type="button" class="${claseOpcion(seleccionada)}" data-clave="${clave}" data-valor="${opcion.id}">
            <span>${escaparHtml(opcion.nombre)}</span>
            <span>${formatearAjuste(opcion.ajuste_precio)}</span>
        </button>
    `;
}

export function plantillaSinPizzas() {
    return '<div class="alert alert-warning">Por ahora no hay pizzas disponibles. Intenta más tarde.</div>';
}

export function plantillaFilaIngrediente(ingrediente, nivel, posicion, etiquetasNiveles) {
    const nivelMaximo = etiquetasNiveles.length - 1;

    return `
        <div class="fila-ingrediente">
            <strong>${escaparHtml(ingrediente.nombre)}</strong>
            <button type="button" class="btn btn-light btn-sm boton-nivel" data-posicion="${posicion}" data-cambio="-1" ${nivel === 0 ? 'disabled' : ''}>‹</button>
            <span class="nivel-texto">${escaparHtml(etiquetasNiveles[nivel])}</span>
            <button type="button" class="btn btn-light btn-sm boton-nivel" data-posicion="${posicion}" data-cambio="1" ${nivel === nivelMaximo ? 'disabled' : ''}>›</button>
            <button type="button" class="btn btn-outline-primary btn-sm boton-quitar" data-posicion="${posicion}">✕</button>
        </div>
    `;
}

export function plantillaBotonAgregarIngrediente() {
    return '<button type="button" class="btn btn-outline-primary" id="boton-agregar-ingrediente">Agregar ingrediente</button>';
}

export function plantillaResumen(nombrePizza, especificacion, ingredientes) {
    return `
        <div class="card card-body">
            <strong>${escaparHtml(nombrePizza)}</strong>
            <span class="text-muted small">
                ${escaparHtml(especificacion)}<br>
                ${escaparHtml(ingredientes)}
            </span>
        </div>
    `;
}

export function plantillaIngredienteModal(ingrediente, marcado) {
    return `
        <label class="d-flex gap-2 py-2 border-bottom">
            <input type="checkbox" class="form-check-input casilla-ingrediente" value="${ingrediente.id}" ${marcado ? 'checked' : ''}>
            ${escaparHtml(ingrediente.nombre)}
            <span class="precio ms-auto small">${formatearPrecio(ingrediente.precio)}</span>
        </label>
    `;
}