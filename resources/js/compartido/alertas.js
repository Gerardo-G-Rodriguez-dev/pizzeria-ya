import * as bootstrap from 'bootstrap';


const DURACION_AVISO_MS = 5000;

const ICONOS = {
    exito: '✔',
    error: '✖',
    info: 'ℹ',
};

function crearElemento(etiqueta, clases, texto) {
    const elemento = document.createElement(etiqueta);

    elemento.className = clases;

    if (texto !== undefined) {
        elemento.textContent = texto;
    }

    return elemento;
}

export function mostrarAviso(texto, tipo = 'exito', opciones = {}) {
    const contenedor = document.getElementById('contenedor-avisos');

    if (contenedor === null) {
        return null;
    }

    const permanente = opciones.permanente ?? tipo === 'error';

    const aviso = crearElemento('div', `toast aviso aviso-${tipo}`);
    aviso.setAttribute('role', tipo === 'error' ? 'alert' : 'status');
    aviso.setAttribute('aria-atomic', 'true');

    const fila = crearElemento('div', 'd-flex align-items-start gap-2 p-3');
    const icono = crearElemento('span', 'aviso-icono', ICONOS[tipo] ?? ICONOS.info);
    const cuerpo = crearElemento('div', 'flex-grow-1');
    const cerrar = crearElemento('button', 'btn-close');

    cuerpo.appendChild(crearElemento('div', 'small fw-semibold', texto));

    cerrar.type = 'button';
    cerrar.setAttribute('data-bs-dismiss', 'toast');
    cerrar.setAttribute('aria-label', 'Cerrar');

    fila.appendChild(icono);
    fila.appendChild(cuerpo);
    fila.appendChild(cerrar);
    aviso.appendChild(fila);

    const toast = new bootstrap.Toast(aviso, {
        autohide: !permanente,
        delay: DURACION_AVISO_MS,
    });

    if (opciones.accion) {
        const boton = crearElemento('button', 'btn btn-primary btn-sm mt-2', opciones.accion.texto);

        boton.type = 'button';
        boton.addEventListener('click', () => {
            toast.hide();
            opciones.accion.alHacerClic();
        });

        cuerpo.appendChild(boton);
    }

    aviso.addEventListener('hidden.bs.toast', () => aviso.remove());

    contenedor.appendChild(aviso);
    toast.show();

    return aviso;
}

export function mostrarAvisosDelServidor() {
    const origen = document.getElementById('avisos-servidor');

    if (origen === null) {
        return;
    }

    let avisos = [];

    try {
        avisos = JSON.parse(origen.dataset.avisos);
    } catch (error) {
        avisos = [];
    }

    avisos.forEach((aviso) => mostrarAviso(aviso.texto, aviso.tipo));
}

export function confirmar(texto, opciones = {}) {
    const elemento = document.getElementById('modal-confirmacion');
    const modal = bootstrap.Modal.getOrCreateInstance(elemento);
    const botonAceptar = document.getElementById('boton-confirmacion-aceptar');

    document.getElementById('modal-confirmacion-titulo').textContent = opciones.titulo ?? '¿Estás seguro?';
    document.getElementById('modal-confirmacion-texto').textContent = texto;
    botonAceptar.textContent = opciones.botonAceptar ?? 'Sí, continuar';

    return new Promise((resolver) => {
        let aceptado = false;

        const alAceptar = () => {
            aceptado = true;
            modal.hide();
        };

        botonAceptar.addEventListener('click', alAceptar, { once: true });

        elemento.addEventListener('hidden.bs.modal', () => {
            botonAceptar.removeEventListener('click', alAceptar);
            resolver(aceptado);
        }, { once: true });

        modal.show();
    });
}

export function iniciarConfirmaciones() {
    document.addEventListener('submit', (evento) => {
        const formulario = evento.target;
        const mensaje = formulario.dataset?.confirmar;

        if (!mensaje) {
            return;
        }

        if (formulario.dataset.confirmado === '1') {
            delete formulario.dataset.confirmado;

            return;
        }

        evento.preventDefault();

        const opciones = {
            titulo: formulario.dataset.confirmarTitulo,
            botonAceptar: formulario.dataset.confirmarBoton,
        };

        confirmar(mensaje, opciones).then((aceptado) => {
            if (!aceptado) {
                return;
            }

            formulario.dataset.confirmado = '1';
            formulario.requestSubmit(evento.submitter ?? undefined);
        });
    });
}