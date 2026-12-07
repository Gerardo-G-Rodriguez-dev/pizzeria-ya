<?php

namespace App\Http\Requests\Concerns;

use App\Support\Formato;

trait NormalizaTelefono
{
    protected function prepareForValidation(): void
    {
        if ($this->has('telefono')) {
            $this->merge(['telefono' => Formato::telefono($this->input('telefono'))]);
        }
    }
}