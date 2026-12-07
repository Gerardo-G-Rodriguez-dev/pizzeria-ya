<?php

namespace App\Policies;

use App\Models\Empleado;
use App\Models\User;

class EmpleadoPolicy
{
    public function gestionar(User $usuario, Empleado $empleado): bool
    {
        if (! $usuario->rol->puede('personal.usar')) {
            return false;
        }

        return $usuario->sucursal_id === null
            || (int) $usuario->sucursal_id === (int) $empleado->sucursal_id;
    }
}
