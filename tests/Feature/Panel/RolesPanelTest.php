<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoPedido;
use App\Enums\OrigenPedido;
use App\Enums\RolUsuario;
use App\Enums\TipoPedido;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Tamano;
use App\Models\User;
use Database\Seeders\UsuarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class RolesPanelTest extends TestCase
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

    private function datosPedidoManual(array $reemplazos = []): array
    {
        return array_merge([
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
            'articulos' => [[
                'articulo_id' => $this->articulo('Refresco 2 L')->id,
                'cantidad' => 1,
            ]],
        ], $reemplazos);
    }

    #[Test]
    public function un_rol_con_sucursal_obligatoria_sin_sucursal_no_puede_iniciar_sesion(): void
    {
        User::factory()->conRol(RolUsuario::Caja)->create(['email' => 'caja@prueba.com']);

        $this->post(route('panel.ingresar.enviar'), ['email' => 'caja@prueba.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function los_roles_con_sucursal_y_los_compartidos_pueden_iniciar_sesion(): void
    {
        User::factory()->conRol(RolUsuario::Caja, $this->sucursalId(1))->create(['email' => 'caja@prueba.com']);
        User::factory()->conRol(RolUsuario::AtencionCliente)->create(['email' => 'atencion@prueba.com']);

        $this->post(route('panel.ingresar.enviar'), ['email' => 'caja@prueba.com', 'password' => 'password'])
            ->assertRedirect(route('panel.inicio'));

        $this->post(route('panel.salir'));

        $this->post(route('panel.ingresar.enviar'), ['email' => 'atencion@prueba.com', 'password' => 'password'])
            ->assertRedirect(route('panel.inicio'));
    }

    #[Test]
    public function el_seeder_crea_una_cuenta_por_rol_y_sucursal(): void
    {
        $this->seed(UsuarioSeeder::class);

        $this->assertSame(11, User::count());
        $this->assertSame(3, User::where('rol', 'caja')->whereNotNull('sucursal_id')->count());
        $this->assertSame(1, User::where('rol', 'atencion_cliente')->whereNull('sucursal_id')->count());

        $this->post(route('panel.ingresar.enviar'), ['email' => 'caja1@correo.com', 'password' => 'ContrasenaDePrueba123'])
            ->assertRedirect(route('panel.inicio'));
    }

    #[Test]
    public function recursos_humanos_solo_entra_a_personal_y_al_tablero(): void
    {
        $this->actingAs($this->usuario(RolUsuario::RecursosHumanos, 1));

        foreach (['panel.inicio', 'panel.personal.index', 'panel.personal.create'] as $ruta) {
            $this->get(route($ruta))->assertOk();
        }

        foreach (['panel.pedidos.index', 'panel.menu.index', 'panel.inventario.index', 'panel.configuracion'] as $ruta) {
            $this->get(route($ruta))->assertForbidden();
        }
    }

    #[Test]
    public function el_menu_lateral_solo_muestra_los_modulos_permitidos(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Caja, 1))
            ->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee(route('panel.pedidos.index'), false)
            ->assertDontSee(route('panel.inventario.index'), false)
            ->assertDontSee(route('panel.personal.index'), false)
            ->assertDontSee(route('panel.configuracion'), false);
    }

    #[Test]
    public function cada_rol_ve_su_propio_dashboard(): void
    {
        $esperados = [
            [RolUsuario::Caja, 1, 'Recibidos'],
            [RolUsuario::JefeCocina, 1, 'Por preparar'],
            [RolUsuario::AtencionCliente, null, 'Entregados hoy'],
            [RolUsuario::RecursosHumanos, 1, 'Empleados activos'],
            [RolUsuario::Administrador, null, 'Ventas de hoy'],
        ];

        foreach ($esperados as [$rol, $sucursal, $texto]) {
            $this->actingAs($this->usuario($rol, $sucursal))
                ->get(route('panel.inicio'))
                ->assertOk()
                ->assertSee($texto);
        }
    }

    #[Test]
    public function atencion_al_cliente_solo_lee_pedidos(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente));

        $this->get(route('panel.pedidos.index'))->assertOk();
        $this->get(route('panel.pedidos.show', $pedido))->assertOk();

        $this->get(route('panel.pedidos.create'))->assertForbidden();
        $this->post(route('panel.pedidos.estado', $pedido), ['estado' => 'en_preparacion'])->assertForbidden();        
        $this->postJson(route('panel.pedidos.cotizar'), [])->assertForbidden();

        $this->assertSame(EstadoPedido::Recibido, $pedido->fresh()->estado);
    }

    #[Test]
    public function caja_solo_ve_los_pedidos_de_su_sucursal(): void
    {
        $propio = $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Propio']);
        $ajeno = $this->crearPedidoEnSucursal($this->sucursalId(2), ['nombre_cliente' => 'Cliente Ajeno']);

        $this->actingAs($this->usuario(RolUsuario::Caja, 1));

        $this->get(route('panel.pedidos.index'))
            ->assertOk()
            ->assertSee('Cliente Propio')
            ->assertDontSee('Cliente Ajeno');

        $this->get(route('panel.pedidos.show', $propio))->assertOk();
        $this->get(route('panel.pedidos.show', $ajeno))->assertForbidden();
    }

    #[Test]
    public function caja_marca_entregado_pero_no_en_preparacion_y_puede_cancelar(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->actingAs($this->usuario(RolUsuario::Caja, 1));

        $this->post(route('panel.pedidos.estado', $pedido), ['estado' => 'en_preparacion'])->assertForbidden();

        $this->avanzarPedido($pedido, EstadoPedido::EnPreparacion);

        $this->post(route('panel.pedidos.estado', $pedido), ['estado' => 'entregado'])
            ->assertRedirect(route('panel.pedidos.show', $pedido));

        $this->assertSame(EstadoPedido::Entregado, $pedido->fresh()->estado);

        $otro = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->post(route('panel.pedidos.cancelar', $otro), ['motivo' => 'solicitado_por_cliente'])
            ->assertRedirect(route('panel.pedidos.show', $otro));

        $this->assertSame(EstadoPedido::Cancelado, $otro->fresh()->estado);
    }

    #[Test]
    public function cocina_solo_ve_pedidos_por_preparar_y_solo_marca_en_preparacion(): void
    {
        $recibido = $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Recibido']);
        $entregado = $this->avanzarPedido(
            $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Entregado']),
            EstadoPedido::Entregado
        );

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1));

        $this->get(route('panel.pedidos.index'))
            ->assertOk()
            ->assertSee('Cliente Recibido')
            ->assertDontSee('Cliente Entregado');

        $this->get(route('panel.pedidos.show', $entregado))->assertForbidden();

        $this->post(route('panel.pedidos.estado', $recibido), ['estado' => 'en_preparacion'])
            ->assertRedirect(route('panel.pedidos.show', $recibido));

        $this->assertSame(EstadoPedido::EnPreparacion, $recibido->fresh()->estado);

        $this->post(route('panel.pedidos.estado', $recibido), ['estado' => 'entregado'])->assertForbidden();
        $this->post(route('panel.pedidos.cancelar', $recibido), ['motivo' => 'solicitado_por_cliente'])->assertForbidden();
    }

    #[Test]
    public function cocina_edita_y_deshabilita_pizzas_pero_no_las_crea_ni_elimina(): void
    {
        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1));

        $hawaiana = $this->pizza('Hawaiana');
        $duo = $this->pizza('Dúo');

        $this->get(route('panel.menu.index'))->assertOk();
        $this->get(route('panel.menu.edit', $hawaiana))->assertOk();
        $this->get(route('panel.menu.create'))->assertForbidden();
        $this->delete(route('panel.menu.destroy', $duo))->assertForbidden();

        $this->post(route('panel.menu.disponibilidad', $duo))->assertRedirect(route('panel.menu.index'));
        $this->assertFalse($duo->fresh()->disponible);

        $this->put(route('panel.menu.update', $hawaiana), [
            'nombre' => 'Hawaiana',
            'categoria' => 'Clásica',
            'ingredientes' => [$this->ingrediente('Jamón')->id, $this->ingrediente('Piña')->id],
        ])->assertRedirect(route('panel.menu.index'));
    }

    #[Test]
    public function cocina_solo_mueve_el_inventario_de_su_sucursal_y_no_elimina_productos(): void
    {
        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1));

        $producto = $this->producto('Pepperoni');
        $propia = $this->sucursalId(1);
        $ajena = $this->sucursalId(2);
        $antesAjena = $this->existencia('Pepperoni', $ajena);

        $this->get(route('panel.inventario.index'))->assertOk();
        $this->get(route('panel.inventario.show', $producto))->assertOk();

        $this->post(route('panel.inventario.movimientos', $producto), [
            'sucursal_id' => $ajena,
            'tipo' => 'entrada',
            'cantidad' => 5,
        ])->assertForbidden();

        $this->assertEqualsWithDelta($antesAjena, $this->existencia('Pepperoni', $ajena), self::DELTA);

        $antesPropia = $this->existencia('Pepperoni', $propia);

        $this->post(route('panel.inventario.movimientos', $producto), [
            'sucursal_id' => $propia,
            'tipo' => 'entrada',
            'cantidad' => 5,
        ])->assertRedirect(route('panel.inventario.show', $producto));

        $this->assertEqualsWithDelta($antesPropia + 5, $this->existencia('Pepperoni', $propia), self::DELTA);

        $this->delete(route('panel.inventario.destroy', $producto))->assertForbidden();
        $this->get(route('panel.configuracion'))->assertForbidden();
    }

    #[Test]
    public function recursos_humanos_no_toca_empleados_de_otra_sucursal_y_su_nuevo_personal_queda_en_la_suya(): void
    {
        $ajeno = Empleado::create([
            'nombre' => 'Empleado Ajeno',
            'puesto' => 'Cocina',
            'turno' => 'Matutino',
            'telefono' => '444 111 2222',
            'activo' => true,
            'sucursal_id' => $this->sucursalId(2),
        ]);

        $this->actingAs($this->usuario(RolUsuario::RecursosHumanos, 1));

        $this->get(route('panel.personal.edit', $ajeno))->assertForbidden();
        $this->delete(route('panel.personal.destroy', $ajeno))->assertForbidden();
        $this->assertDatabaseHas('empleados', ['nombre' => 'Empleado Ajeno']);

        $this->post(route('panel.personal.store'), [
            'nombre' => 'Empleado Nuevo',
            'puesto' => 'Caja',
            'turno' => 'Vespertino',
            'telefono' => '444 333 4444',
            'sucursal_id' => $this->sucursalId(2),
            'activo' => 1,
        ])->assertRedirect(route('panel.personal.index'));

        $this->assertDatabaseHas('empleados', [
            'nombre' => 'Empleado Nuevo',
            'sucursal_id' => $this->sucursalId(1),
        ]);
    }

    #[Test]
    public function caja_crea_un_pedido_telefonico_siempre_en_su_sucursal(): void
    {
        $caja = $this->usuario(RolUsuario::Caja, 2);

        $this->actingAs($caja);

        $this->get(route('panel.pedidos.create'))->assertOk()->assertSee('Agregar pedido');

        $this->post(route('panel.pedidos.store'), $this->datosPedidoManual())->assertRedirect();

        $pedido = Pedido::firstOrFail();

        $this->assertSame($this->sucursalId(2), $pedido->sucursal_id);
        $this->assertSame(OrigenPedido::Telefono, $pedido->origen);
        $this->assertSame(TipoPedido::Domicilio, $pedido->tipo);
        $this->assertSame(244, $pedido->total);
        $this->assertEquals($caja->id, $pedido->historial()->first()->user_id);
    }

    #[Test]
    public function un_pedido_de_mostrador_siempre_es_para_recoger(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $this->post(route('panel.pedidos.store'), $this->datosPedidoManual([
            'origen' => 'mostrador',
            'tipo' => 'domicilio',
            'direccion' => '',
            'sucursal_id' => $this->sucursalId(3),
        ]))->assertRedirect();

        $pedido = Pedido::firstOrFail();

        $this->assertSame(OrigenPedido::Mostrador, $pedido->origen);
        $this->assertSame(TipoPedido::Recoger, $pedido->tipo);
        $this->assertSame($this->sucursalId(3), $pedido->sucursal_id);
        $this->assertSame(0, $pedido->costo_envio);
        $this->assertSame(214, $pedido->total);
    }

    #[Test]
    public function el_administrador_puede_dejar_que_la_sucursal_se_asigne_sola(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $this->post(route('panel.pedidos.store'), $this->datosPedidoManual())->assertRedirect();

        $this->assertSame($this->sucursalId(1), Pedido::firstOrFail()->sucursal_id);
    }

    #[Test]
    public function rechaza_un_pedido_sin_productos_y_uno_para_recoger_sin_sucursal(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $this->post(route('panel.pedidos.store'), $this->datosPedidoManual(['pizzas' => [], 'articulos' => []]))
            ->assertSessionHasErrors('general');

        $this->post(route('panel.pedidos.store'), $this->datosPedidoManual(['origen' => 'mostrador']))
            ->assertSessionHasErrors('general');

        $this->post(route('panel.pedidos.store'), $this->datosPedidoManual(['telefono' => 'abc']))
            ->assertSessionHasErrors('telefono');

        $this->assertSame(0, Pedido::count());
    }

    #[Test]
    public function la_cotizacion_usa_las_reglas_del_servidor(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Caja, 1));

        $mediana = Tamano::where('nombre', 'Mediana')->value('id');

        $this->postJson(route('panel.pedidos.cotizar'), [
            'tipo' => 'domicilio',
            'pizzas' => [['pizza_id' => $this->pizza('Mexicana')->id, 'tamano_id' => $mediana, 'cantidad' => 1]],
        ])->assertOk()->assertJson([
            'subtotal' => 159,
            'costo_envio' => 30,
            'total' => 189,
            'cumple_minimo' => true,
        ]);

        $this->postJson(route('panel.pedidos.cotizar'), [
            'tipo' => 'domicilio',
            'articulos' => [['articulo_id' => $this->articulo('Refresco 2 L')->id, 'cantidad' => 1]],
        ])->assertOk()->assertJson(['subtotal' => 55, 'cumple_minimo' => false]);        

        $this->postJson(route('panel.pedidos.cotizar'), [
            'tipo' => 'recoger',
            'pizzas' => [['pizza_id' => $this->pizza('Hawaiana')->id, 'tamano_id' => $mediana, 'cantidad' => 1]],
        ])->assertOk()->assertJson(['costo_envio' => 0, 'cumple_minimo' => true]);
    }
    

}
