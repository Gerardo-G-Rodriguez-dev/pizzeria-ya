<?php

namespace App\Policies;

use App\Models\Queja;
use App\Models\User;

class QuejaPolicy
{
    public function ver(User $usuario, Queja $queja): bool
    {
        if (! $usuario->rol->puede('quejas.ver')) {
            return false;
        }

        if ($usuario->sucursal_id !== null && (int) $usuario->sucursal_id !== (int) $queja->sucursal_id) {
            return false;
        }

        return in_array($queja->tipo, $usuario->rol->tiposQuejaVisibles(), true);
    }

    public function gestionar(User $usuario, Queja $queja): bool
    {
        return $this->ver($usuario, $queja) && $usuario->rol->puede('quejas.gestionar');
    }
}
