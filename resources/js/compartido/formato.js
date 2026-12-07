export function escaparHtml(texto) {
    return String(texto)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

export function formatearPrecio(valor) {
    return '$' + Number(valor).toLocaleString('es-MX');
}

export function formatearAjuste(valor) {
    if (valor === 0) {
        return 'Incluido';
    }

    const signo = valor > 0 ? '+' : '-';

    return signo + formatearPrecio(Math.abs(valor));
}