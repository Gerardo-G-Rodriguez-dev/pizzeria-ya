<?php

namespace App\Exports;

use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ExportacionExcel implements Export, WithMultipleSheets
{
    public function __construct(private readonly array $datos)
    {
    }

    public function sheets(): array
    {
        $nombres = $this->nombresDeHoja();

        return collect($this->datos['secciones'])
            ->map(fn (array $seccion, int $indice) => new HojaExportacion(
                $nombres[$indice],
                $seccion['columnas'],
                $seccion['filas']
            ))
            ->values()
            ->all();
    }

    private function nombresDeHoja(): array
    {
        $usados = [];
        $nombres = [];

        foreach (array_values($this->datos['secciones']) as $indice => $seccion) {
            $limpio = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $seccion['titulo']);
            $limpio = trim(preg_replace('/\s+/', ' ', $limpio));
            $base = Str::limit($limpio, 28, '');

            if ($base === '') {
                $base = 'Hoja';
            }

            $candidato = $base;
            $contador = 2;

            while (in_array(mb_strtolower($candidato), $usados, true)) {
                $candidato = $base.' '.$contador;
                $contador++;
            }

            $usados[] = mb_strtolower($candidato);
            $nombres[$indice] = $candidato;
        }

        return $nombres;
    }
}