@extends('layouts.panel')

@section('titulo', 'Quejas')

@section('contenido')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <span class="text-muted small">
            @if (auth()->user()->rol === \App\Enums\RolUsuario::RecursosHumanos)
                Quejas de conducta del personal de tu sucursal, en solo lectura.
            @else
                Quejas de clientes ligadas a un pedido. La descripción original no se modifica: los errores se corrigen con una nota.
            @endif
        </span>
        <div class="d-flex flex-wrap gap-2">
            <x-botones-exportar ruta="panel.exportar.quejas" />
            @can('quejas.crear')
                <a class="btn btn-primary" href="{{ route('panel.quejas.create') }}">+ Registrar queja</a>
            @endcan
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-tarjeta :datos="[
                'titulo' => 'Sin resolver',
                'valor' => $resumen['sin_resolver'],
                'detalle' => 'Abiertas y en seguimiento',
                'clase' => $resumen['sin_resolver'] > 0 ? 'text-danger' : 'text-muted',
            ]" />
        </div>
        @foreach ($estados as $estado)
            <div class="col-6 col-lg-3">
                <x-tarjeta :datos="[
                    'titulo' => $estado->etiqueta(),
                    'valor' => $resumen['por_estado'][$estado->value],
                    'detalle' => 'Quejas',
                ]" />
            </div>
        @endforeach
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <h2 class="h6 fw-bold">Resumen por tipo</h2>
            <div class="tabla-contenedor">
                <table class="table tabla-panel align-middle">
                    <tbody>
                        @foreach ($tipos as $tipo)
                            <tr>
                                <td>{{ $tipo->etiqueta() }}</td>
                                <td class="text-end fw-semibold">{{ $resumen['por_tipo'][$tipo->value] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('panel.quejas.index') }}" class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <x-orden-oculto :orden="$orden" />        
        <select name="estado" class="form-select form-select-sm w-auto" data-enviar-al-cambiar aria-label="Estado">
            <option value="">Todos los estados</option>
            @foreach ($estados as $estado)
                <option value="{{ $estado->value }}" @selected($estadoFiltro === $estado)>{{ $estado->etiqueta() }}</option>
            @endforeach
        </select>

        <select name="tipo" class="form-select form-select-sm w-auto" data-enviar-al-cambiar aria-label="Tipo">
            <option value="">Todos los tipos</option>
            @foreach ($tipos as $tipo)
                <option value="{{ $tipo->value }}" @selected($tipoFiltro === $tipo)>{{ $tipo->etiqueta() }}</option>
            @endforeach
        </select>
    </form>

    <div class="tabla-contenedor">
        <table class="table tabla-panel align-middle">
            <thead>
                <tr>
                    <x-encabezado-ordenable clave="queja" :orden="$orden" ruta="panel.quejas.index">Queja</x-encabezado-ordenable>
                    <x-encabezado-ordenable clave="pedido" :orden="$orden" ruta="panel.quejas.index">Pedido</x-encabezado-ordenable>
                    <x-encabezado-ordenable clave="tipo" :orden="$orden" ruta="panel.quejas.index">Tipo</x-encabezado-ordenable>
                    <th>Sucursal</th>
                    <x-encabezado-ordenable clave="registrada" :orden="$orden" ruta="panel.quejas.index">Registrada</x-encabezado-ordenable>
                    <x-encabezado-ordenable clave="estado" :orden="$orden" ruta="panel.quejas.index">Estado</x-encabezado-ordenable>
                </tr>
            </thead>
            <tbody>
                @forelse ($quejas as $queja)
                    <tr data-url="{{ route('panel.quejas.show', $queja) }}">
                        <td>#{{ $queja->id }}</td>
                        <td>#{{ $queja->pedido_id }}</td>
                        <td>{{ $queja->tipo->etiqueta() }}</td>
                        <td>{{ $queja->sucursal->nombre }}</td>
                        <td>{{ $queja->created_at->translatedFormat('j M, g:i a') }}</td>
                        <td><span class="fw-semibold text-{{ $queja->estado->claseBootstrap() }}">{{ $queja->estado->etiqueta() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No hay quejas con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $quejas->links('panel.parciales.paginacion') }}
@endsection