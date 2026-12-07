<?php

namespace Tests\Feature;

use App\Enums\RolUsuario;
use App\Models\Empleado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class MenuFilaTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();
    }

    private function administrador(): User
    {
        return User::factory()->create();
    }

    private function cocina(): User
    {
        return User::factory()->conRol(RolUsuario::JefeCocina, $this->sucursalId(1))->create();
    }

    #[Test]
    public function la_tabla_de_personal_ofrece_editar_y_eliminar_en_cada_fila(): void
    {
        Empleado::create([
            'nombre' => 'Carlos Medina',
            'puesto' => 'Cocina',
            'turno' => 'Matutino',
            'telefono' => '444 234 5605',
            'activo' => true,
            'sucursal_id' => $this->sucursalId(1),
        ]);

        $this->actingAs($this->administrador())
            ->get(route('panel.personal.index'))
            ->assertOk()
            ->assertSee('accion-fila', false)
            ->assertSee('>Editar</a>', false)
            ->assertSee('data-confirmar="Se recomienda marcar a Carlos Medina', false)
            ->assertSee('Mantén pulsada una fila', false);
    }

    #[Test]
    public function la_tabla_de_menu_ofrece_editar_deshabilitar_y_eliminar(): void
    {
        $this->actingAs($this->administrador())
            ->get(route('panel.menu.index'))
            ->assertOk()
            ->assertSee('accion-fila', false)
            ->assertSee('>Editar</a>', false)
            ->assertSee('Deshabilitar')
            ->assertSee('data-confirmar="¿Eliminar la pizza Hawaiana?"', false)
            ->assertSee('Mantén pulsada una fila', false);
    }

    #[Test]
    public function cocina_no_recibe_la_accion_eliminar_en_el_menu(): void
    {
        $this->actingAs($this->cocina())
            ->get(route('panel.menu.index'))
            ->assertOk()
            ->assertSee('accion-fila', false)
            ->assertSee('>Editar</a>', false)
            ->assertSee('Deshabilitar')
            ->assertDontSee('data-confirmar="¿Eliminar la pizza', false);
    }

    #[Test]
    public function la_tabla_de_inventario_ofrece_eliminar_solo_al_administrador(): void
    {
        $this->post(route('panel.sucursal'), ['sucursal_id' => $this->sucursalId(1)]);        
        $this->actingAs($this->administrador());
        $this->post(route('panel.sucursal'), ['sucursal_id' => $this->sucursalId(1)]);

        $this->get(route('panel.inventario.index', ['q' => 'Pepperoni']))
            ->assertOk()
            ->assertSee('accion-fila', false)
            ->assertSee('data-confirmar="¿Eliminar Pepperoni en todas las sucursales?"', false)
            ->assertSee('Mantén pulsada una fila', false);
            
        $this->actingAs($this->cocina())
            ->get(route('panel.inventario.index'))
            ->assertOk()
            ->assertSee('accion-fila', false)
            ->assertSee('>Editar</a>', false)
            ->assertDontSee('data-confirmar="¿Eliminar', false);
    }

    #[Test]
    public function las_filas_de_pedidos_no_tienen_menu_porque_tocarlas_abre_el_detalle(): void
    {
        $pedido = $this->crearPedidoEnSucursal($this->sucursalId(1));

        $this->actingAs($this->administrador())
            ->get(route('panel.pedidos.index'))
            ->assertOk()
            ->assertSee('data-url="'.route('panel.pedidos.show', $pedido).'"', false)
            ->assertDontSee('accion-fila', false);
    }
}
