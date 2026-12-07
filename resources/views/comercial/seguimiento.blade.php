@extends('layouts.comercial')

@section('titulo', 'Seguimiento de pedido | Pizzería Ya')

@section('contenido')
    <div class="container py-4 contenedor-estrecho">
        <h2>Tu pedido</h2>

        <div class="card mb-3">
            <div class="card-body">
                <div class="text-muted small">Código de seguimiento</div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="codigo-seguimiento">{{ $pedido->codigo_seguimiento }}</div>
                    <x-boton-copiar :datos="['valor' => $pedido->codigo_seguimiento, 'mensaje' => 'Código copiado.', 'texto' => 'Copiar código', 'icono' => true]" />
                </div>
                <p class="small text-muted mb-3">Guarda este código para consultar o cancelar tu pedido.</p>

                <div id="bloque-estado"
                     data-url-estado="{{ route('seguimiento.estado', $pedido->codigo_seguimiento) }}"
                     data-estado="{{ $pedido->estado->value }}"
                     data-finalizado="{{ $pedido->estado->esFinal() ? 1 : 0 }}">
                    @include('comercial.parciales.estado_pedido')
                </div>

                <div class="small text-muted mt-3" id="indicador-actualizacion"></div>
            </div>
        </div>

        <div class="card mb-3">
            <ul class="list-group list-group-flush">
                @foreach ($pedido->detalles as $detalle)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <span>{{ $detalle->nombre }} × {{ $detalle->cantidad }}</span>
                            <span>${{ $detalle->precio_unitario * $detalle->cantidad }}</span>
                        </div>
                        @if ($detalle->tipo === \App\Models\PedidoDetalle::TIPO_PIZZA)
                            <div class="small text-muted">{{ $detalle->tamano }} · {{ $detalle->masa }} · {{ $detalle->queso }}</div>
                            <div class="small text-muted">
                                {{ $detalle->ingredientes->map(fn ($ingrediente) => $ingrediente->nombre . ' (' . $niveles[$ingrediente->nivel] . ')')->join(', ') ?: 'Sin ingredientes' }}
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <span>Subtotal</span>
                    <span>${{ $pedido->subtotal }}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Envío</span>
                    <span>${{ $pedido->costo_envio }}</span>
                </div>
                <div class="d-flex justify-content-between fw-bold fs-5">
                    <span>Total</span>
                    <span class="precio">${{ $pedido->total }}</span>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body small">
                <div><strong>{{ $pedido->tipo->etiqueta() }}</strong> · {{ $pedido->sucursal->nombre }}</div>
                <div class="text-muted">{{ $pedido->sucursal->direccion }} · {{ $pedido->sucursal->telefono }}</div>                
                @if ($pedido->direccion)
                    <div class="mt-1">Entrega en: {{ $pedido->direccion }}</div>
                @endif
                <div class="mt-1">Pago: {{ $pedido->metodo_pago->etiqueta() }} (simulado)</div>

                @if ($pedido->metodo_pago === \App\Enums\MetodoPago::Transferencia && $pedido->estado !== \App\Enums\EstadoPedido::Cancelado)
                    <div class="alert alert-light border mt-2 mb-0">
                        Cuenta de ejemplo: <strong>{{ $cuentaTransferencia['banco'] }}</strong> · {{ $cuentaTransferencia['titular'] }}<br>
                        CLABE: {{ $cuentaTransferencia['clabe'] }}
                        <x-boton-copiar :datos="['valor' => $cuentaTransferencia['clabe'], 'mensaje' => 'CLABE copiada.', 'texto' => 'Copiar CLABE', 'clase' => 'ms-2']" />
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($puedeCancelar)
        <div class="modal fade" id="modal-cancelar" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body">
                        <h3 class="h5">¿Cancelar tu pedido?</h3>
                        <p class="small text-muted">Esta acción no se puede deshacer.</p>
                        <form method="POST" action="{{ route('seguimiento.cancelar', $pedido->codigo_seguimiento) }}" class="d-flex justify-content-end gap-2">
                            @csrf
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">No, volver</button>
                            <button type="submit" class="btn btn-primary">Sí, cancelar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if (session('pedido_realizado'))
        <div class="modal fade" id="modal-pedido-realizado" data-mostrar tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center">
                        <h3 class="h5">¡Pedido realizado!</h3>
                        <p class="small text-muted mb-1">Tu código de seguimiento:</p>
                        <div class="codigo-con-copia mb-3">
                            <span aria-hidden="true"></span>
                            <div class="codigo-seguimiento">{{ $pedido->codigo_seguimiento }}</div>
                            <x-boton-copiar :datos="['valor' => $pedido->codigo_seguimiento, 'mensaje' => 'Código copiado.', 'texto' => 'Copiar código', 'icono' => true]" />
                        </div>
                        <p class="small text-muted">Pago simulado. Esta página se actualiza sola: te avisaremos aquí cuando cambie el estado.</p>
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection