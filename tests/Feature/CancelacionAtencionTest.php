<?php

namespace Tests\Feature;

use App\Enums\CanceladoPor;
use App\Enums\EstadoPedido;
use App\Enums\MotivoCancelacion;
use App\Enums\RolUsuario;
use App\Exceptions\PedidoInvalidoException;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\User;
use App\Services\ServicioCancelaciones;
use App\Services\ServicioInventario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class CancelacionAtencionTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private const DELTA = 0.0005;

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

    private function pedidoEnPreparacion(int $posicionSucursal = 1): Pedido
    {
        return $this->avanzarPedido(
            $this->crearPedidoEnSucursal($this->sucursalId($posicionSucursal)),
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

    private function movimientosDeRegreso(Pedido $pedido): int
    {
        return MovimientoInventario::where('pedido_id', $pedido->id)
            ->whereIn('tipo', ['devolucion', 'merma'])
            ->count();
    }

    #[Test]
    public function atencion_cancela_un_pedido_recibido_y_el_stock_regresa_completo(): void
    {
        $antes = $this->totalExistencias();
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente))
            ->post(route('panel.pedidos.cancelar', $pedido), ['motivo' => 'solicitado_por_cliente'])
            ->assertRedirect(route('panel.pedidos.show', $pedido));

        $pedido->refresh();

        $this->assertSame(EstadoPedido::Cancelado, $pedido->estado);
        $this->assertFalse($pedido->merma_pendiente);
        $this->assertEqualsWithDelta($antes, $this->totalExistencias(), self::DELTA);
    }

    #[Test]
    public function atencion_cancela_en_preparacion_sin_lista_y_el_stock_queda_pendiente(): void
    {
        $pedido = $this->pedidoEnPreparacion();
        $despuesDeConsumir = $this->totalExistencias();

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente));

        $this->get(route('panel.pedidos.show', $pedido))
            ->assertOk()
            ->assertDontSee('name="devolver[]"', false)
            ->assertSee('Cocina registrará');

        $this->post(route('panel.pedidos.cancelar', $pedido), ['motivo' => 'solicitado_por_cliente'])
            ->assertRedirect(route('panel.pedidos.show', $pedido));

        $pedido->refresh();

        $this->assertSame(EstadoPedido::Cancelado, $pedido->estado);
        $this->assertTrue($pedido->merma_pendiente);
        $this->assertSame(0, $this->movimientosDeRegreso($pedido));
        $this->assertEqualsWithDelta($despuesDeConsumir, $this->totalExistencias(), self::DELTA);
    }

    #[Test]
    public function si_atencion_manda_una_lista_de_todos_modos_se_ignora(): void
    {
        $pedido = $this->pedidoEnPreparacion();
        $pendientes = array_keys(app(ServicioInventario::class)->pendienteDeDevolver($pedido));

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente))
            ->post(route('panel.pedidos.cancelar', $pedido), [
                'motivo' => 'solicitado_por_cliente',
                'devolver' => $pendientes,
            ]);

        $this->assertTrue($pedido->fresh()->merma_pendiente);
        $this->assertSame(0, $this->movimientosDeRegreso($pedido));
    }

    #[Test]
    public function el_motivo_otro_sigue_exigiendo_explicacion_para_atencion(): void
    {
        $pedido = $this->pedidoEnPreparacion();

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente))
            ->post(route('panel.pedidos.cancelar', $pedido), ['motivo' => 'otro'])
            ->assertSessionHasErrors('nota');

        $this->assertSame(EstadoPedido::EnPreparacion, $pedido->fresh()->estado);
    }

    #[Test]
    public function atencion_no_cancela_un_pedido_en_camino(): void
    {
        $pedido = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::EnCamino);

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente))
            ->post(route('panel.pedidos.cancelar', $pedido), ['motivo' => 'solicitado_por_cliente'])
            ->assertSessionHasErrors('general');

        $this->assertSame(EstadoPedido::EnCamino, $pedido->fresh()->estado);
    }

    #[Test]
    public function cocina_ve_los_pedidos_con_merma_pendiente_y_ningun_otro_cancelado(): void
    {
        $pendiente = $this->cancelarConMermaPendiente(
            $this->avanzarPedido(
                $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Pendiente']),
                EstadoPedido::EnPreparacion
            )
        );

        $cancelado = $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Cancelado']);
        app(ServicioCancelaciones::class)->cancelarPorCliente($cancelado);

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1));

        $this->get(route('panel.pedidos.index'))
            ->assertOk()
            ->assertSee('Cliente Pendiente')
            ->assertDontSee('Cliente Cancelado');

        $this->get(route('panel.pedidos.show', $pendiente))->assertOk()->assertSee('Devolver inventario');
        $this->get(route('panel.pedidos.show', $cancelado))->assertForbidden();
    }

    #[Test]
    public function el_filtro_de_merma_pendiente_solo_lista_esos_pedidos(): void
    {
        $this->cancelarConMermaPendiente(
            $this->avanzarPedido(
                $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Pendiente']),
                EstadoPedido::EnPreparacion
            )
        );

        $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Normal']);

        $this->actingAs($this->usuario(RolUsuario::Administrador))
            ->get(route('panel.pedidos.index', ['merma' => 1]))
            ->assertOk()
            ->assertSee('Cliente Pendiente')
            ->assertDontSee('Cliente Normal');
    }        

    #[Test]
    public function cocina_de_otra_sucursal_no_registra_la_merma(): void
    {
        $pedido = $this->cancelarConMermaPendiente($this->pedidoEnPreparacion(1));

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 2));

        $this->get(route('panel.pedidos.show', $pedido))->assertForbidden();
        $this->post(route('panel.pedidos.merma', $pedido), ['devolver' => []])->assertForbidden();

        $this->assertTrue($pedido->fresh()->merma_pendiente);
    }    

    #[Test]
    public function atencion_y_caja_no_registran_la_merma_pendiente(): void
    {
        $pedido = $this->cancelarConMermaPendiente($this->pedidoEnPreparacion());

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente))
            ->post(route('panel.pedidos.merma', $pedido), ['devolver' => []])
            ->assertForbidden();

        $this->actingAs($this->usuario(RolUsuario::Caja, 1))
            ->post(route('panel.pedidos.merma', $pedido), ['devolver' => []])
            ->assertForbidden();
    }

    #[Test]
    public function caja_cancela_en_preparacion_sin_lista_y_cocina_registra_despues(): void
    {
        $pedido = $this->pedidoEnPreparacion();
        $despuesDeConsumir = $this->totalExistencias();

        $this->actingAs($this->usuario(RolUsuario::Caja, 1));

        $this->get(route('panel.pedidos.show', $pedido))
            ->assertOk()
            ->assertDontSee('name="devolver[]"', false)
            ->assertSee('Cocina registrará');

        $this->post(route('panel.pedidos.cancelar', $pedido), ['motivo' => 'solicitado_por_cliente'])
            ->assertRedirect(route('panel.pedidos.show', $pedido));

        $pedido->refresh();

        $this->assertSame(EstadoPedido::Cancelado, $pedido->estado);
        $this->assertTrue($pedido->merma_pendiente);
        $this->assertSame(0, $this->movimientosDeRegreso($pedido));
        $this->assertEqualsWithDelta($despuesDeConsumir, $this->totalExistencias(), self::DELTA);
    }    

    #[Test]
    public function el_administrador_registra_una_merma_pendiente(): void
    {
        $pedido = $this->cancelarConMermaPendiente($this->pedidoEnPreparacion());

        $this->actingAs($this->usuario(RolUsuario::Administrador))
            ->post(route('panel.pedidos.merma', $pedido), ['devolver' => []])
            ->assertRedirect(route('panel.pedidos.show', $pedido));

        $this->assertFalse($pedido->fresh()->merma_pendiente);
    }

    #[Test]
    public function el_dashboard_de_cocina_avisa_de_las_mermas_por_registrar(): void
    {
        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1));

        $this->get(route('panel.inicio'))->assertOk()->assertDontSee('Mermas por registrar');

        $this->cancelarConMermaPendiente($this->pedidoEnPreparacion());

        $this->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('Mermas por registrar')
            ->assertSee(e(route('panel.pedidos.index', ['merma' => 1])), false);
    }

    #[Test]
    public function el_servicio_rechaza_registrar_merma_si_no_hay_pendiente(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->expectException(PedidoInvalidoException::class);

        app(ServicioCancelaciones::class)->registrarMerma($pedido, []);
    }

    #[Test]
    public function cocina_registra_la_merma_y_lo_desmarcado_no_regresa(): void
    {
        $sucursalId = $this->sucursalId(1);
        $antesQueso = $this->existencia('Queso mozzarella', $sucursalId);
        $antesMasa = $this->existencia('Masa tradicional', $sucursalId);

        $pedido = $this->cancelarConMermaPendiente($this->pedidoEnPreparacion());

        $masaId = $this->producto('Masa tradicional')->id;
        $pendientes = array_keys(app(ServicioInventario::class)->pendienteDeDevolver($pedido));

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1))
            ->followingRedirects()
            ->post(route('panel.pedidos.merma', $pedido), [
                'devolver' => array_values(array_diff($pendientes, [$masaId])),
            ])
            ->assertOk()
            ->assertSee('El inventario del pedido se actualiz', false);

        $this->assertFalse($pedido->fresh()->merma_pendiente);
        $this->assertEqualsWithDelta($antesQueso, $this->existencia('Queso mozzarella', $sucursalId), self::DELTA);
        $this->assertEqualsWithDelta($antesMasa - 0.25, $this->existencia('Masa tradicional', $sucursalId), self::DELTA);
        $this->assertSame(
            1,
            MovimientoInventario::where('pedido_id', $pedido->id)
                ->where('producto_id', $masaId)
                ->where('tipo', 'merma')
                ->count()
        );
    }

    #[Test]
    public function no_se_puede_registrar_la_merma_dos_veces(): void
    {
        $pedido = $this->cancelarConMermaPendiente($this->pedidoEnPreparacion());

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1));

        $this->post(route('panel.pedidos.merma', $pedido), ['devolver' => []])
            ->assertRedirect(route('panel.pedidos.index'));

        $this->post(route('panel.pedidos.merma', $pedido), ['devolver' => []])
            ->assertRedirect(route('panel.pedidos.index'))
            ->assertSessionHasErrors('general');
    }

    #[Test]
    public function cocina_recibe_un_aviso_si_el_pedido_no_tiene_merma_pendiente(): void
    {
        $enPreparacion = $this->pedidoEnPreparacion();

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1))
            ->post(route('panel.pedidos.merma', $enPreparacion), ['devolver' => []])
            ->assertRedirect(route('panel.pedidos.index'))
            ->assertSessionHasErrors('general');

        $this->assertSame(EstadoPedido::EnPreparacion, $enPreparacion->fresh()->estado);
    }

}