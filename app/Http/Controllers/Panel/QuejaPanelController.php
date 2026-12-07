<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoQueja;
use App\Enums\TipoQueja;
use App\Exceptions\QuejaInvalidaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\SolicitudEstadoQueja;
use App\Http\Requests\Panel\SolicitudNotaQueja;
use App\Http\Requests\Panel\SolicitudQueja;
use App\Models\Queja;
use App\Services\FiltroSucursal;
use App\Services\ServicioQuejas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Support\Ordenamiento;

class QuejaPanelController extends Controller
{
    public function __construct(
        private readonly ServicioQuejas $quejas,
        private readonly FiltroSucursal $filtro,
    ) {}

    public function index(Request $solicitud): View
    {
        $usuario = $solicitud->user();
        $tiposVisibles = $usuario->rol->tiposQuejaVisibles();

        $estadoFiltro = EstadoQueja::tryFrom((string) $solicitud->query('estado'));
        $tipoFiltro = TipoQueja::tryFrom((string) $solicitud->query('tipo'));

        if ($tipoFiltro !== null && ! in_array($tipoFiltro, $tiposVisibles, true)) {
            $tipoFiltro = null;
        }

        $orden = Ordenamiento::desde($solicitud, [
            'queja' => 'id',
            'pedido' => 'pedido_id',
            'tipo' => 'tipo',
            'registrada' => 'created_at',
            'estado' => 'estado',
        ]);

        $lista = $this->quejas->consultaPara($usuario, $this->filtro->id())
            ->with(['pedido', 'sucursal'])
            ->when($estadoFiltro, fn ($consulta, $estado) => $consulta->where('estado', $estado->value))
            ->when($tipoFiltro, fn ($consulta, $tipo) => $consulta->where('tipo', $tipo->value))
            ->when(
                $orden->personalizado,
                fn ($consulta) => $orden->aplicar($consulta),
                fn ($consulta) => $consulta
                    ->orderByRaw("case estado when 'abierta' then 0 when 'en_seguimiento' then 1 else 2 end")
                    ->orderByDesc('created_at')
            )
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('panel.quejas.index', [
            'quejas' => $lista,
            'resumen' => $this->quejas->resumen($usuario, $this->filtro->id()),
            'estados' => EstadoQueja::cases(),
            'tipos' => $tiposVisibles,
            'estadoFiltro' => $estadoFiltro,
            'tipoFiltro' => $tipoFiltro,
            'orden' => $orden,
        ]);
    }    

    public function create(Request $solicitud): View
    {
        return view('panel.quejas.formulario', [
            'tipos' => TipoQueja::cases(),
            'pedidoSugerido' => (string) $solicitud->query('pedido', ''),
        ]);
    }

    public function store(SolicitudQueja $solicitud): RedirectResponse
    {
        $datos = $solicitud->validated();
        $usuario = $solicitud->user();

        $pedido = $this->quejas->buscarPedido($datos['pedido']);

        if ($pedido === null) {
            return back()
                ->withInput()
                ->withErrors(['pedido' => 'No encontramos un pedido con ese número o código.']);
        }

        if (! Gate::allows('ver', $pedido)) {
            return back()
                ->withInput()
                ->withErrors(['pedido' => 'Ese pedido no pertenece a tu sucursal.']);
        }

        $queja = $this->quejas->registrar($pedido, $usuario, $datos);

        return redirect()
            ->route('panel.quejas.show', $queja)
            ->with('estado', "La queja #{$queja->id} se registró.");
    }

    public function show(Queja $queja): View
    {
        Gate::authorize('ver', $queja);

        $queja->load(['pedido', 'sucursal', 'registradaPor', 'notas.autor']);

        return view('panel.quejas.show', [
            'queja' => $queja,
            'puedeGestionar' => Gate::allows('gestionar', $queja),
            'siguientes' => $queja->estado->siguientes(),
        ]);
    }

    public function agregarNota(SolicitudNotaQueja $solicitud, Queja $queja): RedirectResponse
    {
        Gate::authorize('gestionar', $queja);

        $this->quejas->agregarNota($queja, $solicitud->user(), $solicitud->validated()['texto']);

        return redirect()
            ->route('panel.quejas.show', $queja)
            ->with('estado', 'La nota se agregó.');
    }

    public function cambiarEstado(SolicitudEstadoQueja $solicitud, Queja $queja): RedirectResponse
    {
        Gate::authorize('gestionar', $queja);

        $datos = $solicitud->validated();

        try {
            $this->quejas->cambiarEstado(
                $queja,
                EstadoQueja::from($datos['estado']),
                $solicitud->user(),
                $datos['solucion'] ?? null
            );
        } catch (QuejaInvalidaException $excepcion) {
            return back()->withErrors(['general' => $excepcion->getMessage()]);
        }

        return redirect()
            ->route('panel.quejas.show', $queja)
            ->with('estado', 'El estado de la queja se actualizó.');
    }
}
