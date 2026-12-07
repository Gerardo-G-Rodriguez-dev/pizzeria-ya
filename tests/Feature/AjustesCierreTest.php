<?php

namespace Tests\Feature;

use App\Enums\CanceladoPor;
use App\Enums\EstadoPedido;
use App\Enums\MotivoCancelacion;
use App\Enums\RolUsuario;
use App\Models\Pedido;
use App\Models\Tamano;
use App\Models\User;
use App\Services\ServicioCancelaciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class AjustesCierreTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();
    }

    private function usuario(RolUsuario $rol, ?int $posicionSucursal = null): User
    {
        $sucursalId = $posicionSucursal !== null ? $this->sucursalId($posicionSucursal) : null;

        return User::factory()->conRol($rol, $sucursalId)->create();
    }

    private function datosManual(array $reemplazos = []): array
    {
        return array_merge([
            'origen' => 'telefono',
            'nombre_cliente' => 'Cliente Sin Telefono',
            'telefono' => '',
            'tipo' => 'domicilio',
            'direccion' => 'Calle Ejemplo 1',
            'metodo_pago' => 'efectivo',
            'pizzas' => [[
                'pizza_id' => $this->pizza('Mexicana')->id,
                'tamano_id' => Tamano::where('nombre', 'Mediana')->value('id'),
                'cantidad' => 1,
            ]],
        ], $reemplazos);
    }

    #[Test]
    public function caja_crea_un_pedido_sin_telefono(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Caja, 2));

        $this->post(route('panel.pedidos.store'), $this->datosManual())->assertRedirect();

        $pedido = Pedido::firstOrFail();

        $this->assertSame('', $pedido->telefono);

        $this->get(route('panel.pedidos.show', $pedido))->assertOk()->assertSee('Sin teléfono');

        $sinCampo = $this->datosManual();
        unset($sinCampo['telefono']);

        $this->post(route('panel.pedidos.store'), $sinCampo)->assertRedirect();

        $this->assertSame(2, Pedido::count());
    }

    #[Test]
    public function un_telefono_escrito_se_sigue_validando(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Caja, 2));

        $this->post(route('panel.pedidos.store'), $this->datosManual(['telefono' => 'abc']))
            ->assertSessionHasErrors('telefono');

        $this->post(route('panel.pedidos.store'), $this->datosManual(['telefono' => '444 123 4567']))
            ->assertRedirect();

        $this->assertSame('444 123 4567', Pedido::firstOrFail()->telefono);
    }

    #[Test]
    public function el_formulario_marca_el_telefono_como_opcional(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Caja, 2))
            ->get(route('panel.pedidos.create'))
            ->assertOk()
            ->assertSee('Teléfono (opcional)');
    }

    #[Test]
    public function la_pagina_comercial_sigue_exigiendo_el_telefono(): void
    {
        $this->post(route('carrito.rapido'), ['tipo' => 'pizza', 'id' => $this->pizza('Mexicana')->id]);

        $this->post(route('pedido.guardar'), $this->datosCliente(['telefono' => '']))
            ->assertSessionHasErrors('telefono');

        $this->assertSame(0, Pedido::count());
    }

    #[Test]
    public function cocina_ve_el_boton_devolver_inventario_y_ya_no_registrar_merma(): void
    {
        $pedido = app(ServicioCancelaciones::class)->cancelar(
            pedido: $this->avanzarPedido(
                $this->crearPedidoEnSucursal($this->sucursalId(1)),
                EstadoPedido::EnPreparacion
            ),
            motivo: MotivoCancelacion::SolicitadoPorCliente,
            canceladoPor: CanceladoPor::Personal,
            diferirMerma: true,
        );

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1))
            ->get(route('panel.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('Devolver inventario')
            ->assertDontSee('Registrar merma');
    }
}