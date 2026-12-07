<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
    <span class="badge fs-6 text-bg-{{ $pedido->estado->claseBootstrap() }}">{{ $pedido->estado->etiqueta() }}</span>
    <span class="small text-muted">{{ $pedido->estado->mensajeParaCliente() }}</span>
</div>

@if ($pedido->motivo_cancelacion)
    <p class="small mb-2">
        Motivo de la cancelación: {{ $pedido->motivo_cancelacion->etiqueta() }}
        @if (filled($pedido->nota_cancelacion))
            · {{ $pedido->nota_cancelacion }}
        @endif
    </p>
@endif

<h3 class="h6 mt-3">Historial</h3>
<ul class="linea-tiempo list-unstyled small mb-0">
    @foreach ($pedido->historial->sortBy('id') as $entrada)
        <li>
            <strong>{{ $entrada->estado->etiqueta() }}</strong>
            · {{ $entrada->created_at->translatedFormat('j M, H:i') }}
        </li>
    @endforeach
</ul>

@if ($puedeCancelar)
    <button type="button" class="btn btn-outline-primary mt-3" data-bs-toggle="modal" data-bs-target="#modal-cancelar">Cancelar pedido</button>
@elseif (in_array($pedido->estado, [\App\Enums\EstadoPedido::EnPreparacion, \App\Enums\EstadoPedido::EnCamino], true))
    <div class="alert alert-info small mt-3 mb-0">
        Tu pedido ya está en marcha. Para cancelarlo llama a la sucursal: {{ $pedido->sucursal->telefono }}.
    </div>
@endif