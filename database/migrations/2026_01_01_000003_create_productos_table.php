<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre')->unique();
            $tabla->string('tipo', 30);
            $tabla->string('categoria', 50);
            $tabla->string('unidad', 20);
            $tabla->decimal('minimo', 12, 3)->default(0);
            $tabla->boolean('activo')->default(true);
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
