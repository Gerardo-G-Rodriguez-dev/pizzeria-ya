<?php

namespace Tests\Feature;

use App\Enums\RolUsuario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class GatesTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private function todosLosPermisos(): array
    {
        return collect(RolUsuario::cases())
            ->flatMap(fn (RolUsuario $rol) => $rol->permisos())
            ->unique()
            ->values()
            ->all();
    }

    #[Test]
    public function cadaPermisoDeLosRolesEstaDefinidoComoGate(): void
    {
        foreach ($this->todosLosPermisos() as $permiso) {
            $this->assertTrue(Gate::has($permiso), "Falta el Gate {$permiso}");
        }
    }

    #[Test]
    public function cadaRolSoloPasaLosGatesDeSuLista(): void
    {
        foreach (RolUsuario::cases() as $rol) {
            $usuario = User::factory()->conRol($rol, 1)->make();

            foreach ($this->todosLosPermisos() as $permiso) {
                $this->assertSame(
                    in_array($permiso, $rol->permisos(), true),
                    Gate::forUser($usuario)->allows($permiso),
                    "{$rol->value} con {$permiso}"
                );
            }
        }
    }

    #[Test]
    public function laDirectivaCanOcultaLosBotonesSegunElRol(): void
    {
        $this->prepararCatalogo();

        $this->actingAs(User::factory()->create())
            ->get(route('panel.menu.index'))
            ->assertOk()
            ->assertSee('+ Agregar pizza');

        $this->actingAs(User::factory()->conRol(RolUsuario::JefeCocina, $this->sucursalId(1))->create())
            ->get(route('panel.menu.index'))
            ->assertOk()
            ->assertDontSee('+ Agregar pizza');
    }

    #[Test]
    public function laDirectivaAnteriorYaNoExiste(): void
    {
        $this->assertArrayNotHasKey('permiso', Blade::getCustomDirectives());
    }

    #[Test]
    public function elMiddlewareAceptaVariosPermisosYRechazaALosInvitados(): void
    {
        $this->prepararCatalogo();

        $this->actingAs(User::factory()->conRol(RolUsuario::AtencionCliente)->create())
            ->get(route('panel.reportes.quejas'))
            ->assertOk();

        $this->actingAs(User::factory()->conRol(RolUsuario::Caja, $this->sucursalId(1))->create())
            ->get(route('panel.reportes.quejas'))
            ->assertForbidden();
    }
}