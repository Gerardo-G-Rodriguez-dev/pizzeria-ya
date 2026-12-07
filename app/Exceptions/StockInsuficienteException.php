<?php

namespace App\Exceptions;

use RuntimeException;

class StockInsuficienteException extends RuntimeException
{
    public function __construct(private readonly array $faltantes)
    {
        parent::__construct('No hay existencias suficientes para completar el pedido.');
    }

    public function faltantes(): array
    {
        return $this->faltantes;
    }
}
