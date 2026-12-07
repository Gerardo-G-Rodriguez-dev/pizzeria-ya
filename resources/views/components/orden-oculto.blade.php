@props(['orden'])

@if ($orden->personalizado)
    <input type="hidden" name="orden" value="{{ $orden->clave }}">
    <input type="hidden" name="dir" value="{{ $orden->direccion }}">
@endif