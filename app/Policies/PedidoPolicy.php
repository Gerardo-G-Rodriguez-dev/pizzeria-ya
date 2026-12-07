<?php

namespace App\Policies;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\User;

class PedidoPolicy
{
    public function ver(User $usuario, Pedido $pedido): bool
    {
        if (! $usuario->rol->puede('pedidos.ver')) {
            return false;
        }

        if ($usuario->sucursal_id !== null && (int) $usuario->sucursal_id !== (int) $pedido->sucursal_id) {
            return false;
        }

        if (in_array($pedido->estado, $usuario->rol->estadosVisibles(), true)) {
            return true;
        }

        return $pedido->merma_pendiente && $usuario->rol->puede('pedidos.registrar_merma');
    }

    public function cambiarEstado(User $usuario, Pedido $pedido, EstadoPedido $nuevoEstado): bool
    {
        return $this->ver($usuario, $pedido)
            && in_array($nuevoEstado, $usuario->rol->estadosQuePuedeMarcar(), true);
    }

    public function cancelar(User $usuario, Pedido $pedido): bool
    {
        return $this->ver($usuario, $pedido) && $usuario->rol->puede('pedidos.cancelar');
    }

    public function registrarMerma(User $usuario, Pedido $pedido): bool
    {
        return $this->ver($usuario, $pedido)
            && $pedido->merma_pendiente
            && $usuario->rol->puede('pedidos.registrar_merma');
    }

    public function consultar(User $usuario, Pedido $pedido): bool
    {
        if (! $usuario->rol->puede('pedidos.ver')) {
            return false;
        }

        return $usuario->sucursal_id === null
            || (int) $usuario->sucursal_id === (int) $pedido->sucursal_id;
    }

}