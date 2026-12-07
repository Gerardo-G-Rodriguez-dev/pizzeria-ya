<?php

namespace App\Enums;

enum EstadoQueja: string
{
    case Abierta = 'abierta';
    case EnSeguimiento = 'en_seguimiento';
    case Resuelta = 'resuelta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Abierta => 'Abierta',
            self::EnSeguimiento => 'En seguimiento',
            self::Resuelta => 'Resuelta',
        };
    }

    public function claseBootstrap(): string
    {
        return match ($this) {
            self::Abierta => 'danger',
            self::EnSeguimiento => 'warning',
            self::Resuelta => 'success',
        };
    }

    public function siguientes(): array
    {
        return match ($this) {
            self::Abierta => [self::EnSeguimiento, self::Resuelta],
            self::EnSeguimiento => [self::Resuelta],
            self::Resuelta => [self::EnSeguimiento],
        };
    }
}
