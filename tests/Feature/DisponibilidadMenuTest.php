<?php

namespace Tests\Feature;

use App\Services\DisponibilidadMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class DisponibilidadMenuTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private DisponibilidadMenu $disponibilidad;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->disponibilidad = app(DisponibilidadMenu::class);
    }

    #[Test]
    public function todas_las_pizzas_estan_disponibles_al_inicio(): void
    {
        $nombres = $this->disponibilidad->pizzasDisponibles()->pluck('nombre')->all();

        $this->assertSame(['Hawaiana', 'Pepperoni', 'Mexicana', 'Dúo', 'Arma la tuya'], $nombres);
    }

    #[Test]
    public function una_pizza_deshabilitada_no_esta_disponible(): void
    {
        $pizza = $this->pizza('Dúo');
        $pizza->update(['disponible' => false]);

        $this->assertFalse($this->disponibilidad->pizzaDisponible($pizza->fresh()));
        $this->assertNotContains('Dúo', $this->disponibilidad->pizzasDisponibles()->pluck('nombre')->all());
    }

    #[Test]
    public function una_pizza_sin_insumos_en_ninguna_sucursal_se_oculta(): void
    {
        $this->agotarProducto('Jamón');

        $nombres = $this->disponibilidad->pizzasDisponibles()->pluck('nombre')->all();

        $this->assertNotContains('Hawaiana', $nombres);
        $this->assertNotContains('Dúo', $nombres);
        $this->assertContains('Pepperoni', $nombres);
        $this->assertContains('Arma la tuya', $nombres);
    }

    #[Test]
    public function basta_que_una_sucursal_tenga_stock_para_que_sea_disponible(): void
    {
        $this->agotarProducto('Jamón', $this->sucursalId(1));
        $this->agotarProducto('Jamón', $this->sucursalId(2));

        $this->assertTrue($this->disponibilidad->pizzaDisponible($this->pizza('Hawaiana')));
    }

    #[Test]
    public function los_articulos_dependen_de_su_stock_y_de_su_bandera(): void
    {
        $refresco = $this->articulo('Refresco 2 L');

        $this->assertTrue($this->disponibilidad->articuloDisponible($refresco));

        $this->agotarProducto('Refresco 2 L');
        $this->assertFalse($this->disponibilidad->articuloDisponible($refresco));

        $this->fijarExistencia('Refresco 2 L', $this->sucursalId(1), 10);
        $this->assertTrue($this->disponibilidad->articuloDisponible($refresco));

        $refresco->update(['activo' => false]);
        $this->assertFalse($this->disponibilidad->articuloDisponible($refresco->fresh()));
    }
}
