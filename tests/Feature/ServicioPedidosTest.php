<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Exceptions\PedidoInvalidoException;
use App\Exceptions\StockInsuficienteException;
use App\Models\Pedido;
use App\Services\ServicioPedidos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class ServicioPedidosTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private const DELTA = 0.0005;

    private ServicioPedidos $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->servicio = app(ServicioPedidos::class);
    }

    private function lineaRefresco(int $cantidad = 1, string $nombre = 'Refresco 2 L'): array
    {
        return [['articulo_id' => $this->articulo($nombre)->id, 'cantidad' => $cantidad]];
    }

    #[Test]
    public function crea_el_pedido_con_sus_detalles_totales_e_historial(): void
    {
        $antesQueso = $this->existencia('Queso mozzarella', $this->sucursalId(1));

        $pedido = $this->crearPedido([$this->composicion('Hawaiana')], $this->lineaRefresco());

        $this->assertSame(204, $pedido->subtotal);
        $this->assertSame(30, $pedido->costo_envio);
        $this->assertSame(234, $pedido->total);
        $this->assertSame(EstadoPedido::Recibido, $pedido->estado);
        $this->assertSame($this->sucursalId(1), $pedido->sucursal_id);
        $this->assertStringStartsWith('PY-', $pedido->codigo_seguimiento);
        $this->assertSame(11, strlen($pedido->codigo_seguimiento));

        $this->assertCount(2, $pedido->detalles);
        $this->assertCount(2, $pedido->detalles->firstWhere('tipo', 'pizza')->ingredientes);
        $this->assertSame(149, $pedido->detalles->firstWhere('tipo', 'pizza')->precio_unitario);

        $this->assertCount(1, $pedido->historial);
        $this->assertSame(EstadoPedido::Recibido, $pedido->historial->first()->estado);

        $this->assertEqualsWithDelta(
            $antesQueso - 0.15,
            $this->existencia('Queso mozzarella', $this->sucursalId(1)),
            self::DELTA
        );
    }

    #[Test]
    public function el_pedido_a_recoger_no_cobra_envio_ni_tiene_minimo(): void
    {
        $pedido = $this->crearPedido(
            [],
            $this->lineaRefresco(1, 'Refresco 600 ml'),
            ['tipo' => 'recoger', 'direccion' => ''],
            $this->sucursalId(2)
        );

        $this->assertSame(0, $pedido->costo_envio);
        $this->assertSame(30, $pedido->total);
        $this->assertSame($this->sucursalId(2), $pedido->sucursal_id);
        $this->assertNull($pedido->direccion);
    }

    #[Test]
    public function rechaza_un_pedido_a_domicilio_bajo_el_minimo(): void
    {
        $this->expectException(PedidoInvalidoException::class);

        $this->crearPedido([], [['articulo_id' => $this->articulo('Refresco 2 L')->id, 'cantidad' => 1]]);
    }

    #[Test]
    public function acepta_un_pedido_a_domicilio_en_el_minimo_exacto(): void
    {
        $pedido = $this->crearPedido([$this->composicion('Hawaiana')], $this->lineaRefresco(1, 'Refresco 600 ml'));

        $this->assertSame(179, $pedido->subtotal);
    }

    #[Test]
    public function rechaza_un_pedido_sin_productos(): void
    {
        $this->expectException(PedidoInvalidoException::class);

        $this->crearPedido([]);
    }

    #[Test]
    public function rechaza_un_domicilio_sin_direccion(): void
    {
        $this->expectException(PedidoInvalidoException::class);

        $this->crearPedido([$this->composicion('Mexicana')], [], ['direccion' => '']);
    }

    #[Test]
    public function rechaza_recoger_sin_elegir_sucursal(): void
    {
        $this->expectException(PedidoInvalidoException::class);

        $this->crearPedido([$this->composicion('Hawaiana')], [], ['tipo' => 'recoger']);
    }

    #[Test]
    public function rechaza_una_sucursal_inexistente(): void
    {
        $this->expectException(PedidoInvalidoException::class);

        $this->crearPedido([$this->composicion('Hawaiana')], [], ['tipo' => 'recoger'], 9999);
    }

    #[Test]
    public function rechaza_una_pizza_deshabilitada(): void
    {
        $composicion = $this->composicion('Mexicana');

        $this->pizza('Mexicana')->update(['disponible' => false]);

        $this->expectException(PedidoInvalidoException::class);

        $this->crearPedido([$composicion]);
    }

    #[Test]
    public function rechaza_un_articulo_inactivo_o_con_cantidad_invalida(): void
    {
        $this->articulo('Refresco 2 L')->update(['activo' => false]);

        $lanzadas = 0;

        foreach ([$this->lineaRefresco(), [['articulo_id' => $this->articulo('Brownie')->id, 'cantidad' => 0]]] as $lineas) {
            try {
                $this->crearPedido([$this->composicion('Mexicana')], $lineas);
            } catch (PedidoInvalidoException) {
                $lanzadas++;
            }
        }

        $this->assertSame(2, $lanzadas);
    }

    #[Test]
    public function sin_stock_en_ninguna_sucursal_no_crea_nada_y_no_descuenta(): void
    {
        $this->agotarProducto('Jamón');

        $antesQueso = $this->existencia('Queso mozzarella', $this->sucursalId(1));
        $faltantes = [];

        try {
            $this->crearPedido([$this->composicion('Hawaiana')], $this->lineaRefresco());
        } catch (StockInsuficienteException $excepcion) {
            $faltantes = $excepcion->faltantes();
        }

        $this->assertNotEmpty($faltantes);
        $this->assertSame('Jamón', $faltantes[0]['producto']);
        $this->assertSame(0, Pedido::count());
        $this->assertEqualsWithDelta(
            $antesQueso,
            $this->existencia('Queso mozzarella', $this->sucursalId(1)),
            self::DELTA
        );
    }

    #[Test]
    public function recoger_en_una_sucursal_sin_stock_falla_pero_en_otra_funciona(): void
    {
        $this->agotarProducto('Jamón', $this->sucursalId(2));

        $lanzada = false;

        try {
            $this->crearPedidoEnSucursal($this->sucursalId(2));
        } catch (StockInsuficienteException) {
            $lanzada = true;
        }

        $this->assertTrue($lanzada);
        $this->assertSame(0, Pedido::count());

        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->assertSame($this->sucursalId(1), $pedido->sucursal_id);
    }

    #[Test]
    public function los_codigos_de_seguimiento_son_unicos(): void
    {
        $primero = $this->crearPedidoEnSucursal($this->sucursalId(1));
        $segundo = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->assertNotSame($primero->codigo_seguimiento, $segundo->codigo_seguimiento);
    }

    #[Test]
    public function el_flujo_de_estados_a_domicilio(): void
    {
        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->assertSame([EstadoPedido::EnPreparacion], $this->servicio->estadosSiguientes($pedido));

        $pedido = $this->servicio->cambiarEstado($pedido, EstadoPedido::EnPreparacion);
        $this->assertSame([EstadoPedido::EnCamino], $this->servicio->estadosSiguientes($pedido));

        $pedido = $this->servicio->cambiarEstado($pedido, EstadoPedido::EnCamino);
        $this->assertSame([EstadoPedido::Entregado], $this->servicio->estadosSiguientes($pedido));

        $pedido = $this->servicio->cambiarEstado($pedido, EstadoPedido::Entregado);
        $this->assertSame([], $this->servicio->estadosSiguientes($pedido));
        $this->assertCount(4, $pedido->historial()->get());
    }

    #[Test]
    public function el_flujo_de_estados_para_recoger_omite_en_camino(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $pedido = $this->servicio->cambiarEstado($pedido, EstadoPedido::EnPreparacion);

        $this->assertSame([EstadoPedido::Entregado], $this->servicio->estadosSiguientes($pedido));
    }

    #[Test]
    public function no_permite_saltar_estados(): void
    {
        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->expectException(PedidoInvalidoException::class);

        $this->servicio->cambiarEstado($pedido, EstadoPedido::Entregado);
    }
}
