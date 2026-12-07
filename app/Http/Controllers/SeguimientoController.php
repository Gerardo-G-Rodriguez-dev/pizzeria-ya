<?php

namespace App\Http\Controllers;

use App\Exceptions\PedidoInvalidoException;
use App\Models\Pedido;
use App\Services\ServicioCancelaciones;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SeguimientoController extends Controller
{
    public function __construct(private readonly ServicioCancelaciones $cancelaciones) {}

    public function formulario(): View
    {
        return view('comercial.buscar_pedido');
    }

    public function buscar(Request $solicitud): RedirectResponse
    {
        $datos = $solicitud->validate(
            ['codigo' => ['required', 'string', 'max:20']],
            ['codigo.required' => 'Escribe tu código de seguimiento.']
        );

        $codigo = $this->normalizarCodigo($datos['codigo']);

        if (! Pedido::where('codigo_seguimiento', $codigo)->exists()) {
            return back()
                ->withInput()
                ->withErrors(['codigo' => 'No encontramos un pedido con ese código.']);
        }

        return redirect()->route('seguimiento.mostrar', $codigo);
    }

    public function mostrar(string $codigo): View
    {
        $pedido = $this->buscarPedido($codigo);

        $niveles = collect(config('pizzeria.niveles'))->map(fn (array $nivel) => $nivel['etiqueta'])->all();

        return view('comercial.seguimiento', [
            'pedido' => $pedido,
            'puedeCancelar' => $this->cancelaciones->puedeCancelarElCliente($pedido),
            'niveles' => $niveles,
            'cuentaTransferencia' => config('pizzeria.cuenta_transferencia'),
        ]);
    }

    public function estado(string $codigo): JsonResponse
    {
        $pedido = $this->buscarPedido($codigo);
        $puedeCancelar = $this->cancelaciones->puedeCancelarElCliente($pedido);

        return response()->json([
            'estado' => $pedido->estado->value,
            'etiqueta' => $pedido->estado->etiqueta(),
            'mensaje' => $pedido->estado->mensajeParaCliente(),
            'tipo_aviso' => $pedido->estado->tipoAviso(),
            'puede_cancelar' => $puedeCancelar,
            'finalizado' => $pedido->estado->esFinal(),
            'html' => view('comercial.parciales.estado_pedido', [
                'pedido' => $pedido,
                'puedeCancelar' => $puedeCancelar,
            ])->render(),
        ]);
    }

    public function cancelar(string $codigo): RedirectResponse
    {
        $pedido = $this->buscarPedido($codigo);

        try {
            $this->cancelaciones->cancelarPorCliente($pedido);
        } catch (PedidoInvalidoException $excepcion) {
            return back()->withErrors(['pedido' => $excepcion->getMessage()]);
        }

        return redirect()
            ->route('seguimiento.mostrar', $pedido->codigo_seguimiento)
            ->with('estado', 'Tu pedido fue cancelado.');
    }

    private function buscarPedido(string $codigo): Pedido
    {
        return Pedido::with(['detalles.ingredientes', 'sucursal', 'historial'])
            ->where('codigo_seguimiento', $this->normalizarCodigo($codigo))
            ->firstOrFail();
    }

    private function normalizarCodigo(string $codigo): string
    {
        return Str::upper(trim($codigo));
    }
}
