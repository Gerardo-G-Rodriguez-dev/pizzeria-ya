<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoPedido;
use App\Enums\MotivoCancelacion;
use App\Http\Controllers\Controller;
use App\Models\PausaContingencia;
use App\Models\Pedido;
use App\Services\FiltroSucursal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class IncidenciaPanelController extends Controller
{
    public function __construct(private readonly FiltroSucursal $filtro) {}

    public function index(Request $solicitud): View
    {
        $motivoFiltro = MotivoCancelacion::tryFrom((string) $solicitud->query('motivo'));

        $base = fn () => Pedido::query()
            ->where('estado', EstadoPedido::Cancelado->value)
            ->when($this->filtro->id(), fn ($consulta, $id) => $consulta->where('sucursal_id', $id));

        $porMotivo = $base()
            ->selectRaw('motivo_cancelacion, count(*) as total')
            ->groupBy('motivo_cancelacion')
            ->pluck('total', 'motivo_cancelacion');

        $resumen = [];

        foreach (MotivoCancelacion::cases() as $motivo) {
            $resumen[$motivo->value] = (int) ($porMotivo[$motivo->value] ?? 0);
        }

        $pedidos = $base()
            ->with('sucursal')
            ->when($motivoFiltro, fn ($consulta, $motivo) => $consulta->where('motivo_cancelacion', $motivo->value))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $pausas = PausaContingencia::with(['usuario', 'reanudadaPor'])
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('panel.incidencias.index', [
            'pedidos' => $pedidos,
            'resumen' => $resumen,
            'motivos' => MotivoCancelacion::cases(),
            'motivoFiltro' => $motivoFiltro,
            'pausas' => $pausas,
        ]);
    }
}
