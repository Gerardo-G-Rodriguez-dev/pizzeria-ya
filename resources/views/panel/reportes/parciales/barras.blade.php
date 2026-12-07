@php
    $maximo = max(0.0001, (float) collect($filas)->max('valor'));
@endphp

@if (count($filas) === 0)
    <p class="small text-muted mb-0">{{ $vacio ?? 'Sin datos en este periodo.' }}</p>
@else
    <div class="{{ ($desplazable ?? true) ? 'reporte-scroll' : '' }}">
        @foreach ($filas as $fila)
            <div class="barra-fila">
                <div class="barra-etiqueta" title="{{ $fila['etiqueta'] }}">{{ $fila['etiqueta'] }}</div>
                <div class="barra-pista">
                    <div class="barra-relleno {{ $fila['valor'] > 0 ? '' : 'vacia' }}"
                         style="--ancho: {{ round($fila['valor'] / $maximo * 100, 1) }}%"></div>
                </div>
                <div class="barra-valor">{{ $fila['texto'] }}</div>
            </div>
        @endforeach
    </div>
@endif