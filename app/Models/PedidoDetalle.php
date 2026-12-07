<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PedidoDetalle extends Model
{
    public const TIPO_PIZZA = 'pizza';

    public const TIPO_ARTICULO = 'articulo';

    protected $table = 'pedido_detalles';

    protected $fillable = [
        'pedido_id',
        'tipo',
        'pizza_id',
        'articulo_id',
        'nombre',
        'tamano',
        'masa',
        'queso',
        'cantidad',
        'precio_unitario',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'precio_unitario' => 'integer',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function pizza(): BelongsTo
    {
        return $this->belongsTo(Pizza::class, 'pizza_id');
    }

    public function articulo(): BelongsTo
    {
        return $this->belongsTo(Articulo::class, 'articulo_id');
    }

    public function ingredientes(): HasMany
    {
        return $this->hasMany(PedidoDetalleIngrediente::class, 'pedido_detalle_id');
    }
}
