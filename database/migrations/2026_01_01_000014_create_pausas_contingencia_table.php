<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pausas_contingencia', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $tabla->string('mensaje', 160)->nullable();
            $tabla->unsignedInteger('pedidos_cancelados')->default(0);
            $tabla->timestamp('reanudada_en')->nullable()->index();
            $tabla->foreignId('reanudada_por')->nullable()->constrained('users')->nullOnDelete();
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pausas_contingencia');
    }
};
