@props(['datos'])

@if (! empty($datos['icono']))
    <button type="button" class="btn btn-light btn-sm boton-copiar boton-copiar-icono {{ $datos['clase'] ?? '' }}"
            data-copiar="{{ $datos['valor'] }}" data-copiar-mensaje="{{ $datos['mensaje'] }}"
            title="{{ $datos['texto'] ?? 'Copiar' }}" aria-label="{{ $datos['texto'] ?? 'Copiar' }}"><i class="bi bi-clipboard"></i></button>
@else
    <button type="button" class="btn btn-light btn-sm boton-copiar {{ $datos['clase'] ?? '' }}"
            data-copiar="{{ $datos['valor'] }}" data-copiar-mensaje="{{ $datos['mensaje'] }}">{{ $datos['texto'] ?? 'Copiar' }}</button>
@endif