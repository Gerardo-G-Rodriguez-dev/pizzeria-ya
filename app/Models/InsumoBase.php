<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InsumoBase extends Model
{
    protected $table = 'insumos_base';

    protected $fillable = [
        'producto_id',
        'cantidad',
        'escala_por_tamano',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:3',
            'escala_por_tamano' => 'boolean',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}
