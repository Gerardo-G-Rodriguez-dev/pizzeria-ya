<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class VerificarPermiso
{
    public function handle(Request $solicitud, Closure $siguiente, string ...$permisos): Response
    {
        $usuario = $solicitud->user();

        $permitido = $usuario !== null && Gate::forUser($usuario)->any($permisos);

        if (! $permitido) {
            abort(403, 'No tienes permiso para entrar a esta sección.');
        }

        return $siguiente($solicitud);
    }
}