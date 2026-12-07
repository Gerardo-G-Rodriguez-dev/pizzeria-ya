@props(['datos'])

@php
    $nombre = $datos['nombre'];
@endphp

<div class="mb-3">
    <label class="form-label" for="{{ $nombre }}">{{ $datos['etiqueta'] }}</label>
    <input type="{{ $datos['tipo'] ?? 'text' }}" id="{{ $nombre }}" name="{{ $nombre }}"
           value="{{ old($nombre, $datos['valor'] ?? '') }}"
           @isset($datos['paso']) step="{{ $datos['paso'] }}" @endisset
           @if (! empty($datos['requerido'])) required @endif
           class="form-control @error($nombre) is-invalid @enderror">
    @isset($datos['ayuda'])
        <div class="form-text">{{ $datos['ayuda'] }}</div>
    @endisset
    @error($nombre)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>