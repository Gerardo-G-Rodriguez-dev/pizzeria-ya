<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleados', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre');
            $tabla->string('puesto', 30);
            $tabla->string('turno', 30);
            $tabla->string('telefono', 20);
            $tabla->boolean('activo')->default(true);
            $tabla->foreignId('sucursal_id')->constrained('sucursales');
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleados');
    }
};
