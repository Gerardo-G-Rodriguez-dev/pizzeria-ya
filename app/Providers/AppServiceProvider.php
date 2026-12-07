<?php

namespace App\Providers;

use App\Enums\RolUsuario;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\FiltroSucursal;
use App\Services\ServicioCarrito;
use App\Services\ServicioConfiguracion;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        collect(RolUsuario::cases())
            ->flatMap(fn (RolUsuario $rol) => $rol->permisos())
            ->unique()
            ->each(fn (string $permiso) => Gate::define(
                $permiso,
                fn (User $usuario) => $usuario->rol->puede($permiso)
            ));

        View::composer('layouts.comercial', function ($vista) {
            $configuracion = app(ServicioConfiguracion::class);
            $pausados = $configuracion->pedidosPausados();

            $vista->with('cantidadCarrito', app(ServicioCarrito::class)->cantidadTotal());
            $vista->with('pedidosPausados', $pausados);
            $vista->with('mensajePausa', $pausados ? $configuracion->mensajePausa() : null);
        });

        View::composer('layouts.panel', function ($vista) {
            $filtro = app(FiltroSucursal::class);

            $vista->with('sucursalesPanel', Sucursal::where('activa', true)->orderBy('id')->get());
            $vista->with('sucursalActivaId', $filtro->id());
            $vista->with('sucursalFija', $filtro->estaFija());
            $vista->with('pedidosPausados', app(ServicioConfiguracion::class)->pedidosPausados());
        });
    }
}