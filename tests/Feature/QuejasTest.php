<?php

namespace Tests\Feature;

use App\Enums\EstadoQueja;
use App\Enums\RolUsuario;
use App\Enums\TipoQueja;
use App\Exceptions\QuejaInvalidaException;
use App\Models\Pedido;
use App\Models\Queja;
use App\Models\User;
use App\Services\ServicioCancelaciones;
use App\Services\ServicioQuejas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class QuejasTest extends TestCase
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

    private function datosQueja(string $pedido, array $reemplazos = []): array
    {
        return array_merge([
            'pedido' => $pedido,
            'tipo' => 'calidad_comida',
            'descripcion' => 'La pizza llegó fría y con poco queso.',
        ], $reemplazos);
    }

    private function registrarQueja(Pedido $pedido, TipoQueja $tipo = TipoQueja::CalidadComida): Queja
    {
        return app(ServicioQuejas::class)->registrar($pedido, User::factory()->create(), [
            'tipo' => $tipo->value,
            'descripcion' => 'Descripción de prueba de la queja.',
        ]);
    }

    #[Test]
    public function el_estado_siguiente_de_cada_queja_es_el_esperado(): void
    {
        $this->assertSame([EstadoQueja::EnSeguimiento, EstadoQueja::Resuelta], EstadoQueja::Abierta->siguientes());
        $this->assertSame([EstadoQueja::Resuelta], EstadoQueja::EnSeguimiento->siguientes());
        $this->assertSame([EstadoQueja::EnSeguimiento], EstadoQueja::Resuelta->siguientes());
    }

    #[Test]
    public function atencion_registra_una_queja_por_numero_y_por_codigo(): void
    {
        $atencion = $this->usuario(RolUsuario::AtencionCliente);
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(2));

        $this->actingAs($atencion)->get(route('panel.quejas.create'))->assertOk();

        $this->post(route('panel.quejas.store'), $this->datosQueja('#'.$pedido->id, [
            'comentario_repartidor' => 'El cliente no contestó.',
        ]))->assertRedirect();

        $queja = Queja::firstOrFail();

        $this->assertSame($pedido->id, $queja->pedido_id);
        $this->assertSame($pedido->sucursal_id, $queja->sucursal_id);
        $this->assertSame(EstadoQueja::Abierta, $queja->estado);
        $this->assertSame(TipoQueja::CalidadComida, $queja->tipo);
        $this->assertSame('El cliente no contestó.', $queja->comentario_repartidor);
        $this->assertEquals($atencion->id, $queja->user_id);
        $this->assertSame(1, $queja->notas()->where('es_sistema', true)->count());

        $this->post(route('panel.quejas.store'), $this->datosQueja(strtolower($pedido->codigo_seguimiento), [
            'tipo' => 'tiempos_entrega',
        ]))->assertRedirect();

        $this->assertSame(2, Queja::count());
    }

    #[Test]
    public function rechaza_un_pedido_inexistente_y_una_descripcion_corta(): void
    {
        $this->actingAs($this->usuario(RolUsuario::AtencionCliente));

        $this->post(route('panel.quejas.store'), $this->datosQueja('99999'))->assertSessionHasErrors('pedido');
        $this->post(route('panel.quejas.store'), $this->datosQueja('PY-NOEXISTE'))->assertSessionHasErrors('pedido');

        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->post(route('panel.quejas.store'), $this->datosQueja((string) $pedido->id, ['descripcion' => 'Mala']))
            ->assertSessionHasErrors('descripcion');

        $this->post(route('panel.quejas.store'), $this->datosQueja((string) $pedido->id, ['tipo' => 'invento']))
            ->assertSessionHasErrors('tipo');

        $this->assertSame(0, Queja::count());
    }

    #[Test]
    public function caja_solo_registra_quejas_de_pedidos_de_su_sucursal(): void
    {
        $ajeno = $this->crearPedidoEnSucursal($this->sucursalId(2));
        $propio = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->actingAs($this->usuario(RolUsuario::Caja, 1));

        $this->post(route('panel.quejas.store'), $this->datosQueja((string) $ajeno->id))
            ->assertSessionHasErrors('pedido');

        $this->assertSame(0, Queja::count());

        $this->post(route('panel.quejas.store'), $this->datosQueja((string) $propio->id))->assertRedirect();

        $this->assertSame(1, Queja::count());
    }

    #[Test]
    public function caja_ve_sus_quejas_pero_no_las_gestiona(): void
    {
        $propia = $this->registrarQueja($this->crearPedidoEnSucursal($this->sucursalId(1)));
        $ajena = $this->registrarQueja($this->crearPedidoEnSucursal($this->sucursalId(2)));

        $this->actingAs($this->usuario(RolUsuario::Caja, 1));

        $this->get(route('panel.quejas.index'))->assertOk()->assertSee('#'.$propia->id);
        $this->get(route('panel.quejas.show', $propia))->assertOk()->assertDontSee('Cambiar estado');
        $this->get(route('panel.quejas.show', $ajena))->assertForbidden();

        $this->post(route('panel.quejas.estado', $propia), ['estado' => 'en_seguimiento'])->assertForbidden();
        $this->post(route('panel.quejas.notas', $propia), ['texto' => 'Nota'])->assertForbidden();
    }

    #[Test]
    public function cocina_no_tiene_acceso_a_quejas(): void
    {
        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1));

        $this->get(route('panel.quejas.index'))->assertForbidden();
        $this->get(route('panel.quejas.create'))->assertForbidden();
        $this->get(route('panel.incidencias'))->assertForbidden();
    }

    #[Test]
    public function recursos_humanos_solo_ve_quejas_de_conducta_de_su_sucursal_en_solo_lectura(): void
    {
        $conducta = $this->registrarQueja($this->crearPedidoEnSucursal($this->sucursalId(1)), TipoQueja::ConductaPersonal);
        $calidad = $this->registrarQueja($this->crearPedidoEnSucursal($this->sucursalId(1)), TipoQueja::CalidadComida);
        $otraSucursal = $this->registrarQueja($this->crearPedidoEnSucursal($this->sucursalId(2)), TipoQueja::ConductaPersonal);

        $this->actingAs($this->usuario(RolUsuario::RecursosHumanos, 1));

        $this->get(route('panel.quejas.index'))
            ->assertOk()
            ->assertSee(route('panel.quejas.show', $conducta), false)
            ->assertDontSee(route('panel.quejas.show', $calidad), false)
            ->assertDontSee(route('panel.quejas.show', $otraSucursal), false);

        $this->get(route('panel.quejas.show', $conducta))->assertOk();
        $this->get(route('panel.quejas.show', $calidad))->assertForbidden();
        $this->get(route('panel.quejas.show', $otraSucursal))->assertForbidden();

        $this->get(route('panel.quejas.create'))->assertForbidden();
        $this->post(route('panel.quejas.notas', $conducta), ['texto' => 'Nota'])->assertForbidden();
        $this->post(route('panel.quejas.estado', $conducta), ['estado' => 'en_seguimiento'])->assertForbidden();
    }

    #[Test]
    public function la_descripcion_original_no_se_puede_modificar(): void
    {
        $queja = $this->registrarQueja($this->crearPedidoEnSucursal($this->sucursalId(1)));

        $this->expectException(LogicException::class);

        $queja->update(['descripcion' => 'Texto cambiado']);
    }

    #[Test]
    public function los_errores_se_corrigen_con_notas_y_la_descripcion_queda_intacta(): void
    {
        $queja = $this->registrarQueja($this->crearPedidoEnSucursal($this->sucursalId(1)));
        $descripcion = $queja->descripcion;

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente));

        $this->post(route('panel.quejas.notas', $queja), ['texto' => 'Corrección: el tipo correcto era tiempos de entrega.'])
            ->assertRedirect(route('panel.quejas.show', $queja));

        $this->post(route('panel.quejas.notas', $queja), ['texto' => ''])->assertSessionHasErrors('texto');

        $this->assertSame($descripcion, $queja->fresh()->descripcion);
        $this->assertSame(1, $queja->notas()->where('es_sistema', false)->count());

        $this->get(route('panel.quejas.show', $queja))->assertOk()->assertSee('Corrección: el tipo correcto');
    }

    #[Test]
    public function el_flujo_de_estados_exige_la_solucion_al_resolver_y_permite_reabrir(): void
    {
        $queja = $this->registrarQueja($this->crearPedidoEnSucursal($this->sucursalId(1)));

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente));

        $this->post(route('panel.quejas.estado', $queja), ['estado' => 'en_seguimiento'])
            ->assertRedirect(route('panel.quejas.show', $queja));

        $this->assertSame(EstadoQueja::EnSeguimiento, $queja->fresh()->estado);

        $this->post(route('panel.quejas.estado', $queja), ['estado' => 'resuelta'])
            ->assertSessionHasErrors('solucion');

        $this->assertSame(EstadoQueja::EnSeguimiento, $queja->fresh()->estado);

        $this->post(route('panel.quejas.estado', $queja), ['estado' => 'resuelta', 'solucion' => 'Se reembolsó la pizza.'])
            ->assertRedirect(route('panel.quejas.show', $queja));

        $queja->refresh();

        $this->assertSame(EstadoQueja::Resuelta, $queja->estado);
        $this->assertSame('Se reembolsó la pizza.', $queja->solucion);
        $this->assertNotNull($queja->resuelta_en);

        $this->post(route('panel.quejas.estado', $queja), ['estado' => 'en_seguimiento'])
            ->assertRedirect(route('panel.quejas.show', $queja));

        $queja->refresh();

        $this->assertSame(EstadoQueja::EnSeguimiento, $queja->estado);
        $this->assertNull($queja->resuelta_en);
        $this->assertSame('Se reembolsó la pizza.', $queja->solucion);
    }

    #[Test]
    public function no_permite_un_cambio_de_estado_invalido(): void
    {
        $queja = $this->registrarQueja($this->crearPedidoEnSucursal($this->sucursalId(1)));
        $atencion = $this->usuario(RolUsuario::AtencionCliente);

        app(ServicioQuejas::class)->cambiarEstado($queja, EstadoQueja::Resuelta, $atencion, 'Solucionado.');

        $this->actingAs($atencion)
            ->post(route('panel.quejas.estado', $queja), ['estado' => 'resuelta', 'solucion' => 'Otra vez'])
            ->assertSessionHasErrors('general');

        $this->expectException(QuejaInvalidaException::class);

        app(ServicioQuejas::class)->cambiarEstado($queja->fresh(), EstadoQueja::Resuelta, $atencion, 'Otra vez');
    }

    #[Test]
    public function el_resumen_cuenta_por_estado_y_por_tipo_y_el_filtro_funciona(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));
        $atencion = $this->usuario(RolUsuario::AtencionCliente);
        $servicio = app(ServicioQuejas::class);

        $primera = $this->registrarQueja($pedido, TipoQueja::CalidadComida);
        $this->registrarQueja($pedido, TipoQueja::TiemposEntrega);
        $servicio->cambiarEstado($primera, EstadoQueja::Resuelta, $atencion, 'Listo');

        $resumen = $servicio->resumen($atencion, null);

        $this->assertSame(1, $resumen['por_estado']['resuelta']);
        $this->assertSame(1, $resumen['por_estado']['abierta']);
        $this->assertSame(1, $resumen['sin_resolver']);
        $this->assertSame(1, $resumen['por_tipo']['tiempos_entrega']);

        $this->actingAs($atencion)
            ->get(route('panel.quejas.index', ['estado' => 'resuelta']))
            ->assertOk()
            ->assertSee(route('panel.quejas.show', $primera), false);
    }

    #[Test]
    public function el_detalle_del_pedido_lista_las_quejas_y_ofrece_registrar_otra(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));
        $queja = $this->registrarQueja($pedido);

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente))
            ->get(route('panel.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('Quejas relacionadas')
            ->assertSee(route('panel.quejas.show', $queja), false)
            ->assertSee(route('panel.quejas.create', ['pedido' => $pedido->id]), false);
    }

    #[Test]
    public function el_formulario_trae_el_pedido_sugerido_desde_el_detalle(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->actingAs($this->usuario(RolUsuario::Caja, 1))
            ->get(route('panel.quejas.create', ['pedido' => $pedido->id]))
            ->assertOk()
            ->assertSee('value="'.$pedido->id.'"', false);
    }

    #[Test]
    public function incidencias_lista_las_cancelaciones_con_su_motivo(): void
    {
        $cancelado = $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Cancelado']);
        $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Activo']);

        app(ServicioCancelaciones::class)->cancelarPorCliente($cancelado);

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente))
            ->get(route('panel.incidencias'))
            ->assertOk()
            ->assertSee('Cliente Cancelado')
            ->assertSee('Solicitado por el cliente')
            ->assertDontSee('Cliente Activo');

        $this->get(route('panel.incidencias', ['motivo' => 'contingencia']))
            ->assertOk()
            ->assertDontSee('Cliente Cancelado');

        $this->actingAs($this->usuario(RolUsuario::Caja, 1))
            ->get(route('panel.incidencias'))
            ->assertForbidden();
    }

    #[Test]
    public function los_dashboards_muestran_las_quejas_sin_resolver(): void
    {
        $this->registrarQueja($this->crearPedidoEnSucursal($this->sucursalId(1)), TipoQueja::ConductaPersonal);

        $this->actingAs($this->usuario(RolUsuario::Administrador))
            ->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('Quejas sin resolver');

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente))
            ->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('Quejas sin resolver');

        $this->actingAs($this->usuario(RolUsuario::RecursosHumanos, 1))
            ->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('Quejas de conducta sin resolver');
    }

    #[Test]
    public function el_menu_lateral_muestra_quejas_solo_a_quien_corresponde(): void
    {
        $this->actingAs($this->usuario(RolUsuario::AtencionCliente))
            ->get(route('panel.inicio'))
            ->assertSee(route('panel.quejas.index'), false)
            ->assertSee(route('panel.incidencias'), false);

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1))
            ->get(route('panel.inicio'))
            ->assertDontSee(route('panel.quejas.index'), false)
            ->assertDontSee(route('panel.incidencias'), false);

        $this->actingAs($this->usuario(RolUsuario::Caja, 1))
            ->get(route('panel.inicio'))
            ->assertSee(route('panel.quejas.index'), false)
            ->assertDontSee(route('panel.incidencias'), false);
    }
}
