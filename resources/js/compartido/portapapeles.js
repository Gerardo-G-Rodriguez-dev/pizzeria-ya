function copiarConRespaldo(texto) {
    const area = document.createElement('textarea');

    area.value = texto;
    area.className = 'copiado-oculto';
    area.setAttribute('readonly', '');
    area.setAttribute('aria-hidden', 'true');

    document.body.appendChild(area);
    area.select();

    let copiado = false;

    try {
        copiado = document.execCommand('copy');
    } catch (error) {
        copiado = false;
    }

    area.remove();

    return copiado;
}

export async function copiarTexto(texto) {
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(texto);

            return true;
        } catch (error) {
            return copiarConRespaldo(texto);
        }
    }

    return copiarConRespaldo(texto);
}