@extends('layouts.panel')

@section('titulo', $producto ? 'Editar producto' : 'Agregar producto')

@section('contenido')
    <form method="POST" action="{{ $producto ? route('panel.inventario.update', $producto) : route('panel.inventario.store') }}"
          class="card contenedor-formulario">
        @csrf
        @if ($producto)
            @method('PUT')
        @endif

        <div class="card-body">
            <x-campo :datos="['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'valor' => $producto?->nombre, 'requerido' => true]" />

            <x-selector :datos="[
                'nombre' => 'tipo',
                'etiqueta' => 'Tipo',
                'opciones' => collect($tipos)->mapWithKeys(fn ($tipo) => [$tipo->value => $tipo->etiqueta()])->all(),
                'valor' => $producto?->tipo?->value,
            ]" />

            <div class="mb-3">
                <label class="form-label" for="categoria">Categoría</label>
                <input type="text" id="categoria" name="categoria" list="lista-categorias" required
                       value="{{ old('categoria', $producto?->categoria) }}"
                       class="form-control @error('categoria') is-invalid @enderror">
                <datalist id="lista-categorias">
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria }}">
                    @endforeach
                </datalist>
                @error('categoria')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <x-selector :datos="['nombre' => 'unidad', 'etiqueta' => 'Unidad', 'opciones' => $unidades, 'valor' => $producto?->unidad]" />

            <x-campo :datos="[
                'nombre' => 'minimo',
                'etiqueta' => 'Mínimo (alerta de stock bajo)',
                'tipo' => 'number',
                'paso' => '0.001',
                'valor' => $producto?->minimo,
                'requerido' => true,
            ]" />

            @if ($producto)
                <div class="form-check mb-3">
                    <input type="hidden" name="activo" value="0">
                    <input class="form-check-input" type="checkbox" name="activo" id="activo" value="1"
                           @checked((bool) old('activo', $producto->activo))>
                    <label class="form-check-label" for="activo">Producto activo</label>
                </div>
            @else
                <div class="mb-3">
                    <div class="form-label">Stock inicial por sucursal</div>
                    @foreach ($sucursales as $sucursal)
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text">{{ $sucursal->nombre }}</span>
                            <input type="number" name="stock_inicial[{{ $sucursal->id }}]" step="0.001" min="0"
                                   value="{{ old('stock_inicial.' . $sucursal->id, 0) }}" class="form-control">
                        </div>
                    @endforeach
                    @error('stock_inicial.*')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
            @endif

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Guardar</button>
                <a class="btn btn-light" href="{{ route('panel.inventario.index') }}">Cancelar</a>
            </div>
        </div>
    </form>
@endsection