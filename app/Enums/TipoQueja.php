<?php

namespace App\Enums;

enum TipoQueja: string
{
    case ConductaPersonal = 'conducta_personal';
    case CalidadComida = 'calidad_comida';
    case TiemposEntrega = 'tiempos_entrega';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::ConductaPersonal => 'Conducta del personal',
            self::CalidadComida => 'Calidad de la comida',
            self::TiemposEntrega => 'Tiempos de entrega',
            self::Otro => 'Otro',
        };
    }
}
