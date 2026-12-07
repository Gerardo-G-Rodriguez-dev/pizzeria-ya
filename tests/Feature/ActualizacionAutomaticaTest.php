<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Enums\RolUsuario;
use App\Models\User;
use App\Services\ServicioCancelaciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class ActualizacionAutomaticaTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();
    }

    #[Test]
    public function el_endpoint_devuelve_el_estado_y_el_fragmento_para_el_cliente(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->getJson(route('seguimiento.estado', $pedido->codigo_seguimiento))
            ->assertOk()
            ->assertJsonStructure(['estado', 'etiqueta', 'mensaje', 'tipo_aviso', 'puede_cancelar', 'finalizado', 'html'])
            ->assertJson([
                'estado' => 'recibido',
                'puede_cancelar' => true,
                'finalizado' => false,
                'tipo_aviso' => 'info',
            ]);
    }

    #[Test]
    public function en_preparacion_el_cliente_ya_no_puede_cancelar(): void
    {
        $pedido = $this->avanzarPedido($this->crearPedidoEnSucursal($this->sucursalId(1)), EstadoPedido::EnPreparacion);

        $respuesta = $this->getJson(route('seguimiento.estado', $pedido->codigo_seguimiento))
            ->assertOk()
            ->assertJson(['estado' => 'en_preparacion', 'puede_cancelar' => false, 'finalizado' => false]);

        $this->assertStringContainsString('llama a la sucursal', $respuesta->json('html'));
        $this->assertStringNotContainsString('modal-cancelar', $respuesta->json('html'));
    }

    #[Test]
    public function entregado_y_cancelado_finalizan_el_seguimiento(): void
    {
        $entregado = $this->avanzarPedido($this->crearPedidoEnSucursal($this->sucursalId(1)), EstadoPedido::Entregado);

        $this->getJson(route('seguimiento.estado', $entregado->codigo_seguimiento))
            ->assertOk()
            ->assertJson(['estado' => 'entregado', 'finalizado' => true, 'tipo_aviso' => 'exito']);

        $cancelado = $this->crearPedidoEnSucursal($this->sucursalId(1));

        app(ServicioCancelaciones::class)->cancelarPorCliente($cancelado);

        $this->getJson(route('seguimiento.estado', $cancelado->codigo_seguimiento))
            ->assertOk()
            ->assertJson(['estado' => 'cancelado', 'finalizado' => true, 'tipo_aviso' => 'error']);
    }

    #[Test]
    public function el_endpoint_acepta_minusculas_y_rechaza_codigos_inexistentes(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->getJson(route('seguimiento.estado', strtolower($pedido->codigo_seguimiento)))->assertOk();
        $this->getJson(route('seguimiento.estado', 'PY-NOEXISTE'))->assertNotFound();
    }

    #[Test]
    public function la_pagina_de_seguimiento_trae_los_datos_para_la_actualizacion(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->get(route('seguimiento.mostrar', $pedido->codigo_seguimiento))
            ->assertOk()
            ->assertSee('bloque-estado')
            ->assertSee('data-url-estado', false)
            ->assertSee('data-estado="recibido"', false)
            ->assertSee('indicador-actualizacion');
    }

    #[Test]
    public function la_interfaz_compartida_esta_en_la_comercial_y_en_el_panel(): void
    {
        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('pantalla-carga')
            ->assertSee('contenedor-avisos')
            ->assertSee('modal-confirmacion');

        $this->actingAs(User::factory()->create())
            ->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('avisos-servidor')
            ->assertSee('vigilar-pedidos');
    }

    #[Test]
    public function los_mensajes_del_servidor_llegan_como_datos_para_el_toast(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->followingRedirects()
            ->post(route('seguimiento.cancelar', $pedido->codigo_seguimiento))
            ->assertOk()
            ->assertSee('avisos-servidor')
            ->assertSee('Tu pedido fue cancelado.');
    }

    #[Test]
    public function la_firma_de_los_pedidos_cambia_cuando_cambia_un_estado(): void
    {
        $this->actingAs(User::factory()->create());

        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $primera = $this->getJson(route('panel.pedidos.firma'))->assertOk()->json('firma');
        $repetida = $this->getJson(route('panel.pedidos.firma'))->json('firma');

        $this->assertSame($primera, $repetida);

        $this->avanzarPedido($pedido, EstadoPedido::EnPreparacion);

        $this->assertNotSame($primera, $this->getJson(route('panel.pedidos.firma'))->json('firma'));
    }

    #[Test]
    public function la_firma_cambia_cuando_llega_un_pedido_nuevo(): void
    {
        $this->actingAs(User::factory()->create());

        $antes = $this->getJson(route('panel.pedidos.firma'))->json('firma');

        $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->assertNotSame($antes, $this->getJson(route('panel.pedidos.firma'))->json('firma'));
    }

    #[Test]
    public function la_firma_solo_esta_disponible_para_el_administrador(): void
    {
        $this->getJson(route('panel.pedidos.firma'))->assertUnauthorized();

        $this->actingAs(User::factory()->conRol(RolUsuario::RecursosHumanos)->create())
            ->getJson(route('panel.pedidos.firma'))
            ->assertForbidden();
    }
}
