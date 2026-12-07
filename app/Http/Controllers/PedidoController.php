<?php

namespace App\Http\Controllers;

use App\Exceptions\PedidoInvalidoException;
use App\Exceptions\StockInsuficienteException;
use App\Http\Requests\SolicitudPedido;
use App\Services\ServicioCarrito;
use App\Services\ServicioPedidos;
use Illuminate\Http\RedirectResponse;

class PedidoController extends Controller
{
    public function __construct(
        private readonly ServicioCarrito $carrito,
        private readonly ServicioPedidos $servicioPedidos,
    ) {}

    public function guardar(SolicitudPedido $solicitud): RedirectResponse
    {
        $this->carrito->depurar();

        if ($this->carrito->estaVacio()) {
            return redirect()
                ->route('carrito')
                ->withErrors(['pedido' => 'Tu carrito está vacío.']);
        }

        $datos = $solicitud->validated();

        try {
            $pedido = $this->servicioPedidos->crear(
                cliente: $datos,
                composiciones: $this->carrito->composiciones(),
                lineasArticulos: $this->carrito->lineasArticulos(),
                sucursalId: isset($datos['sucursal_id']) ? (int) $datos['sucursal_id'] : null,
            );
        } catch (StockInsuficienteException $excepcion) {
            return back()
                ->withInput()
                ->withErrors(['pedido' => $this->mensajeDeFaltantes($excepcion->faltantes())]);
        } catch (PedidoInvalidoException $excepcion) {
            return back()
                ->withInput()
                ->withErrors(['pedido' => $excepcion->getMessage()]);
        }

        $this->carrito->vaciar();

        return redirect()
            ->route('seguimiento.mostrar', $pedido->codigo_seguimiento)
            ->with('pedido_realizado', true);
    }

    private function mensajeDeFaltantes(array $faltantes): string
    {
        $nombres = collect($faltantes)->pluck('producto')->unique()->join(', ');

        return "Por ahora no podemos preparar tu pedido completo. Hace falta: {$nombres}. "
            .'Prueba con menos productos o inténtalo más tarde.';
    }
}
