@extends('layouts.panel')

@section('titulo', 'Configuración')

@section('contenido')
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 fw-bold">Pausar pedidos / cierre temporal</h2>

                    @if ($pausado)
                        <span class="badge text-bg-warning mb-2">Pausados</span>

                        <p class="small text-muted">
                            La página muestra "cerrado temporalmente" y no recibe pedidos.
                            @if (filled($mensajePausa))
                                Mensaje para los clientes: <em>{{ $mensajePausa }}</em>
                            @endif
                        </p>

                        <form method="POST" action="{{ route('panel.configuracion.reanudar') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">Reanudar pedidos</button>
                        </form>
                    @else
                        <span class="badge text-bg-success mb-2">Recibiendo pedidos</span>

                        <p class="small text-muted">
                            Úsalo en incendios, apagones o falta de gas o de personal. Al pausar, la página deja de recibir
                            pedidos y los pendientes ({{ $pendientes }} ahora) se cancelan con el motivo "contingencia".
                            Lo que ya se había usado en cocina se registra como merma. Los pedidos que ya van en camino no se cancelan.
                        </p>

                        <form method="POST" action="{{ route('panel.configuracion.pausar') }}"
                              data-confirmar="¿Pausar los pedidos? Se cancelarán los pedidos pendientes y esta acción no se puede deshacer.">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label" for="mensaje">Mensaje para los clientes (opcional)</label>
                                <input type="text" id="mensaje" name="mensaje" maxlength="160" value="{{ old('mensaje') }}"
                                       placeholder="Ejemplo: Sin servicio de gas. Volvemos mañana."
                                       class="form-control @error('mensaje') is-invalid @enderror">
                                @error('mensaje')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-outline-primary">Pausar pedidos</button>
                        </form>
                    @endif
                    <a class="small d-inline-block mt-3" href="{{ route('panel.incidencias') }}">Ver historial de pausas</a>                    
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <form method="POST" action="{{ route('panel.configuracion.envio') }}" class="card h-100">
                @csrf
                @method('PUT')

                <div class="card-body">
                    <h2 class="h6 fw-bold">Entrega a domicilio</h2>
                    <p class="small text-muted">Se aplican solo a los pedidos a domicilio. El mínimo se compara contra el subtotal, sin el envío.</p>

                    <x-campo :datos="[
                        'nombre' => 'costo_envio',
                        'etiqueta' => 'Costo de envío ($)',
                        'tipo' => 'number',
                        'paso' => '1',
                        'valor' => $costoEnvio,
                        'requerido' => true,
                    ]" />

                    <x-campo :datos="[
                        'nombre' => 'pedido_minimo',
                        'etiqueta' => 'Pedido mínimo ($)',
                        'tipo' => 'number',
                        'paso' => '1',
                        'valor' => $pedidoMinimo,
                        'requerido' => true,
                    ]" />

                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
@endsection