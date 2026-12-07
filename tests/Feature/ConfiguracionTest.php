<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Enums\MotivoCancelacion;
use App\Enums\RolUsuario;
use App\Enums\TipoPedido;
use App\Exceptions\PedidoInvalidoException;
use App\Models\Pedido;
use App\Models\User;
use App\Services\CalculadoraPrecios;
use App\Services\ServicioConfiguracion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class ConfiguracionTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private const DELTA = 0.0005;

    private ServicioConfiguracion $configuracion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->configuracion = app(ServicioConfiguracion::class);
    }

    private function entrarComoAdministrador(): User
    {
        $admin = User::factory()->create();

        $this->actingAs($admin);

        return $admin;
    }

    #[Test]
    public function sin_ajustes_usa_los_valores_de_la_configuracion_del_proyecto(): void
    {
        $this->assertSame(30, $this->configuracion->costoEnvio());
        $this->assertSame(100, $this->configuracion->pedidoMinimo());
        $this->assertFalse($this->configuracion->pedidosPausados());
    }

    #[Test]
    public function pausar_y_reanudar_cambian_el_estado_y_el_mensaje(): void
    {
        $this->configuracion->pausar('Sin gas');

        $this->assertTrue($this->configuracion->pedidosPausados());
        $this->assertSame('Sin gas', $this->configuracion->mensajePausa());

        $this->configuracion->reanudar();

        $this->assertFalse($this->configuracion->pedidosPausados());
        $this->assertNull($this->configuracion->mensajePausaPersonalizado());
    }

    #[Test]
    public function sin_mensaje_personalizado_usa_uno_predeterminado(): void
    {
        $this->configuracion->pausar();

        $this->assertStringContainsString('Por ahora no estamos recibiendo pedidos', $this->configuracion->mensajePausa());
    }

    #[Test]
    public function con_los_pedidos_pausados_no_se_crea_ningun_pedido_ni_se_descuenta_stock(): void
    {
        $antes = $this->totalExistencias();

        $this->configuracion->pausar('Apagón');

        $lanzada = false;

        try {
            $this->crearPedido([$this->composicion('Mexicana')]);
        } catch (PedidoInvalidoException $excepcion) {
            $lanzada = $excepcion->getMessage() === 'Apagón';
        }

        $this->assertTrue($lanzada);
        $this->assertSame(0, Pedido::count());
        $this->assertEqualsWithDelta($antes, $this->totalExistencias(), self::DELTA);
    }

    #[Test]
    public function al_reanudar_vuelven_a_aceptarse_pedidos(): void
    {
        $this->configuracion->pausar();
        $this->configuracion->reanudar();

        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->assertSame(EstadoPedido::Recibido, $pedido->estado);
    }

    #[Test]
    public function la_pagina_muestra_el_aviso_de_cierre_temporal(): void
    {
        $this->get(route('inicio'))->assertOk()->assertDontSee('Cerrado temporalmente');

        $this->configuracion->pausar('Sin gas, volvemos mañana');

        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('Cerrado temporalmente')
            ->assertSee('Sin gas, volvemos mañana');
    }

    #[Test]
    public function el_checkout_de_la_pagina_rechaza_el_pedido_mientras_esta_pausado(): void
    {
        $this->post(route('carrito.rapido'), ['tipo' => 'pizza', 'id' => $this->pizza('Mexicana')->id]);

        $antes = $this->totalExistencias();

        $this->configuracion->pausar('Sin personal');

        $this->post(route('pedido.guardar'), $this->datosCliente())->assertSessionHasErrors('pedido');

        $this->assertSame(0, Pedido::count());
        $this->assertEqualsWithDelta($antes, $this->totalExistencias(), self::DELTA);
    }

    #[Test]
    public function el_panel_pausa_cancela_los_pendientes_y_conserva_los_demas(): void
    {
        $admin = $this->entrarComoAdministrador();

        $recibido = $this->crearPedido([$this->composicion('Mexicana')]);
        $enPreparacion = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::EnPreparacion);
        $enCamino = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::EnCamino);
        $entregado = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::Entregado);

        $this->post(route('panel.configuracion.pausar'), ['mensaje' => 'Incendio'])
            ->assertRedirect(route('panel.configuracion'));

        $this->assertStringContainsString('2 pedidos pendientes', session('estado'));
        $this->assertTrue($this->configuracion->pedidosPausados());
        $this->assertSame('Incendio', $this->configuracion->mensajePausa());

        $this->assertSame(EstadoPedido::Cancelado, $recibido->fresh()->estado);
        $this->assertSame(MotivoCancelacion::Contingencia, $recibido->fresh()->motivo_cancelacion);
        $this->assertSame(EstadoPedido::Cancelado, $enPreparacion->fresh()->estado);
        $this->assertSame(EstadoPedido::EnCamino, $enCamino->fresh()->estado);
        $this->assertSame(EstadoPedido::Entregado, $entregado->fresh()->estado);

        $this->assertEquals($admin->id, $recibido->historial()->latest('id')->first()->user_id);
    }

    #[Test]
    public function pausar_dos_veces_muestra_un_error(): void
    {
        $this->entrarComoAdministrador();

        $this->post(route('panel.configuracion.pausar'))->assertRedirect(route('panel.configuracion'));
        $this->post(route('panel.configuracion.pausar'))->assertSessionHasErrors('general');
    }

    #[Test]
    public function el_panel_reanuda_los_pedidos(): void
    {
        $this->entrarComoAdministrador();

        $this->configuracion->pausar();

        $this->post(route('panel.configuracion.reanudar'))->assertRedirect(route('panel.configuracion'));

        $this->assertFalse($this->configuracion->pedidosPausados());

        $this->post(route('panel.configuracion.reanudar'))->assertSessionHasErrors('general');
    }

    #[Test]
    public function el_panel_muestra_el_estado_de_la_pausa(): void
    {
        $this->entrarComoAdministrador();

        $this->get(route('panel.configuracion'))
            ->assertOk()
            ->assertSee('Recibiendo pedidos')
            ->assertSee('Pausar pedidos');

        $this->configuracion->pausar();

        $this->get(route('panel.configuracion'))
            ->assertOk()
            ->assertSee('Reanudar pedidos')
            ->assertSee('Los pedidos están pausados.');
    }

    #[Test]
    public function actualiza_el_costo_de_envio_y_el_pedido_minimo(): void
    {
        $this->entrarComoAdministrador();

        $this->put(route('panel.configuracion.envio'), ['costo_envio' => 45, 'pedido_minimo' => 200])
            ->assertRedirect(route('panel.configuracion'));

        $calculadora = app(CalculadoraPrecios::class);

        $this->assertSame(45, $calculadora->costoEnvio(TipoPedido::Domicilio));
        $this->assertFalse($calculadora->cumplePedidoMinimo(TipoPedido::Domicilio, 199));
        $this->assertTrue($calculadora->cumplePedidoMinimo(TipoPedido::Domicilio, 200));

        $this->get(route('inicio'))->assertOk()->assertSee('Envío $45')->assertSee('Pedido mínimo a domicilio $200');
    }

    #[Test]
    public function el_nuevo_envio_se_cobra_en_los_pedidos(): void
    {
        $this->configuracion->guardarEnvio(45, 150);

        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->assertSame(45, $pedido->costo_envio);
        $this->assertSame(204, $pedido->total);
    }

    #[Test]
    public function valida_los_montos_de_envio(): void
    {
        $this->entrarComoAdministrador();

        $this->put(route('panel.configuracion.envio'), ['costo_envio' => -5, 'pedido_minimo' => 'abc'])
            ->assertSessionHasErrors(['costo_envio', 'pedido_minimo']);

        $this->assertSame(30, $this->configuracion->costoEnvio());
    }

    #[Test]
    public function solo_el_administrador_entra_a_la_configuracion(): void
    {
        $this->get(route('panel.configuracion'))->assertRedirect(route('panel.ingresar'));

        $caja = User::factory()->conRol(RolUsuario::Caja)->create();

        $this->actingAs($caja)->get(route('panel.configuracion'))->assertForbidden();
        $this->actingAs($caja)->post(route('panel.configuracion.pausar'))->assertForbidden();
    }
}
