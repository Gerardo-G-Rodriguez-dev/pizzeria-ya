<?php

namespace App\Http\Requests\Panel;

use App\Enums\TipoQueja;
use App\Http\Requests\Concerns\MensajesEnEspanol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudQueja extends FormRequest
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
        $tipos = array_map(
            fn (TipoQueja $tipo) => $tipo->value,
            $this->user()->rol->tiposQuejaVisibles()
        );

        return [
            'pedido' => ['required', 'string', 'max:30'],
            'tipo' => ['required', Rule::in($tipos)],
            'descripcion' => ['required', 'string', 'min:10', 'max:1000'],
            'comentario_repartidor' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->mensajesGenerales(), [
            'descripcion.min' => 'Describe la queja con al menos :min caracteres.',
        ]);
    }

    public function attributes(): array
    {
        return [
            'pedido' => 'pedido',
            'tipo' => 'tipo de queja',
            'descripcion' => 'descripción',
            'comentario_repartidor' => 'comentario del repartidor',
        ];
    }
}
