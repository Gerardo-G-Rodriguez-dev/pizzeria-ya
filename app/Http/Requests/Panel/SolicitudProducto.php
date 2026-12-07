<?php

namespace App\Http\Requests\Panel;

use App\Enums\TipoProducto;
use App\Http\Requests\Concerns\MensajesEnEspanol;
use App\Models\Producto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudProducto extends FormRequest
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
                'max:120',
                Rule::unique('productos', 'nombre')->ignore($this->route('producto')),
            ],
            'tipo' => ['required', Rule::enum(TipoProducto::class)],
            'categoria' => ['required', 'string', 'max:50'],
            'unidad' => ['required', Rule::in(Producto::UNIDADES)],
            'minimo' => ['required', 'numeric', 'min:0', 'max:999999'],
            'activo' => ['nullable', 'boolean'],
            'stock_inicial' => ['nullable', 'array'],
            'stock_inicial.*' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'tipo' => 'tipo',
            'categoria' => 'categoría',
            'unidad' => 'unidad',
            'minimo' => 'mínimo',
            'stock_inicial.*' => 'stock inicial',
        ];
    }
}
