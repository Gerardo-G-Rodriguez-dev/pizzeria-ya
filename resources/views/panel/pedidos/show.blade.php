@use('App\Support\Formato')

@extends('layouts.panel')

@section('titulo', 'Pedido #' . $pedido->id)

@section('contenido')
    <div id="vigilar-pedido"
         data-url="{{ route('panel.pedidos.consulta', $pedido) }}"
         data-estado="{{ $pedido->estado->value }}"
         data-merma="{{ $pedido->merma_pendiente ? 1 : 0 }}"
         data-numero="{{ $pedido->id }}"
         data-alarma="{{ auth()->user()->can('pedidos.alarma') ? 1 : 0 }}">
        @can('pedidos.alarma')
            <div id="banner-pedido"></div>
            <div class="small text-muted d-flex flex-wrap align-items-center gap-2 mb-2">
                <span>Esta pantalla se actualiza sola cada 15 segundos. Si el pedido se cancela, suena una alarma.</span>
                <button type="button" class="btn btn-light btn-sm" id="probar-alarma">Probar sonido</button>
            </div>
        @endcan
    </div>
    <a class="btn btn-light btn-sm mb-3" href="{{ route('panel.pedidos.index') }}">← Volver a pedidos</a>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <ul class="list-group list-group-flush">
                    @foreach ($pedido->detalles as $detalle)
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <span>{{ $detalle->nombre }} × {{ $detalle->cantidad }}</span>
                                <span>{{ Formato::dinero($detalle->precio_unitario * $detalle->cantidad) }}</span>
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
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span>{{ Formato::dinero($pedido->subtotal) }}</span></div>
                    <div class="d-flex justify-content-between"><span>Envío</span><span>{{ Formato::dinero($pedido->costo_envio) }}</span></div>
                    <div class="d-flex justify-content-between fw-bold fs-5"><span>Total</span><span class="precio">{{ Formato::dinero($pedido->total) }}</span></div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h2 class="h6 fw-bold">Historial de estados</h2>
                    <ul class="linea-tiempo list-unstyled small">
                        @foreach ($pedido->historial as $entrada)
                            <li>
                                <strong>{{ $entrada->estado->etiqueta() }}</strong>
                                · {{ $entrada->created_at->translatedFormat('j M, g:i a') }}
                                · {{ $entrada->usuario?->nombre ?? 'Sistema o cliente' }}
                                @if (filled($entrada->nota))
                                    <span class="text-muted">· {{ $entrada->nota }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 fw-bold mb-0">Quejas relacionadas</h2>
                        @can('quejas.crear')
                            <a class="btn btn-light btn-sm" href="{{ route('panel.quejas.create', ['pedido' => $pedido->id]) }}">Registrar queja</a>
                        @endcan
                    </div>

                    @forelse ($pedido->quejas as $queja)
                        @can('ver', $queja)
                            <div class="small mb-1">
                                <a href="{{ route('panel.quejas.show', $queja) }}">Queja #{{ $queja->id }}</a>
                                · {{ $queja->tipo->etiqueta() }}
                                · <span class="fw-semibold text-{{ $queja->estado->claseBootstrap() }}">{{ $queja->estado->etiqueta() }}</span>
                            </div>
                        @endcan
                    @empty
                        <p class="small text-muted mb-0">Este pedido no tiene quejas.</p>
                    @endforelse
                </div>
            </div>

        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body small">
                    <div class="text-muted">Código de seguimiento</div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="fw-bold">{{ $pedido->codigo_seguimiento }}</span>
                        <x-boton-copiar :datos="['valor' => $pedido->codigo_seguimiento, 'mensaje' => 'Código copiado.', 'texto' => 'Copiar']" />
                    </div>

                    <span class="badge text-bg-{{ $pedido->estado->claseBootstrap() }} mb-2">{{ $pedido->estado->etiqueta() }}</span>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span><strong>{{ $pedido->nombre_cliente }}</strong> · {{ filled($pedido->telefono) ? $pedido->telefono : 'Sin teléfono' }}</span>
                        @if ($digitos = \App\Support\Formato::digitosTelefono($pedido->telefono))
                            <x-boton-copiar :datos="['valor' => $digitos, 'mensaje' => 'Teléfono copiado.', 'texto' => 'Copiar teléfono']" />
                        @endif
                    </div>
                    <div>{{ $pedido->tipo->etiqueta() }} · {{ $pedido->origen->etiqueta() }}</div>
                    @if ($pedido->direccion)
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span>Entrega en: {{ $pedido->direccion }}</span>
                            <x-boton-copiar :datos="['valor' => $pedido->direccion, 'mensaje' => 'Dirección copiada.', 'texto' => 'Copiar dirección']" />
                        </div>
                    @endif
                    <div>Sucursal: {{ $pedido->sucursal->nombre }}</div>
                    <div>Pago: {{ $pedido->metodo_pago->etiqueta() }}</div>

                    @if ($pedido->motivo_cancelacion)
                        <div class="mt-2 text-danger">
                            Cancelado ({{ $pedido->cancelado_por->value }}): {{ $pedido->motivo_cancelacion->etiqueta() }}
                            @if (filled($pedido->nota_cancelacion))
                                · {{ $pedido->nota_cancelacion }}
                            @endif
                        </div>
                    @endif

                    @if ($pedido->merma_pendiente)
                        <div class="mt-2 fw-semibold text-warning">Merma pendiente de registrar por cocina.</div>
                    @endif                    
                </div>
            </div>

            @if (count($siguientes) > 0)
                <div class="card mb-3">
                    <div class="card-body">
                        @foreach ($siguientes as $siguiente)
                            <form method="POST" action="{{ route('panel.pedidos.estado', $pedido) }}" class="mb-2">
                                @csrf
                                <input type="hidden" name="estado" value="{{ $siguiente->value }}">
                                <button type="submit" class="btn btn-primary w-100">Marcar como {{ $siguiente->etiqueta() }}</button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($puedeRegistrarMerma)
                <form method="POST" action="{{ route('panel.pedidos.merma', $pedido) }}" class="card mb-3"
                      data-confirmar="¿Devolver el inventario de este pedido? Lo desmarcado se registra como merma y la acción no se puede deshacer."
                      data-confirmar-titulo="Devolver inventario">
                    @csrf
                    <div class="card-body">
                        <h2 class="h6 fw-bold">Devolver inventario</h2>
                        <p class="small text-muted mb-2">
                            El pedido se canceló mientras se preparaba. Marca lo que se puede devolver al inventario.
                            Lo que desmarques se registra como merma.
                        </p>
                        @foreach ($pendiente as $productoId => $datos)
                            <div class="form-check small">
                                <input class="form-check-input" type="checkbox" name="devolver[]" id="merma_{{ $productoId }}"
                                       value="{{ $productoId }}" checked>
                                <label class="form-check-label" for="merma_{{ $productoId }}">
                                    {{ $datos['producto'] }} · {{ Formato::cantidad($datos['cantidad']) }} {{ $unidades[$productoId] ?? '' }}
                                </label>
                            </div>
                        @endforeach
                        <button type="submit" class="btn btn-primary w-100 mt-3">Devolver inventario</button>
                    </div>
                </form>
            @endif

            @if ($puedeCancelar)
                <form method="POST" id="formulario-cancelacion" class="card"
                      action="{{ route('panel.pedidos.cancelar', $pedido) }}"
                      data-confirmar="¿Cancelar este pedido? Esta acción no se puede deshacer.">
                    @csrf
                    <div class="card-body">
                        <h2 class="h6 fw-bold">Cancelar pedido</h2>

                        @foreach ($motivos as $motivo)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="motivo" id="motivo_{{ $motivo->value }}"
                                       value="{{ $motivo->value }}" @checked(old('motivo', 'solicitado_por_cliente') === $motivo->value)>
                                <label class="form-check-label" for="motivo_{{ $motivo->value }}">{{ $motivo->etiqueta() }}</label>
                            </div>
                        @endforeach

                        <div id="campo-nota" class="mt-2 d-none">
                            <textarea name="nota" rows="2" maxlength="500" placeholder="Explica el motivo"
                                      class="form-control @error('nota') is-invalid @enderror">{{ old('nota') }}</textarea>
                            @error('nota')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if (count($pendiente) > 0 && $puedeElegirMerma)
                            <hr>
                            <p class="small text-muted mb-2">
                                El pedido ya se estaba preparando. Marca lo que se puede devolver al inventario.
                                Lo que desmarques se registra como merma.
                            </p>
                            @foreach ($pendiente as $productoId => $datos)
                                <div class="form-check small">
                                    <input class="form-check-input" type="checkbox" name="devolver[]" id="devolver_{{ $productoId }}"
                                           value="{{ $productoId }}" checked>
                                    <label class="form-check-label" for="devolver_{{ $productoId }}">
                                        {{ $datos['producto'] }} · {{ Formato::cantidad($datos['cantidad']) }} {{ $unidades[$productoId] ?? '' }}
                                    </label>
                                </div>
                            @endforeach
                        @elseif (count($pendiente) > 0)
                            <hr>
                            <p class="small text-muted mb-0">
                                El pedido ya se estaba preparando. Cocina registrará después cuáles ingredientes se pueden devolver y cuáles son merma.
                            </p>
                        @endif

                        <button type="submit" class="btn btn-outline-primary w-100 mt-3">Cancelar pedido</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection