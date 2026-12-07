<?php

use App\Http\Controllers\Panel\ConfiguracionPanelController;
use App\Http\Controllers\Panel\IncidenciaPanelController;
use App\Http\Controllers\Panel\InventarioPanelController;
use App\Http\Controllers\Panel\MenuPanelController;
use App\Http\Controllers\Panel\PedidoPanelController;
use App\Http\Controllers\Panel\PersonalPanelController;
use App\Http\Controllers\Panel\QuejaPanelController;
use App\Http\Controllers\Panel\ReportePanelController;
use App\Http\Controllers\Panel\SesionPanelController;
use App\Http\Controllers\Panel\SucursalPanelController;
use App\Http\Controllers\Panel\TableroPanelController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Panel\ExportacionPanelController;

Route::prefix('admin')
    ->name('panel.')
    ->group(function () {
        Route::middleware('guest')->group(function () {
            Route::get('ingresar', [SesionPanelController::class, 'formulario'])->name('ingresar');

            Route::post('ingresar', [SesionPanelController::class, 'iniciar'])
                ->middleware('throttle:10,1')
                ->name('ingresar.enviar');
        });

        Route::middleware('auth')->group(function () {
            Route::post('salir', [SesionPanelController::class, 'cerrar'])->name('salir');
            Route::post('sucursal', [SucursalPanelController::class, 'cambiar'])->name('sucursal');

            Route::get('/', [TableroPanelController::class, 'mostrar'])
                ->middleware('permiso:tablero')
                ->name('inicio');

            Route::middleware('permiso:pedidos.ver')->group(function () {
                Route::get('pedidos', [PedidoPanelController::class, 'index'])->name('pedidos.index');

                Route::get('pedidos/firma', [PedidoPanelController::class, 'firma'])
                    ->middleware('throttle:60,1')
                    ->name('pedidos.firma');

                Route::middleware('permiso:pedidos.crear')->group(function () {
                    Route::get('pedidos/nuevo', [PedidoPanelController::class, 'create'])->name('pedidos.create');
                    Route::post('pedidos/nuevo', [PedidoPanelController::class, 'store'])->name('pedidos.store');
                    Route::post('pedidos/cotizar', [PedidoPanelController::class, 'cotizar'])
                        ->middleware('throttle:120,1')
                        ->name('pedidos.cotizar');
                });

                Route::get('pedidos/{pedido}', [PedidoPanelController::class, 'show'])
                    ->whereNumber('pedido')
                    ->name('pedidos.show');

                Route::post('pedidos/{pedido}/estado', [PedidoPanelController::class, 'cambiarEstado'])
                    ->name('pedidos.estado');

                Route::post('pedidos/{pedido}/cancelar', [PedidoPanelController::class, 'cancelar'])
                    ->name('pedidos.cancelar');
                Route::post('pedidos/{pedido}/merma', [PedidoPanelController::class, 'registrarMerma'])
                    ->middleware('permiso:pedidos.registrar_merma')
                    ->name('pedidos.merma');     
                Route::get('pedidos/{pedido}/consulta', [PedidoPanelController::class, 'consultar'])
                    ->whereNumber('pedido')
                    ->middleware('throttle:60,1')
                    ->name('pedidos.consulta');                               
            });

            Route::middleware('permiso:menu.editar')->group(function () {
                Route::get('menu', [MenuPanelController::class, 'index'])->name('menu.index');
                Route::post('menu/precio', [MenuPanelController::class, 'calcularPrecio'])->name('menu.precio');
                Route::post('menu/{pizza}/disponibilidad', [MenuPanelController::class, 'alternarDisponibilidad'])
                    ->name('menu.disponibilidad');

                Route::middleware('permiso:menu.administrar')->group(function () {
                    Route::get('menu/create', [MenuPanelController::class, 'create'])->name('menu.create');
                    Route::post('menu', [MenuPanelController::class, 'store'])->name('menu.store');
                    Route::delete('menu/{pizza}', [MenuPanelController::class, 'destroy'])->name('menu.destroy');
                });

                Route::get('menu/{pizza}/edit', [MenuPanelController::class, 'edit'])->name('menu.edit');
                Route::put('menu/{pizza}', [MenuPanelController::class, 'update'])->name('menu.update');
            });

            Route::middleware('permiso:inventario.usar')->group(function () {
                Route::post('inventario/{producto}/movimientos', [InventarioPanelController::class, 'registrarMovimiento'])
                    ->name('inventario.movimientos');

                Route::resource('inventario', InventarioPanelController::class)
                    ->parameters(['inventario' => 'producto'])
                    ->except(['destroy']);

                Route::delete('inventario/{producto}', [InventarioPanelController::class, 'destroy'])
                    ->middleware('permiso:inventario.eliminar')
                    ->name('inventario.destroy');
            });

            Route::middleware('permiso:personal.usar')->group(function () {
                Route::resource('personal', PersonalPanelController::class)
                    ->parameters(['personal' => 'empleado'])
                    ->except(['show']);
            });

            Route::middleware('permiso:quejas.ver')->group(function () {
                Route::get('quejas', [QuejaPanelController::class, 'index'])->name('quejas.index');

                Route::middleware('permiso:quejas.crear')->group(function () {
                    Route::get('quejas/nueva', [QuejaPanelController::class, 'create'])->name('quejas.create');
                    Route::post('quejas', [QuejaPanelController::class, 'store'])->name('quejas.store');
                });

                Route::get('quejas/{queja}', [QuejaPanelController::class, 'show'])
                    ->whereNumber('queja')
                    ->name('quejas.show');

                Route::middleware('permiso:quejas.gestionar')->group(function () {
                    Route::post('quejas/{queja}/notas', [QuejaPanelController::class, 'agregarNota'])
                        ->whereNumber('queja')
                        ->name('quejas.notas');

                    Route::post('quejas/{queja}/estado', [QuejaPanelController::class, 'cambiarEstado'])
                        ->whereNumber('queja')
                        ->name('quejas.estado');
                });
            });

            Route::get('incidencias', [IncidenciaPanelController::class, 'index'])
                ->middleware('permiso:incidencias.ver')
                ->name('incidencias');
            Route::get('reportes', [ReportePanelController::class, 'index'])
                ->middleware('permiso:reportes.ver')
                ->name('reportes');

            Route::get('reportes/quejas', [ReportePanelController::class, 'quejas'])
                ->middleware('permiso:reportes.ver,reportes.quejas')
                ->name('reportes.quejas');

            Route::prefix('exportar')
                ->name('exportar.')
                ->middleware('throttle:30,1')
                ->group(function () {
                    Route::get('pedidos/{formato}', [ExportacionPanelController::class, 'pedidos'])
                        ->middleware('permiso:pedidos.ver')
                        ->whereIn('formato', ['pdf', 'xlsx'])
                        ->name('pedidos');

                    Route::get('inventario/{formato}', [ExportacionPanelController::class, 'inventario'])
                        ->middleware('permiso:inventario.usar')
                        ->whereIn('formato', ['pdf', 'xlsx'])
                        ->name('inventario');

                    Route::get('personal/{formato}', [ExportacionPanelController::class, 'personal'])
                        ->middleware('permiso:personal.usar')
                        ->whereIn('formato', ['pdf', 'xlsx'])
                        ->name('personal');

                    Route::get('quejas/{formato}', [ExportacionPanelController::class, 'quejas'])
                        ->middleware('permiso:quejas.ver')
                        ->whereIn('formato', ['pdf', 'xlsx'])
                        ->name('quejas');

                    Route::get('reportes/quejas/{formato}', [ExportacionPanelController::class, 'reportesQuejas'])
                        ->middleware('permiso:reportes.ver,reportes.quejas')
                        ->whereIn('formato', ['pdf', 'xlsx'])
                        ->name('reportes.quejas');

                    Route::get('reportes/{formato}', [ExportacionPanelController::class, 'reportes'])
                        ->middleware('permiso:reportes.ver')
                        ->whereIn('formato', ['pdf', 'xlsx'])
                        ->name('reportes');
                });

            Route::middleware('permiso:configuracion.usar')->group(function () {
                Route::get('configuracion', [ConfiguracionPanelController::class, 'mostrar'])
                    ->name('configuracion');
                Route::put('configuracion/envio', [ConfiguracionPanelController::class, 'actualizarEnvio'])
                    ->name('configuracion.envio');
                Route::post('configuracion/pausa', [ConfiguracionPanelController::class, 'pausar'])
                    ->name('configuracion.pausar');
                Route::post('configuracion/reanudar', [ConfiguracionPanelController::class, 'reanudar'])
                    ->name('configuracion.reanudar');
            });
        });
    });
