<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Tamano;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class CopiadoTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private const CLABE = '012345678901234567';

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();
    }

    private function empleado(string $nombre, string $telefono): Empleado
    {
        return Empleado::create([
            'nombre' => $nombre,
            'puesto' => 'Cocina',
            'turno' => 'Matutino',
            'telefono' => $telefono,
            'activo' => true,
            'sucursal_id' => $this->sucursalId(1),
        ]);
    }

    #[Test]
    public function el_seguimiento_ofrece_copiar_el_codigo_con_un_icono(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->get(route('seguimiento.mostrar', $pedido->codigo_seguimiento))
            ->assertOk()
            ->assertSee('data-copiar="'.$pedido->codigo_seguimiento.'"', false)
            ->assertSee('bi bi-clipboard', false)
            ->assertDontSee('Copiar dirección')
            ->assertDontSee('Copiar teléfono');
    }

    #[Test]
    public function el_modal_de_pedido_realizado_muestra_y_copia_el_codigo(): void
    {
        $this->post(route('carrito.rapido'), ['tipo' => 'pizza', 'id' => $this->pizza('Mexicana')->id]);

        $respuesta = $this->followingRedirects()->post(route('pedido.guardar'), $this->datosCliente());

        $pedido = Pedido::firstOrFail();

        $respuesta->assertOk()->assertSee('modal-pedido-realizado');

        $this->assertSame(
            2,
            substr_count($respuesta->getContent(), 'data-copiar="'.$pedido->codigo_seguimiento.'"')
        );
    }

    #[Test]
    public function la_clabe_se_copia_en_el_carrito_y_en_el_seguimiento(): void
    {
        $this->post(route('carrito.rapido'), ['tipo' => 'pizza', 'id' => $this->pizza('Mexicana')->id]);

        $this->get(route('carrito'))->assertOk()->assertSee('data-copiar="'.self::CLABE.'"', false);

        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1), ['metodo_pago' => 'transferencia']);

        $this->get(route('seguimiento.mostrar', $pedido->codigo_seguimiento))
            ->assertOk()
            ->assertSee('data-copiar="'.self::CLABE.'"', false);
    }

    #[Test]
    public function la_ubicacion_permite_copiar_direccion_y_telefono_de_cada_sucursal(): void
    {
        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('data-copiar="4441234501"', false)
            ->assertSee('data-copiar="4441234502"', false)
            ->assertSee('data-copiar="4441234503"', false)
            ->assertSee('data-copiar="Calle Ejemplo 202, Centro Histórico"', false);
    }

    #[Test]
    public function el_detalle_del_pedido_en_el_panel_permite_copiar_codigo_telefono_y_direccion(): void
    {
        $this->actingAs(User::factory()->create());

        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->get(route('panel.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('data-copiar="'.$pedido->codigo_seguimiento.'"', false)
            ->assertSee('data-copiar="4441234567"', false)
            ->assertSee('data-copiar="Calle Ejemplo 1, Centro Histórico"', false);
    }

    #[Test]
    public function al_crear_un_pedido_desde_el_panel_el_aviso_ya_no_ofrece_copiar_el_codigo(): void
    {
        $this->actingAs(User::factory()->create());

        $respuesta = $this->followingRedirects()->post(route('panel.pedidos.store'), [
            'origen' => 'telefono',
            'nombre_cliente' => 'Cliente Telefono',
            'telefono' => '444 123 4567',
            'tipo' => 'domicilio',
            'direccion' => 'Calle Ejemplo 1',
            'metodo_pago' => 'efectivo',
            'pizzas' => [[
                'pizza_id' => $this->pizza('Mexicana')->id,
                'tamano_id' => Tamano::where('nombre', 'Mediana')->value('id'),
                'cantidad' => 1,
            ]],
        ]);

        $pedido = Pedido::firstOrFail();

        $respuesta->assertOk()
            ->assertDontSee('&quot;copiar&quot;', false)
            ->assertSee($pedido->codigo_seguimiento);
    }

    #[Test]
    public function la_tabla_de_personal_abre_editar_en_la_fila_y_copia_solo_el_telefono(): void
    {
        $this->actingAs(User::factory()->create());

        $empleado = $this->empleado('Carlos Medina', '444 234 5605');

        $this->get(route('panel.personal.index'))
            ->assertOk()
            ->assertSee('data-url="'.route('panel.personal.edit', $empleado).'"', false)
            ->assertSee('data-copiar="4442345605"', false)
            ->assertSee('data-copiar-mensaje="Teléfono de Carlos Medina copiado."', false)
            ->assertSee('444 234 5605');
    }

    #[Test]
    public function un_telefono_invalido_se_muestra_como_texto_normal(): void
    {
        $this->actingAs(User::factory()->create());

        $this->empleado('Sin Telefono', 'abc');

        $this->get(route('panel.personal.index'))
            ->assertOk()
            ->assertSee('abc')
            ->assertDontSee('data-copiar', false);
    }
}
