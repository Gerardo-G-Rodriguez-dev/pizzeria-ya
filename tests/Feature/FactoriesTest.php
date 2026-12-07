<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Enums\EstadoQueja;
use App\Enums\TipoProducto;
use App\Enums\TipoPedido;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Pizza;
use App\Models\Producto;
use App\Models\Queja;
use App\Models\Sucursal;
use Database\Seeders\EmpleadoSeeder;
use Database\Seeders\SucursalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FactoriesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function laFabricaDeSucursalesCreaRegistrosValidosYUnicos(): void
    {
        $sucursales = Sucursal::factory()->count(3)->create();

        $this->assertSame(3, $sucursales->pluck('nombre')->unique()->count());

        foreach ($sucursales as $sucursal) {
            $this->assertMatchesRegularExpression('/^\d{3} \d{3} \d{4}$/', $sucursal->telefono);
            $this->assertTrue($sucursal->activa);
        }

        $this->assertFalse(Sucursal::factory()->inactiva()->create()->activa);
    }

    #[Test]
    public function laFabricaDePizzasYSuEstadoDeshabilitada(): void
    {
        $pizza = Pizza::factory()->create();

        $this->assertContains($pizza->categoria, Pizza::CATEGORIAS);
        $this->assertTrue($pizza->disponible);
        $this->assertFalse(Pizza::factory()->deshabilitada()->create()->disponible);
    }

    #[Test]
    public function laFabricaDeProductosUsaTiposYUnidadesValidos(): void
    {
        $producto = Producto::factory()->create();

        $this->assertInstanceOf(TipoProducto::class, $producto->tipo);
        $this->assertContains($producto->unidad, Producto::UNIDADES);
        $this->assertFalse(Producto::factory()->inactivo()->create()->activo);
    }

    #[Test]
    public function laFabricaDeEmpleadosCreaSuSucursal(): void
    {
        $empleado = Empleado::factory()->create();

        $this->assertContains($empleado->puesto, Empleado::PUESTOS);
        $this->assertContains($empleado->turno, Empleado::TURNOS);
        $this->assertNotNull($empleado->sucursal);
        $this->assertFalse(Empleado::factory()->inactivo()->create()->activo);
    }

    #[Test]
    public function laFabricaDePedidosCalculaElTotalYTieneEstados(): void
    {
        $pedido = Pedido::factory()->create();

        $this->assertStringStartsWith('PY-', $pedido->codigo_seguimiento);
        $this->assertSame($pedido->subtotal + 30, $pedido->total);
        $this->assertSame(EstadoPedido::Recibido, $pedido->estado);

        $recoger = Pedido::factory()->recoger()->create();

        $this->assertSame(TipoPedido::Recoger, $recoger->tipo);
        $this->assertSame(0, $recoger->costo_envio);
        $this->assertSame($recoger->subtotal, $recoger->total);
        $this->assertNull($recoger->direccion);

        $this->assertSame(EstadoPedido::EnCamino, Pedido::factory()->conEstado(EstadoPedido::EnCamino)->create()->estado);
        $this->assertSame(EstadoPedido::Cancelado, Pedido::factory()->cancelado()->create()->estado);
    }

    #[Test]
    public function laFabricaDeQuejasHeredaLaSucursalDelPedidoYCreaLaNotaInicial(): void
    {
        $pedido = Pedido::factory()->create();
        $queja = Queja::factory()->create(['pedido_id' => $pedido->id]);

        $this->assertSame($pedido->sucursal_id, $queja->sucursal_id);
        $this->assertSame(EstadoQueja::Abierta, $queja->estado);
        $this->assertSame(1, $queja->notas()->where('es_sistema', true)->count());

        $resuelta = Queja::factory()->resuelta()->create();

        $this->assertSame(EstadoQueja::Resuelta, $resuelta->estado);
        $this->assertNotNull($resuelta->resuelta_en);
        $this->assertNotNull($resuelta->solucion);

        $this->assertSame(EstadoQueja::EnSeguimiento, Queja::factory()->enSeguimiento()->create()->estado);
    }

    #[Test]
    public function elSeederDeEmpleadosUsaLaFabricaYMantieneLosRegistrosBase(): void
    {
        $this->seed(SucursalSeeder::class);
        $this->seed(EmpleadoSeeder::class);

        $this->assertSame(12, Empleado::count());
        $this->assertSame(3, Sucursal::count());
        $this->assertSame('444 234 5601', Empleado::where('nombre', 'Carlos Medina')->value('telefono'));
        $this->assertFalse((bool) Empleado::where('nombre', 'Sofía Vargas')->value('activo'));
    }
}