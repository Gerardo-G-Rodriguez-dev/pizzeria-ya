<?php

namespace Tests\Unit;

use App\Support\Ordenamiento;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class OrdenamientoTest extends TestCase
{
    private const COLUMNAS = ['total' => 'total', 'cliente' => 'nombre_cliente'];

    private function solicitud(array $consulta): Request
    {
        return Request::create('/pedidos', 'GET', $consulta);
    }

    #[Test]
    public function aceptaUnaColumnaDeLaListaBlanca(): void
    {
        $orden = Ordenamiento::desde($this->solicitud(['orden' => 'total', 'dir' => 'desc']), self::COLUMNAS);

        $this->assertTrue($orden->personalizado);
        $this->assertSame('total', $orden->clave);
        $this->assertSame('desc', $orden->direccion);
    }

    #[Test]
    public function ignoraUnaColumnaQueNoEstaEnLaListaBlanca(): void
    {
        $orden = Ordenamiento::desde($this->solicitud(['orden' => 'password; drop table']), self::COLUMNAS);

        $this->assertFalse($orden->personalizado);
        $this->assertSame('', $orden->clave);
    }

    #[Test]
    public function unaDireccionInvalidaSeConvierteEnAscendente(): void
    {
        $orden = Ordenamiento::desde($this->solicitud(['orden' => 'total', 'dir' => 'arriba']), self::COLUMNAS);

        $this->assertSame('asc', $orden->direccion);
    }

    #[Test]
    public function losParametrosAlternanLaDireccionDeLaColumnaActiva(): void
    {
        $orden = Ordenamiento::desde($this->solicitud(['orden' => 'total', 'dir' => 'asc']), self::COLUMNAS);

        $this->assertSame(['orden' => 'total', 'dir' => 'desc'], $orden->parametros('total'));
        $this->assertSame(['orden' => 'cliente', 'dir' => 'asc'], $orden->parametros('cliente'));
    }

    #[Test]
    public function elIndicadorYAriaSortSoloMarcanLaColumnaActiva(): void
    {
        $orden = Ordenamiento::desde($this->solicitud(['orden' => 'total', 'dir' => 'asc']), self::COLUMNAS);

        $this->assertSame('▲', $orden->indicador('total'));
        $this->assertSame('', $orden->indicador('cliente'));
        $this->assertSame('ascending', $orden->ariaSort('total'));
        $this->assertSame('none', $orden->ariaSort('cliente'));
    }
}