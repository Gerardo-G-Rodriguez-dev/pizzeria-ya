import $ from 'jquery';

function encabezados() {
    return {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
    };
}

function enviarComposicion(url, composicion) {
    return $.ajax({
        url,
        method: 'POST',
        contentType: 'application/json',
        dataType: 'json',
        headers: encabezados(),
        data: JSON.stringify(composicion),
    });
}

async function obtener(url) {
    const respuesta = await fetch(url, {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
    });

    if (!respuesta.ok) {
        throw new Error(`La API respondió ${respuesta.status}`);
    }

    const cuerpo = await respuesta.json();

    return cuerpo.data;
}

export async function cargarCatalogo(urls) {
    const [pizzas, tamanos, masas, quesos, ingredientes] = await Promise.all([
        obtener(urls.pizzas),
        obtener(urls.tamanos),
        obtener(urls.masas),
        obtener(urls.quesos),
        obtener(urls.ingredientes),
    ]);

    return { pizzas, tamanos, masas, quesos, ingredientes };
}

export function solicitarPrecio(url, composicion) {
    return enviarComposicion(url, composicion);
}

export function guardarPizza(url, composicion) {
    return enviarComposicion(url, composicion);
}