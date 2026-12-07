@extends('layouts.panel')

@section('titulo', $empleado ? 'Editar personal' : 'Agregar personal')

@section('contenido')
    <form method="POST" action="{{ $empleado ? route('panel.personal.update', $empleado) : route('panel.personal.store') }}"
          class="card contenedor-formulario">
        @csrf
        @if ($empleado)
            @method('PUT')
        @endif

        <div class="card-body">
            <x-campo :datos="['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'valor' => $empleado?->nombre, 'requerido' => true]" />

            <x-selector :datos="['nombre' => 'puesto', 'etiqueta' => 'Puesto', 'opciones' => $puestos, 'valor' => $empleado?->puesto]" />

            <x-selector :datos="['nombre' => 'turno', 'etiqueta' => 'Turno', 'opciones' => $turnos, 'valor' => $empleado?->turno]" />

            <x-campo :datos="['nombre' => 'telefono', 'etiqueta' => 'Teléfono', 'tipo' => 'tel', 'valor' => $empleado?->telefono, 'requerido' => true]" />

            <x-selector :datos="[
                'nombre' => 'sucursal_id',
                'etiqueta' => 'Sucursal',
                'opciones' => $sucursales->pluck('nombre', 'id')->all(),
                'valor' => $empleado?->sucursal_id ?? $sucursalPredeterminada,
            ]" />

            <div class="form-check mb-3">
                <input type="hidden" name="activo" value="0">
                <input class="form-check-input" type="checkbox" name="activo" id="activo" value="1"
                       @checked((bool) old('activo', $empleado?->activo ?? true))>
                <label class="form-check-label" for="activo">Empleado activo</label>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Guardar</button>
                <a class="btn btn-light" href="{{ route('panel.personal.index') }}">Cancelar</a>
            </div>
        </div>
    </form>
@endsection