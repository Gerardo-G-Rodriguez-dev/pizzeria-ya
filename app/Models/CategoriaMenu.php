<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaMenu extends Model
{
    protected $table = 'categorias_menu';

    protected $fillable = [
        'nombre',
        'orden',
    ];

    public function articulos(): HasMany
    {
        return $this->hasMany(Articulo::class, 'categoria_menu_id');
    }
}
