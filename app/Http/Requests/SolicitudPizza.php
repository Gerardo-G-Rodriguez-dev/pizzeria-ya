<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\MensajesEnEspanol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudPizza extends FormRequest
{
    use MensajesEnEspanol;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $nivelMaximo = count(config('pizzeria.niveles')) - 1;

        return [
            'pizza_id' => [
                'required',
                'integer',
                Rule::exists('pizzas', 'id')->where('disponible', true),
            ],
            'tamano_id' => [
                'required',
                'integer',
                Rule::exists('tamanos', 'id')->where('activo', true),
            ],
            'masa_id' => [
                'required',
                'integer',
                Rule::exists('masas', 'id')->where('activo', true),
            ],
            'queso_id' => [
                'required',
                'integer',
                Rule::exists('quesos', 'id')->where('activo', true),
            ],
            'ingredientes' => ['nullable', 'array'],
            'ingredientes.*.ingrediente_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('ingredientes', 'id')->where('activo', true),
            ],
            'ingredientes.*.nivel' => ['required', 'integer', "between:0,{$nivelMaximo}"],
            'indice' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'pizza_id' => 'estilo',
            'tamano_id' => 'tamaño',
            'masa_id' => 'masa',
            'queso_id' => 'queso',
            'ingredientes' => 'ingredientes',
            'ingredientes.*.ingrediente_id' => 'ingrediente',
            'ingredientes.*.nivel' => 'nivel del ingrediente',
        ];
    }
}
