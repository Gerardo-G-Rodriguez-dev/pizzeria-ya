<?php

namespace App\Http\Controllers;

use App\Models\Masa;
use App\Models\Queso;
use App\Models\Tamano;
use App\Services\ServicioCarrito;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ArmadorController extends Controller
{
    public function __construct(private readonly ServicioCarrito $carrito)
    {
    }

    public function mostrar(?string $indice = null): View|RedirectResponse
    {
        $edicion = null;

        if ($indice !== null) {
            $composicion = $this->carrito->lineaPizza((int) $indice);

            if ($composicion === null) {
                return redirect()->route('armador');
            }

            $edicion = ['indice' => (int) $indice] + $composicion;
        }

        $niveles = collect(config('pizzeria.niveles'))
            ->sortKeys()
            ->pluck('etiqueta')
            ->values()
            ->all();

        $datosArmador = [
            'urlsApi' => [
                'pizzas' => route('api.v1.pizzas'),
                'tamanos' => route('api.v1.tamanos'),
                'masas' => route('api.v1.masas'),
                'quesos' => route('api.v1.quesos'),
                'ingredientes' => route('api.v1.ingredientes'),
            ],
            'urlPrecio' => route('api.v1.precio'),
            'urlGuardar' => route('carrito.pizza'),
            'urlCarrito' => route('carrito'),
            'niveles' => $niveles,
            'opcionesBase' => [
                'tamano_id' => Tamano::where('nombre', config('pizzeria.opciones_base.tamano'))->value('id'),
                'masa_id' => Masa::where('nombre', config('pizzeria.opciones_base.masa'))->value('id'),
                'queso_id' => Queso::where('nombre', config('pizzeria.opciones_base.queso'))->value('id'),
            ],
            'edicion' => $edicion,
        ];

        return view('comercial.armador', ['datosArmador' => $datosArmador]);
    }
}