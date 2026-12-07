<?php

namespace App\Enums;

enum OrigenPedido: string
{
    case Pagina = 'pagina';
    case Telefono = 'telefono';
    case Mostrador = 'mostrador';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pagina => 'Página web',
            self::Telefono => 'Teléfono',
            self::Mostrador => 'Mostrador',
        };
    }
}
