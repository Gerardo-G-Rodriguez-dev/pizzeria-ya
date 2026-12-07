<?php

use App\Http\Controllers\Api\V1\CatalogoController;
use App\Http\Controllers\Api\V1\PrecioController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware('throttle:120,1')
    ->group(function () {
        Route::get('pizzas', [CatalogoController::class, 'pizzas'])->name('pizzas');
        Route::get('ingredientes', [CatalogoController::class, 'ingredientes'])->name('ingredientes');
        Route::get('tamanos', [CatalogoController::class, 'tamanos'])->name('tamanos');
        Route::get('masas', [CatalogoController::class, 'masas'])->name('masas');
        Route::get('quesos', [CatalogoController::class, 'quesos'])->name('quesos');

        Route::post('precio', [PrecioController::class, 'calcular'])->name('precio');
    });