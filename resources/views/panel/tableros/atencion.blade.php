@extends('layouts.panel')

@section('titulo', 'Dashboard')

@section('contenido')
    <p class="text-muted small">Resumen de hoy, {{ now()->translatedFormat('l j \d\e F') }}.</p>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-tarjeta :datos="['titulo' => 'Pedidos de hoy', 'valor' => $resumen['pedidos_hoy'], 'detalle' => 'Todas las sucursales']" />
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta :datos="['titulo' => 'Entregados hoy', 'valor' => $resumen['entregados_hoy'], 'detalle' => 'Pedidos completados']" />
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta :datos="[
                'titulo' => 'Cancelados hoy',
                'valor' => $resumen['cancelados_hoy'],
                'detalle' => 'Con motivo registrado',
                'clase' => $resumen['cancelados_hoy'] > 0 ? 'text-danger' : 'text-muted',
            ]" />
        </div>
        <div class="col-6 col-lg-3">
            <x-tarjeta :datos="[
                'titulo' => 'Quejas sin resolver',
                'valor' => $quejasSinResolver,
                'detalle' => 'Abiertas y en seguimiento',
                'clase' => $quejasSinResolver > 0 ? 'text-danger' : 'text-muted',
                'enlace' => ['url' => route('panel.quejas.index'), 'texto' => 'Ver quejas'],
            ]" />
        </div>
    </div>

    @include('panel.tableros.parciales.tabla_pedidos', ['titulo' => 'Pedidos recientes', 'pedidos' => $resumen['pedidos']])
@endsection