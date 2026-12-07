<?php

namespace Tests\Feature\Panel;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class AccesoPanelTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();
    }

    private function rutasDelPanel(): array
    {
        return [
            'panel.inicio',
            'panel.pedidos.index',
            'panel.menu.index',
            'panel.menu.create',
            'panel.inventario.index',
            'panel.inventario.create',
            'panel.personal.index',
            'panel.personal.create',
            'panel.configuracion',
        ];
    }

    #[Test]
    public function un_invitado_es_enviado_al_inicio_de_sesion(): void
    {
        foreach ($this->rutasDelPanel() as $ruta) {
            $this->get(route($ruta))->assertRedirect(route('panel.ingresar'));
        }
    }

    #[Test]
    public function muestra_el_formulario_de_inicio_de_sesion(): void
    {
        $this->get(route('panel.ingresar'))
            ->assertOk()
            ->assertSee('Panel administrativo')
            ->assertSee('Acceso exclusivo');
    }

    #[Test]
    public function el_administrador_inicia_sesion(): void
    {
        User::factory()->create(['email' => 'admin@prueba.com']);

        $this->post(route('panel.ingresar.enviar'), ['email' => 'admin@prueba.com', 'password' => 'password'])
            ->assertRedirect(route('panel.inicio'));

        $this->assertAuthenticated();
    }

    #[Test]
    public function rechaza_credenciales_incorrectas(): void
    {
        User::factory()->create(['email' => 'admin@prueba.com']);

        $this->post(route('panel.ingresar.enviar'), ['email' => 'admin@prueba.com', 'password' => 'incorrecta'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function el_administrador_entra_a_todas_las_secciones(): void
    {
        $admin = User::factory()->create();

        foreach ($this->rutasDelPanel() as $ruta) {
            $this->actingAs($admin)->get(route($ruta))->assertOk();
        }
    }

    #[Test]
    public function un_usuario_autenticado_no_ve_el_formulario_de_ingreso(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('panel.ingresar'))
            ->assertRedirect(route('panel.inicio'));
    }

    #[Test]
    public function cierra_la_sesion(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('panel.salir'))
            ->assertRedirect(route('panel.ingresar'));

        $this->assertGuest();
    }

    #[Test]
    public function el_dashboard_muestra_los_datos_del_dia(): void
    {
        $this->crearPedido([$this->composicion('Mexicana')]);

        $this->actingAs(User::factory()->create())
            ->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('Ventas de hoy')
            ->assertSee('$189')
            ->assertSee('Pedidos recientes')
            ->assertSee('Stock bajo');
    }
}
