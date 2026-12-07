<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PausaContingencia extends Model
{
    protected $table = 'pausas_contingencia';

    protected $fillable = [
        'user_id',
        'mensaje',
        'pedidos_cancelados',
        'reanudada_en',
        'reanudada_por',
    ];

    protected function casts(): array
    {
        return [
            'pedidos_cancelados' => 'integer',
            'reanudada_en' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reanudadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reanudada_por');
    }

    public function estaActiva(): bool
    {
        return $this->reanudada_en === null;
    }

    public function duracion(): string
    {
        $fin = $this->reanudada_en ?? now();
        $minutos = max(0, intdiv($fin->getTimestamp() - $this->created_at->getTimestamp(), 60));

        if ($minutos < 60) {
            return $minutos.' min';
        }

        $horas = intdiv($minutos, 60);
        $resto = $minutos % 60;

        return $resto === 0 ? $horas.' h' : $horas.' h '.$resto.' min';
    }
}
