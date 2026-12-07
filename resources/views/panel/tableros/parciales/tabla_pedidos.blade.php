@use('App\Support\Formato')

<div id="vigilar-pedidos" data-url="{{ route('panel.pedidos.firma') }}" hidden></div>

<h2 class="h6 fw-bold">{{ $titulo }}</h2>
<div class="tabla-contenedor">
    <table class="table tabla-panel align-middle">
        <thead>
            <tr>
                <th>Pedido</th>
                <th>Cliente</th>
                <th>Sucursal</th>
                <th>Total</th>
                <th>Hora</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pedidos as $pedido)
                <tr data-url="{{ route('panel.pedidos.show', $pedido) }}">
                    <td>#{{ $pedido->id }}</td>
                    <td>{{ $pedido->nombre_cliente }}</td>
                    <td>{{ $pedido->sucursal->nombre }}</td>
                    <td>{{ Formato::dinero($pedido->total) }}</td>
                    <td>{{ $pedido->created_at->isToday() ? $pedido->created_at->format('g:i a') : $pedido->created_at->translatedFormat('j M, g:i a') }}</td>
                    <td><span class="fw-semibold text-{{ $pedido->estado->claseBootstrap() }}">{{ $pedido->estado->etiqueta() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">No hay pedidos en esta lista.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>