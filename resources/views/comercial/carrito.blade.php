@extends('layouts.comercial')

@section('titulo', 'Carrito | Pizzería Ya')

@section('contenido')
    @php
        $tipoInicial = old('tipo', 'domicilio');
        $envioInicial = $tipoInicial === 'domicilio' ? $costoEnvio : 0;
        $bajoElMinimo = $tipoInicial === 'domicilio' && $subtotal < $pedidoMinimo;
        $metodoInicial = old('metodo_pago', 'efectivo');
    @endphp

    <div class="container py-4 contenedor-estrecho">
        <h2>Carrito</h2>

        @if (count($lineas) === 0)
            <div class="card">
                <div class="card-body text-center py-5">
                    <p class="mb-3">Tu carrito está vacío</p>
                    <a class="btn btn-primary" href="{{ route('armador') }}">Arma la tuya</a>
                </div>
            </div>
        @else
            @foreach ($lineas as $linea)
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $linea['nombre'] }}@if ($linea['cantidad'] > 1) × {{ $linea['cantidad'] }}@endif</strong>
                            <span class="precio">${{ $linea['precio'] }}</span>
                        </div>
                        @if (filled($linea['especificacion']))
                            <div class="text-muted small">{{ $linea['especificacion'] }}</div>
                        @endif
                        @if ($linea['ingredientes'] !== null)
                            <div class="text-muted small">{{ $linea['ingredientes'] }}</div>
                        @endif
                        <div class="d-flex gap-2 mt-2">
                            @if ($linea['tipo'] === 'pizza')
                                <a class="btn btn-light btn-sm" href="{{ route('armador', ['indice' => $linea['indice']]) }}">Editar</a>
                            @endif
                            <form method="POST" action="{{ route('carrito.eliminar', ['indice' => $linea['indice']]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-primary btn-sm">Eliminar</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach

            <form method="POST" action="{{ route('pedido.guardar') }}" id="formulario-pedido" class="card mb-3"
                  data-subtotal="{{ $subtotal }}"
                  data-costo-envio="{{ $costoEnvio }}"
                  data-pedido-minimo="{{ $pedidoMinimo }}"
                  data-pausado="{{ $pausado ? 1 : 0 }}">                  
                @csrf
                <div class="card-body">
                    <h3 class="h5 mb-3">Tus datos</h3>

                    <div class="mb-3">
                        <label class="form-label" for="nombre_cliente">Nombre</label>
                        <input type="text" id="nombre_cliente" name="nombre_cliente" value="{{ old('nombre_cliente') }}"
                               class="form-control @error('nombre_cliente') is-invalid @enderror" required>
                        @error('nombre_cliente')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="telefono">Teléfono</label>
                        <input type="tel" id="telefono" name="telefono" value="{{ old('telefono') }}"
                               class="form-control @error('telefono') is-invalid @enderror" required>
                        @error('telefono')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        @foreach ($tiposPedido as $tipoPedido)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="tipo"
                                       id="tipo_{{ $tipoPedido->value }}" value="{{ $tipoPedido->value }}"
                                       @checked($tipoInicial === $tipoPedido->value)>
                                <label class="form-check-label" for="tipo_{{ $tipoPedido->value }}">{{ $tipoPedido->etiqueta() }}</label>
                            </div>
                        @endforeach
                        @error('tipo')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3 {{ $tipoInicial === 'domicilio' ? '' : 'd-none' }}" id="campo-direccion">
                        <label class="form-label" for="direccion">Dirección de entrega</label>
                        <input type="text" id="direccion" name="direccion" value="{{ old('direccion') }}"
                               class="form-control @error('direccion') is-invalid @enderror">
                        @error('direccion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3 {{ $tipoInicial === 'recoger' ? '' : 'd-none' }}" id="campo-sucursal">
                        <label class="form-label" for="sucursal_id">Sucursal donde recogerás</label>
                        <select id="sucursal_id" name="sucursal_id" class="form-select @error('sucursal_id') is-invalid @enderror">
                            <option value="">Elige una sucursal</option>
                            @foreach ($sucursales as $sucursal)
                                <option value="{{ $sucursal->id }}" @selected((string) old('sucursal_id') === (string) $sucursal->id)>
                                    {{ $sucursal->nombre }} · {{ $sucursal->direccion }}
                                </option>
                            @endforeach
                        </select>
                        @error('sucursal_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="metodo-pago">Forma de pago</label>
                        <select id="metodo-pago" name="metodo_pago" class="form-select @error('metodo_pago') is-invalid @enderror">
                            @foreach ($metodosPago as $metodoPago)
                                <option value="{{ $metodoPago->value }}" @selected($metodoInicial === $metodoPago->value)>{{ $metodoPago->etiqueta() }}</option>
                            @endforeach
                        </select>
                        @error('metodo_pago')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div id="datos-transferencia" class="alert alert-light border small d-none">
                        Cuenta de ejemplo para transferencia:<br>
                        <strong>{{ $cuentaTransferencia['banco'] }}</strong> · {{ $cuentaTransferencia['titular'] }}<br>
                        CLABE: {{ $cuentaTransferencia['clabe'] }}
                        <x-boton-copiar :datos="['valor' => $cuentaTransferencia['clabe'], 'mensaje' => 'CLABE copiada.', 'texto' => 'Copiar CLABE', 'clase' => 'ms-2']" />
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between">
                        <span>Subtotal</span>
                        <span>${{ $subtotal }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Envío</span>
                        <span id="monto-envio">${{ $envioInicial }}</span>
                    </div>
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Total</span>
                        <span id="monto-total" class="precio">${{ $subtotal + $envioInicial }}</span>
                    </div>

                    <div id="aviso-minimo" class="alert alert-warning small mt-3 mb-0 {{ $bajoElMinimo ? '' : 'd-none' }}">
                        Los pedidos a domicilio deben ser de al menos ${{ $pedidoMinimo }}. Agrega más productos o elige recoger en sucursal.
                    </div>
                </div>
            </form>

            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-light" href="{{ route('armador') }}">Agregar otra</a>
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-cancelar-carrito">Cancelar</button>
                <button type="submit" form="formulario-pedido" id="boton-realizar-pedido" class="btn btn-primary" @disabled($pausado || $bajoElMinimo)>Realizar pedido</button>
            </div>            

            <p class="small text-muted mt-3 mb-0">Pago simulado: por ahora no se realiza ningún cobro en línea.</p>
        @endif
    </div>
    <div class="modal fade" id="modal-cancelar-carrito" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body">
                    <h3 class="h5">¿Cancelar el pedido?</h3>
                    <p>Se vaciará tu carrito.</p>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Seguir pidiendo</button>
                        <form method="POST" action="{{ route('carrito.vaciar') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-primary">Cancelar pedido</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>    
@endsection