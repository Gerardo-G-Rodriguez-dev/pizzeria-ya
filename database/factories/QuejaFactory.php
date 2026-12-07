<?php

namespace Database\Factories;

use App\Enums\EstadoQueja;
use App\Enums\TipoQueja;
use App\Models\Pedido;
use App\Models\Queja;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuejaFactory extends Factory
{
    protected $model = Queja::class;

    public function definition(): array
    {
        return [
            'pedido_id' => Pedido::factory(),
            'sucursal_id' => fn (array $atributos) => Pedido::findOrFail($atributos['pedido_id'])->sucursal_id,
            'user_id' => null,
            'tipo' => fake()->randomElement(array_map(fn (TipoQueja $tipo) => $tipo->value, TipoQueja::cases())),
            'descripcion' => fake()->sentence(12),
            'comentario_repartidor' => null,
            'estado' => EstadoQueja::Abierta->value,
            'solucion' => null,
            'resuelta_en' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Queja $queja) {
            $queja->notas()->create([
                'user_id' => null,
                'texto' => 'Queja registrada.',
                'es_sistema' => true,
            ]);
        });
    }

    public function enSeguimiento(): static
    {
        return $this->state(fn () => ['estado' => EstadoQueja::EnSeguimiento->value]);
    }

    public function resuelta(): static
    {
        return $this->state(fn () => [
            'estado' => EstadoQueja::Resuelta->value,
            'solucion' => fake()->sentence(8),
            'resuelta_en' => now(),
        ]);
    }
}