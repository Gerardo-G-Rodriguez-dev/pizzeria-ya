<?php

namespace App\Http\Requests;

use App\Enums\MetodoPago;
use App\Enums\TipoPedido;
use App\Http\Requests\Concerns\MensajesEnEspanol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Http\Requests\Concerns\NormalizaTelefono;

class SolicitudPedido extends FormRequest
{
    use MensajesEnEspanol;
    use NormalizaTelefono;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre_cliente' => ['required', 'string', 'max:120'],
            'telefono' => ['required', 'string', 'regex:/^\d{3} \d{3} \d{4}$/'],
            'tipo' => ['required', Rule::enum(TipoPedido::class)],
            'direccion' => ['required_if:tipo,domicilio', 'nullable', 'string', 'max:255'],
            'sucursal_id' => [
                'required_if:tipo,recoger',
                'nullable',
                'integer',
                Rule::exists('sucursales', 'id')->where('activa', true),
            ],
            'metodo_pago' => ['required', Rule::enum(MetodoPago::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre_cliente' => 'nombre',
            'telefono' => 'teléfono',
            'tipo' => 'tipo de pedido',
            'direccion' => 'dirección',
            'sucursal_id' => 'sucursal',
            'metodo_pago' => 'método de pago',
        ];
    }
}
