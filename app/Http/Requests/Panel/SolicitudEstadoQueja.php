<?php

namespace App\Http\Requests\Panel;

use App\Enums\EstadoQueja;
use App\Http\Requests\Concerns\MensajesEnEspanol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudEstadoQueja extends FormRequest
{
    use MensajesEnEspanol;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::enum(EstadoQueja::class)],
            'solucion' => ['nullable', 'required_if:estado,resuelta', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'estado' => 'estado',
            'solucion' => 'solución',
        ];
    }
}
