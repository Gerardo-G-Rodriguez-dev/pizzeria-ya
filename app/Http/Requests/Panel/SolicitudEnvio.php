<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Concerns\MensajesEnEspanol;
use Illuminate\Foundation\Http\FormRequest;

class SolicitudEnvio extends FormRequest
{
    use MensajesEnEspanol;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'costo_envio' => ['required', 'integer', 'min:0', 'max:1000'],
            'pedido_minimo' => ['required', 'integer', 'min:0', 'max:10000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'costo_envio' => 'costo de envío',
            'pedido_minimo' => 'pedido mínimo',
        ];
    }
}
