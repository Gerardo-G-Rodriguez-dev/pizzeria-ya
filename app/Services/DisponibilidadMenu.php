<?php

namespace App\Services;

use App\Models\Articulo;
use App\Models\Pizza;
use App\Models\Sucursal;
use Illuminate\Support\Collection;

class DisponibilidadMenu
{
    public function __construct(
        private readonly CalculadoraPrecios $calculadora,
        private readonly ServicioRecetas $recetas,
        private readonly ServicioInventario $inventario,
    ) {}

    public function pizzaDisponible(Pizza $pizza): bool
    {
        if (! $pizza->disponible) {
            return false;
        }

        $composicion = $this->calculadora->composicionBase($pizza);
        $consumo = $this->recetas->consumoPizza($composicion);

        return $this->algunaSucursalAlcanza($consumo);
    }

    public function articuloDisponible(Articulo $articulo): bool
    {
        if (! $articulo->activo) {
            return false;
        }

        $consumo = $this->recetas->consumoArticulo($articulo, 1);

        return $this->algunaSucursalAlcanza($consumo);
    }

    public function pizzasDisponibles(): Collection
    {
        return Pizza::with('ingredientes')
            ->orderBy('id')
            ->get()
            ->filter(fn (Pizza $pizza) => $this->pizzaDisponible($pizza))
            ->values();
    }

    private function algunaSucursalAlcanza(array $consumo): bool
    {
        $sucursales = Sucursal::where('activa', true)->get();

        foreach ($sucursales as $sucursal) {
            if ($this->inventario->alcanza($sucursal->id, $consumo)) {
                return true;
            }
        }

        return false;
    }
}
