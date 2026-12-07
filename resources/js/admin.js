import $ from 'jquery';
import * as bootstrap from 'bootstrap';
import { iniciarInterfaz } from './compartido/interfaz';
import {
    iniciarFilasEnlazadas,
    iniciarSelectoresAutomaticos,
} from './panel/interacciones';
import { iniciarCancelacion } from './panel/cancelacion';
import { iniciarPrecioPizza } from './panel/precioPizza';
import { iniciarVigilanciaPedidos } from './panel/vigilancia';
import { iniciarPedidoManual } from './panel/pedidoManual';
import { iniciarMenuFila } from './panel/menuFila';
import { iniciarVigilanciaPedido } from './panel/vigilanciaPedido';

window.$ = $;
window.jQuery = $;
window.bootstrap = bootstrap;

$(() => {
    iniciarInterfaz();
    iniciarFilasEnlazadas();
    iniciarSelectoresAutomaticos();
    iniciarCancelacion();
    iniciarPrecioPizza();
    iniciarVigilanciaPedidos();
    iniciarPedidoManual();    
    iniciarMenuFila();    
    iniciarVigilanciaPedido();    
});