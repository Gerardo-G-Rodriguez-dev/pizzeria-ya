@extends('layouts.panel')

@section('titulo', 'Agregar pedido')

@section('contenido')
    @php
        $datosFormulario = $catalogo + [
            'iniciales' => [
                'pizzas' => old('pizzas', []),
                'articulos' => old('articulos', []),
            ],
        ];
        $tipoInicial = old('tipo', 'domicilio');
        $erroresDeCampos = collect($errors->messages())->except(['general', 'pedido'])->flatten();
    @endphp

    <form id="formulario-pedido-manual" method="POST" action="{{ route('panel.pedidos.store') }}"
          data-url-cotizar="{{ route('panel.pedidos.cotizar') }}"
          data-catalogo="{{ json_encode($datosFormulario) }}">
        @csrf

        @if ($erroresDeCampos->isNotEmpty())
            <div class="alert alert-danger small">
                <ul class="mb-0">
                    @foreach ($erroresDeCampos as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-body">
                        <h2 class="h6 fw-bold mb-3">Cliente y entrega</h2>

                        <x-selector :datos="[
                            'nombre' => 'origen',
                            'etiqueta' => 'Origen del pedido',
                            'opciones' => collect($origenes)->mapWithKeys(fn ($origen) => [$origen->value => $origen->etiqueta()])->all(),
                            'valor' => old('origen', 'telefono'),
                        ]" />

                        <x-campo :datos="['nombre' => 'nombre_cliente', 'etiqueta' => 'Nombre del cliente', 'requerido' => true]" />

                        <x-campo :datos="['nombre' => 'telefono', 'etiqueta' => 'Teléfono (opcional)', 'tipo' => 'tel']" />

                        <div class="mb-3">
                            <div class="form-label">Tipo de pedido</div>
                            @foreach ($tipos as $tipo)
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="tipo" id="tipo_{{ $tipo->value }}"
                                           value="{{ $tipo->value }}" @checked($tipoInicial === $tipo->value)>
                                    <label class="form-check-label" for="tipo_{{ $tipo->value }}">{{ $tipo->etiqueta() }}</label>
                                </div>
                            @endforeach
                        </div>

                        <div class="mb-3" id="campo-direccion-manual">
                            <label class="form-label" for="direccion">Dirección de entrega</label>
                            <input type="text" id="direccion" name="direccion" value="{{ old('direccion') }}"
                                   class="form-control @error('direccion') is-invalid @enderror">
                        </div>

                        @if ($sucursalFija)
                            <p class="small mb-3"><strong>Sucursal:</strong> {{ $sucursalFija->nombre }}</p>
                        @else
                            <div class="mb-3">
                                <label class="form-label" for="sucursal_id">Sucursal</label>
                                <select id="sucursal_id" name="sucursal_id" class="form-select @error('sucursal_id') is-invalid @enderror">
                                    <option value="" id="opcion-sucursal-vacia">Asignar automáticamente</option>
                                    @foreach ($sucursales as $sucursal)
                                        <option value="{{ $sucursal->id }}"
                                                @selected((string) old('sucursal_id', $sucursalPredeterminada) === (string) $sucursal->id)>
                                            {{ $sucursal->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <x-selector :datos="[
                            'nombre' => 'metodo_pago',
                            'etiqueta' => 'Forma de pago',
                            'opciones' => collect($metodosPago)->mapWithKeys(fn ($metodo) => [$metodo->value => $metodo->etiqueta()])->all(),
                            'valor' => old('metodo_pago', 'efectivo'),
                        ]" />
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h2 class="h6 fw-bold mb-0">Pizzas</h2>
                            <button type="button" class="btn btn-light btn-sm" id="agregar-pizza">+ Pizza</button>
                        </div>
                        <p class="small text-muted">Se preparan con la receta base de cada pizza. Elige tamaño y cantidad.</p>
                        <div id="lineas-pizzas"></div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h2 class="h6 fw-bold mb-0">Bebidas, postres y extras</h2>
                            <button type="button" class="btn btn-light btn-sm" id="agregar-articulo">+ Artículo</button>
                        </div>
                        <div id="lineas-articulos"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card sticky-top tarjeta-fija">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span>Subtotal</span><span id="cotizacion-subtotal">$0</span></div>
                        <div class="d-flex justify-content-between"><span>Envío</span><span id="cotizacion-envio">$0</span></div>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Total</span>
                            <span id="cotizacion-total" class="precio">$0</span>
                        </div>

                        <div id="aviso-minimo-manual" class="alert alert-warning small mt-3 mb-0 d-none">
                            Los pedidos a domicilio deben ser de al menos <span id="monto-minimo-manual"></span>.
                        </div>

                        <button type="submit" id="boton-crear-pedido" class="btn btn-primary w-100 mt-3" disabled>Crear pedido</button>
                        <a class="btn btn-light w-100 mt-2" href="{{ route('panel.pedidos.index') }}">Cancelar</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection