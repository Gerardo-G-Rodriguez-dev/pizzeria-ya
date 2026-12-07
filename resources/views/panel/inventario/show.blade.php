@use('App\Support\Formato')

@extends('layouts.panel')

@section('titulo', $producto->nombre)

@section('contenido')
    <a class="btn btn-light btn-sm mb-3" href="{{ route('panel.inventario.index') }}">← Volver al inventario</a>

    <p class="text-muted small">
        {{ $producto->tipo->etiqueta() }} · {{ $producto->categoria }} · Mínimo: {{ Formato::cantidad($producto->minimo) }} {{ $producto->unidad }}
        @unless ($producto->activo)
            · <strong>Inactivo</strong>
        @endunless
    </p>

    <div class="row g-3 mb-4">
        @foreach ($producto->existencias->sortBy('sucursal_id') as $existencia)
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <strong class="small">{{ $existencia->sucursal->nombre }}</strong>
                        <div class="fs-4 fw-bold">{{ Formato::cantidad($existencia->cantidad) }} {{ $producto->unidad }}</div>
                        <span class="fw-semibold small text-{{ $existencia->claseEstado() }}">{{ $existencia->etiquetaEstado() }}</span>

                        <form method="POST" action="{{ route('panel.inventario.movimientos', $producto) }}" class="mt-3">
                            @csrf
                            <input type="hidden" name="sucursal_id" value="{{ $existencia->sucursal_id }}">

                            <select name="tipo" class="form-select form-select-sm mb-2" aria-label="Tipo de movimiento">
                                <option value="entrada">Entrada (suma)</option>
                                <option value="merma">Merma (resta)</option>
                                <option value="ajuste">Ajuste (existencia final)</option>
                            </select>
                            <input type="number" name="cantidad" step="0.001" min="0" required placeholder="Cantidad"
                                   class="form-control form-control-sm mb-2">
                            <input type="text" name="nota" maxlength="255" placeholder="Nota (obligatoria en merma y ajuste)"
                                   class="form-control form-control-sm mb-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100">Registrar movimiento</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($errors->any() && ! $errors->has('general'))
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <h2 class="h6 fw-bold">Últimos movimientos</h2>
    <div class="tabla-contenedor">
        <table class="table tabla-panel align-middle">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Sucursal</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>Responsable</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movimientos as $movimiento)
                    <tr>
                        <td>{{ $movimiento->created_at->translatedFormat('j M, g:i a') }}</td>
                        <td>{{ $movimiento->sucursal->nombre }}</td>
                        <td>{{ $movimiento->tipo->etiqueta() }}</td>
                        <td>{{ Formato::cantidad($movimiento->cantidad) }} {{ $producto->unidad }}</td>
                        <td>{{ $movimiento->usuario?->nombre ?? 'Sistema' }}</td>
                        <td>
                            @if ($movimiento->pedido_id)
                                <a href="{{ route('panel.pedidos.show', $movimiento->pedido_id) }}">Pedido #{{ $movimiento->pedido_id }}</a>
                            @endif
                            {{ $movimiento->nota }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">Sin movimientos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection