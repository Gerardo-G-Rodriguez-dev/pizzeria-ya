<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Ingrediente extends Model
{
    protected $table = 'ingredientes';

    protected $fillable = [
        'nombre',
        'precio',
        'producto_id',
        'cantidad_porcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'integer',
            'cantidad_porcion' => 'decimal:3',
            'activo' => 'boolean',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function pizzas(): BelongsToMany
    {
        return $this->belongsToMany(Pizza::class, 'pizza_ingrediente', 'ingrediente_id', 'pizza_id');
    }
}
