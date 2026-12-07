@use('App\Support\Formato')

@extends('layouts.panel')

@section('titulo', 'Inventario')

@section('contenido')
    @php
        $consultaBajos = array_filter(array_merge(request()->except(['page', 'bajos']), ['bajos' => $soloBajos ? null : 1]));
        $bajosActuales = $resumenTipos[$tipoFiltro?->value ?? 'todos']['bajos'];
        $enlaceBase = array_filter(['q' => $busqueda, 'bajos' => $soloBajos ? 1 : null]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <span class="text-muted small">Control de ingredientes y materiales de la pizzería.<span class="solo-tactil"> Mantén pulsada una fila para ver sus acciones.</span></span>
        <div class="d-flex flex-wrap gap-2">
            <x-botones-exportar ruta="panel.exportar.inventario" />
            <a class="btn btn-primary" href="{{ route('panel.inventario.create') }}">+ Agregar producto</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-4">
            <x-tarjeta :datos="['titulo' => 'Productos registrados', 'valor' => $registrados, 'detalle' => 'Activos en el catálogo']" />
        </div>
        <div class="col-4">
            <x-tarjeta :datos="['titulo' => 'Con stock bajo', 'valor' => $conStockBajo, 'detalle' => 'Por producto y sucursal', 'clase' => $conStockBajo > 0 ? 'text-danger' : 'text-muted']" />
        </div>
        <div class="col-4">
            <x-tarjeta :datos="['titulo' => 'Agotados', 'valor' => $agotados, 'detalle' => 'Sin existencia']" />
        </div>
    </div>

    <div class="pestanas-tipo">
        <a class="pestana-tipo {{ $tipoFiltro === null ? 'activa' : '' }}"
           href="{{ route('panel.inventario.index', $enlaceBase) }}">
            Todos
            <span class="badge text-bg-light border">{{ $resumenTipos['todos']['productos'] }}</span>
            @if ($resumenTipos['todos']['bajos'] > 0)
                <span class="badge text-bg-danger">{{ $resumenTipos['todos']['bajos'] }} bajos</span>
            @endif
        </a>

        @foreach ($tipos as $tipo)
            <a class="pestana-tipo {{ $tipoFiltro === $tipo ? 'activa' : '' }}"
               href="{{ route('panel.inventario.index', array_merge(['tipo' => $tipo->value], $enlaceBase)) }}">
                {{ $tipo->etiqueta() }}
                <span class="badge text-bg-light border">{{ $resumenTipos[$tipo->value]['productos'] }}</span>
                @if ($resumenTipos[$tipo->value]['bajos'] > 0)
                    <span class="badge text-bg-danger">{{ $resumenTipos[$tipo->value]['bajos'] }} bajos</span>
                @endif
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('panel.inventario.index') }}" class="d-flex flex-wrap align-items-center gap-2 mb-3">
        @if ($tipoFiltro)
            <input type="hidden" name="tipo" value="{{ $tipoFiltro->value }}">
        @endif

        @if ($soloBajos)
            <input type="hidden" name="bajos" value="1">
        @endif

        <x-orden-oculto :orden="$orden" />

        <input type="search" name="q" value="{{ $busqueda }}" placeholder="Buscar producto" class="form-control form-control-sm w-auto">

        <select name="categoria" class="form-select form-select-sm w-auto" data-enviar-al-cambiar aria-label="Categoría">
            <option value="">Todas las categorías</option>
            @foreach ($categorias as $categoria)
                <option value="{{ $categoria }}" @selected($categoriaFiltro === $categoria)>{{ $categoria }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-light btn-sm">Buscar</button>

        <a class="btn btn-sm {{ $soloBajos ? 'btn-primary' : 'btn-light' }}" href="{{ route('panel.inventario.index', $consultaBajos) }}">
            Solo stock bajo <span class="badge {{ $soloBajos ? 'text-bg-light' : 'text-bg-danger' }}">{{ $bajosActuales }}</span>
        </a>
    </form>

    @if ($modoMatriz)
        @if ($productos->isEmpty())
            <div class="tabla-contenedor">
                <p class="text-center text-muted py-4 mb-0">No hay productos con esos filtros.</p>
            </div>
        @else
            <p class="small text-muted">Existencias por sucursal. En rojo, lo que está por debajo del mínimo. Elige una sucursal en el selector para ver la lista con orden y acciones.</p>

            <div class="tabla-contenedor">
                <table class="table tabla-panel tabla-matriz align-middle">
                    <thead>
                        <tr class="fila-categoria">
                            <th></th>
                            @foreach ($grupos as $grupo)
                                @php($primero = $grupo->first())
                                <th colspan="{{ $grupo->count() }}">@if ($tipoFiltro === null){{ $primero->tipo->etiqueta() }} · @endif{{ $primero->categoria }}</th>
                            @endforeach
                        </tr>
                        <tr>
                            <th class="columna-fija">Sucursal</th>
                            @foreach ($productos as $producto)
                                <th class="text-end">
                                    <a href="{{ route('panel.inventario.show', $producto) }}"
                                       title="Mínimo: {{ Formato::cantidad($producto->minimo) }} {{ $producto->unidad }}">{{ $producto->nombre }}</a>
                                    <div class="matriz-unidad">{{ $producto->unidad }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sucursalesMatriz as $sucursal)
                            <tr>
                                <th class="columna-fija">{{ $sucursal->nombre }}</th>
                                @foreach ($celdas[$sucursal->id] as $celda)
                                    <td class="text-end {{ $celda['baja'] ? 'stock-bajo' : '' }}">{{ $celda['cantidad'] === null ? '—' : Formato::cantidad($celda['cantidad']) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @else
        <div class="tabla-contenedor">
            <table class="table tabla-panel align-middle">
                <thead>
                    <tr>
                        <x-encabezado-ordenable clave="producto" :orden="$orden" ruta="panel.inventario.index">Producto</x-encabezado-ordenable>
                        <th>Sucursal</th>
                        <x-encabezado-ordenable clave="stock" :orden="$orden" ruta="panel.inventario.index">Stock</x-encabezado-ordenable>
                        <x-encabezado-ordenable clave="minimo" :orden="$orden" ruta="panel.inventario.index">Mínimo</x-encabezado-ordenable>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($grupos as $grupo)
                        @php($primera = $grupo->first())

                        <tr class="fila-categoria">
                            <td colspan="6">
                                @if ($tipoFiltro === null){{ $primera->producto->tipo->etiqueta() }} · @endif{{ $primera->producto->categoria }}
                                <span class="fw-normal">({{ $grupo->count() }})</span>
                            </td>
                        </tr>

                        @foreach ($grupo as $existencia)
                            <tr data-url="{{ route('panel.inventario.show', $existencia->producto_id) }}">
                                <td class="fw-semibold">{{ $existencia->producto->nombre }}</td>
                                <td>{{ $existencia->sucursal->nombre }}</td>
                                <td>{{ Formato::cantidad($existencia->cantidad) }} {{ $existencia->producto->unidad }}</td>
                                <td>{{ Formato::cantidad($existencia->producto->minimo) }} {{ $existencia->producto->unidad }}</td>
                                <td><span class="fw-semibold text-{{ $existencia->claseEstado() }}">{{ $existencia->etiquetaEstado() }}</span></td>
                                <td>
                                    <div class="accion-fila">
                                        <a class="btn btn-light btn-sm" href="{{ route('panel.inventario.edit', $existencia->producto_id) }}">Editar</a>

                                        @can('inventario.eliminar')
                                            <form method="POST" action="{{ route('panel.inventario.destroy', $existencia->producto_id) }}"
                                                  data-confirmar="¿Eliminar {{ $existencia->producto->nombre }} en todas las sucursales?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-primary btn-sm">Eliminar</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No hay productos con esos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $existencias->links('panel.parciales.paginacion') }}
    @endif
@endsection