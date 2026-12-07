@props(['datos'])

@php
    $telefono = $datos['telefono'];
    $digitos = \App\Support\Formato::digitosTelefono($telefono);
@endphp

@if ($digitos !== null)
    <span class="dato-copiable" role="button" tabindex="0" title="Clic para copiar"
          data-copiar="{{ $digitos }}" data-copiar-mensaje="{{ $datos['mensaje'] }}">{{ $telefono }}</span>
@else
    {{ $telefono }}
@endif