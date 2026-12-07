<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Empleado extends Model
{
    use HasFactory;    
    protected $table = 'empleados';

    public const PUESTOS = ['Cocina', 'Caja', 'Repartidor', 'Recursos Humanos'];

    public const TURNOS = ['Matutino', 'Vespertino', 'Nocturno'];

    protected $fillable = [
        'nombre',
        'puesto',
        'turno',
        'telefono',
        'activo',
        'sucursal_id',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }
}
