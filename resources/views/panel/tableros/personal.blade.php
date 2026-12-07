@extends('layouts.panel')

@section('titulo', 'Dashboard')

@section('contenido')
    <p class="text-muted small">Personal de tu sucursal, {{ now()->translatedFormat('l j \d\e F') }}.</p>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <x-tarjeta :datos="[
                'titulo' => 'Empleados activos',
                'valor' => $resumen['activos'],
                'detalle' => 'Trabajan actualmente',
                'enlace' => ['url' => route('panel.personal.index'), 'texto' => 'Ver personal'],
            ]" />
        </div>
        <div class="col-md-6">
            <x-tarjeta :datos="['titulo' => 'Empleados inactivos', 'valor' => $resumen['inactivos'], 'detalle' => 'Conservan su historial']" />
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <x-tarjeta :datos="[
                'titulo' => 'Quejas de conducta sin resolver',
                'valor' => $quejasConducta,
                'detalle' => 'Sobre el personal de tu sucursal',
                'clase' => $quejasConducta > 0 ? 'text-danger' : 'text-muted',
                'enlace' => ['url' => route('panel.quejas.index'), 'texto' => 'Ver quejas'],
            ]" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-6">
            <h2 class="h6 fw-bold">Activos por turno</h2>
            <div class="tabla-contenedor">
                <table class="table tabla-panel align-middle">
                    <tbody>
                        @foreach ($resumen['por_turno'] as $turno => $total)
                            <tr><td>{{ $turno }}</td><td class="text-end fw-semibold">{{ $total }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-md-6">
            <h2 class="h6 fw-bold">Activos por puesto</h2>
            <div class="tabla-contenedor">
                <table class="table tabla-panel align-middle">
                    <tbody>
                        @foreach ($resumen['por_puesto'] as $puesto => $total)
                            <tr><td>{{ $puesto }}</td><td class="text-end fw-semibold">{{ $total }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection