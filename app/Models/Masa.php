<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Masa extends Model
{
    protected $table = 'masas';

    protected $fillable = [
        'nombre',
        'ajuste_precio',
        'producto_id',
        'cantidad_consumo',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'ajuste_precio' => 'integer',
            'cantidad_consumo' => 'decimal:3',
            'activo' => 'boolean',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}
