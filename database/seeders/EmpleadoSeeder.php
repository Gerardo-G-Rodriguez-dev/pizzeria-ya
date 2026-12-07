<?php

namespace Database\Seeders;

use App\Models\Empleado;
use App\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class EmpleadoSeeder extends Seeder
{
    public function run(): void
    {
        $sucursales = Sucursal::orderBy('id')->get();

        $registros = [
            ['Carlos Medina', 'Cocina', 'Matutino', '444 234 5601', true, 0],
            ['Fernanda López', 'Caja', 'Matutino', '444 234 5602', true, 0],
            ['Raúl Domínguez', 'Repartidor', 'Vespertino', '444 234 5603', true, 1],
            ['Sofía Vargas', 'Cocina', 'Vespertino', '444 234 5604', false, 1],
            ['Iván Ortega', 'Repartidor', 'Nocturno', '444 234 5605', true, 2],
        ];

        foreach ($registros as [$nombre, $puesto, $turno, $telefono, $activo, $posicion]) {
            Empleado::factory()->create([
                'nombre' => $nombre,
                'puesto' => $puesto,
                'turno' => $turno,
                'telefono' => $telefono,
                'activo' => $activo,
                'sucursal_id' => $sucursales[$posicion]->id,
            ]);
        }

        Empleado::factory()
            ->count(7)
            ->sequence(fn (Sequence $secuencia) => [
                'sucursal_id' => $sucursales[$secuencia->index % $sucursales->count()]->id,
            ])
            ->create();
    }
}