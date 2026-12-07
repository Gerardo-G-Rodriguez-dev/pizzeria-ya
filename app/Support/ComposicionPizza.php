<?php

namespace App\Support;

use InvalidArgumentException;

final readonly class ComposicionPizza
{
    public const NIVEL_POCO = 0;

    public const NIVEL_NORMAL = 1;

    public const NIVEL_EXTRA = 2;

    public function __construct(
        public int $pizzaId,
        public int $tamanoId,
        public int $masaId,
        public int $quesoId,
        public array $niveles,
        public int $cantidad = 1,
    ) {
        if ($cantidad < 1) {
            throw new InvalidArgumentException('La cantidad debe ser al menos uno.');
        }

        $nivelesValidos = [self::NIVEL_POCO, self::NIVEL_NORMAL, self::NIVEL_EXTRA];

        foreach ($niveles as $nivel) {
            if (! in_array($nivel, $nivelesValidos, true)) {
                throw new InvalidArgumentException('El nivel de ingrediente no es válido.');
            }
        }
    }

    public static function desdeArreglo(array $datos): self
    {
        $niveles = [];

        foreach ($datos['ingredientes'] ?? [] as $ingrediente) {
            $niveles[(int) $ingrediente['ingrediente_id']] = (int) $ingrediente['nivel'];
        }

        return new self(
            pizzaId: (int) $datos['pizza_id'],
            tamanoId: (int) $datos['tamano_id'],
            masaId: (int) $datos['masa_id'],
            quesoId: (int) $datos['queso_id'],
            niveles: $niveles,
            cantidad: (int) ($datos['cantidad'] ?? 1),
        );
    }

    public function aArreglo(): array
    {
        $ingredientes = [];

        foreach ($this->niveles as $ingredienteId => $nivel) {
            $ingredientes[] = [
                'ingrediente_id' => $ingredienteId,
                'nivel' => $nivel,
            ];
        }

        return [
            'pizza_id' => $this->pizzaId,
            'tamano_id' => $this->tamanoId,
            'masa_id' => $this->masaId,
            'queso_id' => $this->quesoId,
            'ingredientes' => $ingredientes,
            'cantidad' => $this->cantidad,
        ];
    }
}
