<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Articulo extends Model
{
    protected $table = 'articulos';

    protected $fillable = [
        'categoria_menu_id',
        'nombre',
        'precio',
        'descripcion',
        'imagen',
        'producto_id',
        'cantidad_consumo',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'integer',
            'cantidad_consumo' => 'decimal:3',
            'activo' => 'boolean',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaMenu::class, 'categoria_menu_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function urlImagen(): string
    {
        return asset('img/'.($this->imagen ?: 'placeholder.jpg'));
    }
}
