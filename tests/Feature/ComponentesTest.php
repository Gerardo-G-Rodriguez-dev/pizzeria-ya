<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ComponentesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withViewErrors([]);
    }

    #[Test]
    public function laTarjetaMuestraTituloValorDetalleYEnlace(): void
    {
        $this->blade(
            "<x-tarjeta :datos=\"['titulo' => 'Ventas', 'valor' => '\$100', 'detalle' => 'Hoy', 'enlace' => ['url' => '/x', 'texto' => 'Ver']]\" />"
        )
            ->assertSee('Ventas')
            ->assertSee('$100')
            ->assertSee('Hoy')
            ->assertSee('href="/x"', false)
            ->assertSee('Ver');
    }

    #[Test]
    public function laTarjetaSinEnlaceNoLoMuestra(): void
    {
        $this->blade("<x-tarjeta :datos=\"['titulo' => 'A', 'valor' => 1, 'detalle' => 'B']\" />")
            ->assertSee('text-muted', false)
            ->assertDontSee('<a ', false);
    }

    #[Test]
    public function elCampoMuestraEtiquetaValorYAtributos(): void
    {
        $this->blade(
            "<x-campo :datos=\"['nombre' => 'precio', 'etiqueta' => 'Precio', 'tipo' => 'number', 'paso' => '0.5', 'valor' => 12, 'requerido' => true, 'ayuda' => 'Ayuda de prueba']\" />"
        )
            ->assertSee('Precio')
            ->assertSee('type="number"', false)
            ->assertSee('step="0.5"', false)
            ->assertSee('value="12"', false)
            ->assertSee('required', false)
            ->assertSee('Ayuda de prueba');
    }

    #[Test]
    public function elSelectorMarcaLaOpcionActual(): void
    {
        $this->blade(
            "<x-selector :datos=\"['nombre' => 'turno', 'etiqueta' => 'Turno', 'opciones' => ['m' => 'Mañana', 't' => 'Tarde'], 'valor' => 't']\" />"
        )
            ->assertSee('Mañana')
            ->assertSee('<option value="t" selected>Tarde</option>', false);
    }

    #[Test]
    public function elBotonCopiarTraeElValorYElMensaje(): void
    {
        $this->blade(
            "<x-boton-copiar :datos=\"['valor' => 'PY-ABC12345', 'mensaje' => 'Código copiado.', 'texto' => 'Copiar código']\" />"
        )
            ->assertSee('data-copiar="PY-ABC12345"', false)
            ->assertSee('data-copiar-mensaje="Código copiado."', false)
            ->assertSee('Copiar código');
    }

    #[Test]
    public function elTelefonoCopiableCopiaSoloDigitosYUnoInvalidoEsTextoNormal(): void
    {
        $this->blade("<x-telefono-copiable :datos=\"['telefono' => '444 234 5605', 'mensaje' => 'Listo']\" />")
            ->assertSee('data-copiar="4442345605"', false)
            ->assertSee('444 234 5605');

        $this->blade("<x-telefono-copiable :datos=\"['telefono' => 'abc', 'mensaje' => 'Listo']\" />")
            ->assertSee('abc')
            ->assertDontSee('data-copiar', false);
    }
}