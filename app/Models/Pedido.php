<?php

namespace App\Models;

use App\Enums\CanceladoPor;
use App\Enums\EstadoPedido;
use App\Enums\MetodoPago;
use App\Enums\MotivoCancelacion;
use App\Enums\OrigenPedido;
use App\Enums\TipoPedido;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pedido extends Model
{
    use HasFactory;    
    protected $table = 'pedidos';

    protected $fillable = [
        'codigo_seguimiento',
        'sucursal_id',
        'nombre_cliente',
        'telefono',
        'tipo',
        'origen',
        'direccion',
        'estado',
        'metodo_pago',
        'subtotal',
        'costo_envio',
        'total',
        'motivo_cancelacion',
        'nota_cancelacion',
        'cancelado_por',
        'merma_pendiente'
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoPedido::class,
            'origen' => OrigenPedido::class,
            'estado' => EstadoPedido::class,
            'metodo_pago' => MetodoPago::class,
            'motivo_cancelacion' => MotivoCancelacion::class,
            'cancelado_por' => CanceladoPor::class,
            'subtotal' => 'integer',
            'costo_envio' => 'integer',
            'total' => 'integer',
            'merma_pendiente' => 'boolean',            
        ];
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(PedidoDetalle::class, 'pedido_id');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialPedido::class, 'pedido_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'pedido_id');
    }

    public function quejas(): HasMany
    {
        return $this->hasMany(Queja::class, 'pedido_id');
    }
}
