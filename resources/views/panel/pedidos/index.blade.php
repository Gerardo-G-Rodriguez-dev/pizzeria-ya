@use('App\Support\Formato')

@extends('layouts.panel')

@section('titulo', 'Pedidos')

@section('contenido')
    @can('pedidos.registrar_merma')
        <div class="pestanas-tipo">
            <a class="pestana-tipo {{ $soloMerma ? '' : 'activa' }}" href="{{ route('panel.pedidos.index') }}">Todos los pedidos</a>
            <a class="pestana-tipo {{ $soloMerma ? 'activa' : '' }}" href="{{ route('panel.pedidos.index', ['merma' => 1]) }}">
                Mermas pendientes
                @if ($mermasPendientes > 0)
                    <span class="badge text-bg-danger">{{ $mermasPendientes }}</span>
                @endif
            </a>
        </div>
    @endcan
    <div id="vigilar-pedidos" data-url="{{ route('panel.pedidos.firma') }}" hidden></div>
    <form method="GET" action="{{ route('panel.pedidos.index') }}" class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <x-orden-oculto :orden="$orden" />     
        @if ($soloMerma)
            <input type="hidden" name="merma" value="1">
        @endif       
        <label class="text-muted small" for="estado">Estado</label>
        <select id="estado" name="estado" class="form-select form-select-sm w-auto" data-enviar-al-cambiar>
            <option value="">Todos</option>
            @foreach ($estados as $estado)
                <option value="{{ $estado->value }}" @selected($estadoFiltro === $estado)>{{ $estado->etiqueta() }}</option>
            @endforeach
        </select>
        <span class="text-muted small ms-auto">Haz clic en un pedido para ver su detalle.</span>
        @can('pedidos.crear')
            <a class="btn btn-primary btn-sm" href="{{ route('panel.pedidos.create') }}">+ Agregar pedido</a>
        @endcan
        <x-botones-exportar ruta="panel.exportar.pedidos" />        
    </form>

    <div class="tabla-contenedor">
        <table class="table tabla-panel align-middle">
            <thead>
                <tr>
                    <x-encabezado-ordenable clave="pedido" :orden="$orden" ruta="panel.pedidos.index">Pedido</x-encabezado-ordenable>
                    <x-encabezado-ordenable clave="cliente" :orden="$orden" ruta="panel.pedidos.index">Cliente</x-encabezado-ordenable>
                    <th>Productos</th>
                    <th>Sucursal</th>
                    <x-encabezado-ordenable clave="total" :orden="$orden" ruta="panel.pedidos.index">Total</x-encabezado-ordenable>
                    <x-encabezado-ordenable clave="hora" :orden="$orden" ruta="panel.pedidos.index">Hora</x-encabezado-ordenable>
                    <x-encabezado-ordenable clave="estado" :orden="$orden" ruta="panel.pedidos.index">Estado</x-encabezado-ordenable>
                </tr>
            </thead>
            <tbody>
                @forelse ($pedidos as $pedido)
                    <tr data-url="{{ route('panel.pedidos.show', $pedido) }}">
                        <td>#{{ $pedido->id }}</td>
                        <td>{{ $pedido->nombre_cliente }}</td>
                        <td>{{ $pedido->detalles->map(fn ($detalle) => $detalle->nombre . ' x' . $detalle->cantidad)->join(', ') }}</td>
                        <td>{{ $pedido->sucursal->nombre }}</td>
                        <td>{{ Formato::dinero($pedido->total) }}</td>
                        <td>{{ $pedido->created_at->isToday() ? $pedido->created_at->format('g:i a') : $pedido->created_at->translatedFormat('j M, g:i a') }}</td>
                        <td><span class="fw-semibold text-{{ $pedido->estado->claseBootstrap() }}">{{ $pedido->estado->etiqueta() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">{{ $soloMerma ? 'No hay mermas pendientes de registrar.' : 'No hay pedidos con esos filtros.' }}</td></tr>                    
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $pedidos->links('panel.parciales.paginacion') }}
@endsection