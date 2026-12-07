<?php

namespace Database\Seeders;

use App\Models\Articulo;
use App\Models\CategoriaMenu;
use App\Models\Ingrediente;
use App\Models\InsumoBase;
use App\Models\Masa;
use App\Models\Pizza;
use App\Models\Producto;
use App\Models\Queso;
use App\Models\Tamano;
use Illuminate\Database\Seeder;

class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $this->crearTamanos();
        $this->crearMasas();
        $this->crearQuesos();
        $this->crearInsumosBase();
        $this->crearIngredientes();
        $this->crearPizzas();
        $this->crearArticulos();
    }

    private function producto(string $nombre): Producto
    {
        return Producto::where('nombre', $nombre)->firstOrFail();
    }

    private function crearTamanos(): void
    {
        Tamano::create([
            'nombre' => 'Chica',
            'ajuste_precio' => -20,
            'factor_consumo' => 0.70,
            'caja_producto_id' => $this->producto('Caja chica')->id,
        ]);

        Tamano::create([
            'nombre' => 'Mediana',
            'ajuste_precio' => 0,
            'factor_consumo' => 1.00,
            'caja_producto_id' => $this->producto('Caja mediana')->id,
        ]);

        Tamano::create([
            'nombre' => 'Grande',
            'ajuste_precio' => 30,
            'factor_consumo' => 1.30,
            'caja_producto_id' => $this->producto('Caja grande')->id,
        ]);
    }

    private function crearMasas(): void
    {
        Masa::create([
            'nombre' => 'Tradicional',
            'ajuste_precio' => 0,
            'producto_id' => $this->producto('Masa tradicional')->id,
            'cantidad_consumo' => 0.250,
        ]);

        Masa::create([
            'nombre' => 'Delgada',
            'ajuste_precio' => 0,
            'producto_id' => $this->producto('Masa delgada')->id,
            'cantidad_consumo' => 0.200,
        ]);

        Masa::create([
            'nombre' => 'Orilla de queso',
            'ajuste_precio' => 25,
            'producto_id' => $this->producto('Masa con orilla de queso')->id,
            'cantidad_consumo' => 0.300,
        ]);
    }

    private function crearQuesos(): void
    {
        Queso::create([
            'nombre' => 'Mozzarella',
            'ajuste_precio' => 0,
            'producto_id' => $this->producto('Queso mozzarella')->id,
            'cantidad_consumo' => 0.150,
        ]);

        Queso::create([
            'nombre' => 'Mozzarella doble',
            'ajuste_precio' => 20,
            'producto_id' => $this->producto('Queso mozzarella')->id,
            'cantidad_consumo' => 0.300,
        ]);

        Queso::create([
            'nombre' => 'Mixto',
            'ajuste_precio' => 15,
            'producto_id' => $this->producto('Queso mixto')->id,
            'cantidad_consumo' => 0.150,
        ]);
    }

    private function crearInsumosBase(): void
    {
        InsumoBase::create([
            'producto_id' => $this->producto('Salsa de tomate')->id,
            'cantidad' => 0.080,
            'escala_por_tamano' => true,
        ]);
    }

    private function crearIngredientes(): void
    {
        $this->crearIngrediente('Aceitunas', 12, 'Aceitunas', 0.020);
        $this->crearIngrediente('Cebolla', 10, 'Cebolla', 0.030);
        $this->crearIngrediente('Champiñón', 15, 'Champiñón', 0.040);
        $this->crearIngrediente('Chorizo', 15, 'Chorizo', 0.040);
        $this->crearIngrediente('Jalapeño', 10, 'Jalapeño', 0.020);
        $this->crearIngrediente('Jamón', 15, 'Jamón', 0.050);
        $this->crearIngrediente('Pepperoni', 15, 'Pepperoni', 0.040);
        $this->crearIngrediente('Pimiento', 10, 'Pimiento', 0.030);
        $this->crearIngrediente('Piña', 15, 'Piña en almíbar', 0.060);
        $this->crearIngrediente('Tocino', 15, 'Tocino', 0.040);
    }

    private function crearIngrediente(string $nombre, int $precio, string $nombreProducto, float $cantidadPorcion): void
    {
        Ingrediente::create([
            'nombre' => $nombre,
            'precio' => $precio,
            'producto_id' => $this->producto($nombreProducto)->id,
            'cantidad_porcion' => $cantidadPorcion,
        ]);
    }

    private function crearPizzas(): void
    {
        $this->crearPizza('Hawaiana', 'Clásica', [], 'pizzas/hawaiana.jpg', null, ['Jamón', 'Piña']);
        $this->crearPizza('Pepperoni', 'Clásica', ['Sin gluten'], 'pizzas/pepperoni.jpg', null, ['Pepperoni']);
        $this->crearPizza('Mexicana', 'Picante', ['Picante'], 'pizzas/mexicana.jpg', null, ['Champiñón', 'Jalapeño', 'Chorizo']);
        $this->crearPizza('Dúo', 'Especial', [], 'pizzas/duo.jpg', null, ['Pepperoni', 'Jamón']);
        $this->crearPizza('Arma la tuya', 'Personalizada', ['Vegetariana'], 'pizzas/arma.jpg', 'Sin ingredientes por defecto', []);
    }

    private function crearPizza(
        string $nombre,
        string $categoria,
        array $etiquetas,
        string $imagen,
        ?string $descripcion,
        array $nombresIngredientes
    ): void {
        $pizza = Pizza::create([
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'categoria' => $categoria,
            'etiquetas' => $etiquetas,
            'imagen' => $imagen,
        ]);

        $identificadores = Ingrediente::whereIn('nombre', $nombresIngredientes)->pluck('id');

        $pizza->ingredientes()->attach($identificadores);
    }

    private function crearArticulos(): void
    {
        $bebidas = CategoriaMenu::create(['nombre' => 'Bebidas', 'orden' => 1]);
        $postres = CategoriaMenu::create(['nombre' => 'Postres', 'orden' => 2]);
        $extras = CategoriaMenu::create(['nombre' => 'Extras', 'orden' => 3]);

        $this->crearArticulo($bebidas, 'Refresco 600 ml', 30, 'Cola, naranja o limón', 'bebidas/refresco-600-ml.jpg', 'Refresco 600 ml', 1);
        $this->crearArticulo($bebidas, 'Agua de horchata 1 L', 45, 'Hecha en casa', 'bebidas/agua-de-horchata-1-l.jpg', 'Agua de horchata', 1);
        $this->crearArticulo($bebidas, 'Refresco 2 L', 55, 'Para compartir', 'bebidas/refresco-2-l.jpg', 'Refresco 2 L', 1);

        $this->crearArticulo($postres, 'Brownie', 40, 'Con nuez', 'postres/brownie.jpg', 'Brownie', 1);
        $this->crearArticulo($postres, 'Canela dulce', 35, 'Masa de pizza y canela', 'postres/canela-dulce.jpg', 'Canela dulce', 1);
        $this->crearArticulo($postres, 'Flan', 38, 'Receta de la casa', 'postres/flan.jpg', 'Flan', 1);

        $this->crearArticulo($extras, 'Aderezo ranch', 12, 'Porción', 'extras/aderezo-ranch.jpg', 'Aderezo ranch', 1);
        $this->crearArticulo($extras, 'Pan de ajo', 49, '6 piezas', 'extras/pan-de-ajo.jpg', 'Pan de ajo', 1);
        $this->crearArticulo($extras, 'Orilla extra de queso', 25, 'Por pizza', 'extras/orilla-extra-de-queso.jpg', 'Queso mozzarella', 0.080);
    }

    private function crearArticulo(
        CategoriaMenu $categoria,
        string $nombre,
        int $precio,
        string $descripcion,
        string $imagen,
        string $nombreProducto,
        float $cantidadConsumo
    ): void {
        Articulo::create([
            'categoria_menu_id' => $categoria->id,
            'nombre' => $nombre,
            'precio' => $precio,
            'descripcion' => $descripcion,
            'imagen' => $imagen,
            'producto_id' => $this->producto($nombreProducto)->id,
            'cantidad_consumo' => $cantidadConsumo,
        ]);
    }
}
