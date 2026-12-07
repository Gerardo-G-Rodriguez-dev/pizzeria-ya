@extends('layouts.panel')

@section('titulo', 'Incidencias')

@section('contenido')
    <p class="text-muted small">Pausas por contingencia y cancelaciones de pedidos con su motivo.</p>

    <h2 class="h6 fw-bold">Pausas por contingencia</h2>
    <p class="small text-muted">Aplican a todo el negocio, por eso no cambian con el selector de sucursal. Se muestran las últimas 10.</p>

    <div class="tabla-contenedor mb-4">
        <table class="table tabla-panel align-middle">
            <thead>
                <tr>
                    <th>Pausada</th>
                    <th>Responsable</th>
                    <th>Mensaje</th>
                    <th>Reanudada</th>
                    <th>Duración</th>
                    <th class="text-end">Pedidos cancelados</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pausas as $pausa)
                    <tr>
                        <td>{{ $pausa->created_at->translatedFormat('j M, g:i a') }}</td>
                        <td>{{ $pausa->usuario?->nombre ?? 'Sistema' }}</td>
                        <td>{{ $pausa->mensaje ?? '—' }}</td>
                        <td>
                            @if ($pausa->estaActiva())
                                <span class="fw-semibold text-warning">En curso</span>
                            @else
                                {{ $pausa->reanudada_en->translatedFormat('j M, g:i a') }}
                                <span class="text-muted small">· {{ $pausa->reanudadaPor?->nombre ?? 'Sistema' }}</span>
                            @endif
                        </td>
                        <td>{{ $pausa->duracion() }}</td>
                        <td class="text-end fw-semibold">{{ $pausa->pedidos_cancelados }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">Todavía no se ha pausado el negocio.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="h6 fw-bold">Cancelaciones</h2>

    <div class="row g-3 mb-4">
        @foreach ($motivos as $motivo)
            <div class="col-md-4">
                <x-tarjeta :datos="[
                    'titulo' => $motivo->etiqueta(),
                    'valor' => $resumen[$motivo->value],
                    'detalle' => 'Pedidos cancelados',
                ]" />
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('panel.incidencias') }}" class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <select name="motivo" class="form-select form-select-sm w-auto" data-enviar-al-cambiar aria-label="Motivo">
            <option value="">Todos los motivos</option>
            @foreach ($motivos as $motivo)
                <option value="{{ $motivo->value }}" @selected($motivoFiltro === $motivo)>{{ $motivo->etiqueta() }}</option>
            @endforeach
        </select>
    </form>

    <div class="tabla-contenedor">
        <table class="table tabla-panel align-middle">
            <thead>
                <tr>
                    <th>Pedido</th>
                    <th>Cliente</th>
                    <th>Sucursal</th>
                    <th>Motivo</th>
                    <th>Cancelado por</th>
                    <th>Nota</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pedidos as $pedido)
                    <tr data-url="{{ route('panel.pedidos.show', $pedido) }}">
                        <td>#{{ $pedido->id }}</td>
                        <td>{{ $pedido->nombre_cliente }}</td>
                        <td>{{ $pedido->sucursal->nombre }}</td>
                        <td>{{ $pedido->motivo_cancelacion?->etiqueta() ?? '—' }}</td>
                        <td>{{ $pedido->cancelado_por ? ucfirst($pedido->cancelado_por->value) : '—' }}</td>
                        <td>{{ $pedido->nota_cancelacion ?? '—' }}</td>
                        <td>{{ $pedido->updated_at->translatedFormat('j M, g:i a') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No hay incidencias con ese filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $pedidos->links('panel.parciales.paginacion') }}
@endsection