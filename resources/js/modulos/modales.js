import * as bootstrap from 'bootstrap';

export function mostrarModalesAutomaticos() {
    document.querySelectorAll('[data-mostrar]').forEach((elemento) => {
        bootstrap.Modal.getOrCreateInstance(elemento).show();
    });
}