<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Concerns\MensajesEnEspanol;
use App\Models\Empleado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Http\Requests\Concerns\NormalizaTelefono;

class SolicitudEmpleado extends FormRequest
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
            'nombre' => ['required', 'string', 'max:120'],
            'puesto' => ['required', Rule::in(Empleado::PUESTOS)],
            'turno' => ['required', Rule::in(Empleado::TURNOS)],
            'telefono' => ['required', 'string', 'regex:/^\d{3} \d{3} \d{4}$/'],
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')->where('activa', true)],
            'activo' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'puesto' => 'puesto',
            'turno' => 'turno',
            'telefono' => 'teléfono',
            'sucursal_id' => 'sucursal',
        ];
    }
}
