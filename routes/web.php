<?php

use App\Http\Controllers\ArmadorController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\SeguimientoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [InicioController::class, 'mostrar'])->name('inicio');

Route::get('/arma-tu-pizza/{indice?}', [ArmadorController::class, 'mostrar'])
    ->whereNumber('indice')
    ->name('armador');

Route::controller(CarritoController::class)
    ->prefix('carrito')
    ->group(function () {
        Route::get('/', 'mostrar')->name('carrito');
        Route::post('/pizza', 'guardarPizza')->name('carrito.pizza');
        Route::post('/rapido', 'agregarRapido')->name('carrito.rapido');
        Route::delete('/{indice}', 'eliminar')->whereNumber('indice')->name('carrito.eliminar');
        Route::delete('/', 'vaciar')->name('carrito.vaciar');
    });

Route::post('/pedido', [PedidoController::class, 'guardar'])->name('pedido.guardar');

Route::controller(SeguimientoController::class)
    ->prefix('seguimiento')
    ->group(function () {
        Route::get('/', 'formulario')->name('seguimiento.formulario');
        Route::post('/', 'buscar')->middleware('throttle:30,1')->name('seguimiento.buscar');
        Route::get('/{codigo}', 'mostrar')->middleware('throttle:30,1')->name('seguimiento.mostrar');
        Route::get('/{codigo}/estado', 'estado')->middleware('throttle:120,1')->name('seguimiento.estado');
        Route::post('/{codigo}/cancelar', 'cancelar')->middleware('throttle:30,1')->name('seguimiento.cancelar');
    });

require __DIR__.'/admin.php';
