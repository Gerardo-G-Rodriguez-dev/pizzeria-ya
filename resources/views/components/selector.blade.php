@props(['datos'])

@php
    $nombre = $datos['nombre'];
@endphp

<div class="mb-3">
    <label class="form-label" for="{{ $nombre }}">{{ $datos['etiqueta'] }}</label>
    <select id="{{ $nombre }}" name="{{ $nombre }}" class="form-select @error($nombre) is-invalid @enderror">
        @foreach ($datos['opciones'] as $valorOpcion => $textoOpcion)
            <option value="{{ $valorOpcion }}" @selected((string) old($nombre, $datos['valor'] ?? '') === (string) $valorOpcion)>{{ $textoOpcion }}</option>
        @endforeach
    </select>
    @error($nombre)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>