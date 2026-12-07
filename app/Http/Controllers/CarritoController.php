<?php

namespace App\Http\Controllers;

use App\Enums\MetodoPago;
use App\Enums\TipoPedido;
use App\Http\Requests\SolicitudAgregado;
use App\Http\Requests\SolicitudPizza;
use App\Models\Articulo;
use App\Models\Pizza;
use App\Models\Sucursal;
use App\Services\CalculadoraPrecios;
use App\Services\ServicioCarrito;
use App\Services\ServicioConfiguracion;
use App\Support\ComposicionPizza;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class CarritoController extends Controller
{
    public function __construct(
        private readonly ServicioCarrito $carrito,
        private readonly CalculadoraPrecios $calculadora,
        private readonly ServicioConfiguracion $configuracion,
    ) {}

    public function mostrar(): View
    {
        $resumen = $this->carrito->resumen();

        return view('comercial.carrito', [
            'lineas' => $resumen['lineas'],
            'subtotal' => $resumen['subtotal'],
            'sucursales' => Sucursal::where('activa', true)->orderBy('id')->get(),
            'costoEnvio' => $this->configuracion->costoEnvio(),
            'pedidoMinimo' => $this->configuracion->pedidoMinimo(),
            'pausado' => $this->configuracion->pedidosPausados(),
            'cuentaTransferencia' => config('pizzeria.cuenta_transferencia'),
            'tiposPedido' => TipoPedido::cases(),
            'metodosPago' => MetodoPago::cases(),
        ]);
    }

    public function guardarPizza(SolicitudPizza $solicitud): JsonResponse
    {
        $datos = $solicitud->validated();

        $composicion = ComposicionPizza::desdeArreglo($datos);
        $indice = isset($datos['indice']) ? (int) $datos['indice'] : null;

        $this->carrito->agregarPizza($composicion, $indice);

        return response()->json([
            'cantidad' => $this->carrito->cantidadTotal(),
        ]);
    }

    public function agregarRapido(SolicitudAgregado $solicitud): RedirectResponse
    {
        $datos = $solicitud->validated();

        if ($datos['tipo'] === ServicioCarrito::TIPO_PIZZA) {
            $pizza = Pizza::with('ingredientes')
                ->where('disponible', true)
                ->findOrFail($datos['id']);

            $this->carrito->agregarPizza($this->calculadora->composicionBase($pizza));
        } else {
            $articulo = Articulo::where('activo', true)->findOrFail($datos['id']);

            $this->carrito->agregarArticulo($articulo->id);
        }

        return redirect()->route('carrito');
    }

    public function eliminar(int $indice): RedirectResponse
    {
        $this->carrito->eliminar($indice);

        return redirect()->route('carrito');
    }

    public function vaciar(): RedirectResponse
    {
        $this->carrito->vaciar();

        return redirect()->route('carrito');
    }
}
