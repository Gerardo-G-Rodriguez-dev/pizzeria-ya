<?php

namespace Tests\Unit;

use App\Exports\ExportacionExcel;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ExportacionExcelTest extends TestCase
{
    private function datos(array $titulos): array
    {
        return [
            'titulo' => 'Prueba',
            'secciones' => array_map(fn (string $titulo) => [
                'titulo' => $titulo,
                'columnas' => ['A' => 'texto', 'B' => 'entero'],
                'filas' => [['x', 1]],
                'nota' => null,
            ], $titulos),
        ];
    }

    #[Test]
    public function lasHojasTienenNombresValidosYUnicos(): void
    {
        $hojas = (new ExportacionExcel($this->datos([
            'Ventas/día: [x]*?',
            'Ventas/día: [x]*?',
            str_repeat('a', 40),
            '///',
        ])))->sheets();

        $nombres = array_map(fn ($hoja) => $hoja->title(), $hojas);

        $this->assertCount(4, $nombres);
        $this->assertCount(4, array_unique(array_map('mb_strtolower', $nombres)));

        foreach ($nombres as $nombre) {
            $this->assertLessThanOrEqual(31, mb_strlen($nombre));
            $this->assertNotSame('', $nombre);
            $this->assertSame(0, preg_match('/[\\\\\/\?\*\[\]:]/', $nombre));
        }
    }

    #[Test]
    public function cadaHojaTrieneEncabezadosYFilasDeSuSeccion(): void
    {
        $hoja = (new ExportacionExcel($this->datos(['Resumen'])))->sheets()[0];

        $this->assertSame(['A', 'B'], $hoja->headings());
        $this->assertSame([['x', 1]], $hoja->collection()->all());
        $this->assertSame('Resumen', $hoja->title());
    }
}