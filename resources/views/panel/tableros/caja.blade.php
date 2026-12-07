@extends('layouts.panel')

@section('titulo', 'Dashboard')

@section('contenido')
    <p class="text-muted small">Pedidos activos, {{ now()->translatedFormat('l j \d\e F') }}.</p>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-tarjeta :datos="['titulo' => 'Recibidos', 'valor' => $resumen['recibidos'], 'detalle' => 'Esperando a cocina']" />
        </div>
        <div class="col-md-4">
            <x-tarjeta :datos="['titulo' => 'En preparación', 'valor' => $resumen['en_preparacion'], 'detalle' => 'En cocina ahora']" />
        </div>
        <div class="col-md-4">
            <x-tarjeta :datos="['titulo' => 'En camino', 'valor' => $resumen['en_camino'], 'detalle' => 'Por marcar como entregados']" />
        </div>
    </div>

    <div class="mb-3">
        <a class="btn btn-primary" href="{{ route('panel.pedidos.create') }}">+ Agregar pedido</a>
    </div>

    @include('panel.tableros.parciales.tabla_pedidos', ['titulo' => 'Pedidos activos', 'pedidos' => $resumen['pedidos']])
@endsection