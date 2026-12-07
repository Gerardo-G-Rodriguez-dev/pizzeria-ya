<?php

namespace Database\Factories;

use App\Enums\CanceladoPor;
use App\Enums\EstadoPedido;
use App\Enums\MetodoPago;
use App\Enums\MotivoCancelacion;
use App\Enums\OrigenPedido;
use App\Enums\TipoPedido;
use App\Models\Pedido;
use App\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PedidoFactory extends Factory
{
    protected $model = Pedido::class;

    public function definition(): array
    {
        $subtotal = fake()->numberBetween(150, 600);

        return [
            'codigo_seguimiento' => 'PY-' . Str::upper(Str::random(8)),
            'sucursal_id' => Sucursal::factory(),
            'nombre_cliente' => fake()->name(),
            'telefono' => fake()->numerify('444 %## ####'),
            'tipo' => TipoPedido::Domicilio->value,
            'origen' => OrigenPedido::Pagina->value,
            'direccion' => fake()->streetAddress() . ', Centro Histórico',
            'estado' => EstadoPedido::Recibido->value,
            'metodo_pago' => fake()->randomElement(array_map(fn (MetodoPago $metodo) => $metodo->value, MetodoPago::cases())),
            'subtotal' => $subtotal,
            'costo_envio' => 30,
            'total' => $subtotal + 30,
        ];
    }

    public function recoger(): static
    {
        return $this->state(fn (array $atributos) => [
            'tipo' => TipoPedido::Recoger->value,
            'direccion' => null,
            'costo_envio' => 0,
            'total' => $atributos['subtotal'],
        ]);
    }

    public function conEstado(EstadoPedido $estado): static
    {
        return $this->state(fn () => ['estado' => $estado->value]);
    }

    public function cancelado(): static
    {
        return $this->state(fn () => [
            'estado' => EstadoPedido::Cancelado->value,
            'motivo_cancelacion' => MotivoCancelacion::SolicitadoPorCliente->value,
            'cancelado_por' => CanceladoPor::Cliente->value,
        ]);
    }
}