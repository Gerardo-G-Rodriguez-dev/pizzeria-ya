@extends('layouts.panel')

@section('titulo', 'Personal')

@section('contenido')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <span class="text-muted small">Haz clic en un empleado para editarlo o en su teléfono para copiarlo.
            <span class="solo-tactil"> Mantén pulsada una fila para ver sus acciones.</span>
        </span>
        <div class="d-flex flex-wrap gap-2">
            <x-botones-exportar ruta="panel.exportar.personal" />
            <a class="btn btn-primary" href="{{ route('panel.personal.create') }}">+ Agregar personal</a>
        </div>        
    </div>

    <div class="tabla-contenedor">
        <table class="table tabla-panel align-middle">
            <thead>
                <tr>
                    <x-encabezado-ordenable clave="nombre" :orden="$orden" ruta="panel.personal.index">Nombre</x-encabezado-ordenable>
                    <x-encabezado-ordenable clave="puesto" :orden="$orden" ruta="panel.personal.index">Puesto</x-encabezado-ordenable>
                    <x-encabezado-ordenable clave="turno" :orden="$orden" ruta="panel.personal.index">Turno</x-encabezado-ordenable>
                    <x-encabezado-ordenable clave="telefono" :orden="$orden" ruta="panel.personal.index">Teléfono</x-encabezado-ordenable>
                    @if ($todasLasSucursales)
                        <x-encabezado-ordenable clave="sucursal" :orden="$orden" ruta="panel.personal.index">Sucursal</x-encabezado-ordenable>
                    @else
                        <th>Sucursal</th>
                    @endif
                    <x-encabezado-ordenable clave="estado" :orden="$orden" ruta="panel.personal.index">Estado</x-encabezado-ordenable>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($empleados as $empleado)
                    <tr data-url="{{ route('panel.personal.edit', $empleado) }}">
                        <td class="fw-semibold">{{ $empleado->nombre }}</td>
                        <td>{{ $empleado->puesto }}</td>
                        <td>{{ $empleado->turno }}</td>
                        <td>
                            <x-telefono-copiable :datos="[
                                'telefono' => $empleado->telefono,
                                'mensaje' => 'Teléfono de ' . $empleado->nombre . ' copiado.',
                            ]" />
                        </td>
                        <td>{{ $empleado->sucursal->nombre }}</td>
                        <td>
                            <span class="fw-semibold {{ $empleado->activo ? 'text-success' : 'text-secondary' }}">
                                {{ $empleado->activo ? 'Activo' : 'Inactivo' }}
                            </span>
                        </td>
                        <td>
                            <div class="accion-fila">
                                <a class="btn btn-light btn-sm" href="{{ route('panel.personal.edit', $empleado) }}">Editar</a>

                                <form method="POST" action="{{ route('panel.personal.destroy', $empleado) }}"
                                      data-confirmar="Se recomienda marcar a {{ $empleado->nombre }} como inactivo para conservar su historial. ¿Eliminarlo de todas formas?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-primary btn-sm">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No hay personal registrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $empleados->links('panel.parciales.paginacion') }}
@endsection