<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\MensajesEnEspanol;
use App\Services\ServicioCarrito;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudAgregado extends FormRequest
{
    use MensajesEnEspanol;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => [
                'required',
                Rule::in([ServicioCarrito::TIPO_PIZZA, ServicioCarrito::TIPO_ARTICULO]),
            ],
            'id' => ['required', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tipo' => 'tipo de producto',
            'id' => 'producto',
        ];
    }
}
