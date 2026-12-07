import { mostrarAviso } from '../compartido/alertas';
import { programarCarga } from '../compartido/cargando';

const INTERVALO_MS = 30000;

export function iniciarVigilanciaPedidos() {
    const marca = document.getElementById('vigilar-pedidos');

    if (marca === null) {
        return;
    }

    const url = marca.dataset.url;

    let firmaBase = null;
    let avisoActivo = false;

    async function obtenerFirma() {
        try {
            const respuesta = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (!respuesta.ok) {
                return null;
            }

            const datos = await respuesta.json();

            return datos.firma;
        } catch (error) {
            return null;
        }
    }

    function recargar() {
        programarCarga();
        window.location.reload();
    }

    async function revisar() {
        if (document.hidden || avisoActivo) {
            return;
        }

        const firma = await obtenerFirma();

        if (firma === null) {
            return;
        }

        if (firmaBase === null) {
            firmaBase = firma;

            return;
        }

        if (firma === firmaBase) {
            return;
        }

        const aviso = mostrarAviso('Hay pedidos nuevos o con cambios.', 'info', {
            permanente: true,
            accion: { texto: 'Actualizar', alHacerClic: recargar },
        });

        if (aviso === null) {
            return;
        }

        avisoActivo = true;

        aviso.addEventListener('hidden.bs.toast', () => {
            avisoActivo = false;
            firmaBase = firma;
        });
    }

    revisar();
    setInterval(revisar, INTERVALO_MS);
}