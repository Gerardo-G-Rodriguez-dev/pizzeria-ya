@use('App\Support\Formato')

@extends('layouts.panel')

@section('titulo', 'Menú')

@section('contenido')
    @php
        $textosEstado = [
            'disponible' => ['Sí', 'text-success'],
            'deshabilitada' => ['No (deshabilitada)', 'text-secondary'],
            'sin_insumos' => ['No (sin insumos)', 'text-danger'],
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <span class="text-muted small">Pizzas que ven los clientes. El precio se calcula con los ingredientes de la receta.
            <span class="solo-tactil"> Mantén pulsada una fila para ver sus acciones.</span>
        </span>
        @can('menu.administrar')
            <a class="btn btn-primary" href="{{ route('panel.menu.create') }}">+ Agregar pizza</a>
        @endcan
    </div>

    <div class="tabla-contenedor">
        <table class="table tabla-panel align-middle">
            <thead>
                <tr>
                    <th>Pizza</th>
                    <th>Categoría</th>
                    <th>Ingredientes</th>
                    <th>Precio</th>
                    <th>Disponible</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pizzas as $elemento)
                    @php($pizza = $elemento['pizza'])
                    <tr data-url="{{ route('panel.menu.edit', $pizza) }}">
                        <td class="fw-semibold">{{ $pizza->nombre }}</td>
                        <td>{{ $pizza->categoria }}</td>
                        <td>{{ $pizza->ingredientes->pluck('nombre')->join(', ') ?: 'Sin ingredientes' }}</td>
                        <td>desde {{ Formato::dinero($elemento['precio']) }}</td>
                        <td><span class="fw-semibold {{ $textosEstado[$elemento['estado']][1] }}">{{ $textosEstado[$elemento['estado']][0] }}</span></td>
                        <td>
                            <div class="accion-fila">
                                <a class="btn btn-light btn-sm" href="{{ route('panel.menu.edit', $pizza) }}">Editar</a>

                                <form method="POST" action="{{ route('panel.menu.disponibilidad', $pizza) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-light btn-sm">{{ $pizza->disponible ? 'Deshabilitar' : 'Habilitar' }}</button>
                                </form>

                                @can('menu.administrar')
                                    <form method="POST" action="{{ route('panel.menu.destroy', $pizza) }}"
                                          data-confirmar="¿Eliminar la pizza {{ $pizza->nombre }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-primary btn-sm">Eliminar</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection