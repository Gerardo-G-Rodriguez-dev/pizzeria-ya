@props(['datos'])

@php
    $clase = $datos['clase'] ?? 'text-muted';
    $enlace = $datos['enlace'] ?? null;
@endphp

<div class="tarjeta-dato">
    <div class="tarjeta-dato-titulo">{{ $datos['titulo'] }}</div>
    <div class="tarjeta-dato-valor">{{ $datos['valor'] }}</div>
    <div class="small {{ $clase }}">{{ $datos['detalle'] }}</div>
    @if ($enlace)
        <a class="small" href="{{ $enlace['url'] }}">{{ $enlace['texto'] }}</a>
    @endif
</div>