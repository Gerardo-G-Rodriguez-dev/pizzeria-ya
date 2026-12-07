<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SolicitudPizza;
use App\Services\CalculadoraPrecios;
use App\Support\ComposicionPizza;
use Illuminate\Http\JsonResponse;

class PrecioController extends Controller
{
    public function __construct(private readonly CalculadoraPrecios $calculadora)
    {
    }

    public function calcular(SolicitudPizza $solicitud): JsonResponse
    {
        $composicion = ComposicionPizza::desdeArreglo($solicitud->validated());

        return response()->json([
            'data' => [
                'precio' => $this->calculadora->precioUnitarioPizza($composicion),
            ],
        ]);
    }
}