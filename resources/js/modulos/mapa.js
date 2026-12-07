import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import iconoMarcador from 'leaflet/dist/images/marker-icon.png';
import iconoMarcadorRetina from 'leaflet/dist/images/marker-icon-2x.png';
import sombraMarcador from 'leaflet/dist/images/marker-shadow.png';

const ZOOM_UNA_SUCURSAL = 16;
const MARGEN_AJUSTE = [40, 40];

function crearContenidoPopup(sucursal) {
    const contenedor = document.createElement('div');

    const nombre = document.createElement('strong');
    nombre.textContent = sucursal.nombre;

    const direccion = document.createElement('div');
    direccion.textContent = sucursal.direccion;

    contenedor.appendChild(nombre);
    contenedor.appendChild(direccion);

    return contenedor;
}

export function iniciarMapa() {
    const contenedor = document.getElementById('mapa-sucursales');

    const sucursales = JSON.parse(contenedor.dataset.sucursales).filter(
        (sucursal) => sucursal.latitud !== null && sucursal.longitud !== null
    );

    if (sucursales.length === 0) {
        return;
    }

    delete L.Icon.Default.prototype._getIconUrl;

    L.Icon.Default.mergeOptions({
        iconUrl: iconoMarcador,
        iconRetinaUrl: iconoMarcadorRetina,
        shadowUrl: sombraMarcador,
    });

    const mapa = L.map(contenedor);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(mapa);

    const coordenadas = sucursales.map((sucursal) => [
        Number(sucursal.latitud),
        Number(sucursal.longitud),
    ]);

    sucursales.forEach((sucursal, posicion) => {
        L.marker(coordenadas[posicion])
            .addTo(mapa)
            .bindPopup(crearContenidoPopup(sucursal));
    });

    if (coordenadas.length === 1) {
        mapa.setView(coordenadas[0], ZOOM_UNA_SUCURSAL);
    } else {
        mapa.fitBounds(coordenadas, { padding: MARGEN_AJUSTE });
    }
}