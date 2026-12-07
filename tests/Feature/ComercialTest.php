<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Services\ServicioCarrito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class ComercialTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();
    }

    private function agregarPizzaRapido(string $nombre): void
    {
        $this->post(route('carrito.rapido'), ['tipo' => 'pizza', 'id' => $this->pizza($nombre)->id])
            ->assertRedirect(route('carrito'));
    }

    #[Test]
    public function el_inicio_muestra_el_menu_con_precios_calculados(): void
    {
        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('desde $149')
            ->assertSee('desde $134')
            ->assertSee('desde $119')
            ->assertSee('Refresco 2 L')
            ->assertSee('mapa-sucursales');
    }

    #[Test]
    public function el_inicio_oculta_las_pizzas_sin_insumos(): void
    {
        $this->agotarProducto('Jamón');

        $this->get(route('inicio'))
            ->assertOk()
            ->assertDontSee('Hawaiana')
            ->assertSee('Mexicana');
    }

    #[Test]
    public function el_armador_se_muestra_y_redirige_si_la_edicion_no_existe(): void
    {
        $this->get(route('armador'))->assertOk()->assertSee('datosArmador', false);

        $this->get(route('armador', ['indice' => 5]))->assertRedirect(route('armador'));
    }    

    #[Test]
    public function guarda_una_pizza_armada_en_el_carrito(): void
    {
        $this->postJson(route('carrito.pizza'), $this->composicion('Mexicana')->aArreglo())
            ->assertOk()
            ->assertJson(['cantidad' => 1]);

        $this->get(route('carrito'))->assertOk()->assertSee('Mexicana');
    }

    #[Test]
    public function agrega_articulos_al_carrito_y_suma_la_cantidad(): void
    {
        $datos = ['tipo' => 'articulo', 'id' => $this->articulo('Refresco 2 L')->id];

        $this->post(route('carrito.rapido'), $datos)->assertRedirect(route('carrito'));
        $this->post(route('carrito.rapido'), $datos)->assertRedirect(route('carrito'));

        $this->assertSame(2, app(ServicioCarrito::class)->cantidadTotal());
        $this->get(route('carrito'))->assertOk()->assertSee('Refresco 2 L');
    }

    #[Test]
    public function un_producto_inexistente_devuelve_no_encontrado(): void
    {
        $this->post(route('carrito.rapido'), ['tipo' => 'pizza', 'id' => 9999])->assertNotFound();
    }

    #[Test]
    public function elimina_y_vacia_el_carrito(): void
    {
        $this->agregarPizzaRapido('Mexicana');
        $this->agregarPizzaRapido('Hawaiana');

        $this->delete(route('carrito.eliminar', ['indice' => 0]))->assertRedirect(route('carrito'));
        $this->assertSame(1, app(ServicioCarrito::class)->cantidadTotal());

        $this->delete(route('carrito.vaciar'))->assertRedirect(route('carrito'));
        $this->assertTrue(app(ServicioCarrito::class)->estaVacio());
    }

    #[Test]
    public function realiza_un_pedido_completo_y_vacia_el_carrito(): void
    {
        $this->agregarPizzaRapido('Mexicana');

        $respuesta = $this->post(route('pedido.guardar'), $this->datosCliente(['nombre_cliente' => 'Ana Torres']));

        $pedido = Pedido::firstOrFail();

        $respuesta->assertRedirect(route('seguimiento.mostrar', $pedido->codigo_seguimiento));
        $respuesta->assertSessionHas('pedido_realizado');

        $this->assertSame('Ana Torres', $pedido->nombre_cliente);
        $this->assertSame(189, $pedido->total);
        $this->assertTrue(app(ServicioCarrito::class)->estaVacio());

        $this->get(route('seguimiento.mostrar', $pedido->codigo_seguimiento))
            ->assertOk()
            ->assertSee($pedido->codigo_seguimiento)
            ->assertSee('Recibido');
    }

    #[Test]
    public function rechaza_un_pedido_a_domicilio_bajo_el_minimo(): void
    {
        $this->post(route('carrito.rapido'), ['tipo' => 'articulo', 'id' => $this->articulo('Refresco 2 L')->id]);

        $this->post(route('pedido.guardar'), $this->datosCliente())->assertSessionHasErrors('pedido');

        $this->assertSame(0, Pedido::count());
    }

    #[Test]
    public function valida_los_datos_del_cliente(): void
    {
        $this->agregarPizzaRapido('Mexicana');

        $this->post(route('pedido.guardar'), $this->datosCliente(['nombre_cliente' => '', 'telefono' => 'abc']))
            ->assertSessionHasErrors(['nombre_cliente', 'telefono']);

        $this->post(route('pedido.guardar'), $this->datosCliente(['direccion' => '']))
            ->assertSessionHasErrors('direccion');

        $this->post(route('pedido.guardar'), $this->datosCliente(['tipo' => 'recoger', 'sucursal_id' => null]))
            ->assertSessionHasErrors('sucursal_id');

        $this->assertSame(0, Pedido::count());
    }

    #[Test]
    public function no_permite_hacer_un_pedido_con_el_carrito_vacio(): void
    {
        $this->post(route('pedido.guardar'), $this->datosCliente())
            ->assertRedirect(route('carrito'))
            ->assertSessionHasErrors('pedido');
    }

    #[Test]
    public function el_cliente_cancela_desde_la_pagina_de_seguimiento(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->post(route('seguimiento.cancelar', $pedido->codigo_seguimiento))
            ->assertRedirect(route('seguimiento.mostrar', $pedido->codigo_seguimiento));

        $this->assertSame(EstadoPedido::Cancelado, $pedido->fresh()->estado);

        $this->get(route('seguimiento.mostrar', $pedido->codigo_seguimiento))
            ->assertOk()
            ->assertSee('Cancelado');
    }

    #[Test]
    public function el_cliente_no_cancela_desde_la_pagina_un_pedido_en_preparacion(): void
    {
        $pedido = $this->avanzarPedido($this->crearPedidoEnSucursal($this->sucursalId(1)), EstadoPedido::EnPreparacion);

        $this->post(route('seguimiento.cancelar', $pedido->codigo_seguimiento))
            ->assertSessionHasErrors('pedido');

        $this->assertSame(EstadoPedido::EnPreparacion, $pedido->fresh()->estado);

        $this->get(route('seguimiento.mostrar', $pedido->codigo_seguimiento))
            ->assertOk()
            ->assertDontSee('modal-cancelar')
            ->assertSee('llama a la sucursal');
    }

    #[Test]
    public function busca_un_pedido_por_su_codigo_sin_importar_mayusculas(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->get(route('seguimiento.formulario'))->assertOk();

        $this->post(route('seguimiento.buscar'), ['codigo' => strtolower($pedido->codigo_seguimiento)])
            ->assertRedirect(route('seguimiento.mostrar', $pedido->codigo_seguimiento));

        $this->post(route('seguimiento.buscar'), ['codigo' => 'PY-NOEXISTE'])
            ->assertSessionHasErrors('codigo');
    }

    #[Test]
    public function un_codigo_inexistente_devuelve_no_encontrado(): void
    {
        $this->get(route('seguimiento.mostrar', 'PY-NOEXISTE'))->assertNotFound();
    }

    #[Test]
    public function el_armador_calcula_el_precio_con_la_api(): void
    {
        $base = $this->composicion('Hawaiana')->aArreglo();

        $this->postJson(route('api.v1.precio'), $base)->assertOk()->assertJson(['data' => ['precio' => 149]]);

        $base['ingredientes'][0]['nivel'] = 2;

        $this->postJson(route('api.v1.precio'), $base)->assertOk()->assertJson(['data' => ['precio' => 164]]);
    }

    #[Test]
    public function la_api_rechaza_niveles_invalidos(): void
    {
        $datos = $this->composicion('Hawaiana')->aArreglo();
        $datos['ingredientes'][0]['nivel'] = 7;

        $this->postJson(route('api.v1.precio'), $datos)->assertStatus(422);
    }    
}
