<?php

namespace Tests\Feature;

use App\Services\ServicioRecetas;
use App\Support\ComposicionPizza;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class ServicioRecetasTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private const DELTA = 0.0005;

    private ServicioRecetas $recetas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->recetas = app(ServicioRecetas::class);
    }

    #[Test]
    public function calcula_el_consumo_de_una_hawaiana_grande(): void
    {
        $consumo = $this->recetas->consumoPizza($this->composicion('Hawaiana', 'Grande'));

        $this->assertEqualsWithDelta(0.325, $this->cantidadConsumida($consumo, 'Masa tradicional'), self::DELTA);
        $this->assertEqualsWithDelta(0.195, $this->cantidadConsumida($consumo, 'Queso mozzarella'), self::DELTA);
        $this->assertEqualsWithDelta(0.104, $this->cantidadConsumida($consumo, 'Salsa de tomate'), self::DELTA);
        $this->assertEqualsWithDelta(0.065, $this->cantidadConsumida($consumo, 'Jamón'), self::DELTA);
        $this->assertEqualsWithDelta(0.078, $this->cantidadConsumida($consumo, 'Piña en almíbar'), self::DELTA);
        $this->assertEqualsWithDelta(1.0, $this->cantidadConsumida($consumo, 'Caja grande'), self::DELTA);
    }

    #[Test]
    public function una_grande_gasta_mas_ingredientes_que_una_chica(): void
    {
        $chica = $this->recetas->consumoPizza($this->composicion('Hawaiana', 'Chica'));
        $mediana = $this->recetas->consumoPizza($this->composicion('Hawaiana', 'Mediana'));
        $grande = $this->recetas->consumoPizza($this->composicion('Hawaiana', 'Grande'));

        $queso = $this->producto('Queso mozzarella')->id;

        $this->assertLessThan($mediana[$queso], $chica[$queso]);
        $this->assertLessThan($grande[$queso], $mediana[$queso]);
        $this->assertEqualsWithDelta($mediana[$queso] * 1.3, $grande[$queso], self::DELTA);
        $this->assertEqualsWithDelta($mediana[$queso] * 0.7, $chica[$queso], self::DELTA);
    }

    #[Test]
    public function cada_tamano_usa_su_propia_caja(): void
    {
        $chica = $this->recetas->consumoPizza($this->composicion('Hawaiana', 'Chica'));
        $mediana = $this->recetas->consumoPizza($this->composicion('Hawaiana', 'Mediana'));

        $this->assertEqualsWithDelta(1.0, $this->cantidadConsumida($chica, 'Caja chica'), self::DELTA);
        $this->assertEqualsWithDelta(0.0, $this->cantidadConsumida($chica, 'Caja mediana'), self::DELTA);
        $this->assertEqualsWithDelta(1.0, $this->cantidadConsumida($mediana, 'Caja mediana'), self::DELTA);
    }

    #[Test]
    public function los_niveles_multiplican_el_consumo_del_ingrediente(): void
    {
        $poco = $this->recetas->consumoPizza($this->composicion(
            'Hawaiana',
            'Mediana',
            $this->nivelesPorNombre(['Jamón' => ComposicionPizza::NIVEL_POCO, 'Piña' => ComposicionPizza::NIVEL_NORMAL])
        ));

        $normal = $this->recetas->consumoPizza($this->composicion('Hawaiana'));

        $extra = $this->recetas->consumoPizza($this->composicion(
            'Hawaiana',
            'Mediana',
            $this->nivelesPorNombre(['Jamón' => ComposicionPizza::NIVEL_EXTRA, 'Piña' => ComposicionPizza::NIVEL_NORMAL])
        ));

        $this->assertEqualsWithDelta(0.025, $this->cantidadConsumida($poco, 'Jamón'), self::DELTA);
        $this->assertEqualsWithDelta(0.050, $this->cantidadConsumida($normal, 'Jamón'), self::DELTA);
        $this->assertEqualsWithDelta(0.100, $this->cantidadConsumida($extra, 'Jamón'), self::DELTA);
    }

    #[Test]
    public function un_ingrediente_quitado_no_se_descuenta(): void
    {
        $niveles = $this->nivelesPorNombre(['Jamón' => ComposicionPizza::NIVEL_NORMAL]);

        $consumo = $this->recetas->consumoPizza($this->composicion('Hawaiana', 'Mediana', $niveles));

        $this->assertArrayNotHasKey($this->producto('Piña en almíbar')->id, $consumo);
    }

    #[Test]
    public function la_cantidad_multiplica_el_consumo(): void
    {
        $una = $this->recetas->consumoPizza($this->composicion('Hawaiana'));
        $dos = $this->recetas->consumoPizza($this->composicion('Hawaiana', 'Mediana', null, 2));

        $this->assertEqualsWithDelta(
            $this->cantidadConsumida($una, 'Masa tradicional') * 2,
            $this->cantidadConsumida($dos, 'Masa tradicional'),
            self::DELTA
        );
        $this->assertEqualsWithDelta(2.0, $this->cantidadConsumida($dos, 'Caja mediana'), self::DELTA);
    }

    #[Test]
    public function un_articulo_descuenta_su_producto(): void
    {
        $consumo = $this->recetas->consumoArticulo($this->articulo('Refresco 2 L'), 3);

        $this->assertEqualsWithDelta(3.0, $this->cantidadConsumida($consumo, 'Refresco 2 L'), self::DELTA);
    }

    #[Test]
    public function el_consumo_del_pedido_suma_pizzas_y_articulos(): void
    {
        $consumo = $this->recetas->consumoPedido(
            [$this->composicion('Hawaiana')],
            [['articulo_id' => $this->articulo('Orilla extra de queso')->id, 'cantidad' => 1]]
        );

        $this->assertEqualsWithDelta(0.23, $this->cantidadConsumida($consumo, 'Queso mozzarella'), self::DELTA);
    }
}
