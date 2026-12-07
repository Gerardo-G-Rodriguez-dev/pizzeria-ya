<?php

namespace Database\Factories;

use App\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

class SucursalFactory extends Factory
{
    protected $model = Sucursal::class;

    public function definition(): array
    {
        return [
            'nombre' => 'Pizzería Ya ' . fake()->unique()->streetName(),
            'direccion' => fake()->streetAddress() . ', Centro Histórico',
            'telefono' => fake()->numerify('444 %## ####'),
            'latitud' => fake()->randomFloat(7, 22.14, 22.16),
            'longitud' => fake()->randomFloat(7, -100.99, -100.96),
            'activa' => true,
        ];
    }

    public function inactiva(): static
    {
        return $this->state(fn () => ['activa' => false]);
    }
}