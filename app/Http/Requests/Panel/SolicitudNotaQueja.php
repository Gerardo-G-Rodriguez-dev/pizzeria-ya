<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Concerns\MensajesEnEspanol;
use Illuminate\Foundation\Http\FormRequest;

class SolicitudNotaQueja extends FormRequest
{
    use MensajesEnEspanol;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'texto' => ['required', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'texto' => 'nota',
        ];
    }
}
