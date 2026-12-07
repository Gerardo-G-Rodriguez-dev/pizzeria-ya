<?php

namespace Tests\Feature;

use App\Enums\CanceladoPor;
use App\Enums\EstadoPedido;
use App\Enums\MotivoCancelacion;
use App\Enums\RolUsuario;
use App\Models\Pedido;
use App\Models\User;
use App\Services\ServicioCancelaciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class VigilanciaPedidoTest extends TestCase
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

    private function pedidoEnPreparacion(string $cliente = 'Cliente de prueba'): Pedido
    {
        return $this->avanzarPedido(
            $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => $cliente]),
            EstadoPedido::EnPreparacion
        );
    }

    private function cancelarConMermaPendiente(Pedido $pedido): Pedido
    {
        return app(ServicioCancelaciones::class)->cancelar(
            pedido: $pedido,
            motivo: MotivoCancelacion::SolicitadoPorCliente,
            canceladoPor: CanceladoPor::Personal,
            diferirMerma: true,
        );
    }

    #[Test]
    public function la_consulta_devuelve_el_estado_actual_del_pedido(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->actingAs($this->usuario(RolUsuario::Caja, 1))
            ->getJson(route('panel.pedidos.consulta', $pedido))
            ->assertOk()
            ->assertJson([
                'estado' => 'recibido',
                'cancelado' => false,
                'merma_pendiente' => false,
                'puede_ver_detalle' => true,
            ]);
    }

    #[Test]
    public function cocina_se_entera_de_la_cancelacion_aunque_ya_no_pueda_abrir_el_pedido(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));
        app(ServicioCancelaciones::class)->cancelarPorCliente($pedido);

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1))
            ->getJson(route('panel.pedidos.consulta', $pedido))
            ->assertOk()
            ->assertJson(['cancelado' => true, 'merma_pendiente' => false, 'puede_ver_detalle' => false]);
    }

    #[Test]
    public function con_merma_pendiente_cocina_si_puede_abrir_el_detalle(): void
    {
        $pedido = $this->cancelarConMermaPendiente($this->pedidoEnPreparacion());

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1))
            ->getJson(route('panel.pedidos.consulta', $pedido))
            ->assertOk()
            ->assertJson(['cancelado' => true, 'merma_pendiente' => true, 'puede_ver_detalle' => true]);
    }

    #[Test]
    public function la_consulta_respeta_sucursal_permisos_y_sesion(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->getJson(route('panel.pedidos.consulta', $pedido))->assertUnauthorized();

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 2))
            ->getJson(route('panel.pedidos.consulta', $pedido))
            ->assertForbidden();

        $this->actingAs($this->usuario(RolUsuario::RecursosHumanos, 1))
            ->getJson(route('panel.pedidos.consulta', $pedido))
            ->assertForbidden();
    }

    #[Test]
    public function el_detalle_trae_los_datos_para_la_actualizacion_y_el_boton_de_prueba(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->actingAs($this->usuario(RolUsuario::Administrador))
            ->get(route('panel.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('id="vigilar-pedido"', false)
            ->assertSee('data-estado="recibido"', false)
            ->assertSee('data-numero="'.$pedido->id.'"', false)
            ->assertSee(e(route('panel.pedidos.consulta', $pedido)), false);
    }

    #[Test]
    public function la_pestana_de_mermas_pendientes_solo_aparece_para_cocina_y_administrador(): void
    {
        $this->cancelarConMermaPendiente($this->pedidoEnPreparacion());

        foreach ([[RolUsuario::Administrador, null], [RolUsuario::JefeCocina, 1]] as [$rol, $sucursal]) {
            $this->actingAs($this->usuario($rol, $sucursal))
                ->get(route('panel.pedidos.index'))
                ->assertOk()
                ->assertSee('Mermas pendientes');
        }

        foreach ([[RolUsuario::Caja, 1], [RolUsuario::AtencionCliente, null]] as [$rol, $sucursal]) {
            $this->actingAs($this->usuario($rol, $sucursal))
                ->get(route('panel.pedidos.index'))
                ->assertOk()
                ->assertDontSee('Mermas pendientes');
        }
    }

    #[Test]
    public function el_filtro_lista_solo_los_pedidos_pendientes_de_merma_y_cuenta_cuantos_hay(): void
    {
        $this->cancelarConMermaPendiente($this->pedidoEnPreparacion('Cliente Pendiente'));
        $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Normal']);

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1))
            ->get(route('panel.pedidos.index', ['merma' => 1]))
            ->assertOk()
            ->assertSee('Cliente Pendiente')
            ->assertDontSee('Cliente Normal')
            ->assertViewHas('mermasPendientes', 1)
            ->assertSee('name="merma" value="1"', false);
    }

    #[Test]
    public function el_dashboard_del_administrador_avisa_de_las_mermas_y_enlaza_al_filtro(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $this->get(route('panel.inicio'))->assertOk()->assertDontSee('Mermas por registrar');

        $this->cancelarConMermaPendiente($this->pedidoEnPreparacion());

        $this->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('Mermas por registrar')
            ->assertSee(e(route('panel.pedidos.index', ['merma' => 1])), false);
    }

    #[Test]
    public function caja_ya_no_elige_la_lista_y_deja_la_merma_pendiente(): void
    {
        $pedido = $this->pedidoEnPreparacion();

        $this->actingAs($this->usuario(RolUsuario::Caja, 1))
            ->post(route('panel.pedidos.cancelar', $pedido), ['motivo' => 'solicitado_por_cliente'])
            ->assertRedirect(route('panel.pedidos.show', $pedido));

        $this->assertTrue($pedido->fresh()->merma_pendiente);
    }

    #[Test]
    public function caja_no_puede_marcar_en_preparacion_pero_cocina_si(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->actingAs($this->usuario(RolUsuario::Caja, 1))
            ->post(route('panel.pedidos.estado', $pedido), ['estado' => 'en_preparacion'])
            ->assertForbidden();

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1))
            ->post(route('panel.pedidos.estado', $pedido), ['estado' => 'en_preparacion'])
            ->assertRedirect(route('panel.pedidos.show', $pedido));

        $this->assertSame(EstadoPedido::EnPreparacion, $pedido->fresh()->estado);
    }

    #[Test]
    public function solo_cocina_ve_la_alarma(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        foreach ([[RolUsuario::Caja, 1], [RolUsuario::Administrador, null]] as [$rol, $sucursal]) {
            $this->actingAs($this->usuario($rol, $sucursal))
                ->get(route('panel.pedidos.show', $pedido))
                ->assertOk()
                ->assertSee('data-alarma="0"', false)
                ->assertSee('id="vigilar-pedido"', false)
                ->assertDontSee('Probar sonido')
                ->assertDontSee('banner-pedido', false)
                ->assertDontSee('suena una alarma');
        }

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1))
            ->get(route('panel.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('data-alarma="1"', false)
            ->assertSee('Probar sonido');
    }    

}