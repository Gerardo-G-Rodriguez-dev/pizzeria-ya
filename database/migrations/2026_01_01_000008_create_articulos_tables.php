<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias_menu', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre')->unique();
            $tabla->unsignedSmallInteger('orden')->default(0);
            $tabla->timestamps();
        });

        Schema::create('articulos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('categoria_menu_id')->constrained('categorias_menu');
            $tabla->string('nombre');
            $tabla->unsignedInteger('precio');
            $tabla->string('descripcion')->nullable();
            $tabla->string('imagen')->nullable();
            $tabla->foreignId('producto_id')
                ->nullable()
                ->constrained('productos')
                ->nullOnDelete();
            $tabla->decimal('cantidad_consumo', 10, 3)->default(1);
            $tabla->boolean('activo')->default(true);
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articulos');
        Schema::dropIfExists('categorias_menu');
    }
};
