<?php

namespace Database\Seeders;

use App\Models\Sucursal;
use Illuminate\Database\Seeder;

class SucursalSeeder extends Seeder
{
    public function run(): void
    {
        Sucursal::create([
            'nombre' => 'Pizzería Ya Plaza del Carmen',
            'direccion' => 'Calle Ejemplo 101, Centro Histórico',
            'telefono' => '444 123 4501',
            'latitud' => 22.151669,
            'longitud' => -100.974466,
        ]);

        Sucursal::create([
            'nombre' => 'Pizzería Ya Plaza de Armas',
            'direccion' => 'Calle Ejemplo 202, Centro Histórico',
            'telefono' => '444 123 4502',
            'latitud' => 22.152191,
            'longitud' => -100.976001,
        ]);

        Sucursal::create([
            'nombre' => 'Pizzería Ya Alameda',
            'direccion' => 'Calle Ejemplo 303, Centro Histórico',
            'telefono' => '444 123 4503',
            'latitud' => 22.150644,
            'longitud' => -100.971613,
        ]);
    }
}
