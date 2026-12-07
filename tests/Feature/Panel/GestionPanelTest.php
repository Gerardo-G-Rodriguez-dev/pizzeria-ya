<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoPedido;
use App\Models\Empleado;
use App\Models\Existencia;
use App\Models\MovimientoInventario;
use App\Models\Pizza;
use App\Models\Producto;
use App\Models\User;
use App\Services\CalculadoraPrecios;
use App\Services\ServicioInventario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class GestionPanelTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private const DELTA = 0.0005;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->admin = User::factory()->create();

        $this->actingAs($this->admin);
    }

    #[Test]
    public function muestra_el_detalle_de_un_pedido(): void
    {
        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->get(route('panel.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee($pedido->codigo_seguimiento)
            ->assertSee('Mexicana');
    }

    #[Test]
    public function filtra_los_pedidos_por_estado(): void
    {
        $this->crearPedido([$this->composicion('Mexicana')], [], ['nombre_cliente' => 'Cliente Recibido']);

        $this->avanzarPedido(
            $this->crearPedido([$this->composicion('Mexicana')], [], ['nombre_cliente' => 'Cliente Entregado']),
            EstadoPedido::Entregado
        );

        $this->get(route('panel.pedidos.index', ['estado' => 'entregado']))
            ->assertOk()
            ->assertSee('Cliente Entregado')
            ->assertDontSee('Cliente Recibido');
    }

    #[Test]
    public function el_selector_de_sucursal_filtra_las_pantallas(): void
    {
        $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Uno']);
        $this->crearPedidoEnSucursal($this->sucursalId(2), ['nombre_cliente' => 'Cliente Dos']);

        $this->get(route('panel.pedidos.index'))->assertSee('Cliente Uno')->assertSee('Cliente Dos');

        $this->post(route('panel.sucursal'), ['sucursal_id' => $this->sucursalId(2)])->assertRedirect();

        $this->get(route('panel.pedidos.index'))->assertSee('Cliente Dos')->assertDontSee('Cliente Uno');

        $this->post(route('panel.sucursal'), ['sucursal_id' => ''])->assertRedirect();

        $this->get(route('panel.pedidos.index'))->assertSee('Cliente Uno')->assertSee('Cliente Dos');
    }

    #[Test]
    public function cambia_el_estado_de_un_pedido_y_registra_al_responsable(): void
    {
        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->post(route('panel.pedidos.estado', $pedido), ['estado' => 'en_preparacion'])
            ->assertRedirect(route('panel.pedidos.show', $pedido));

        $this->assertSame(EstadoPedido::EnPreparacion, $pedido->fresh()->estado);
        $this->assertEquals($this->admin->id, $pedido->historial()->latest('id')->first()->user_id);
    }

    #[Test]
    public function rechaza_un_salto_de_estado(): void
    {
        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->post(route('panel.pedidos.estado', $pedido), ['estado' => 'entregado'])
            ->assertSessionHasErrors('general');

        $this->assertSame(EstadoPedido::Recibido, $pedido->fresh()->estado);
    }

    #[Test]
    public function cancela_un_pedido_recibido_y_devuelve_el_stock(): void
    {
        $antes = $this->totalExistencias();
        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->post(route('panel.pedidos.cancelar', $pedido), ['motivo' => 'solicitado_por_cliente'])
            ->assertRedirect(route('panel.pedidos.show', $pedido));

        $this->assertSame(EstadoPedido::Cancelado, $pedido->fresh()->estado);
        $this->assertEqualsWithDelta($antes, $this->totalExistencias(), self::DELTA);
    }

    #[Test]
    public function cancela_un_pedido_en_preparacion_mermando_lo_desmarcado(): void
    {
        $sucursalId = $this->sucursalId(1);
        $antesMasa = $this->existencia('Masa tradicional', $sucursalId);
        $antesQueso = $this->existencia('Queso mozzarella', $sucursalId);

        $pedido = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::EnPreparacion);

        $masaId = $this->producto('Masa tradicional')->id;
        $pendientes = array_keys(app(ServicioInventario::class)->pendienteDeDevolver($pedido));
        $devolver = array_values(array_diff($pendientes, [$masaId]));

        $this->post(route('panel.pedidos.cancelar', $pedido), [
            'motivo' => 'solicitado_por_cliente',
            'devolver' => $devolver,
        ])->assertRedirect(route('panel.pedidos.show', $pedido));

        $this->assertSame(EstadoPedido::Cancelado, $pedido->fresh()->estado);
        $this->assertEqualsWithDelta($antesMasa - 0.25, $this->existencia('Masa tradicional', $sucursalId), self::DELTA);
        $this->assertEqualsWithDelta($antesQueso, $this->existencia('Queso mozzarella', $sucursalId), self::DELTA);
        $this->assertSame(
            1,
            MovimientoInventario::where('pedido_id', $pedido->id)
                ->where('producto_id', $masaId)
                ->where('tipo', 'merma')
                ->count()
        );
    }

    #[Test]
    public function el_motivo_otro_exige_explicacion_en_el_panel(): void
    {
        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->post(route('panel.pedidos.cancelar', $pedido), ['motivo' => 'otro'])
            ->assertSessionHasErrors('nota');

        $this->post(route('panel.pedidos.cancelar', $pedido), ['motivo' => 'contingencia'])
            ->assertSessionHasErrors('motivo');

        $this->assertSame(EstadoPedido::Recibido, $pedido->fresh()->estado);
    }

    #[Test]
    public function agrega_una_pizza_con_precio_calculado_desde_la_receta(): void
    {
        $this->post(route('panel.menu.store'), [
            'nombre' => 'Jamonera',
            'categoria' => 'Especial',
            'ingredientes' => [$this->ingrediente('Jamón')->id, $this->ingrediente('Piña')->id],
        ])
            ->assertRedirect(route('panel.menu.index'))
            ->assertSessionHas('estado', 'La pizza Jamonera se agregó con un precio de $149.');

        $pizza = $this->pizza('Jamonera');

        $this->assertCount(2, $pizza->ingredientes);
        $this->assertSame(149, app(CalculadoraPrecios::class)->precioMenu($pizza));
    }

    #[Test]
    public function rechaza_una_pizza_con_nombre_repetido(): void
    {
        $this->post(route('panel.menu.store'), ['nombre' => 'Hawaiana', 'categoria' => 'Clásica'])
            ->assertSessionHasErrors('nombre');
    }

    #[Test]
    public function edita_la_receta_de_una_pizza(): void
    {
        $pizza = $this->pizza('Hawaiana');

        $this->put(route('panel.menu.update', $pizza), [
            'nombre' => 'Hawaiana',
            'categoria' => 'Clásica',
            'ingredientes' => [
                $this->ingrediente('Jamón')->id,
                $this->ingrediente('Piña')->id,
                $this->ingrediente('Tocino')->id,
            ],
        ])->assertRedirect(route('panel.menu.index'));

        $this->assertCount(3, $pizza->fresh()->ingredientes);
        $this->assertSame(164, app(CalculadoraPrecios::class)->precioMenu($this->pizza('Hawaiana')));
    }

    #[Test]
    public function habilita_y_deshabilita_una_pizza(): void
    {
        $pizza = $this->pizza('Dúo');

        $this->post(route('panel.menu.disponibilidad', $pizza))->assertRedirect(route('panel.menu.index'));
        $this->assertFalse($pizza->fresh()->disponible);

        $this->get(route('inicio'))->assertDontSee('alt="Dúo"', false);

        $this->post(route('panel.menu.disponibilidad', $pizza))->assertRedirect(route('panel.menu.index'));
        $this->assertTrue($pizza->fresh()->disponible);
    }

    #[Test]
    public function no_elimina_una_pizza_con_historial_pero_si_una_sin_pedidos(): void
    {
        $this->crearPedidoEnSucursal($this->sucursalId(1));

        $hawaiana = $this->pizza('Hawaiana');

        $this->delete(route('panel.menu.destroy', $hawaiana))->assertSessionHasErrors('general');
        $this->assertDatabaseHas('pizzas', ['nombre' => 'Hawaiana']);

        $temporal = Pizza::create(['nombre' => 'Temporal', 'categoria' => 'Clásica']);

        $this->delete(route('panel.menu.destroy', $temporal))->assertRedirect(route('panel.menu.index'));
        $this->assertDatabaseMissing('pizzas', ['nombre' => 'Temporal']);
    }

    #[Test]
    public function calcula_el_precio_en_vivo_del_formulario_de_menu(): void
    {
        $this->postJson(route('panel.menu.precio'), [
            'ingredientes' => [$this->ingrediente('Pepperoni')->id],
        ])->assertOk()->assertJson(['precio' => 134]);
    }

    #[Test]
    public function agrega_un_producto_con_stock_inicial_por_sucursal(): void
    {
        $this->post(route('panel.inventario.store'), [
            'nombre' => 'Orégano',
            'tipo' => 'ingredientes',
            'categoria' => 'Especias',
            'unidad' => 'kg',
            'minimo' => 1,
            'stock_inicial' => [
                $this->sucursalId(1) => 5,
                $this->sucursalId(2) => 0,
                $this->sucursalId(3) => 0,
            ],
        ])->assertRedirect(route('panel.inventario.index'));

        $producto = $this->producto('Orégano');

        $this->assertSame(3, Existencia::where('producto_id', $producto->id)->count());
        $this->assertEqualsWithDelta(5, $this->existencia('Orégano', $this->sucursalId(1)), self::DELTA);
        $this->assertSame(1, MovimientoInventario::where('producto_id', $producto->id)->where('tipo', 'entrada')->count());
    }

    #[Test]
    public function edita_y_desactiva_un_producto(): void
    {
        $producto = $this->producto('Jamón');

        $this->put(route('panel.inventario.update', $producto), [
            'nombre' => 'Jamón',
            'tipo' => 'ingredientes',
            'categoria' => 'Embutidos',
            'unidad' => 'kg',
            'minimo' => 6,
            'activo' => '0',
        ])->assertRedirect(route('panel.inventario.index'));

        $producto->refresh();

        $this->assertFalse($producto->activo);
        $this->assertEqualsWithDelta(6, (float) $producto->minimo, self::DELTA);
    }

    #[Test]
    public function registra_entradas_mermas_y_ajustes_desde_el_panel(): void
    {
        $producto = $this->producto('Pepperoni');
        $sucursalId = $this->sucursalId(1);
        $antes = $this->existencia('Pepperoni', $sucursalId);
        $ruta = route('panel.inventario.movimientos', $producto);

        $this->post($ruta, ['sucursal_id' => $sucursalId, 'tipo' => 'entrada', 'cantidad' => 5])
            ->assertRedirect(route('panel.inventario.show', $producto));
        $this->assertEqualsWithDelta($antes + 5, $this->existencia('Pepperoni', $sucursalId), self::DELTA);

        $this->post($ruta, ['sucursal_id' => $sucursalId, 'tipo' => 'merma', 'cantidad' => 2, 'nota' => 'Caducó'])
            ->assertRedirect(route('panel.inventario.show', $producto));
        $this->assertEqualsWithDelta($antes + 3, $this->existencia('Pepperoni', $sucursalId), self::DELTA);

        $this->post($ruta, ['sucursal_id' => $sucursalId, 'tipo' => 'ajuste', 'cantidad' => 3, 'nota' => 'Conteo'])
            ->assertRedirect(route('panel.inventario.show', $producto));
        $this->assertEqualsWithDelta(3, $this->existencia('Pepperoni', $sucursalId), self::DELTA);

        $this->get(route('panel.inventario.show', $producto))->assertOk()->assertSee('Ajuste');
    }

    #[Test]
    public function exige_nota_en_mermas_y_ajustes_y_rechaza_mermas_mayores_al_stock(): void
    {
        $producto = $this->producto('Pepperoni');
        $ruta = route('panel.inventario.movimientos', $producto);
        $sucursalId = $this->sucursalId(1);

        $this->post($ruta, ['sucursal_id' => $sucursalId, 'tipo' => 'merma', 'cantidad' => 1])
            ->assertSessionHasErrors('nota');

        $this->post($ruta, ['sucursal_id' => $sucursalId, 'tipo' => 'ajuste', 'cantidad' => 1])
            ->assertSessionHasErrors('nota');

        $this->post($ruta, ['sucursal_id' => $sucursalId, 'tipo' => 'merma', 'cantidad' => 99999, 'nota' => 'Prueba'])
            ->assertSessionHasErrors('general');
    }

    #[Test]
    public function no_elimina_un_producto_en_uso_pero_si_uno_libre(): void
    {
        $this->delete(route('panel.inventario.destroy', $this->producto('Queso mozzarella')))
            ->assertSessionHasErrors('general');

        $this->assertDatabaseHas('productos', ['nombre' => 'Queso mozzarella']);

        $libre = Producto::create([
            'nombre' => 'Servilletas',
            'tipo' => 'desechables',
            'categoria' => 'Empaque',
            'unidad' => 'pzas',
            'minimo' => 10,
        ]);

        $this->delete(route('panel.inventario.destroy', $libre))->assertRedirect(route('panel.inventario.index'));

        $this->assertDatabaseMissing('productos', ['nombre' => 'Servilletas']);
    }

    #[Test]
    public function filtra_el_inventario_por_tipo_y_busqueda(): void
    {
        $this->get(route('panel.inventario.index', ['tipo' => 'limpieza']))
            ->assertOk()
            ->assertSee('Desengrasante')
            ->assertDontSee('Pepperoni');

        $this->get(route('panel.inventario.index', ['q' => 'Pepperoni']))
            ->assertOk()
            ->assertSee('Pepperoni')
            ->assertDontSee('Desengrasante');
    }

    #[Test]
    public function crea_edita_y_elimina_personal(): void
    {
        $datos = [
            'nombre' => 'Laura Pérez',
            'puesto' => 'Cocina',
            'turno' => 'Matutino',
            'telefono' => '444 111 2222',
            'sucursal_id' => $this->sucursalId(1),
            'activo' => 1,
        ];

        $this->post(route('panel.personal.store'), $datos)->assertRedirect(route('panel.personal.index'));

        $empleado = Empleado::where('nombre', 'Laura Pérez')->firstOrFail();

        $this->assertTrue($empleado->activo);

        $this->put(route('panel.personal.update', $empleado), array_merge($datos, ['turno' => 'Nocturno', 'activo' => 0]))
            ->assertRedirect(route('panel.personal.index'));

        $empleado->refresh();

        $this->assertSame('Nocturno', $empleado->turno);
        $this->assertFalse($empleado->activo);

        $this->delete(route('panel.personal.destroy', $empleado))->assertRedirect(route('panel.personal.index'));

        $this->assertDatabaseMissing('empleados', ['nombre' => 'Laura Pérez']);
    }

    #[Test]
    public function valida_los_datos_del_personal(): void
    {
        $this->post(route('panel.personal.store'), [
            'nombre' => '',
            'puesto' => 'Astronauta',
            'turno' => 'Matutino',
            'telefono' => 'abc',
            'sucursal_id' => 9999,
        ])->assertSessionHasErrors(['nombre', 'puesto', 'telefono', 'sucursal_id']);
    }
}
