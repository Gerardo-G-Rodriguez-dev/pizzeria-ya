import { mostrarAviso } from '../compartido/alertas';
import { programarCarga } from '../compartido/cargando';

const INTERVALO_MS = 15000;
const DURACION_ALARMA_MS = 5 * 60 * 1000;
const PERIODO_PITIDO_MS = 700;
const DURACION_PITIDO_S = 0.3;
const VOLUMEN = 0.25;
const FRECUENCIAS_HZ = [880, 660];
const PARPADEO_TITULO_MS = 900;
const ESTADO_FINAL = 'entregado';

function crearElemento(etiqueta, clases, texto) {
    const elemento = document.createElement(etiqueta);

    elemento.className = clases;

    if (texto !== undefined) {
        elemento.textContent = texto;
    }

    return elemento;
}

export function iniciarVigilanciaPedido() {
    const marca = document.getElementById('vigilar-pedido');

    if (marca === null) {
        return;
    }

    const url = marca.dataset.url;
    const numero = marca.dataset.numero;
    const contenedorBanner = document.getElementById('banner-pedido');
    const conAlarma = marca.dataset.alarma === '1';    
    const tituloOriginal = document.title;

    let estadoBase = marca.dataset.estado;
    let mermaBase = marca.dataset.merma === '1';
    let contexto = null;
    let alarmaActiva = false;
    let contadorPitidos = 0;
    let temporizadorPitido = null;
    let temporizadorFin = null;
    let temporizadorTitulo = null;

    function obtenerContexto() {
        if (contexto === null) {
            const Constructor = window.AudioContext || window.webkitAudioContext;

            if (!Constructor) {
                return null;
            }

            contexto = new Constructor();
        }

        return contexto;
    }

    async function desbloquearAudio() {
        const actual = obtenerContexto();

        if (actual !== null && actual.state === 'suspended') {
            try {
                await actual.resume();
            } catch (error) {
                return;
            }
        }
    }

    function pitar() {
        const actual = obtenerContexto();

        if (actual === null || actual.state !== 'running') {
            return;
        }

        const inicio = actual.currentTime;
        const oscilador = actual.createOscillator();
        const ganancia = actual.createGain();

        oscilador.type = 'square';
        oscilador.frequency.value = FRECUENCIAS_HZ[contadorPitidos % FRECUENCIAS_HZ.length];
        contadorPitidos += 1;

        ganancia.gain.setValueAtTime(0.0001, inicio);
        ganancia.gain.exponentialRampToValueAtTime(VOLUMEN, inicio + 0.02);
        ganancia.gain.exponentialRampToValueAtTime(0.0001, inicio + DURACION_PITIDO_S);

        oscilador.connect(ganancia);
        ganancia.connect(actual.destination);
        oscilador.start(inicio);
        oscilador.stop(inicio + DURACION_PITIDO_S + 0.05);
    }

    function detenerAlarma() {
        clearInterval(temporizadorPitido);
        clearTimeout(temporizadorFin);
        clearInterval(temporizadorTitulo);

        document.title = tituloOriginal;
        alarmaActiva = false;
    }

    function iniciarAlarma() {
        if (alarmaActiva) {
            return;
        }

        alarmaActiva = true;

        pitar();
        temporizadorPitido = setInterval(pitar, PERIODO_PITIDO_MS);
        temporizadorFin = setTimeout(detenerAlarma, DURACION_ALARMA_MS);
        temporizadorTitulo = setInterval(() => {
            document.title = document.title === tituloOriginal
                ? `⚠ PEDIDO #${numero} CANCELADO`
                : tituloOriginal;
        }, PARPADEO_TITULO_MS);
    }

    function recargar() {
        programarCarga();
        window.location.reload();
    }

    function mostrarBannerCancelado(datos) {
        contenedorBanner.replaceChildren();

        const banner = crearElemento('div', 'alerta-pedido');
        const texto = crearElemento('div', 'flex-grow-1');

        banner.setAttribute('role', 'alert');

        texto.appendChild(crearElemento('strong', '', `El pedido #${numero} fue cancelado.`));
        texto.appendChild(document.createElement('br'));
        texto.appendChild(crearElemento(
            'span',
            'small',
            datos.merma_pendiente
                ? 'No continúen con su preparación. Cocina debe registrar la merma de lo que ya se usó.'
                : 'No continúen con su preparación.'
        ));

        banner.appendChild(texto);

        const silenciar = crearElemento('button', 'btn btn-light btn-sm', 'Silenciar alarma');

        silenciar.type = 'button';
        silenciar.addEventListener('click', () => {
            detenerAlarma();
            silenciar.remove();
        });

        banner.appendChild(silenciar);

        if (contexto === null || contexto.state !== 'running') {
            const activar = crearElemento('button', 'btn btn-light btn-sm', 'Activar sonido');

            activar.type = 'button';
            activar.addEventListener('click', async () => {
                await desbloquearAudio();
                activar.remove();
            });

            banner.appendChild(activar);
        }

        if (datos.puede_ver_detalle) {
            const actualizar = crearElemento('button', 'btn btn-primary btn-sm', 'Actualizar');

            actualizar.type = 'button';
            actualizar.addEventListener('click', recargar);
            banner.appendChild(actualizar);
        } else {
            const volver = crearElemento('a', 'btn btn-primary btn-sm', 'Volver a pedidos');

            volver.href = datos.url_lista;
            banner.appendChild(volver);
        }

        contenedorBanner.appendChild(banner);
    }

    function mensajeDeCambio(datos, estadoAnterior, mermaAnterior) {
        if (estadoAnterior === 'cancelado' && mermaAnterior && !datos.merma_pendiente) {
            return 'La merma de este pedido ya fue registrada.';
        }

        return `El pedido cambió a «${datos.etiqueta}».`;
    }

    function aplicar(datos) {
        const estadoAnterior = estadoBase;
        const mermaAnterior = mermaBase;
        const seCancelo = datos.cancelado && estadoAnterior !== 'cancelado';
        const cambio = datos.estado !== estadoAnterior || datos.merma_pendiente !== mermaAnterior;

        estadoBase = datos.estado;
        mermaBase = datos.merma_pendiente;

        if (seCancelo && conAlarma) {
            iniciarAlarma();
            mostrarBannerCancelado(datos);

            return;
        }

        if (!cambio) {
            return;
        }

        mostrarAviso(mensajeDeCambio(datos, estadoAnterior, mermaAnterior), datos.cancelado ? 'error' : 'info', {
            permanente: true,
            accion: datos.puede_ver_detalle ? { texto: 'Actualizar', alHacerClic: recargar } : undefined,
        });
    }    

    async function consultar() {
        try {
            const respuesta = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (!respuesta.ok) {
                return;
            }

            aplicar(await respuesta.json());
        } catch (error) {
            return;
        }
    }

    if (conAlarma) {
        ['pointerdown', 'keydown'].forEach((nombre) => {
            document.addEventListener(nombre, desbloquearAudio, { once: true });
        });
    }

    const botonProbar = document.getElementById('probar-alarma');

    if (botonProbar !== null) {
        botonProbar.addEventListener('click', async () => {
            await desbloquearAudio();
            pitar();
            setTimeout(pitar, PERIODO_PITIDO_MS);
        });
    }

    if (estadoBase !== ESTADO_FINAL) {
        setInterval(consultar, INTERVALO_MS);
    }
}