<?php

namespace App\Enums;

enum TipoPedido: string
{
    case Domicilio = 'domicilio';
    case Recoger = 'recoger';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Domicilio => 'A domicilio',
            self::Recoger => 'Recoger en sucursal',
        };
    }
}
