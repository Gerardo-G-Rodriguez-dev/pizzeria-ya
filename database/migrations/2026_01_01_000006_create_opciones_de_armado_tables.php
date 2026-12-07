<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tamanos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre')->unique();
            $tabla->integer('ajuste_precio')->default(0);
            $tabla->decimal('factor_consumo', 4, 2)->default(1);
            $tabla->foreignId('caja_producto_id')
                ->nullable()
                ->constrained('productos')
                ->nullOnDelete();
            $tabla->boolean('activo')->default(true);
            $tabla->timestamps();
        });

        Schema::create('masas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre')->unique();
            $tabla->integer('ajuste_precio')->default(0);
            $tabla->foreignId('producto_id')
                ->nullable()
                ->constrained('productos')
                ->nullOnDelete();
            $tabla->decimal('cantidad_consumo', 10, 3)->default(0);
            $tabla->boolean('activo')->default(true);
            $tabla->timestamps();
        });

        Schema::create('quesos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre')->unique();
            $tabla->integer('ajuste_precio')->default(0);
            $tabla->foreignId('producto_id')
                ->nullable()
                ->constrained('productos')
                ->nullOnDelete();
            $tabla->decimal('cantidad_consumo', 10, 3)->default(0);
            $tabla->boolean('activo')->default(true);
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quesos');
        Schema::dropIfExists('masas');
        Schema::dropIfExists('tamanos');
    }
};
