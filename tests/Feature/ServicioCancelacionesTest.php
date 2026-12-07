<?php

namespace Tests\Feature;

use App\Enums\CanceladoPor;
use App\Enums\EstadoPedido;
use App\Enums\MotivoCancelacion;
use App\Exceptions\PedidoInvalidoException;
use App\Models\MovimientoInventario;
use App\Services\ServicioCancelaciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class ServicioCancelacionesTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private const DELTA = 0.0005;

    private ServicioCancelaciones $cancelaciones;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->cancelaciones = app(ServicioCancelaciones::class);
    }

    #[Test]
    public function el_cliente_cancela_un_pedido_recibido_y_se_devuelve_todo_el_stock(): void
    {
        $antes = $this->totalExistencias();

        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->assertLessThan($antes, $this->totalExistencias());

        $pedido = $this->cancelaciones->cancelarPorCliente($pedido);

        $this->assertSame(EstadoPedido::Cancelado, $pedido->estado);
        $this->assertSame(MotivoCancelacion::SolicitadoPorCliente, $pedido->motivo_cancelacion);
        $this->assertSame(CanceladoPor::Cliente, $pedido->cancelado_por);
        $this->assertEqualsWithDelta($antes, $this->totalExistencias(), self::DELTA);
        $this->assertSame(EstadoPedido::Cancelado, $pedido->historial()->latest('id')->first()->estado);
    }

    #[Test]
    public function el_cliente_no_puede_cancelar_un_pedido_en_preparacion(): void
    {
        $pedido = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::EnPreparacion);

        $this->assertFalse($this->cancelaciones->puedeCancelarElCliente($pedido));

        $this->expectException(PedidoInvalidoException::class);

        $this->cancelaciones->cancelarPorCliente($pedido);
    }

    #[Test]
    public function el_personal_cancela_en_preparacion_y_lo_mermado_no_regresa(): void
    {
        $sucursalId = $this->sucursalId(1);
        $antesMasa = $this->existencia('Masa tradicional', $sucursalId);
        $antesQueso = $this->existencia('Queso mozzarella', $sucursalId);

        $pedido = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::EnPreparacion);

        $this->assertTrue($this->cancelaciones->puedeCancelarElPersonal($pedido));

        $this->cancelaciones->cancelar(
            pedido: $pedido,
            motivo: MotivoCancelacion::SolicitadoPorCliente,
            canceladoPor: CanceladoPor::Personal,
            productosMerma: [$this->producto('Masa tradicional')->id],
        );

        $this->assertEqualsWithDelta($antesMasa - 0.25, $this->existencia('Masa tradicional', $sucursalId), self::DELTA);
        $this->assertEqualsWithDelta($antesQueso, $this->existencia('Queso mozzarella', $sucursalId), self::DELTA);
        $this->assertSame(
            1,
            MovimientoInventario::where('pedido_id', $pedido->id)->where('tipo', 'merma')->count()
        );
    }

    #[Test]
    public function el_motivo_otro_exige_una_explicacion(): void
    {
        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);
        $antes = $this->totalExistencias();

        $lanzada = false;

        try {
            $this->cancelaciones->cancelar($pedido, MotivoCancelacion::Otro, CanceladoPor::Personal);
        } catch (PedidoInvalidoException) {
            $lanzada = true;
        }

        $this->assertTrue($lanzada);
        $this->assertSame(EstadoPedido::Recibido, $pedido->fresh()->estado);
        $this->assertEqualsWithDelta($antes, $this->totalExistencias(), self::DELTA);

        $cancelado = $this->cancelaciones->cancelar(
            $pedido,
            MotivoCancelacion::Otro,
            CanceladoPor::Personal,
            'Dirección imposible de ubicar'
        );

        $this->assertSame('Dirección imposible de ubicar', $cancelado->nota_cancelacion);
    }

    #[Test]
    public function no_se_puede_cancelar_un_pedido_en_camino_o_entregado(): void
    {
        $enCamino = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::EnCamino);
        $entregado = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::Entregado);

        $lanzadas = 0;

        foreach ([$enCamino, $entregado] as $pedido) {
            $this->assertFalse($this->cancelaciones->puedeCancelarElPersonal($pedido));

            try {
                $this->cancelaciones->cancelar($pedido, MotivoCancelacion::SolicitadoPorCliente, CanceladoPor::Personal);
            } catch (PedidoInvalidoException) {
                $lanzadas++;
            }
        }

        $this->assertSame(2, $lanzadas);
    }

    #[Test]
    public function no_se_puede_cancelar_dos_veces_ni_devolver_el_stock_doble(): void
    {
        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->cancelaciones->cancelarPorCliente($pedido);

        $despues = $this->totalExistencias();

        $lanzada = false;

        try {
            $this->cancelaciones->cancelarPorCliente($pedido->fresh());
        } catch (PedidoInvalidoException) {
            $lanzada = true;
        }

        $this->assertTrue($lanzada);
        $this->assertEqualsWithDelta($despues, $this->totalExistencias(), self::DELTA);
    }

    #[Test]
    public function la_contingencia_cancela_los_pendientes_y_merma_lo_que_ya_se_uso(): void
    {
        $recibido = $this->crearPedido([$this->composicion('Mexicana')]);
        $enPreparacion = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::EnPreparacion);
        $entregado = $this->avanzarPedido($this->crearPedidoEnSucursal($this->sucursalId(1)), EstadoPedido::Entregado);

        $cancelados = $this->cancelaciones->cancelarPendientesPorContingencia();

        $this->assertSame(2, $cancelados);

        $this->assertSame(EstadoPedido::Cancelado, $recibido->fresh()->estado);
        $this->assertSame(MotivoCancelacion::Contingencia, $recibido->fresh()->motivo_cancelacion);
        $this->assertSame(EstadoPedido::Cancelado, $enPreparacion->fresh()->estado);
        $this->assertSame(EstadoPedido::Entregado, $entregado->fresh()->estado);

        $this->assertSame(
            0,
            MovimientoInventario::where('pedido_id', $recibido->id)->where('tipo', 'merma')->count()
        );
        $this->assertGreaterThan(
            0,
            MovimientoInventario::where('pedido_id', $enPreparacion->id)->where('tipo', 'merma')->count()
        );
    }
}
