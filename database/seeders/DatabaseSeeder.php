<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SucursalSeeder::class,
            UsuarioSeeder::class,
            InventarioSeeder::class,
            CatalogoSeeder::class,
            EmpleadoSeeder::class,
            PedidoSeeder::class,
        ]);
    }
}
