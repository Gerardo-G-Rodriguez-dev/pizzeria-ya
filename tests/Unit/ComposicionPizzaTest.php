<?php

namespace Tests\Unit;

use App\Support\ComposicionPizza;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ComposicionPizzaTest extends TestCase
{
    #[Test]
    public function rechaza_un_nivel_de_ingrediente_invalido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ComposicionPizza(1, 1, 1, 1, [7 => 5]);
    }

    #[Test]
    public function rechaza_una_cantidad_menor_a_uno(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ComposicionPizza(1, 1, 1, 1, [], 0);
    }

    #[Test]
    public function acepta_los_tres_niveles_validos(): void
    {
        $composicion = new ComposicionPizza(1, 1, 1, 1, [
            1 => ComposicionPizza::NIVEL_POCO,
            2 => ComposicionPizza::NIVEL_NORMAL,
            3 => ComposicionPizza::NIVEL_EXTRA,
        ]);

        $this->assertCount(3, $composicion->niveles);
    }

    #[Test]
    public function se_convierte_de_arreglo_y_de_vuelta_sin_perder_datos(): void
    {
        $datos = [
            'pizza_id' => 1,
            'tamano_id' => 2,
            'masa_id' => 3,
            'queso_id' => 4,
            'ingredientes' => [
                ['ingrediente_id' => 7, 'nivel' => 2],
                ['ingrediente_id' => 9, 'nivel' => 0],
            ],
            'cantidad' => 2,
        ];

        $composicion = ComposicionPizza::desdeArreglo($datos);

        $this->assertSame($datos, $composicion->aArreglo());
    }

    #[Test]
    public function la_cantidad_por_defecto_es_uno(): void
    {
        $composicion = ComposicionPizza::desdeArreglo([
            'pizza_id' => 1,
            'tamano_id' => 1,
            'masa_id' => 1,
            'queso_id' => 1,
        ]);

        $this->assertSame(1, $composicion->cantidad);
        $this->assertSame([], $composicion->niveles);
    }
}
