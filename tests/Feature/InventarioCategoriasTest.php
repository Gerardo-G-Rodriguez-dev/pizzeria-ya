<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;
use App\Models\Existencia;

class InventarioCategoriasTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->actingAs(User::factory()->create());
    }

    #[Test]
    public function la_pagina_muestra_una_pestana_por_tipo_con_su_contador(): void
    {
        $this->get(route('panel.inventario.index'))
            ->assertOk()
            ->assertSee('pestanas-tipo', false)
            ->assertSee('Desechables y empaque')
            ->assertSee('Limpieza')
            ->assertSee('Bebidas')
            ->assertViewHas('resumenTipos', fn (array $resumen) => $resumen['todos']['productos'] === 29
                && $resumen['ingredientes']['productos'] === 21
                && $resumen['desechables']['productos'] === 3
                && $resumen['bebidas']['productos'] === 3
                && $resumen['limpieza']['productos'] === 2);
    }

    

    #[Test]
    public function el_selector_de_sucursal_cambia_los_contadores(): void
    {
        Existencia::query()->update(['cantidad' => 9999]);
        $this->fijarExistencia('Queso mozzarella', $this->sucursalId(1), 1);

        $this->post(route('panel.sucursal'), ['sucursal_id' => $this->sucursalId(2)]);

        $this->get(route('panel.inventario.index'))
            ->assertOk()
            ->assertViewHas('resumenTipos', fn (array $resumen) => $resumen['todos']['bajos'] === 0);

        $this->post(route('panel.sucursal'), ['sucursal_id' => '']);

        $this->get(route('panel.inventario.index'))
            ->assertOk()
            ->assertViewHas('resumenTipos', fn (array $resumen) => $resumen['todos']['bajos'] === 1)
            ->assertSee('1 bajos');
    }

    #[Test]
    public function filtra_por_tipo_y_por_categoria_dentro_del_tipo(): void
    {
        $this->get(route('panel.inventario.index', ['tipo' => 'ingredientes', 'categoria' => 'Embutidos']))
            ->assertOk()
            ->assertSee('Pepperoni')
            ->assertSee('Tocino')
            ->assertDontSee('Queso mozzarella')
            ->assertDontSee('Desengrasante')
            ->assertSee('fila-categoria', false);
    }

    #[Test]
    public function las_categorias_del_selector_solo_son_las_del_tipo_elegido(): void
    {
        $this->get(route('panel.inventario.index', ['tipo' => 'ingredientes']))
            ->assertOk()
            ->assertViewHas('categorias', fn ($categorias) => $categorias->contains('Embutidos')
                && ! $categorias->contains('Limpieza'));
    }

    

    #[Test]
    public function agrupa_las_filas_por_categoria_y_mantiene_la_busqueda(): void
    {
        $this->get(route('panel.inventario.index', ['tipo' => 'limpieza']))
            ->assertOk()
            ->assertSee('Desengrasante')
            ->assertSee('Bolsas de basura')
            ->assertDontSee('Pepperoni')
            ->assertViewHas('grupos', fn ($grupos) => $grupos->count() === 1);

        $this->get(route('panel.inventario.index', ['q' => 'Pepperoni']))
            ->assertOk()
            ->assertSee('Pepperoni')
            ->assertDontSee('Desengrasante');
    }

    #[Test]
    public function los_contadores_de_bajos_se_agrupan_por_tipo(): void
    {
        Existencia::query()->update(['cantidad' => 9999]);

        $this->fijarExistencia('Queso mozzarella', $this->sucursalId(1), 1);
        $this->fijarExistencia('Caja grande', $this->sucursalId(2), 5);

        $this->get(route('panel.inventario.index'))
            ->assertOk()
            ->assertSee('2 bajos')
            ->assertSee('1 bajos')
            ->assertViewHas('resumenTipos', fn (array $resumen) => $resumen['todos']['bajos'] === 2
                && $resumen['ingredientes']['bajos'] === 1
                && $resumen['desechables']['bajos'] === 1
                && $resumen['limpieza']['bajos'] === 0);
    }

    #[Test]
    public function ignora_una_categoria_inexistente_o_que_no_pertenece_al_tipo(): void
    {
        $this->get(route('panel.inventario.index', ['tipo' => 'ingredientes', 'categoria' => 'Inventada', 'q' => 'Pepperoni']))
            ->assertOk()
            ->assertSee('Pepperoni');

        $this->get(route('panel.inventario.index', ['tipo' => 'limpieza', 'categoria' => 'Inventada']))
            ->assertOk()
            ->assertSee('Desengrasante')
            ->assertSee('Bolsas de basura');

        $this->get(route('panel.inventario.index', ['tipo' => 'limpieza', 'categoria' => 'Embutidos']))
            ->assertOk()
            ->assertSee('Desengrasante')
            ->assertDontSee('Pepperoni');
    }

    #[Test]
    public function la_busqueda_se_conserva_al_cambiar_de_pestana(): void
    {
        $this->get(route('panel.inventario.index', ['q' => 'Queso']))
            ->assertOk()
            ->assertSee(e(route('panel.inventario.index', ['tipo' => 'limpieza', 'q' => 'Queso'])), false);
    }    
}
