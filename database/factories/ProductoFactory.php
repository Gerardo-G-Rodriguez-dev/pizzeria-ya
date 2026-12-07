<?php

namespace Database\Factories;

use App\Enums\TipoProducto;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductoFactory extends Factory
{
    protected $model = Producto::class;

    public function definition(): array
    {
        return [
            'nombre' => ucfirst(fake()->unique()->words(2, true)),
            'tipo' => fake()->randomElement(array_map(fn (TipoProducto $tipo) => $tipo->value, TipoProducto::cases())),
            'categoria' => fake()->randomElement(['Lácteos', 'Embutidos', 'Verduras', 'Harinas', 'Empaque']),
            'unidad' => fake()->randomElement(Producto::UNIDADES),
            'minimo' => fake()->randomFloat(3, 1, 20),
            'activo' => true,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }
}