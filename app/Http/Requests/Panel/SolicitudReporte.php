<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Concerns\MensajesEnEspanol;
use Illuminate\Foundation\Http\FormRequest;

class SolicitudReporte extends FormRequest
{
    use MensajesEnEspanol {
        messages as private mensajesGenerales;
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'desde' => ['nullable', 'date', 'before_or_equal:today'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->mensajesGenerales(), [
            'date' => 'La :attribute no es válida.',
            'after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
            'before_or_equal' => 'La :attribute no puede ser futura.',
        ]);
    }

    public function attributes(): array
    {
        return [
            'desde' => 'fecha inicial',
            'hasta' => 'fecha final',
        ];
    }
}
