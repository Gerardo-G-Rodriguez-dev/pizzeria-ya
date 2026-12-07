import 'bootstrap-icons/font/bootstrap-icons.css';
import { iniciarCarga } from './cargando';
import { iniciarConfirmaciones, mostrarAvisosDelServidor } from './alertas';
import { iniciarCopiado } from './copiar';

export function iniciarInterfaz() {
    iniciarConfirmaciones();
    iniciarCarga();
    iniciarCopiado();
    mostrarAvisosDelServidor();
}