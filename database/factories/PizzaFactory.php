<?php

namespace Database\Factories;

use App\Models\Pizza;
use Illuminate\Database\Eloquent\Factories\Factory;

class PizzaFactory extends Factory
{
    protected $model = Pizza::class;

    public function definition(): array
    {
        return [
            'nombre' => ucfirst(fake()->unique()->words(2, true)),
            'descripcion' => fake()->optional()->sentence(6),
            'categoria' => fake()->randomElement(Pizza::CATEGORIAS),
            'etiquetas' => [],
            'imagen' => null,
            'disponible' => true,
        ];
    }

    public function deshabilitada(): static
    {
        return $this->state(fn () => ['disponible' => false]);
    }
}