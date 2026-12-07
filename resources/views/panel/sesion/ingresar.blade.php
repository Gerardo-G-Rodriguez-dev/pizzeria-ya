@extends('layouts.panel_base')

@section('titulo', 'Iniciar sesión')

@section('cuerpo')
    <div class="acceso-fondo">
        <form method="POST" action="{{ route('panel.ingresar.enviar') }}" class="acceso-tarjeta">
            @csrf

            <div class="text-center mb-4">
                <div class="acceso-logo"><span class="acceso-logo-centro"></span></div>
                <h1 class="h4 precio mb-0">Pizzería Ya</h1>
                <small class="text-muted">Panel administrativo</small>
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                       class="form-control @error('email') is-invalid @enderror">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Contraseña</label>
                <input type="password" id="password" name="password" required
                       class="form-control @error('password') is-invalid @enderror">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                <label class="form-check-label" for="remember">Recordarme en este equipo</label>
            </div>

            <button type="submit" class="btn btn-primary w-100">Iniciar sesión</button>

            <p class="text-center text-muted small mt-3 mb-0">Acceso exclusivo para personal autorizado.</p>
        </form>
    </div>
@endsection