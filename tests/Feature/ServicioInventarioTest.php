<?php

namespace Tests\Feature;

use App\Exceptions\StockInsuficienteException;
use App\Models\MovimientoInventario;
use App\Services\ServicioInventario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class ServicioInventarioTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private const DELTA = 0.0005;

    private ServicioInventario $inventario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->inventario = app(ServicioInventario::class);
    }

    #[Test]
    public function indica_si_las_existencias_alcanzan(): void
    {
        $sucursalId = $this->sucursalId(1);

        $this->assertTrue($this->inventario->alcanza($sucursalId, [$this->producto('Masa tradicional')->id => 1]));
        $this->assertFalse($this->inventario->alcanza($sucursalId, [$this->producto('Pepperoni')->id => 1000]));
    }

    #[Test]
    public function lista_los_faltantes(): void
    {
        $sucursalId = $this->sucursalId(1);
        $pepperoni = $this->producto('Pepperoni');

        $faltantes = $this->inventario->faltantes($sucursalId, [$pepperoni->id => 100]);

        $this->assertCount(1, $faltantes);
        $this->assertSame('Pepperoni', $faltantes[0]['producto']);
        $this->assertEqualsWithDelta(100, $faltantes[0]['requerido'], self::DELTA);
        $this->assertEqualsWithDelta(10, $faltantes[0]['disponible'], self::DELTA);
    }

    #[Test]
    public function descuenta_y_registra_el_consumo(): void
    {
        $sucursalId = $this->sucursalId(1);
        $pedido = $this->pedidoVacio($sucursalId);
        $antes = $this->existencia('Masa tradicional', $sucursalId);

        $this->inventario->descontar($pedido, [$this->producto('Masa tradicional')->id => 2.5]);

        $this->assertEqualsWithDelta($antes - 2.5, $this->existencia('Masa tradicional', $sucursalId), self::DELTA);
        $this->assertSame(
            1,
            MovimientoInventario::where('pedido_id', $pedido->id)->where('tipo', 'consumo')->count()
        );
    }

    #[Test]
    public function no_deja_stock_negativo_y_revierte_todo_el_descuento(): void
    {
        $sucursalId = $this->sucursalId(1);
        $pedido = $this->pedidoVacio($sucursalId);
        $antes = $this->existencia('Masa tradicional', $sucursalId);

        $lanzada = false;

        try {
            $this->inventario->descontar($pedido, [
                $this->producto('Masa tradicional')->id => 1,
                $this->producto('Pepperoni')->id => 1000,
            ]);
        } catch (StockInsuficienteException) {
            $lanzada = true;
        }

        $this->assertTrue($lanzada);
        $this->assertEqualsWithDelta($antes, $this->existencia('Masa tradicional', $sucursalId), self::DELTA);
        $this->assertSame(0, MovimientoInventario::where('pedido_id', $pedido->id)->count());
    }

    #[Test]
    public function calcula_lo_pendiente_de_devolver(): void
    {
        $pedido = $this->pedidoVacio($this->sucursalId(1));
        $masa = $this->producto('Masa tradicional');

        $this->inventario->descontar($pedido, [$masa->id => 2.5]);

        $pendiente = $this->inventario->pendienteDeDevolver($pedido);

        $this->assertEqualsWithDelta(2.5, $pendiente[$masa->id]['cantidad'], self::DELTA);
        $this->assertSame('Masa tradicional', $pendiente[$masa->id]['producto']);
    }

    #[Test]
    public function devuelve_todo_el_stock_de_un_pedido(): void
    {
        $sucursalId = $this->sucursalId(1);
        $pedido = $this->pedidoVacio($sucursalId);
        $masa = $this->producto('Masa tradicional');
        $queso = $this->producto('Queso mozzarella');

        $antesMasa = $this->existencia('Masa tradicional', $sucursalId);
        $antesQueso = $this->existencia('Queso mozzarella', $sucursalId);

        $this->inventario->descontar($pedido, [$masa->id => 1, $queso->id => 0.5]);
        $this->inventario->devolverPedido($pedido);

        $this->assertEqualsWithDelta($antesMasa, $this->existencia('Masa tradicional', $sucursalId), self::DELTA);
        $this->assertEqualsWithDelta($antesQueso, $this->existencia('Queso mozzarella', $sucursalId), self::DELTA);
        $this->assertSame([], $this->inventario->pendienteDeDevolver($pedido));
    }

    #[Test]
    public function las_mermas_no_regresan_al_inventario(): void
    {
        $sucursalId = $this->sucursalId(1);
        $pedido = $this->pedidoVacio($sucursalId);
        $masa = $this->producto('Masa tradicional');
        $queso = $this->producto('Queso mozzarella');

        $antesMasa = $this->existencia('Masa tradicional', $sucursalId);
        $antesQueso = $this->existencia('Queso mozzarella', $sucursalId);

        $this->inventario->descontar($pedido, [$masa->id => 1, $queso->id => 0.5]);
        $this->inventario->devolverPedido($pedido, [$masa->id]);

        $this->assertEqualsWithDelta($antesMasa - 1, $this->existencia('Masa tradicional', $sucursalId), self::DELTA);
        $this->assertEqualsWithDelta($antesQueso, $this->existencia('Queso mozzarella', $sucursalId), self::DELTA);
        $this->assertSame(
            1,
            MovimientoInventario::where('pedido_id', $pedido->id)->where('tipo', 'merma')->count()
        );
        $this->assertSame(
            1,
            MovimientoInventario::where('pedido_id', $pedido->id)->where('tipo', 'devolucion')->count()
        );
    }

    #[Test]
    public function registra_entradas_y_mermas_manuales(): void
    {
        $sucursalId = $this->sucursalId(1);
        $pepperoni = $this->producto('Pepperoni');
        $antes = $this->existencia('Pepperoni', $sucursalId);

        $this->inventario->registrarEntrada($pepperoni->id, $sucursalId, 5, null, 'Compra');
        $this->assertEqualsWithDelta($antes + 5, $this->existencia('Pepperoni', $sucursalId), self::DELTA);

        $this->inventario->registrarMerma($pepperoni->id, $sucursalId, 2, null, 'Se echó a perder');
        $this->assertEqualsWithDelta($antes + 3, $this->existencia('Pepperoni', $sucursalId), self::DELTA);
    }

    #[Test]
    public function una_merma_mayor_al_stock_lanza_una_excepcion(): void
    {
        $this->expectException(StockInsuficienteException::class);

        $this->inventario->registrarMerma($this->producto('Pepperoni')->id, $this->sucursalId(1), 9999);
    }

    #[Test]
    public function ajusta_la_existencia_a_la_cantidad_final(): void
    {
        $sucursalId = $this->sucursalId(1);
        $pepperoni = $this->producto('Pepperoni');

        $movimiento = $this->inventario->ajustarExistencia($pepperoni->id, $sucursalId, 3, null, 'Conteo físico');

        $this->assertEqualsWithDelta(3, $this->existencia('Pepperoni', $sucursalId), self::DELTA);
        $this->assertSame('ajuste', $movimiento->tipo->value);
        $this->assertEqualsWithDelta(-7, (float) $movimiento->cantidad, self::DELTA);
    }

    #[Test]
    public function detecta_las_existencias_por_debajo_del_minimo(): void
    {
        $this->assertTrue($this->inventario->existenciasBajas($this->sucursalId(1))->isEmpty());

        $this->fijarExistencia('Queso mozzarella', $this->sucursalId(1), 1);

        $bajas = $this->inventario->existenciasBajas($this->sucursalId(1));

        $this->assertCount(1, $bajas);
        $this->assertSame('Queso mozzarella', $bajas->first()->producto->nombre);
    }
}
