<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Queja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class OrdenamientoPanelTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->actingAs(User::factory()->create());
    }

    #[Test]
    public function pedidosSeOrdenaPorLaColumnaElegida(): void
    {
        Pedido::factory()->create(['nombre_cliente' => 'Cliente Barato', 'total' => 100]);
        Pedido::factory()->create(['nombre_cliente' => 'Cliente Caro', 'total' => 900]);

        $this->get(route('panel.pedidos.index'))
            ->assertOk()
            ->assertSeeInOrder(['Cliente Caro', 'Cliente Barato']);

        $this->get(route('panel.pedidos.index', ['orden' => 'total', 'dir' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Cliente Barato', 'Cliente Caro']);

        $this->get(route('panel.pedidos.index', ['orden' => 'total', 'dir' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['Cliente Caro', 'Cliente Barato']);
    }

    #[Test]
    public function unaColumnaInvalidaSeIgnoraYElOrdenPredeterminadoSigue(): void
    {
        Pedido::factory()->create(['nombre_cliente' => 'Cliente Primero']);
        Pedido::factory()->create(['nombre_cliente' => 'Cliente Segundo']);

        $this->get(route('panel.pedidos.index', ['orden' => 'inventada', 'dir' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Cliente Segundo', 'Cliente Primero'])
            ->assertDontSee('aria-sort="ascending"', false);
    }

    #[Test]
    public function elEncabezadoActivoIndicaLaDireccionYAlternaElEnlace(): void
    {
        Pedido::factory()->create();

        $this->get(route('panel.pedidos.index', ['orden' => 'cliente', 'dir' => 'asc']))
            ->assertOk()
            ->assertSee('aria-sort="ascending"', false)
            ->assertSee('▲')
            ->assertSee(e(route('panel.pedidos.index', ['orden' => 'cliente', 'dir' => 'desc'])), false);
    }

    #[Test]
    public function elFiltroDeEstadoConservaElOrdenElegido(): void
    {
        Pedido::factory()->create();

        $this->get(route('panel.pedidos.index', ['orden' => 'total', 'dir' => 'desc']))
            ->assertOk()
            ->assertSee('name="orden" value="total"', false)
            ->assertSee('name="dir" value="desc"', false);

        $this->get(route('panel.pedidos.index'))
            ->assertOk()
            ->assertDontSee('name="orden"', false);
    }

    #[Test]
    public function personalSeOrdenaPorNombre(): void
    {
        $sucursalId = $this->sucursalId(1);

        Empleado::factory()->create(['nombre' => 'Zoe Test', 'sucursal_id' => $sucursalId]);
        Empleado::factory()->create(['nombre' => 'Ana Test', 'sucursal_id' => $sucursalId]);

        $this->get(route('panel.personal.index'))
            ->assertOk()
            ->assertSeeInOrder(['Zoe Test', 'Ana Test']);

        $this->get(route('panel.personal.index', ['orden' => 'nombre', 'dir' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Ana Test', 'Zoe Test']);
    }

    #[Test]
    public function inventarioOrdenaPorStockDentroDeCadaCategoria(): void
    {
        $this->post(route('panel.sucursal'), ['sucursal_id' => $this->sucursalId(1)]);
        $this->get(route('panel.inventario.index', ['tipo' => 'limpieza']))
            ->assertOk()
            ->assertSeeInOrder(['Bolsas de basura', 'Desengrasante']);

        $this->get(route('panel.inventario.index', ['tipo' => 'limpieza', 'orden' => 'stock', 'dir' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Desengrasante', 'Bolsas de basura']);

        $this->get(route('panel.inventario.index', ['tipo' => 'limpieza', 'orden' => 'stock', 'dir' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['Bolsas de basura', 'Desengrasante']);
    }

    #[Test]
    public function quejasSeOrdenaPorTipo(): void
    {
        $calidad = Queja::factory()->create(['tipo' => 'calidad_comida']);
        $conducta = Queja::factory()->create(['tipo' => 'conducta_personal']);

        $this->get(route('panel.quejas.index'))
            ->assertOk()
            ->assertSeeInOrder([
                route('panel.quejas.show', $conducta),
                route('panel.quejas.show', $calidad),
            ], false);

        $this->get(route('panel.quejas.index', ['orden' => 'tipo', 'dir' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder([
                route('panel.quejas.show', $calidad),
                route('panel.quejas.show', $conducta),
            ], false);
    }
}