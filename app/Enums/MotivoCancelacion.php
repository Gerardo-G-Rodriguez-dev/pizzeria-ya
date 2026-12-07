<?php

namespace App\Enums;

enum MotivoCancelacion: string
{
    case SolicitadoPorCliente = 'solicitado_por_cliente';
    case Contingencia = 'contingencia';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::SolicitadoPorCliente => 'Solicitado por el cliente',
            self::Contingencia => 'Contingencia',
            self::Otro => 'Otro',
        };
    }
}
