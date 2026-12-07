<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pizza extends Model
{
    use HasFactory;    
    protected $table = 'pizzas';

    public const CATEGORIAS = ['Clásica', 'Picante', 'Especial', 'Personalizada'];

    public const ETIQUETAS = ['Sin gluten', 'Vegetariana', 'Picante'];

    protected $fillable = [
        'nombre',
        'descripcion',
        'categoria',
        'etiquetas',
        'imagen',
        'disponible',
    ];

    protected function casts(): array
    {
        return [
            'etiquetas' => 'array',
            'disponible' => 'boolean',
        ];
    }

    public function ingredientes(): BelongsToMany
    {
        return $this->belongsToMany(Ingrediente::class, 'pizza_ingrediente', 'pizza_id', 'ingrediente_id');
    }

    public function descripcionVisible(): string
    {
        if (filled($this->descripcion)) {
            return $this->descripcion;
        }

        return $this->ingredientes->pluck('nombre')->join(', ');
    }

    public function urlImagen(): string
    {
        return asset('img/'.($this->imagen ?: 'placeholder.jpg'));
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(PedidoDetalle::class, 'pizza_id');
    }
}
