<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredientes', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre')->unique();
            $tabla->unsignedInteger('precio');
            $tabla->foreignId('producto_id')
                ->nullable()
                ->constrained('productos')
                ->nullOnDelete();
            $tabla->decimal('cantidad_porcion', 10, 3)->default(0);
            $tabla->boolean('activo')->default(true);
            $tabla->timestamps();
        });

        Schema::create('pizzas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre')->unique();
            $tabla->text('descripcion')->nullable();
            $tabla->string('categoria', 30);
            $tabla->json('etiquetas')->nullable();
            $tabla->string('imagen')->nullable();
            $tabla->boolean('disponible')->default(true);
            $tabla->timestamps();
        });

        Schema::create('pizza_ingrediente', function (Blueprint $tabla) {
            $tabla->foreignId('pizza_id')->constrained('pizzas')->cascadeOnDelete();
            $tabla->foreignId('ingrediente_id')->constrained('ingredientes')->cascadeOnDelete();

            $tabla->primary(['pizza_id', 'ingrediente_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pizza_ingrediente');
        Schema::dropIfExists('pizzas');
        Schema::dropIfExists('ingredientes');
    }
};
