@use('App\Support\Formato')

@extends('layouts.panel')

@section('titulo', 'Dashboard')

@section('contenido')
    <div id="vigilar-pedidos" data-url="{{ route('panel.pedidos.firma') }}" hidden></div>
    @php
        $variacion = $resumen['variacion'];
        $textoVariacion = 'Sin ventas ayer a esta hora';
        $claseVariacion = 'text-muted';

        if ($variacion !== null) {
            $textoVariacion = ($variacion >= 0 ? '▲ ' : '▼ ') . abs($variacion) . '% vs. ayer';
            $claseVariacion = $variacion >= 0 ? 'text-success' : 'text-danger';
        }

        $pendientes = $resumen['pendientes'];
    @endphp

    <p class="text-muted small">Resumen de la operación de hoy, {{ now()->translatedFormat('l j \d\e F') }}.</p>

    @if ($mermasPendientes > 0)
        <div class="alert alert-warning">
            <strong>Mermas por registrar:</strong>
            {{ $mermasPendientes }} pedido(s) cancelado(s) mientras se preparaban.
            <a href="{{ route('panel.pedidos.index', ['merma' => 1]) }}">Ver pedidos</a>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-tarjeta :datos="[
                'titulo' => 'Ventas de hoy',
                'valor' => Formato::dinero($resumen['ventas_hoy']),
                'detalle' => $textoVariacion,
                'clase' => $claseVariacion,
            ]" />
        </div>
        <div class="col-6 col-xl-3">
            <x-tarjeta :datos="[
                'titulo' => 'Pedidos de hoy',
                'valor' => $resumen['pedidos_hoy'],
                'detalle' => $resumen['pedidos_activos_hoy'] . ' en este momento',
            ]" />
        </div>
        <div class="col-6 col-xl-3">
            <x-tarjeta :datos="[
                'titulo' => 'Pedidos pendientes',
                'valor' => $pendientes['total'],
                'detalle' => $pendientes['recibido'] . ' recibidos · ' . $pendientes['en_preparacion'] . ' en prep. · ' . $pendientes['en_camino'] . ' en camino',
            ]" />
        </div>
        <div class="col-6 col-xl-3">
            <x-tarjeta :datos="[
                'titulo' => 'Stock bajo',
                'valor' => $resumen['stock_bajo'],
                'detalle' => 'Por debajo de su mínimo',
                'clase' => $resumen['stock_bajo'] > 0 ? 'text-danger' : 'text-muted',
                'enlace' => ['url' => route('panel.inventario.index'), 'texto' => 'Revisar inventario'],
            ]" />
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-tarjeta :datos="[
                'titulo' => 'Quejas sin resolver',
                'valor' => $quejasSinResolver,
                'detalle' => 'Abiertas y en seguimiento',
                'clase' => $quejasSinResolver > 0 ? 'text-danger' : 'text-muted',
                'enlace' => ['url' => route('panel.quejas.index'), 'texto' => 'Ver quejas'],
            ]" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <h2 class="h6 fw-bold">Pedidos recientes</h2>
            <div class="tabla-contenedor">
                <table class="table tabla-panel align-middle">
                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th>Cliente</th>
                            <th>Total</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($resumen['pedidos_recientes'] as $pedido)
                            <tr data-url="{{ route('panel.pedidos.show', $pedido) }}">
                                <td>#{{ $pedido->id }}</td>
                                <td>{{ $pedido->nombre_cliente }}</td>
                                <td>{{ Formato::dinero($pedido->total) }}</td>
                                <td><span class="fw-semibold text-{{ $pedido->estado->claseBootstrap() }}">{{ $pedido->estado->etiqueta() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Todavía no hay pedidos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-lg-6">
            <h2 class="h6 fw-bold">Stock bajo</h2>
            <div class="tabla-contenedor">
                <table class="table tabla-panel align-middle">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Sucursal</th>
                            <th>Stock</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($resumen['existencias_bajas'] as $existencia)
                            <tr data-url="{{ route('panel.inventario.show', $existencia->producto_id) }}">
                                <td>{{ $existencia->producto->nombre }}</td>
                                <td>{{ $existencia->sucursal->nombre }}</td>
                                <td>{{ Formato::cantidad($existencia->cantidad) }} {{ $existencia->producto->unidad }}</td>
                                <td><span class="fw-semibold text-{{ $existencia->claseEstado() }}">{{ $existencia->etiquetaEstado() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Todo el inventario está en orden.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection