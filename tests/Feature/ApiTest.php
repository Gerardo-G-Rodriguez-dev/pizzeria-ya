<?php

namespace Tests\Feature;

use App\Models\Ingrediente;
use App\Models\Pizza;
use App\Models\Tamano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();
    }

    #[Test]
    public function laListaDePizzasTraePreciosCalculadosEnElServidor(): void
    {
        $respuesta = $this->getJson(route('api.v1.pizzas'))
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonCount(2, 'data.0.ingredientes')
            ->assertJsonPath('data.0.imagen', asset('img/pizzas/hawaiana.jpg'))
            ->assertJsonStructure([
                'data' => ['*' => ['id', 'nombre', 'descripcion', 'categoria', 'etiquetas', 'imagen', 'precio', 'ingredientes']],
            ]);

        $precios = collect($respuesta->json('data'))->pluck('precio', 'nombre')->all();

        $this->assertSame(
            ['Hawaiana' => 149, 'Pepperoni' => 134, 'Mexicana' => 159, 'Dúo' => 149, 'Arma la tuya' => 119],
            $precios
        );
    }

    #[Test]
    public function laApiOcultaLasPizzasDeshabilitadasOSinInsumos(): void
    {
        Pizza::where('nombre', 'Dúo')->update(['disponible' => false]);
        $this->agotarProducto('Jamón');

        $nombres = collect($this->getJson(route('api.v1.pizzas'))->assertOk()->json('data'))
            ->pluck('nombre')
            ->all();

        $this->assertSame(['Pepperoni', 'Mexicana', 'Arma la tuya'], $nombres);
    }

    #[Test]
    public function losIngredientesSonLosActivosOrdenadosPorNombre(): void
    {
        $this->getJson(route('api.v1.ingredientes'))
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.nombre', 'Aceitunas')
            ->assertJsonStructure(['data' => ['*' => ['id', 'nombre', 'precio']]]);

        Ingrediente::where('nombre', 'Tocino')->update(['activo' => false]);

        $nombres = collect($this->getJson(route('api.v1.ingredientes'))->assertOk()->json('data'))
            ->pluck('nombre')
            ->all();

        $this->assertCount(9, $nombres);
        $this->assertNotContains('Tocino', $nombres);
    }

    #[Test]
    public function tamanosMasasYQuesosSeEntreganConSuAjusteDePrecio(): void
    {
        $esperados = [
            'tamanos' => ['Chica', 'Mediana', 'Grande'],
            'masas' => ['Tradicional', 'Delgada', 'Orilla de queso'],
            'quesos' => ['Mozzarella', 'Mozzarella doble', 'Mixto'],
        ];

        foreach ($esperados as $recurso => $nombres) {
            $respuesta = $this->getJson(route("api.v1.{$recurso}"))
                ->assertOk()
                ->assertJsonStructure(['data' => ['*' => ['id', 'nombre', 'ajuste_precio']]]);

            $this->assertSame($nombres, collect($respuesta->json('data'))->pluck('nombre')->all(), $recurso);
        }

        $this->getJson(route('api.v1.tamanos'))->assertJsonPath('data.0.ajuste_precio', -20);

        Tamano::where('nombre', 'Grande')->update(['activo' => false]);

        $this->getJson(route('api.v1.tamanos'))->assertJsonCount(2, 'data');
    }

    #[Test]
    public function laApiNoRequiereSesion(): void
    {
        $this->getJson(route('api.v1.pizzas'))->assertOk();

        $this->assertGuest();
    }

    #[Test]
    public function elPrecioSeCalculaConLasReglasDelServidor(): void
    {
        $niveles = $this->nivelesPorNombre(['Jamón' => 2, 'Piña' => 1]);
        $datos = $this->composicion('Hawaiana', 'Mediana', $niveles)->aArreglo();

        $this->postJson(route('api.v1.precio'), $datos)
            ->assertOk()
            ->assertExactJson(['data' => ['precio' => 164]]);

        $grande = $this->composicion('Hawaiana', 'Grande')->aArreglo();

        $this->postJson(route('api.v1.precio'), $grande)->assertOk()->assertJsonPath('data.precio', 179);
    }

    #[Test]
    public function elPrecioValidaLosDatosYDevuelveErroresEnJson(): void
    {
        $this->postJson(route('api.v1.precio'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pizza_id', 'tamano_id', 'masa_id', 'queso_id']);

        $datos = $this->composicion('Mexicana')->aArreglo();
        $datos['pizza_id'] = 99999;

        $this->postJson(route('api.v1.precio'), $datos)->assertStatus(422)->assertJsonValidationErrors('pizza_id');

        Pizza::where('nombre', 'Mexicana')->update(['disponible' => false]);

        $this->postJson(route('api.v1.precio'), $this->composicion('Mexicana')->aArreglo())
            ->assertStatus(422)
            ->assertJsonValidationErrors('pizza_id');
    }

    #[Test]
    public function losErroresDeLaApiSonJsonAunSinLaCabeceraAccept(): void
    {
        $this->post(route('api.v1.precio'), [])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);

        $this->get('/api/v1/inexistente')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    #[Test]
    public function elArmadorYaNoIncrustaElCatalogoYApuntaALaApi(): void
    {
        $respuesta = $this->get(route('armador'))->assertOk();

        foreach (['pizzas', 'tamanos', 'masas', 'quesos', 'ingredientes', 'precio'] as $recurso) {
            $respuesta->assertSee(str_replace('/', '\/', route("api.v1.{$recurso}")), false);
        }

        $respuesta->assertDontSee('"nombre":"Hawaiana"', false);
    }
}