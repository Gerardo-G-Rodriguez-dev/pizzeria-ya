<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\IngredienteResource;
use App\Http\Resources\OpcionResource;
use App\Http\Resources\PizzaResource;
use App\Models\Ingrediente;
use App\Models\Masa;
use App\Models\Queso;
use App\Models\Tamano;
use App\Services\DisponibilidadMenu;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogoController extends Controller
{
    public function __construct(private readonly DisponibilidadMenu $disponibilidad)
    {
    }

    public function pizzas(): AnonymousResourceCollection
    {
        return PizzaResource::collection($this->disponibilidad->pizzasDisponibles());
    }

    public function ingredientes(): AnonymousResourceCollection
    {
        return IngredienteResource::collection(
            Ingrediente::where('activo', true)->orderBy('nombre')->get()
        );
    }

    public function tamanos(): AnonymousResourceCollection
    {
        return OpcionResource::collection(Tamano::where('activo', true)->orderBy('id')->get());
    }

    public function masas(): AnonymousResourceCollection
    {
        return OpcionResource::collection(Masa::where('activo', true)->orderBy('id')->get());
    }

    public function quesos(): AnonymousResourceCollection
    {
        return OpcionResource::collection(Queso::where('activo', true)->orderBy('id')->get());
    }
}