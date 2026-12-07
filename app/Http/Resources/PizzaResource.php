<?php

namespace App\Http\Resources;

use App\Services\CalculadoraPrecios;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PizzaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcionVisible(),
            'categoria' => $this->categoria,
            'etiquetas' => $this->etiquetas ?? [],
            'imagen' => $this->urlImagen(),
            'precio' => app(CalculadoraPrecios::class)->precioMenu($this->resource),
            'ingredientes' => $this->ingredientes->pluck('id')->values()->all(),
        ];
    }
}