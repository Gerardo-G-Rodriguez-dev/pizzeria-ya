@use('App\Support\Formato')

@extends('layouts.panel')

@section('titulo', 'Dashboard')

@section('contenido')
    <p class="text-muted small">Cocina, {{ now()->translatedFormat('l j \d\e F') }}.</p>

    @if ($resumen['mermas_pendientes'] > 0)
        <div class="alert alert-warning">
            <strong>Mermas por registrar:</strong>
            {{ $resumen['mermas_pendientes'] }} pedido(s) cancelado(s) mientras se preparaban.
            <a href="{{ route('panel.pedidos.index', ['merma' => 1]) }}">Ver pedidos</a>
        </div>
    @endif
    
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-tarjeta :datos="['titulo' => 'Por preparar', 'valor' => $resumen['recibidos'], 'detalle' => 'Pedidos recibidos']" />
        </div>
        <div class="col-md-4">
            <x-tarjeta :datos="['titulo' => 'En preparación', 'valor' => $resumen['en_preparacion'], 'detalle' => 'En cocina ahora']" />
        </div>
        <div class="col-md-4">
            <x-tarjeta :datos="[
                'titulo' => 'Stock bajo',
                'valor' => $resumen['stock_bajo'],
                'detalle' => 'Por debajo de su mínimo',
                'clase' => $resumen['stock_bajo'] > 0 ? 'text-danger' : 'text-muted',
                'enlace' => ['url' => route('panel.inventario.index'), 'texto' => 'Revisar inventario'],
            ]" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            @include('panel.tableros.parciales.tabla_pedidos', ['titulo' => 'Pedidos por preparar', 'pedidos' => $resumen['pedidos']])
        </div>

        <div class="col-lg-5">
            <h2 class="h6 fw-bold">Stock bajo</h2>
            <div class="tabla-contenedor">
                <table class="table tabla-panel align-middle">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Stock</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($resumen['existencias_bajas'] as $existencia)
                            <tr data-url="{{ route('panel.inventario.show', $existencia->producto_id) }}">
                                <td>{{ $existencia->producto->nombre }}</td>
                                <td>{{ Formato::cantidad($existencia->cantidad) }} {{ $existencia->producto->unidad }}</td>
                                <td><span class="fw-semibold text-{{ $existencia->claseEstado() }}">{{ $existencia->etiquetaEstado() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Todo el inventario está en orden.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection