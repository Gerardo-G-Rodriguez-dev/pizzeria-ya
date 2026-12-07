<?php

namespace Database\Factories;

use App\Models\Empleado;
use App\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmpleadoFactory extends Factory
{
    protected $model = Empleado::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'puesto' => fake()->randomElement(Empleado::PUESTOS),
            'turno' => fake()->randomElement(Empleado::TURNOS),
            'telefono' => fake()->numerify('444 %## ####'),
            'activo' => true,
            'sucursal_id' => Sucursal::factory(),
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }
}