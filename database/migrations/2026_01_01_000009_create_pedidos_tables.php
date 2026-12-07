<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo_seguimiento', 12)->unique();
            $tabla->foreignId('sucursal_id')->constrained('sucursales');
            $tabla->string('nombre_cliente');
            $tabla->string('telefono', 20);
            $tabla->string('tipo', 20);
            $tabla->string('origen', 20)->default('pagina');
            $tabla->text('direccion')->nullable();
            $tabla->string('estado', 20)->default('recibido')->index();
            $tabla->string('metodo_pago', 20);
            $tabla->unsignedInteger('subtotal');
            $tabla->unsignedInteger('costo_envio')->default(0);
            $tabla->unsignedInteger('total');
            $tabla->string('motivo_cancelacion', 30)->nullable();
            $tabla->text('nota_cancelacion')->nullable();
            $tabla->string('cancelado_por', 20)->nullable();
            $tabla->timestamps();
        });

        Schema::create('pedido_detalles', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $tabla->string('tipo', 20);
            $tabla->foreignId('pizza_id')->nullable()->constrained('pizzas')->nullOnDelete();
            $tabla->foreignId('articulo_id')->nullable()->constrained('articulos')->nullOnDelete();
            $tabla->string('nombre');
            $tabla->string('tamano', 50)->nullable();
            $tabla->string('masa', 50)->nullable();
            $tabla->string('queso', 50)->nullable();
            $tabla->unsignedSmallInteger('cantidad')->default(1);
            $tabla->unsignedInteger('precio_unitario');
            $tabla->timestamps();
        });

        Schema::create('pedido_detalle_ingredientes', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('pedido_detalle_id')->constrained('pedido_detalles')->cascadeOnDelete();
            $tabla->foreignId('ingrediente_id')->nullable()->constrained('ingredientes')->nullOnDelete();
            $tabla->string('nombre');
            $tabla->unsignedTinyInteger('nivel');
            $tabla->timestamps();
        });

        Schema::create('historial_pedidos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $tabla->string('estado', 20);
            $tabla->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $tabla->string('nota')->nullable();
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_pedidos');
        Schema::dropIfExists('pedido_detalle_ingredientes');
        Schema::dropIfExists('pedido_detalles');
        Schema::dropIfExists('pedidos');
    }
};
