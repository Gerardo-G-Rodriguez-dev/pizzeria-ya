@extends('layouts.panel')

@section('titulo', 'Registrar queja')

@section('contenido')
    <form method="POST" action="{{ route('panel.quejas.store') }}" class="card contenedor-formulario">
        @csrf

        <div class="card-body">
            <x-campo :datos="[
                'nombre' => 'pedido',
                'etiqueta' => 'Pedido (número o código de seguimiento)',
                'valor' => $pedidoSugerido,
                'requerido' => true,
                'ayuda' => 'Ejemplos: 123, #123 o PY-ABCD2345.',
            ]" />

            <x-selector :datos="[
                'nombre' => 'tipo',
                'etiqueta' => 'Tipo de queja',
                'opciones' => collect($tipos)->mapWithKeys(fn ($tipo) => [$tipo->value => $tipo->etiqueta()])->all(),
                'valor' => old('tipo'),
            ]" />

            <div class="mb-3">
                <label class="form-label" for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="4" maxlength="1000" required
                          class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion') }}</textarea>
                <div class="form-text">No podrá modificarse después. Si hay un error, se corrige con una nota.</div>
                @error('descripcion')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="comentario_repartidor">Comentario del repartidor (opcional)</label>
                <textarea id="comentario_repartidor" name="comentario_repartidor" rows="2" maxlength="500"
                          class="form-control @error('comentario_repartidor') is-invalid @enderror">{{ old('comentario_repartidor') }}</textarea>
                @error('comentario_repartidor')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Registrar</button>
                <a class="btn btn-light" href="{{ route('panel.quejas.index') }}">Cancelar</a>
            </div>
        </div>
    </form>
@endsection