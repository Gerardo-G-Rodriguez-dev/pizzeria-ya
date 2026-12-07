<?php

namespace App\Http\Requests\Concerns;

trait MensajesEnEspanol
{
    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'required_if' => 'El campo :attribute es obligatorio con la opción elegida.',
            'integer' => 'El campo :attribute no es válido.',
            'numeric' => 'El campo :attribute debe ser un número.',
            'string' => 'El campo :attribute no es válido.',
            'array' => 'El campo :attribute no es válido.',
            'boolean' => 'El campo :attribute no es válido.',
            'distinct' => 'El campo :attribute tiene valores repetidos.',
            'between' => 'El campo :attribute no es válido.',
            'min' => 'El campo :attribute no es válido.',
            'gt' => 'El campo :attribute debe ser mayor que cero.',
            'max' => 'El campo :attribute excede el tamaño permitido.',
            'in' => 'La opción elegida en :attribute no es válida.',
            'enum' => 'La opción elegida en :attribute no es válida.',
            'exists' => 'La opción elegida en :attribute ya no está disponible.',
            'unique' => 'Ya existe un registro con ese valor en :attribute.',
            'regex' => 'El formato de :attribute no es válido.',
            'email' => 'El campo :attribute debe ser un correo válido.',
            'image' => 'El archivo de :attribute debe ser una imagen.',
            'mimes' => 'El archivo de :attribute debe ser JPG, PNG o WEBP.',
        ];
    }
}
