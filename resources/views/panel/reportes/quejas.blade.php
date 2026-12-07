@extends('layouts.panel')

@section('titulo', 'Reporte de quejas')

@section('contenido')
    @include('panel.reportes.parciales.navegacion', ['activa' => 'quejas'])
    @include('panel.reportes.parciales.filtro')

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-tarjeta :datos="[
                'titulo' => 'Quejas registradas',
                'valor' => $reporteQuejas['total'],
                'detalle' => 'En el periodo',
            ]" />
        </div>
        <div class="col-md-4">
            <x-tarjeta :datos="[
                'titulo' => 'Resueltas',
                'valor' => $reporteQuejas['resueltas'],
                'detalle' => 'Con solución registrada',
            ]" />
        </div>
        <div class="col-md-4">
            <x-tarjeta :datos="[
                'titulo' => 'Tiempo promedio de resolución',
                'valor' => $reporteQuejas['horas_resolucion'] === null ? 'Sin datos' : number_format($reporteQuejas['horas_resolucion'], 1) . ' h',
                'detalle' => 'Del registro a la solución',
            ]" />
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="reporte-bloque">
                <h2 class="h6 fw-bold">Quejas por tipo y sucursal</h2>
                <div class="tabla-contenedor">
                    <table class="table tabla-panel align-middle">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                @foreach ($reporteQuejas['sucursales'] as $sucursal)
                                    <th class="text-end">{{ $sucursal->nombre }}</th>
                                @endforeach
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reporteQuejas['filas'] as $fila)
                                <tr>
                                    <td>{{ $fila['etiqueta'] }}</td>
                                    @foreach ($reporteQuejas['sucursales'] as $sucursal)
                                        <td class="text-end">{{ $fila['por_sucursal'][$sucursal->id] }}</td>
                                    @endforeach
                                    <td class="text-end fw-semibold">{{ $fila['total'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="reporte-bloque">
                <h2 class="h6 fw-bold">Quejas por estado</h2>
                @include('panel.reportes.parciales.barras', ['filas' => $reporteQuejas['por_estado']])
            </div>
        </div>
    </div>
@endsection