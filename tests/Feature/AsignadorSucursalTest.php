<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Services\AsignadorSucursal;
use App\Services\ServicioRecetas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class AsignadorSucursalTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private AsignadorSucursal $asignador;

    private array $consumo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->asignador = app(AsignadorSucursal::class);
        $this->consumo = app(ServicioRecetas::class)->consumoPedido([$this->composicion('Hawaiana')], []);
    }

    #[Test]
    public function con_carga_igual_gana_la_sucursal_con_menor_id(): void
    {
        $sucursal = $this->asignador->elegirParaDomicilio($this->consumo);

        $this->assertSame($this->sucursalId(1), $sucursal->id);
    }

    #[Test]
    public function elige_la_sucursal_con_menos_pedidos_pendientes(): void
    {
        $this->crearPedidoEnSucursal($this->sucursalId(1));
        $this->crearPedidoEnSucursal($this->sucursalId(1));
        $this->crearPedidoEnSucursal($this->sucursalId(2));

        $sucursal = $this->asignador->elegirParaDomicilio($this->consumo);

        $this->assertSame($this->sucursalId(3), $sucursal->id);
    }

    #[Test]
    public function con_carga_repartida_gana_la_de_menor_id(): void
    {
        $this->crearPedidoEnSucursal($this->sucursalId(1));
        $this->crearPedidoEnSucursal($this->sucursalId(2));
        $this->crearPedidoEnSucursal($this->sucursalId(3));

        $sucursal = $this->asignador->elegirParaDomicilio($this->consumo);

        $this->assertSame($this->sucursalId(1), $sucursal->id);
    }

    #[Test]
    public function descarta_las_sucursales_sin_stock_suficiente(): void
    {
        $this->agotarProducto('Queso mozzarella', $this->sucursalId(1));

        $disponibles = $this->asignador->sucursalesConStock($this->consumo);

        $this->assertSame([$this->sucursalId(2), $this->sucursalId(3)], $disponibles->pluck('id')->all());
        $this->assertSame($this->sucursalId(2), $this->asignador->elegirParaDomicilio($this->consumo)->id);
    }

    #[Test]
    public function sin_stock_en_ninguna_sucursal_no_asigna_ninguna(): void
    {
        $this->agotarProducto('Queso mozzarella');

        $this->assertNull($this->asignador->elegirParaDomicilio($this->consumo));

        $faltantes = $this->asignador->faltantesMinimos($this->consumo);

        $this->assertCount(1, $faltantes);
        $this->assertSame('Queso mozzarella', $faltantes[0]['producto']);
    }

    #[Test]
    public function solo_cuentan_como_pendientes_recibido_y_en_preparacion(): void
    {
        $sucursalId = $this->sucursalId(1);
        $pedido = $this->crearPedidoEnSucursal($sucursalId);

        $this->assertSame(1, $this->asignador->pedidosPendientes($sucursalId));

        $pedido = $this->avanzarPedido($pedido, EstadoPedido::EnPreparacion);
        $this->assertSame(1, $this->asignador->pedidosPendientes($sucursalId));

        $this->avanzarPedido($pedido, EstadoPedido::Entregado);
        $this->assertSame(0, $this->asignador->pedidosPendientes($sucursalId));
    }
}
