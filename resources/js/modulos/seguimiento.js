import * as bootstrap from 'bootstrap';
import { mostrarAviso } from '../compartido/alertas';

const INTERVALO_MS = 15000;
const REFRESCO_TEXTO_MS = 1000;

export function iniciarSeguimiento() {
    const bloque = document.getElementById('bloque-estado');

    if (bloque === null) {
        return;
    }

    const indicador = document.getElementById('indicador-actualizacion');
    const url = bloque.dataset.urlEstado;

    let estadoActual = bloque.dataset.estado;
    let finalizado = bloque.dataset.finalizado === '1';
    let ultimaActualizacion = Date.now();
    let consultando = false;
    let temporizadorConsulta = null;
    let temporizadorTexto = null;

    function actualizarIndicador() {
        if (finalizado) {
            indicador.textContent = 'Seguimiento finalizado.';

            return;
        }

        const segundos = Math.floor((Date.now() - ultimaActualizacion) / 1000);

        indicador.textContent = segundos < 5
            ? 'Actualizado ahora mismo'
            : `Actualizado hace ${segundos} segundos`;
    }

    function detener() {
        clearInterval(temporizadorConsulta);
        clearInterval(temporizadorTexto);
        actualizarIndicador();
    }

    function cerrarModalDeCancelacion() {
        const elemento = document.getElementById('modal-cancelar');

        if (elemento === null) {
            return;
        }

        const instancia = bootstrap.Modal.getInstance(elemento);

        if (instancia !== null) {
            instancia.hide();
        }
    }

    function aplicar(datos) {
        if (datos.estado !== estadoActual) {
            bloque.innerHTML = datos.html;
            bloque.dataset.estado = datos.estado;
            estadoActual = datos.estado;

            mostrarAviso(datos.mensaje, datos.tipo_aviso);

            if (!datos.puede_cancelar) {
                cerrarModalDeCancelacion();
            }
        }

        if (datos.finalizado) {
            finalizado = true;
            detener();
        }
    }

    async function consultar() {
        if (consultando || finalizado || document.hidden) {
            return;
        }

        consultando = true;

        try {
            const respuesta = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (respuesta.ok) {
                aplicar(await respuesta.json());
                ultimaActualizacion = Date.now();
            }
        } catch (error) {
            return;
        } finally {
            consultando = false;
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && Date.now() - ultimaActualizacion >= INTERVALO_MS) {
            consultar();
        }
    });

    actualizarIndicador();

    if (finalizado) {
        return;
    }

    temporizadorConsulta = setInterval(consultar, INTERVALO_MS);
    temporizadorTexto = setInterval(actualizarIndicador, REFRESCO_TEXTO_MS);
}