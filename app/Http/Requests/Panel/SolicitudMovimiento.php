<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Concerns\MensajesEnEspanol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudMovimiento extends FormRequest
{
    use MensajesEnEspanol;

    public const TIPOS = ['entrada', 'merma', 'ajuste'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $reglaCantidad = $this->input('tipo') === 'ajuste' ? 'min:0' : 'gt:0';

        return [
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
            'tipo' => ['required', Rule::in(self::TIPOS)],
            'cantidad' => ['required', 'numeric', $reglaCantidad, 'max:999999'],
            'nota' => ['nullable', 'required_if:tipo,merma,ajuste', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'sucursal_id' => 'sucursal',
            'tipo' => 'tipo de movimiento',
            'cantidad' => 'cantidad',
            'nota' => 'nota',
        ];
    }
}
