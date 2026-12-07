<?php

namespace Tests\Feature;

use App\Enums\RolUsuario;
use App\Enums\TipoPedido;
use App\Models\Empleado;
use App\Models\Existencia;
use App\Models\User;
use App\Services\CalculadoraPrecios;
use App\Services\ServicioConfiguracion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class AjustesInterfazTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();
    }

    private function entrarComoAdministrador(): User
    {
        $administrador = User::factory()->create();

        $this->actingAs($administrador);

        return $administrador;
    }

    #[Test]
    public function inventario_con_todas_las_sucursales_muestra_una_fila_por_sucursal_y_una_columna_por_producto(): void
    {
        $this->entrarComoAdministrador();

        $this->get(route('panel.inventario.index', ['tipo' => 'limpieza']))
            ->assertOk()
            ->assertViewHas('modoMatriz', true)
            ->assertViewHas('productos', fn ($productos) => $productos->count() === 2)
            ->assertViewHas('sucursalesMatriz', fn ($sucursales) => $sucursales->count() === 3)
            ->assertSee('tabla-matriz', false)
            ->assertSee('Pizzería Ya Alameda')
            ->assertSee('Desengrasante');
    }

    #[Test]
    public function la_matriz_marca_en_rojo_las_celdas_bajo_el_minimo(): void
    {
        Existencia::query()->update(['cantidad' => 9999]);
        $this->fijarExistencia('Desengrasante', $this->sucursalId(2), 1);

        $this->entrarComoAdministrador();

        $respuesta = $this->get(route('panel.inventario.index', ['tipo' => 'limpieza']))->assertOk();

        $this->assertSame(1, substr_count($respuesta->getContent(), 'stock-bajo'));
    }

    #[Test]
    public function el_filtro_de_stock_bajo_se_combina_con_el_tipo_en_la_matriz_y_en_la_lista(): void
    {
        Existencia::query()->update(['cantidad' => 9999]);
        $this->fijarExistencia('Queso mozzarella', $this->sucursalId(1), 1);
        $this->fijarExistencia('Desengrasante', $this->sucursalId(1), 1);

        $this->entrarComoAdministrador();

        $this->get(route('panel.inventario.index', ['bajos' => 1]))
            ->assertOk()
            ->assertViewHas('productos', fn ($productos) => $productos->pluck('nombre')->sort()->values()->all() === ['Desengrasante', 'Queso mozzarella']);

        $this->get(route('panel.inventario.index', ['bajos' => 1, 'tipo' => 'limpieza']))
            ->assertOk()
            ->assertViewHas('productos', fn ($productos) => $productos->pluck('nombre')->all() === ['Desengrasante']);

        $this->post(route('panel.sucursal'), ['sucursal_id' => $this->sucursalId(1)]);

        $this->get(route('panel.inventario.index', ['bajos' => 1]))
            ->assertOk()
            ->assertSee('Queso mozzarella')
            ->assertSee('Desengrasante')
            ->assertDontSee('Pepperoni');
    }

    #[Test]
    public function el_boton_de_stock_bajo_conserva_los_demas_filtros(): void
    {
        $this->entrarComoAdministrador();

        $this->get(route('panel.inventario.index', ['tipo' => 'ingredientes', 'q' => 'Queso']))
            ->assertOk()
            ->assertSee('Solo stock bajo')
            ->assertSee(e(route('panel.inventario.index', ['tipo' => 'ingredientes', 'q' => 'Queso', 'bajos' => 1])), false);
    }

    #[Test]
    public function personal_se_ordena_por_sucursal_solo_con_todas_las_sucursales(): void
    {
        Empleado::factory()->create(['nombre' => 'Empleado Dos', 'sucursal_id' => $this->sucursalId(2)]);
        Empleado::factory()->create(['nombre' => 'Empleado Uno', 'sucursal_id' => $this->sucursalId(1)]);

        $this->entrarComoAdministrador();

        $this->get(route('panel.personal.index', ['orden' => 'sucursal', 'dir' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Empleado Uno', 'Empleado Dos']);

        $this->get(route('panel.personal.index', ['orden' => 'sucursal', 'dir' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['Empleado Dos', 'Empleado Uno']);

        $this->post(route('panel.sucursal'), ['sucursal_id' => $this->sucursalId(1)]);

        $this->get(route('panel.personal.index'))
            ->assertOk()
            ->assertDontSee(e(route('panel.personal.index', ['orden' => 'sucursal', 'dir' => 'asc'])), false);
    }

    #[Test]
    public function el_jefe_de_cocina_abre_editar_con_clic_en_cualquier_parte_de_la_fila(): void
    {
        $pizza = $this->pizza('Hawaiana');

        $this->actingAs(User::factory()->conRol(RolUsuario::JefeCocina, $this->sucursalId(1))->create())
            ->get(route('panel.menu.index'))
            ->assertOk()
            ->assertSee('data-url="'.route('panel.menu.edit', $pizza).'"', false);
    }

    #[Test]
    public function el_selector_de_sucursal_esta_en_el_cuerpo_y_no_en_el_encabezado(): void
    {
        $this->entrarComoAdministrador();

        $html = $this->get(route('panel.inicio'))->assertOk()->getContent();

        $this->assertStringContainsString('barra-sucursal', $html);
        $this->assertGreaterThan(strpos($html, '</header>'), strpos($html, 'barra-sucursal'));
    }

    #[Test]
    public function el_contenido_de_la_pagina_comercial_va_en_un_main_que_empuja_el_pie(): void
    {
        $this->get(route('seguimiento.formulario'))
            ->assertOk()
            ->assertSee('min-vh-100', false)
            ->assertSee('<main class="flex-grow-1">', false);
    }

    #[Test]
    public function el_pedido_minimo_predeterminado_es_100(): void
    {
        $calculadora = app(CalculadoraPrecios::class);

        $this->assertSame(100, app(ServicioConfiguracion::class)->pedidoMinimo());
        $this->assertFalse($calculadora->cumplePedidoMinimo(TipoPedido::Domicilio, 99));
        $this->assertTrue($calculadora->cumplePedidoMinimo(TipoPedido::Domicilio, 100));
    }

    #[Test]
    public function con_una_sucursal_elegida_el_inventario_no_ofrece_ordenar_por_sucursal(): void
    {
        $this->entrarComoAdministrador();

        $this->post(route('panel.sucursal'), ['sucursal_id' => $this->sucursalId(1)]);

        $this->get(route('panel.inventario.index'))
            ->assertOk()
            ->assertDontSee('orden=sucursal', false);

        $this->get(route('panel.inventario.index', ['orden' => 'sucursal', 'dir' => 'desc']))
            ->assertOk()
            ->assertViewHas('orden', fn ($orden) => $orden->personalizado === false);
    }    
}