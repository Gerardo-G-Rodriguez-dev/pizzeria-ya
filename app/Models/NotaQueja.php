<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaQueja extends Model
{
    protected $table = 'notas_queja';

    protected $fillable = [
        'queja_id',
        'user_id',
        'texto',
        'es_sistema',
    ];

    protected function casts(): array
    {
        return [
            'es_sistema' => 'boolean',
        ];
    }

    public function queja(): BelongsTo
    {
        return $this->belongsTo(Queja::class, 'queja_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
