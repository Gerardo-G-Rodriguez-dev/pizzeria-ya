<?php

namespace App\Enums;

enum TipoProducto: string
{
    case Ingredientes = 'ingredientes';
    case Desechables = 'desechables';
    case Limpieza = 'limpieza';
    case Bebidas = 'bebidas';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Ingredientes => 'Ingredientes',
            self::Desechables => 'Desechables y empaque',
            self::Limpieza => 'Limpieza',
            self::Bebidas => 'Bebidas',
        };
    }
}
