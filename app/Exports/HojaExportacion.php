<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class HojaExportacion implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        private readonly string $titulo,
        private readonly array $columnas,
        private readonly array $filas,
    ) {
    }

    public function collection(): Collection
    {
        return collect($this->filas);
    }

    public function headings(): array
    {
        return array_keys($this->columnas);
    }

    public function title(): string
    {
        return $this->titulo;
    }

    public function styles(Worksheet $hoja): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}