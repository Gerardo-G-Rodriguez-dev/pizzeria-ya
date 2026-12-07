<?php

namespace App\Models;

use App\Enums\TipoProducto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Producto extends Model
{
    use HasFactory;    
    protected $table = 'productos';

    public const UNIDADES = ['kg', 'L', 'pzas', 'porciones'];

    protected $fillable = [
        'nombre',
        'tipo',
        'categoria',
        'unidad',
        'minimo',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'minimo' => 'decimal:3',
            'activo' => 'boolean',
            'tipo' => TipoProducto::class,
        ];
    }

    public function existencias(): HasMany
    {
        return $this->hasMany(Existencia::class, 'producto_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'producto_id');
    }

    public function estaEnUso(): bool
    {
        return Ingrediente::where('producto_id', $this->id)->exists()
            || Masa::where('producto_id', $this->id)->exists()
            || Queso::where('producto_id', $this->id)->exists()
            || Articulo::where('producto_id', $this->id)->exists()
            || Tamano::where('caja_producto_id', $this->id)->exists()
            || InsumoBase::where('producto_id', $this->id)->exists()
            || MovimientoInventario::where('producto_id', $this->id)->whereNotNull('pedido_id')->exists();
    }
}
