@use('App\Support\Formato')

@extends('layouts.panel')

@section('titulo', 'Reportes')

@section('contenido')
    @php
        $minutos = fn (?float $valor) => $valor === null ? 'Sin datos' : number_format($valor, 1) . ' min';
    @endphp

    @include('panel.reportes.parciales.navegacion', ['activa' => 'general'])
    @include('panel.reportes.parciales.filtro')

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-tarjeta :datos="[
                'titulo' => 'Ventas',
                'valor' => Formato::dinero($resumenVentas['ventas']),
                'detalle' => 'Sin pedidos cancelados',
            ]" />
        </div>
        <div class="col-6 col-xl-3">
            <x-tarjeta :datos="[
                'titulo' => 'Pedidos',
                'valor' => $resumenVentas['pedidos'],
                'detalle' => 'Sin pedidos cancelados',
            ]" />
        </div>
        <div class="col-6 col-xl-3">
            <x-tarjeta :datos="[
                'titulo' => 'Ticket promedio',
                'valor' => Formato::dinero($resumenVentas['ticket']),
                'detalle' => 'Por pedido',
            ]" />
        </div>
        <div class="col-6 col-xl-3">
            <x-tarjeta :datos="[
                'titulo' => 'Cancelados',
                'valor' => $resumenVentas['cancelados'],
                'detalle' => $resumenVentas['tasa_cancelacion'] . '% de los pedidos',
                'clase' => $resumenVentas['cancelados'] > 0 ? 'text-danger' : 'text-muted',
            ]" />
        </div>
    </div>

    <div class="reporte-bloque mb-4">
        <h2 class="h6 fw-bold">Ventas por día</h2>
        @include('panel.reportes.parciales.barras', ['filas' => $ventasPorDia, 'desplazable' => true])
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="reporte-bloque">
                <h2 class="h6 fw-bold">Ventas por sucursal</h2>
                @include('panel.reportes.parciales.barras', ['filas' => $ventasPorSucursal])
            </div>
        </div>
        <div class="col-lg-6">
            <div class="reporte-bloque">
                <h2 class="h6 fw-bold">Pedidos por estado</h2>
                @include('panel.reportes.parciales.barras', ['filas' => $estados])
            </div>
        </div>
    </div>

    <div class="reporte-bloque mb-4">
        <h2 class="h6 fw-bold">Ventas por pizza</h2>
        <p class="small text-muted">Solo pizzas: no incluye bebidas, postres, extras ni envío, por eso no suma el total de ventas.</p>
        @include('panel.reportes.parciales.barras', ['filas' => $pizzas, 'vacio' => 'No hubo pizzas vendidas en este periodo.'])
    </div>

    <div class="reporte-bloque mb-4">
        <h2 class="h6 fw-bold">Tiempos promedio</h2>

        @if ($tiempos['pedidos'] === 0)
            <p class="small text-muted mb-0">Aún no hay pedidos entregados en este periodo.</p>
        @else
            <p class="small text-muted">Calculados con {{ $tiempos['pedidos'] }} pedidos entregados.</p>
            <div class="row g-3">
                <div class="col-md-4">
                    <x-tarjeta :datos="[
                        'titulo' => 'Preparación',
                        'valor' => $minutos($tiempos['preparacion']),
                        'detalle' => 'De «En preparación» al siguiente estado',
                    ]" />
                </div>
                <div class="col-md-4">
                    <x-tarjeta :datos="[
                        'titulo' => 'Entrega',
                        'valor' => $minutos($tiempos['entrega']),
                        'detalle' => 'De «En camino» a «Entregado» (domicilio)',
                    ]" />
                </div>
                <div class="col-md-4">
                    <x-tarjeta :datos="[
                        'titulo' => 'Total',
                        'valor' => $minutos($tiempos['total']),
                        'detalle' => 'Del pedido a «Entregado»',
                    ]" />
                </div>
            </div>
        @endif
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="reporte-bloque">
                <h2 class="h6 fw-bold">Cancelaciones por motivo</h2>
                <p class="small text-muted">{{ $cancelaciones['total'] }} pedidos cancelados.</p>
                @include('panel.reportes.parciales.barras', ['filas' => $cancelaciones['motivos']])
            </div>
        </div>
        <div class="col-lg-6">
            <div class="reporte-bloque">
                <h2 class="h6 fw-bold">Cancelaciones por responsable</h2>
                <p class="small text-muted">Quién canceló el pedido.</p>
                @include('panel.reportes.parciales.barras', ['filas' => $cancelaciones['responsables']])
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="reporte-bloque">
                <h2 class="h6 fw-bold">Consumo de inventario</h2>
                <p class="small text-muted">Los 10 productos más usados en pedidos (consumo menos devoluciones). Las unidades son distintas, así que las barras comparan cantidades sin sumarlas.</p>
                @include('panel.reportes.parciales.barras', ['filas' => $consumo, 'vacio' => 'No hubo consumo en este periodo.'])
            </div>
        </div>
        <div class="col-lg-6">
            <div class="reporte-bloque">
                <h2 class="h6 fw-bold">Mermas</h2>
                <p class="small text-muted">Los 10 productos con más merma: cancelaciones en preparación y mermas manuales.</p>
                @include('panel.reportes.parciales.barras', ['filas' => $mermas, 'vacio' => 'No hubo mermas en este periodo.'])
            </div>
        </div>
    </div>

    <p class="small text-muted">El resumen de quejas por tipo y sucursal está en la pestaña "Quejas".</p>
@endsection