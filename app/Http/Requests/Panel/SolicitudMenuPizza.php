<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Concerns\MensajesEnEspanol;
use App\Models\Pizza;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudMenuPizza extends FormRequest
{
    use MensajesEnEspanol;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => [
                'required',
                'string',
                'max:80',
                Rule::unique('pizzas', 'nombre')->ignore($this->route('pizza')),
            ],
            'categoria' => ['required', Rule::in(Pizza::CATEGORIAS)],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'etiquetas' => ['nullable', 'array'],
            'etiquetas.*' => [Rule::in(Pizza::ETIQUETAS)],
            'ingredientes' => ['nullable', 'array'],
            'ingredientes.*' => [
                'integer',
                'distinct',
                Rule::exists('ingredientes', 'id')->where('activo', true),
            ],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'categoria' => 'categoría',
            'descripcion' => 'descripción',
            'etiquetas.*' => 'etiqueta',
            'ingredientes.*' => 'ingrediente',
            'imagen' => 'imagen',
        ];
    }
}
