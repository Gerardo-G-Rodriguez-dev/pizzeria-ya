<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tamano extends Model
{
    protected $table = 'tamanos';

    protected $fillable = [
        'nombre',
        'ajuste_precio',
        'factor_consumo',
        'caja_producto_id',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'ajuste_precio' => 'integer',
            'factor_consumo' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'caja_producto_id');
    }
}
