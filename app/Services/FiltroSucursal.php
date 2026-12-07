<?php

namespace App\Services;

class FiltroSucursal
{
    private const CLAVE_SESION = 'panel_sucursal_id';

    public function id(): ?int
    {
        $usuario = auth()->user();

        if ($usuario !== null && $usuario->sucursal_id !== null) {
            return (int) $usuario->sucursal_id;
        }

        $guardada = session(self::CLAVE_SESION);

        if ($guardada === null) {
            return null;
        }

        return (int) $guardada;
    }

    public function estaFija(): bool
    {
        return auth()->user()?->sucursal_id !== null;
    }

    public function establecer(?int $sucursalId): void
    {
        if ($sucursalId === null) {
            session()->forget(self::CLAVE_SESION);

            return;
        }

        session([self::CLAVE_SESION => $sucursalId]);
    }
}
