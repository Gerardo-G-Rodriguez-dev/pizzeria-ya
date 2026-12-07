@extends('layouts.comercial')

@section('titulo', 'Mi pedido | Pizzería Ya')

@section('contenido')
    <div class="container py-4 contenedor-estrecho">
        <h2>Consulta tu pedido</h2>

        <form method="POST" action="{{ route('seguimiento.buscar') }}" class="card">
            @csrf
            <div class="card-body">
                <label class="form-label" for="codigo">Código de seguimiento</label>
                <input type="text" id="codigo" name="codigo" value="{{ old('codigo') }}" placeholder="PY-XXXXXXXX"
                       class="form-control mb-2 @error('codigo') is-invalid @enderror" required>
                @error('codigo')
                    <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                @enderror
                <button type="submit" class="btn btn-primary">Buscar</button>
            </div>
        </form>
    </div>
@endsection