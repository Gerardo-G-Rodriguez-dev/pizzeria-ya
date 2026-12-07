<?php

namespace App\Models;

use App\Enums\EstadoQueja;
use App\Enums\TipoQueja;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Queja extends Model
{
    use HasFactory;    
    protected $table = 'quejas';

    protected $fillable = [
        'pedido_id',
        'sucursal_id',
        'user_id',
        'tipo',
        'descripcion',
        'comentario_repartidor',
        'estado',
        'solucion',
        'resuelta_en',
    ];

    protected static function booted(): void
    {
        static::updating(function (Queja $queja) {
            if ($queja->isDirty(['descripcion', 'pedido_id'])) {
                throw new LogicException('La descripción original y el pedido de una queja no se modifican. Agrega una nota.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'tipo' => TipoQueja::class,
            'estado' => EstadoQueja::class,
            'resuelta_en' => 'datetime',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function registradaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function notas(): HasMany
    {
        return $this->hasMany(NotaQueja::class, 'queja_id');
    }
}
