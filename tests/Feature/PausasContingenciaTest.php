<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Enums\RolUsuario;
use App\Models\PausaContingencia;
use App\Models\User;
use App\Services\ServicioConfiguracion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class PausasContingenciaTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->admin = User::factory()->create(['nombre' => 'Admin Prueba']);
    }

    #[Test]
    public function al_pausar_se_guarda_quien_cuando_el_mensaje_y_los_pedidos_cancelados(): void
    {
        $this->crearPedido([$this->composicion('Mexicana')]);
        $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::EnPreparacion);
        $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::EnCamino);

        $this->actingAs($this->admin)
            ->post(route('panel.configuracion.pausar'), ['mensaje' => 'Incendio en cocina'])
            ->assertRedirect(route('panel.configuracion'));

        $pausa = PausaContingencia::firstOrFail();

        $this->assertEquals($this->admin->id, $pausa->user_id);
        $this->assertSame('Incendio en cocina', $pausa->mensaje);
        $this->assertSame(2, $pausa->pedidos_cancelados);
        $this->assertNull($pausa->reanudada_en);
        $this->assertTrue($pausa->estaActiva());
        $this->assertTrue(app(ServicioConfiguracion::class)->pedidosPausados());
    }

    #[Test]
    public function al_reanudar_se_cierra_el_registro_con_quien_reanudo(): void
    {
        $otro = User::factory()->create(['nombre' => 'Otro Admin']);

        $this->actingAs($this->admin)->post(route('panel.configuracion.pausar'));

        $this->actingAs($otro)
            ->post(route('panel.configuracion.reanudar'))
            ->assertRedirect(route('panel.configuracion'));

        $pausa = PausaContingencia::firstOrFail();

        $this->assertNotNull($pausa->reanudada_en);
        $this->assertEquals($otro->id, $pausa->reanudada_por);
        $this->assertFalse($pausa->estaActiva());
        $this->assertFalse(app(ServicioConfiguracion::class)->pedidosPausados());
    }

    #[Test]
    public function pausar_dos_veces_no_duplica_el_registro(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('panel.configuracion.pausar'));
        $this->post(route('panel.configuracion.pausar'))->assertSessionHasErrors('general');

        $this->assertSame(1, PausaContingencia::count());
    }

    #[Test]
    public function reanudar_una_pausa_sin_registro_funciona_igual(): void
    {
        app(ServicioConfiguracion::class)->pausar('Pausa anterior');

        $this->actingAs($this->admin)
            ->post(route('panel.configuracion.reanudar'))
            ->assertRedirect(route('panel.configuracion'));

        $this->assertFalse(app(ServicioConfiguracion::class)->pedidosPausados());
        $this->assertSame(0, PausaContingencia::count());
    }

    #[Test]
    public function varias_pausas_quedan_en_el_historial_y_solo_la_ultima_puede_estar_activa(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('panel.configuracion.pausar'), ['mensaje' => 'Primera']);
        $this->post(route('panel.configuracion.reanudar'));
        $this->post(route('panel.configuracion.pausar'), ['mensaje' => 'Segunda']);

        $this->assertSame(2, PausaContingencia::count());
        $this->assertSame(1, PausaContingencia::whereNull('reanudada_en')->count());
        $this->assertSame('Segunda', PausaContingencia::whereNull('reanudada_en')->value('mensaje'));
    }

    #[Test]
    public function la_duracion_se_formatea_en_minutos_o_en_horas(): void
    {
        $corta = PausaContingencia::create(['user_id' => $this->admin->id]);
        $larga = PausaContingencia::create(['user_id' => $this->admin->id]);
        $exacta = PausaContingencia::create(['user_id' => $this->admin->id]);

        $rangos = [
            [$corta->id, '2026-01-01 10:00:00', '2026-01-01 10:45:00'],
            [$larga->id, '2026-01-01 10:00:00', '2026-01-01 11:30:00'],
            [$exacta->id, '2026-01-01 10:00:00', '2026-01-01 12:00:00'],
        ];

        foreach ($rangos as [$id, $inicio, $fin]) {
            DB::table('pausas_contingencia')->where('id', $id)->update([
                'created_at' => $inicio,
                'reanudada_en' => $fin,
            ]);
        }

        $this->assertSame('45 min', $corta->fresh()->duracion());
        $this->assertSame('1 h 30 min', $larga->fresh()->duracion());
        $this->assertSame('2 h', $exacta->fresh()->duracion());
    }

    #[Test]
    public function incidencias_muestra_el_historial_de_pausas(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('panel.configuracion.pausar'), ['mensaje' => 'Sin gas hoy']);

        $this->get(route('panel.incidencias'))
            ->assertOk()
            ->assertSee('Pausas por contingencia')
            ->assertSee('Sin gas hoy')
            ->assertSee('Admin Prueba')
            ->assertSee('En curso');

        $this->post(route('panel.configuracion.reanudar'));

        $this->get(route('panel.incidencias'))
            ->assertOk()
            ->assertDontSee('En curso');
    }

    #[Test]
    public function sin_pausas_incidencias_lo_indica(): void
    {
        $this->actingAs($this->admin)
            ->get(route('panel.incidencias'))
            ->assertOk()
            ->assertSee('Todavía no se ha pausado el negocio');
    }

    #[Test]
    public function atencion_ve_el_historial_y_caja_no(): void
    {
        PausaContingencia::create(['user_id' => $this->admin->id, 'mensaje' => 'Apagón general']);

        $this->actingAs(User::factory()->conRol(RolUsuario::AtencionCliente)->create())
            ->get(route('panel.incidencias'))
            ->assertOk()
            ->assertSee('Apagón general');

        $this->actingAs(User::factory()->conRol(RolUsuario::Caja, $this->sucursalId(1))->create())
            ->get(route('panel.incidencias'))
            ->assertForbidden();
    }

    #[Test]
    public function el_historial_no_cambia_con_el_selector_de_sucursal(): void
    {
        PausaContingencia::create(['user_id' => $this->admin->id, 'mensaje' => 'Pausa global']);

        $this->actingAs($this->admin)
            ->post(route('panel.sucursal'), ['sucursal_id' => $this->sucursalId(2)]);

        $this->get(route('panel.incidencias'))->assertOk()->assertSee('Pausa global');
    }

    #[Test]
    public function la_configuracion_enlaza_al_historial(): void
    {
        $this->actingAs($this->admin)
            ->get(route('panel.configuracion'))
            ->assertOk()
            ->assertSee('Ver historial de pausas')
            ->assertSee(route('panel.incidencias'), false);
    }

    #[Test]
    public function un_usuario_eliminado_deja_el_registro_con_responsable_de_sistema(): void
    {
        $responsable = User::factory()->create(['nombre' => 'Temporal']);

        PausaContingencia::create(['user_id' => $responsable->id, 'mensaje' => 'Pausa antigua']);

        $responsable->delete();

        $this->actingAs($this->admin)
            ->get(route('panel.incidencias'))
            ->assertOk()
            ->assertSee('Pausa antigua')
            ->assertSee('Sistema');
    }
}
