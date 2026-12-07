@extends('layouts.panel')

@section('titulo', $pizza ? 'Editar pizza' : 'Agregar pizza')

@section('contenido')
    @php
        $ingredientesMarcados = array_map('intval', old('ingredientes', $seleccionados));
        $etiquetasMarcadas = old('etiquetas', $pizza?->etiquetas ?? []);
    @endphp

    <form id="formulario-pizza" method="POST" enctype="multipart/form-data"
          action="{{ $pizza ? route('panel.menu.update', $pizza) : route('panel.menu.store') }}"
          data-url-precio="{{ route('panel.menu.precio') }}">
        @csrf
        @if ($pizza)
            @method('PUT')
        @endif

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <x-campo :datos="['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'valor' => $pizza?->nombre, 'requerido' => true]" />

                        <x-selector :datos="['nombre' => 'categoria', 'etiqueta' => 'Categoría', 'opciones' => $categorias, 'valor' => $pizza?->categoria]" />

                        <x-campo :datos="[
                            'nombre' => 'descripcion',
                            'etiqueta' => 'Descripción (opcional)',
                            'valor' => $pizza?->descripcion,
                            'ayuda' => 'Si se deja vacía, se muestran los ingredientes de la receta.',
                        ]" />

                        <div class="mb-3">
                            <div class="form-label">Etiquetas</div>
                            @foreach ($etiquetas as $etiqueta)
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="etiquetas[]"
                                           id="etiqueta_{{ $loop->index }}" value="{{ $etiqueta }}"
                                           @checked(in_array($etiqueta, $etiquetasMarcadas, true))>
                                    <label class="form-check-label" for="etiqueta_{{ $loop->index }}">{{ $etiqueta }}</label>
                                </div>
                            @endforeach
                        </div>

                        <div class="mb-3">
                            <div class="form-label">Receta (ingredientes que lleva de fábrica)</div>
                            <div class="row">
                                @foreach ($ingredientes as $ingrediente)
                                    <div class="col-6 col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="ingredientes[]"
                                                   id="ingrediente_{{ $ingrediente->id }}" value="{{ $ingrediente->id }}"
                                                   @checked(in_array($ingrediente->id, $ingredientesMarcados, true))>
                                            <label class="form-check-label" for="ingrediente_{{ $ingrediente->id }}">
                                                {{ $ingrediente->nombre }} <span class="text-muted small">${{ $ingrediente->precio }}</span>
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @error('ingredientes.*')
                                <div class="text-danger small">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-0">
                            <label class="form-label" for="imagen">Imagen (opcional)</label>
                            <input type="file" id="imagen" name="imagen" accept=".jpg,.jpeg,.png,.webp"
                                   class="form-control @error('imagen') is-invalid @enderror">
                            @if ($pizza?->imagen)
                                <div class="form-text">Imagen actual: {{ $pizza->imagen }}.</div>
                            @endif
                            @error('imagen')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card sticky-top tarjeta-fija">
                    <div class="card-body">
                        <div class="text-muted small">Precio calculado</div>
                        <div id="precio-calculado" class="precio fs-2">$0</div>
                        <p class="small text-muted">
                            Se calcula con el precio base, las opciones base (Mediana, Tradicional, Mozzarella) y los ingredientes elegidos.
                            Así, armar esta pizza paso a paso cuesta lo mismo que pedirla del menú.
                        </p>
                        <button type="submit" class="btn btn-primary w-100 mb-2">Guardar</button>
                        <a class="btn btn-light w-100" href="{{ route('panel.menu.index') }}">Cancelar</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection