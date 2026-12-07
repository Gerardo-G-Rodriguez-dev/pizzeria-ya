<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quejas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('pedido_id')->constrained('pedidos');
            $tabla->foreignId('sucursal_id')->constrained('sucursales');
            $tabla->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $tabla->string('tipo', 30)->index();
            $tabla->text('descripcion');
            $tabla->text('comentario_repartidor')->nullable();
            $tabla->string('estado', 20)->default('abierta')->index();
            $tabla->text('solucion')->nullable();
            $tabla->timestamp('resuelta_en')->nullable();
            $tabla->timestamps();
        });

        Schema::create('notas_queja', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('queja_id')->constrained('quejas')->cascadeOnDelete();
            $tabla->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $tabla->text('texto');
            $tabla->boolean('es_sistema')->default(false);
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notas_queja');
        Schema::dropIfExists('quejas');
    }
};
