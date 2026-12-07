@props(['clave', 'orden', 'ruta', 'clase' => ''])

<th class="th-ordenable {{ $clase }}" aria-sort="{{ $orden->ariaSort($clave) }}">
    <a href="{{ route($ruta, array_merge(request()->except(['page', 'orden', 'dir']), $orden->parametros($clave))) }}">{{ $slot }}<span class="indicador">{{ $orden->indicador($clave) }}</span></a>
</th>