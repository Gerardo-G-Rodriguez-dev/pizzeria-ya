<?php

namespace Database\Seeders;

use App\Enums\TipoMovimiento;
use App\Models\Existencia;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Sucursal;
use Illuminate\Database\Seeder;

class InventarioSeeder extends Seeder
{
    public function run(): void
    {
        $this->registrarProducto('Masa tradicional', 'ingredientes', 'Harinas', 'kg', 8, [40, 35, 30]);
        $this->registrarProducto('Masa delgada', 'ingredientes', 'Harinas', 'kg', 6, [30, 25, 20]);
        $this->registrarProducto('Masa con orilla de queso', 'ingredientes', 'Harinas', 'kg', 6, [25, 20, 5]);
        $this->registrarProducto('Salsa de tomate', 'ingredientes', 'Salsas', 'L', 5, [30, 25, 20]);
        $this->registrarProducto('Queso mozzarella', 'ingredientes', 'Lácteos', 'kg', 8, [25, 20, 6]);
        $this->registrarProducto('Queso mixto', 'ingredientes', 'Lácteos', 'kg', 4, [10, 8, 6]);
        $this->registrarProducto('Pepperoni', 'ingredientes', 'Embutidos', 'kg', 4, [10, 8, 1.5]);
        $this->registrarProducto('Jamón', 'ingredientes', 'Embutidos', 'kg', 4, [10, 8, 6]);
        $this->registrarProducto('Chorizo', 'ingredientes', 'Embutidos', 'kg', 3, [8, 7, 5]);
        $this->registrarProducto('Tocino', 'ingredientes', 'Embutidos', 'kg', 3, [6, 6, 5]);
        $this->registrarProducto('Piña en almíbar', 'ingredientes', 'Frutas', 'kg', 3, [8, 7, 2]);
        $this->registrarProducto('Champiñón', 'ingredientes', 'Verduras', 'kg', 3, [6, 6, 5]);
        $this->registrarProducto('Jalapeño', 'ingredientes', 'Verduras', 'kg', 2, [5, 4, 3]);
        $this->registrarProducto('Cebolla', 'ingredientes', 'Verduras', 'kg', 3, [8, 8, 6]);
        $this->registrarProducto('Pimiento', 'ingredientes', 'Verduras', 'kg', 3, [6, 5, 4]);
        $this->registrarProducto('Aceitunas', 'ingredientes', 'Conservas', 'kg', 2, [5, 4, 3]);

        $this->registrarProducto('Caja chica', 'desechables', 'Empaque', 'pzas', 40, [150, 120, 100]);
        $this->registrarProducto('Caja mediana', 'desechables', 'Empaque', 'pzas', 60, [250, 200, 40]);
        $this->registrarProducto('Caja grande', 'desechables', 'Empaque', 'pzas', 40, [150, 120, 100]);

        $this->registrarProducto('Refresco 600 ml', 'bebidas', 'Refrescos', 'pzas', 24, [96, 72, 60]);
        $this->registrarProducto('Refresco 2 L', 'bebidas', 'Refrescos', 'pzas', 12, [48, 36, 30]);
        $this->registrarProducto('Agua de horchata', 'bebidas', 'Aguas frescas', 'L', 10, [40, 30, 25]);

        $this->registrarProducto('Brownie', 'ingredientes', 'Postres', 'pzas', 8, [30, 24, 20]);
        $this->registrarProducto('Canela dulce', 'ingredientes', 'Postres', 'pzas', 8, [30, 24, 20]);
        $this->registrarProducto('Flan', 'ingredientes', 'Postres', 'pzas', 8, [30, 24, 20]);
        $this->registrarProducto('Aderezo ranch', 'ingredientes', 'Aderezos', 'porciones', 20, [100, 80, 60]);
        $this->registrarProducto('Pan de ajo', 'ingredientes', 'Extras', 'porciones', 10, [40, 30, 25]);

        $this->registrarProducto('Desengrasante', 'limpieza', 'Limpieza', 'L', 3, [10, 10, 10]);
        $this->registrarProducto('Bolsas de basura', 'limpieza', 'Limpieza', 'pzas', 30, [100, 100, 100]);
    }

    private function registrarProducto(
        string $nombre,
        string $tipo,
        string $categoria,
        string $unidad,
        float $minimo,
        array $existenciasPorSucursal
    ): void {
        $producto = Producto::create([
            'nombre' => $nombre,
            'tipo' => $tipo,
            'categoria' => $categoria,
            'unidad' => $unidad,
            'minimo' => $minimo,
        ]);

        $sucursales = Sucursal::orderBy('id')->get();

        foreach ($sucursales as $indice => $sucursal) {
            $cantidad = $existenciasPorSucursal[$indice];

            Existencia::create([
                'producto_id' => $producto->id,
                'sucursal_id' => $sucursal->id,
                'cantidad' => $cantidad,
            ]);

            MovimientoInventario::create([
                'producto_id' => $producto->id,
                'sucursal_id' => $sucursal->id,
                'tipo' => TipoMovimiento::Entrada,
                'cantidad' => $cantidad,
                'nota' => 'Inventario inicial',
            ]);
        }
    }
}
