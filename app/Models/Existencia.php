<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Existencia extends Model
{
    protected $table = 'existencias';

    protected $fillable = [
        'producto_id',
        'sucursal_id',
        'cantidad',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:3',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function estaAgotada(): bool
    {
        return (float) $this->cantidad <= 0;
    }

    public function estaBaja(): bool
    {
        return (float) $this->cantidad < (float) $this->producto->minimo;
    }

    public function etiquetaEstado(): string
    {
        if (! $this->producto->activo) {
            return 'Inactivo';
        }

        if ($this->estaAgotada()) {
            return 'Agotado';
        }

        if ($this->estaBaja()) {
            return 'Bajo';
        }

        return 'Normal';
    }

    public function claseEstado(): string
    {
        return match ($this->etiquetaEstado()) {
            'Inactivo' => 'secondary',
            'Agotado', 'Bajo' => 'danger',
            default => 'success',
        };
    }
}
