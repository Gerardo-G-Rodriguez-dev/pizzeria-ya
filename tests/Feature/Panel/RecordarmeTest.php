<?php

namespace Tests\Feature\Panel;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RecordarmeTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function elFormularioMuestraLaCasillaRecordarme(): void
    {
        $this->get(route('panel.ingresar'))
            ->assertOk()
            ->assertSee('name="remember"', false)
            ->assertSee('Recordarme en este equipo');
    }

    #[Test]
    public function conLaCasillaMarcadaSeCreaLaCookieDeSesionLarga(): void
    {
        User::factory()->create(['email' => 'admin@prueba.com']);

        $this->post(route('panel.ingresar.enviar'), [
            'email' => 'admin@prueba.com',
            'password' => 'password',
            'remember' => '1',
        ])
            ->assertRedirect(route('panel.inicio'))
            ->assertCookie(Auth::getRecallerName());

        $this->assertAuthenticated();
    }

    #[Test]
    public function sinLaCasillaNoSeCreaLaCookie(): void
    {
        User::factory()->create(['email' => 'admin@prueba.com']);

        $this->post(route('panel.ingresar.enviar'), [
            'email' => 'admin@prueba.com',
            'password' => 'password',
        ])
            ->assertRedirect(route('panel.inicio'))
            ->assertCookieMissing(Auth::getRecallerName());

        $this->assertAuthenticated();
    }

    #[Test]
    public function elCampoRememberNoSeUsaComoCredencial(): void
    {
        User::factory()->create(['email' => 'admin@prueba.com']);

        $this->post(route('panel.ingresar.enviar'), [
            'email' => 'admin@prueba.com',
            'password' => 'incorrecta',
            'remember' => '1',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}