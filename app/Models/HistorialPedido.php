<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialPedido extends Model
{
    protected $table = 'historial_pedidos';

    protected $fillable = [
        'pedido_id',
        'estado',
        'user_id',
        'nota',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoPedido::class,
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
