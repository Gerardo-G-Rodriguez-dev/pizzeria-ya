import $ from 'jquery';
import * as bootstrap from 'bootstrap';
import { iniciarInterfaz } from './compartido/interfaz';
import { mostrarModalesAutomaticos } from './modulos/modales';
import { iniciarFormularioPedido } from './modulos/formularioPedido';
import { iniciarSeguimiento } from './modulos/seguimiento';
import { iniciarAnimaciones } from './modulos/animaciones';

window.$ = $;
window.jQuery = $;
window.bootstrap = bootstrap;

$(() => {
    iniciarInterfaz();
    iniciarAnimaciones();
    mostrarModalesAutomaticos();
    iniciarFormularioPedido();
    iniciarSeguimiento();

    if (document.getElementById('armador')) {
        import('./armador/index.js').then((modulo) => modulo.iniciarArmador());
    }

    if (document.getElementById('mapa-sucursales')) {
        import('./modulos/mapa.js').then((modulo) => modulo.iniciarMapa());
    }
});