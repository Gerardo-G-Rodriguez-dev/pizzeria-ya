<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoPedido;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\SolicitudEnvio;
use App\Http\Requests\Panel\SolicitudPausa;
use App\Models\Pedido;
use App\Services\ServicioConfiguracion;
use App\Services\ServicioPausas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConfiguracionPanelController extends Controller
{
    public function __construct(
        private readonly ServicioConfiguracion $configuracion,
        private readonly ServicioPausas $pausas,
    ) {}

    public function mostrar(): View
    {
        $pendientes = Pedido::whereIn('estado', [
            EstadoPedido::Recibido->value,
            EstadoPedido::EnPreparacion->value,
        ])->count();

        return view('panel.configuracion.index', [
            'pausado' => $this->configuracion->pedidosPausados(),
            'mensajePausa' => $this->configuracion->mensajePausaPersonalizado(),
            'costoEnvio' => $this->configuracion->costoEnvio(),
            'pedidoMinimo' => $this->configuracion->pedidoMinimo(),
            'pendientes' => $pendientes,
        ]);
    }

    public function actualizarEnvio(SolicitudEnvio $solicitud): RedirectResponse
    {
        $datos = $solicitud->validated();

        $this->configuracion->guardarEnvio((int) $datos['costo_envio'], (int) $datos['pedido_minimo']);

        return redirect()
            ->route('panel.configuracion')
            ->with('estado', 'El costo de envío y el pedido mínimo se actualizaron.');
    }

    public function pausar(SolicitudPausa $solicitud): RedirectResponse
    {
        if ($this->configuracion->pedidosPausados()) {
            return back()->withErrors(['general' => 'Los pedidos ya están pausados.']);
        }

        $datos = $solicitud->validated();

        $pausa = $this->pausas->iniciar($solicitud->user(), $datos['mensaje'] ?? null);

        return redirect()
            ->route('panel.configuracion')
            ->with('estado', 'Los pedidos están pausados. '.$this->textoCancelados($pausa->pedidos_cancelados));
    }

    public function reanudar(Request $solicitud): RedirectResponse
    {
        if (! $this->configuracion->pedidosPausados()) {
            return back()->withErrors(['general' => 'Los pedidos no estaban pausados.']);
        }

        $this->pausas->reanudar($solicitud->user());

        return redirect()
            ->route('panel.configuracion')
            ->with('estado', 'Los pedidos se reanudaron. La página vuelve a recibir pedidos.');
    }

    private function textoCancelados(int $cantidad): string
    {
        if ($cantidad === 0) {
            return 'No había pedidos pendientes por cancelar.';
        }

        if ($cantidad === 1) {
            return 'Se canceló 1 pedido pendiente por contingencia.';
        }

        return "Se cancelaron {$cantidad} pedidos pendientes por contingencia.";
    }
}
