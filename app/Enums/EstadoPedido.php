<?php

namespace App\Enums;

enum EstadoPedido: string
{
    case Recibido = 'recibido';
    case EnPreparacion = 'en_preparacion';
    case EnCamino = 'en_camino';
    case Entregado = 'entregado';
    case Cancelado = 'cancelado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Recibido => 'Recibido',
            self::EnPreparacion => 'En preparación',
            self::EnCamino => 'En camino',
            self::Entregado => 'Entregado',
            self::Cancelado => 'Cancelado',
        };
    }

    public function estaPendiente(): bool
    {
        return in_array($this, [self::Recibido, self::EnPreparacion], true);
    }

    public function claseBootstrap(): string
    {
        return match ($this) {
            self::Recibido => 'secondary',
            self::EnPreparacion => 'warning',
            self::EnCamino => 'info',
            self::Entregado => 'success',
            self::Cancelado => 'danger',
        };
    }

    public function esFinal(): bool
    {
        return in_array($this, [self::Entregado, self::Cancelado], true);
    }

    public function mensajeParaCliente(): string
    {
        return match ($this) {
            self::Recibido => 'Recibimos tu pedido.',
            self::EnPreparacion => 'Tu pedido está en preparación.',
            self::EnCamino => 'Tu pedido está en camino.',
            self::Entregado => '¡Tu pedido fue entregado! Buen provecho.',
            self::Cancelado => 'El pedido fue cancelado.',
        };
    }

    public function tipoAviso(): string
    {
        return match ($this) {
            self::Entregado => 'exito',
            self::Cancelado => 'error',
            default => 'info',
        };
    }
}
