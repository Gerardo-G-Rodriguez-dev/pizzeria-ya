<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\CategoriaMenu;
use App\Models\Pizza;
use App\Models\Sucursal;
use App\Services\CalculadoraPrecios;
use App\Services\DisponibilidadMenu;
use App\Services\ServicioConfiguracion;
use Illuminate\Contracts\View\View;

class InicioController extends Controller
{
    public function __construct(
        private readonly DisponibilidadMenu $disponibilidad,
        private readonly CalculadoraPrecios $calculadora,
        private readonly ServicioConfiguracion $configuracion,
    ) {}

    public function mostrar(): View
    {
        $pizzas = $this->disponibilidad->pizzasDisponibles()->map(fn (Pizza $pizza) => [
            'pizza' => $pizza,
            'precio' => $this->calculadora->precioMenu($pizza),
        ]);

        $categorias = CategoriaMenu::with([
            'articulos' => fn ($consulta) => $consulta->where('activo', true)->orderBy('id'),
        ])
            ->orderBy('orden')
            ->get()
            ->each(function (CategoriaMenu $categoria) {
                $disponibles = $categoria->articulos
                    ->filter(fn (Articulo $articulo) => $this->disponibilidad->articuloDisponible($articulo))
                    ->values();

                $categoria->setRelation('articulos', $disponibles);
            })
            ->filter(fn (CategoriaMenu $categoria) => $categoria->articulos->isNotEmpty())
            ->values();

        $sucursales = Sucursal::where('activa', true)->orderBy('id')->get();

        $datosMapa = $sucursales->map(fn (Sucursal $sucursal) => [
            'nombre' => $sucursal->nombre,
            'direccion' => $sucursal->direccion,
            'latitud' => $sucursal->latitud !== null ? (float) $sucursal->latitud : null,
            'longitud' => $sucursal->longitud !== null ? (float) $sucursal->longitud : null,
        ])->values();

        return view('comercial.inicio', [
            'pizzas' => $pizzas,
            'categorias' => $categorias,
            'sucursales' => $sucursales,
            'datosMapa' => $datosMapa,
            'costoEnvio' => $this->configuracion->costoEnvio(),
            'pedidoMinimo' => $this->configuracion->pedidoMinimo(),
        ]);
    }
}
