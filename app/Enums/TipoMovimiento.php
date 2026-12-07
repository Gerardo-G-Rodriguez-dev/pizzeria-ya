<?php

namespace App\Enums;

enum TipoMovimiento: string
{
    case Entrada = 'entrada';
    case Consumo = 'consumo';
    case Devolucion = 'devolucion';
    case Merma = 'merma';
    case Ajuste = 'ajuste';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Entrada => 'Entrada',
            self::Consumo => 'Consumo',
            self::Devolucion => 'Devolución',
            self::Merma => 'Merma',
            self::Ajuste => 'Ajuste',
        };
    }
}
