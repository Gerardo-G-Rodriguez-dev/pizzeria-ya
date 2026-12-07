<?php

namespace Tests\Feature;

use App\Enums\TipoPedido;
use App\Models\Masa;
use App\Models\Pizza;
use App\Models\Queso;
use App\Services\CalculadoraPrecios;
use App\Support\ComposicionPizza;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class CalculadoraPreciosTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    private CalculadoraPrecios $calculadora;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();

        $this->calculadora = app(CalculadoraPrecios::class);
    }

    #[Test]
    public function calcula_el_precio_de_cada_pizza_del_menu(): void
    {
        $esperados = [
            'Hawaiana' => 149,
            'Pepperoni' => 134,
            'Mexicana' => 159,
            'Dúo' => 149,
            'Arma la tuya' => 119,
        ];

        foreach ($esperados as $nombre => $precio) {
            $this->assertSame(
                $precio,
                $this->calculadora->precioMenu($this->pizza($nombre)),
                "Precio de {$nombre}"
            );
        }
    }

    #[Test]
    public function armar_una_pizza_paso_a_paso_cuesta_lo_mismo_que_la_del_menu(): void
    {
        $armaLaTuya = $this->pizza('Arma la tuya');
        $base = $this->calculadora->composicionBase($armaLaTuya);

        foreach (Pizza::with('ingredientes')->get() as $pizza) {
            $niveles = [];

            foreach ($pizza->ingredientes as $ingrediente) {
                $niveles[$ingrediente->id] = ComposicionPizza::NIVEL_NORMAL;
            }

            $armada = new ComposicionPizza(
                pizzaId: $armaLaTuya->id,
                tamanoId: $base->tamanoId,
                masaId: $base->masaId,
                quesoId: $base->quesoId,
                niveles: $niveles,
            );

            $this->assertSame(
                $this->calculadora->precioMenu($pizza),
                $this->calculadora->precioUnitarioPizza($armada),
                "Armar {$pizza->nombre} debe costar lo mismo que pedirla del menú"
            );
        }
    }

    #[Test]
    public function extra_en_un_ingrediente_del_estilo_suma_su_precio_una_vez(): void
    {
        $niveles = $this->nivelesPorNombre(['Jamón' => ComposicionPizza::NIVEL_EXTRA, 'Piña' => ComposicionPizza::NIVEL_NORMAL]);

        $precio = $this->calculadora->precioUnitarioPizza($this->composicion('Hawaiana', 'Mediana', $niveles));

        $this->assertSame(164, $precio);
    }

    #[Test]
    public function poco_cuesta_lo_mismo_que_normal(): void
    {
        $niveles = $this->nivelesPorNombre(['Jamón' => ComposicionPizza::NIVEL_POCO, 'Piña' => ComposicionPizza::NIVEL_NORMAL]);

        $precio = $this->calculadora->precioUnitarioPizza($this->composicion('Hawaiana', 'Mediana', $niveles));

        $this->assertSame(149, $precio);
    }

    #[Test]
    public function quitar_un_ingrediente_baja_el_precio(): void
    {
        $niveles = $this->nivelesPorNombre(['Jamón' => ComposicionPizza::NIVEL_NORMAL]);

        $precio = $this->calculadora->precioUnitarioPizza($this->composicion('Hawaiana', 'Mediana', $niveles));

        $this->assertSame(134, $precio);
    }

    #[Test]
    public function un_ingrediente_agregado_cuesta_su_precio_y_el_doble_en_extra(): void
    {
        $normal = $this->nivelesPorNombre(['Pepperoni' => 1, 'Tocino' => 1]);
        $extra = $this->nivelesPorNombre(['Pepperoni' => 1, 'Tocino' => 2]);

        $this->assertSame(149, $this->calculadora->precioUnitarioPizza($this->composicion('Pepperoni', 'Mediana', $normal)));
        $this->assertSame(164, $this->calculadora->precioUnitarioPizza($this->composicion('Pepperoni', 'Mediana', $extra)));
    }

    #[Test]
    public function el_tamano_ajusta_el_precio(): void
    {
        $this->assertSame(129, $this->calculadora->precioUnitarioPizza($this->composicion('Hawaiana', 'Chica')));
        $this->assertSame(149, $this->calculadora->precioUnitarioPizza($this->composicion('Hawaiana', 'Mediana')));
        $this->assertSame(179, $this->calculadora->precioUnitarioPizza($this->composicion('Hawaiana', 'Grande')));
    }

    #[Test]
    public function la_masa_y_el_queso_ajustan_el_precio(): void
    {
        $base = $this->composicion('Hawaiana');

        $composicion = new ComposicionPizza(
            pizzaId: $base->pizzaId,
            tamanoId: $base->tamanoId,
            masaId: Masa::where('nombre', 'Orilla de queso')->firstOrFail()->id,
            quesoId: Queso::where('nombre', 'Mozzarella doble')->firstOrFail()->id,
            niveles: $base->niveles,
        );

        $this->assertSame(194, $this->calculadora->precioUnitarioPizza($composicion));
    }

    #[Test]
    public function la_linea_multiplica_por_la_cantidad(): void
    {
        $composicion = $this->composicion('Hawaiana', 'Mediana', null, 3);

        $this->assertSame(447, $this->calculadora->precioLineaPizza($composicion));
    }

    #[Test]
    public function un_ingrediente_inexistente_lanza_una_excepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculadora->precioIngredientes([99999 => ComposicionPizza::NIVEL_NORMAL]);
    }

    #[Test]
    public function calcula_el_precio_para_una_lista_de_ingredientes(): void
    {
        $identificadores = [$this->ingrediente('Jamón')->id, $this->ingrediente('Piña')->id];

        $this->assertSame(149, $this->calculadora->precioParaIngredientes($identificadores));
        $this->assertSame(119, $this->calculadora->precioParaIngredientes([]));
    }

    #[Test]
    public function calcula_el_precio_de_un_articulo(): void
    {
        $this->assertSame(165, $this->calculadora->precioLineaArticulo($this->articulo('Refresco 2 L'), 3));
    }

    #[Test]
    public function el_envio_solo_se_cobra_a_domicilio(): void
    {
        $this->assertSame(30, $this->calculadora->costoEnvio(TipoPedido::Domicilio));
        $this->assertSame(0, $this->calculadora->costoEnvio(TipoPedido::Recoger));
    }

    #[Test]
    public function el_pedido_minimo_solo_aplica_a_domicilio(): void
    {
        $this->assertFalse($this->calculadora->cumplePedidoMinimo(TipoPedido::Domicilio, 99));
        $this->assertTrue($this->calculadora->cumplePedidoMinimo(TipoPedido::Domicilio, 100));
        $this->assertTrue($this->calculadora->cumplePedidoMinimo(TipoPedido::Recoger, 30));
    }

    #[Test]
    public function calcula_los_totales_del_pedido(): void
    {
        $this->assertSame(
            ['subtotal' => 200, 'costo_envio' => 30, 'total' => 230],
            $this->calculadora->totales(TipoPedido::Domicilio, 200)
        );

        $this->assertSame(
            ['subtotal' => 200, 'costo_envio' => 0, 'total' => 200],
            $this->calculadora->totales(TipoPedido::Recoger, 200)
        );
    }
}
