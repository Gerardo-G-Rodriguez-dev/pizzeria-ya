<?php

namespace App\Http\Requests\Panel;

use App\Enums\MotivoCancelacion;
use App\Http\Requests\Concerns\MensajesEnEspanol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudCancelacion extends FormRequest
{
    use MensajesEnEspanol;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motivo' => [
                'required',
                Rule::in([
                    MotivoCancelacion::SolicitadoPorCliente->value,
                    MotivoCancelacion::Otro->value,
                ]),
            ],
            'nota' => ['nullable', 'required_if:motivo,otro', 'string', 'max:500'],
            'devolver' => ['nullable', 'array'],
            'devolver.*' => ['integer'],
        ];
    }

    public function attributes(): array
    {
        return [
            'motivo' => 'motivo',
            'nota' => 'explicación del motivo',
        ];
    }
}
