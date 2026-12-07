<?php

namespace App\Http\Controllers\Panel;

use App\Enums\CanceladoPor;
use App\Enums\EstadoPedido;
use App\Enums\MetodoPago;
use App\Enums\MotivoCancelacion;
use App\Enums\OrigenPedido;
use App\Enums\TipoPedido;
use App\Exceptions\PedidoInvalidoException;
use App\Exceptions\StockInsuficienteException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\SolicitudCancelacion;
use App\Http\Requests\Panel\SolicitudPedidoPanel;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Services\ArmadorPedidoManual;
use App\Services\FiltroSucursal;
use App\Services\ServicioCancelaciones;
use App\Services\ServicioInventario;
use App\Services\ServicioPedidos;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use App\Support\Ordenamiento;

class PedidoPanelController extends Controller
{
    public function __construct(
        private readonly FiltroSucursal $filtro,
        private readonly ServicioPedidos $servicioPedidos,
        private readonly ServicioCancelaciones $cancelaciones,
        private readonly ServicioInventario $inventario,
        private readonly ArmadorPedidoManual $armador,
    ) {}

    public function index(Request $solicitud): View
    {
        $rol = $solicitud->user()->rol;
        $visibles = $rol->estadosVisibles();
        $verMermas = $rol->puede('pedidos.registrar_merma');
        $soloMerma = $solicitud->boolean('merma');
        $estadoFiltro = EstadoPedido::tryFrom((string) $solicitud->query('estado'));

        if ($estadoFiltro !== null && ! in_array($estadoFiltro, $visibles, true)) {
            $estadoFiltro = null;
        }

        $orden = Ordenamiento::desde($solicitud, [
            'pedido' => 'id',
            'cliente' => 'nombre_cliente',
            'total' => 'total',
            'hora' => 'created_at',
            'estado' => 'estado',
        ]);

        $pedidos = Pedido::with(['detalles', 'sucursal'])
            ->where(function ($interna) use ($visibles, $verMermas) {
                $interna->whereIn('estado', $this->valores($visibles));

                if ($verMermas) {
                    $interna->orWhere('merma_pendiente', true);
                }
            })
            ->when($soloMerma, fn ($consulta) => $consulta->where('merma_pendiente', true))
            ->when($this->filtro->id(), fn ($consulta, $id) => $consulta->where('sucursal_id', $id))
            ->when($estadoFiltro, fn ($consulta, $estado) => $consulta->where('estado', $estado->value))
            ->when(
                $orden->personalizado,
                fn ($consulta) => $orden->aplicar($consulta),
                fn ($consulta) => $consulta->orderByDesc('created_at')
            )
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $mermasPendientes = Pedido::query()
            ->where('merma_pendiente', true)
            ->when($this->filtro->id(), fn ($consulta, $id) => $consulta->where('sucursal_id', $id))
            ->count();

        return view('panel.pedidos.index', [
            'pedidos' => $pedidos,
            'estados' => $visibles,
            'estadoFiltro' => $estadoFiltro,
            'orden' => $orden,
            'soloMerma' => $soloMerma,
            'mermasPendientes' => $mermasPendientes,
        ]);
    }     

    public function firma(Request $solicitud): JsonResponse
    {
        $visibles = $this->valores($solicitud->user()->rol->estadosVisibles());

        $filas = Pedido::query()
            ->where(function ($interna) use ($visibles, $solicitud) {
                $interna->whereIn('estado', $visibles);

                if ($solicitud->user()->rol->puede('pedidos.registrar_merma')) {
                    $interna->orWhere('merma_pendiente', true);
                }
            })->whereIn('estado', $visibles)
            ->when($this->filtro->id(), fn ($consulta, $id) => $consulta->where('sucursal_id', $id))
            ->toBase()
            ->selectRaw('estado, count(*) as total, max(id) as maximo, max(updated_at) as ultimo')
            ->groupBy('estado')
            ->orderBy('estado')
            ->get();

        return response()->json(['firma' => sha1($filas->toJson())]);
    }

    public function create(): View
    {
        $sucursalFija = $this->filtro->estaFija()
            ? Sucursal::find($this->filtro->id())
            : null;

        return view('panel.pedidos.crear', [
            'catalogo' => $this->armador->catalogo(),
            'sucursales' => Sucursal::where('activa', true)->orderBy('id')->get(),
            'sucursalFija' => $sucursalFija,
            'sucursalPredeterminada' => $this->filtro->id(),
            'tipos' => TipoPedido::cases(),
            'metodosPago' => MetodoPago::cases(),
            'origenes' => [OrigenPedido::Telefono, OrigenPedido::Mostrador],
        ]);
    }

    public function store(SolicitudPedidoPanel $solicitud): RedirectResponse
    {
        $datos = $solicitud->validated();

        $sucursalId = $this->filtro->estaFija()
            ? $this->filtro->id()
            : ($datos['sucursal_id'] ?? null);

        try {
            $pedido = $this->servicioPedidos->crear(
                cliente: $datos,
                composiciones: $this->armador->composiciones($datos['pizzas'] ?? []),
                lineasArticulos: $this->armador->lineasArticulos($datos['articulos'] ?? []),
                sucursalId: $sucursalId !== null ? (int) $sucursalId : null,
                origen: OrigenPedido::from($datos['origen']),
                usuarioId: $solicitud->user()->id,
                forzarSucursal: $sucursalId !== null,
            );
        } catch (StockInsuficienteException $excepcion) {
            $nombres = collect($excepcion->faltantes())->pluck('producto')->unique()->join(', ');

            return back()
                ->withInput()
                ->withErrors(['general' => "No alcanza el inventario. Hace falta: {$nombres}."]);
        } catch (PedidoInvalidoException $excepcion) {
            return back()
                ->withInput()
                ->withErrors(['general' => $excepcion->getMessage()]);
        }

        return redirect()
            ->route('panel.pedidos.show', $pedido)
            ->with('estado', "El pedido #{$pedido->id} se creó. Código de seguimiento: {$pedido->codigo_seguimiento}.");
    }

    public function cotizar(Request $solicitud): JsonResponse
    {
        $datos = $solicitud->validate([
            'tipo' => ['required', Rule::enum(TipoPedido::class)],
            'pizzas' => ['nullable', 'array'],
            'pizzas.*.pizza_id' => ['required', 'integer', Rule::exists('pizzas', 'id')],
            'pizzas.*.tamano_id' => ['required', 'integer', Rule::exists('tamanos', 'id')],
            'pizzas.*.cantidad' => ['required', 'integer', 'between:1,20'],
            'articulos' => ['nullable', 'array'],
            'articulos.*.articulo_id' => ['required', 'integer', Rule::exists('articulos', 'id')],
            'articulos.*.cantidad' => ['required', 'integer', 'between:1,20'],
        ]);

        return response()->json($this->armador->cotizar(
            TipoPedido::from($datos['tipo']),
            $datos['pizzas'] ?? [],
            $datos['articulos'] ?? []
        ));
    }

    public function cambiarEstado(Request $solicitud, Pedido $pedido): RedirectResponse
    {
        $datos = $solicitud->validate(
            ['estado' => ['required', Rule::enum(EstadoPedido::class)]],
            [
                'estado.required' => 'Elige un estado.',
                'estado.enum' => 'El estado elegido no es válido.',
            ]
        );

        $nuevoEstado = EstadoPedido::from($datos['estado']);

        Gate::authorize('cambiarEstado', [$pedido, $nuevoEstado]);

        try {
            $this->servicioPedidos->cambiarEstado($pedido, $nuevoEstado, $solicitud->user()->id);
        } catch (PedidoInvalidoException $excepcion) {
            return back()->withErrors(['general' => $excepcion->getMessage()]);
        }

        return redirect()
            ->route('panel.pedidos.show', $pedido)
            ->with('estado', 'El estado del pedido se actualizó.');
    }

    public function show(Request $solicitud, Pedido $pedido): View
    {
        Gate::authorize('ver', $pedido);

        $rol = $solicitud->user()->rol;

        $pedido->load(['detalles.ingredientes', 'sucursal', 'historial.usuario', 'quejas']);

        $marcables = $rol->estadosQuePuedeMarcar();

        $siguientes = array_values(array_filter(
            $this->servicioPedidos->estadosSiguientes($pedido),
            fn (EstadoPedido $estado) => in_array($estado, $marcables, true)
        ));

        $pendiente = [];

        if ($pedido->estado === EstadoPedido::EnPreparacion || $pedido->merma_pendiente) {
            $pendiente = $this->inventario->pendienteDeDevolver($pedido);
        }

        $unidades = Producto::whereIn('id', array_keys($pendiente))->pluck('unidad', 'id');

        $niveles = collect(config('pizzeria.niveles'))
            ->map(fn (array $nivel) => $nivel['etiqueta'])
            ->all();

        return view('panel.pedidos.show', [
            'pedido' => $pedido,
            'siguientes' => $siguientes,
            'puedeCancelar' => $rol->puede('pedidos.cancelar') && $this->cancelaciones->puedeCancelarElPersonal($pedido),
            'puedeElegirMerma' => $rol->puede('pedidos.elegir_merma'),
            'puedeRegistrarMerma' => $pedido->merma_pendiente && $rol->puede('pedidos.registrar_merma'),
            'pendiente' => $pendiente,
            'unidades' => $unidades,
            'niveles' => $niveles,
            'motivos' => [MotivoCancelacion::SolicitadoPorCliente, MotivoCancelacion::Otro],
        ]);
    }

    public function cancelar(SolicitudCancelacion $solicitud, Pedido $pedido): RedirectResponse
    {
        Gate::authorize('cancelar', $pedido);

        $datos = $solicitud->validated();

        $enPreparacion = $pedido->estado === EstadoPedido::EnPreparacion;
        $puedeElegir = $solicitud->user()->rol->puede('pedidos.elegir_merma');

        $productosMerma = [];

        if ($enPreparacion && $puedeElegir) {
            $pendiente = array_keys($this->inventario->pendienteDeDevolver($pedido));
            $devolver = array_map('intval', $datos['devolver'] ?? []);

            $productosMerma = array_values(array_diff($pendiente, $devolver));
        }

        $diferir = $enPreparacion && ! $puedeElegir;

        try {
            $this->cancelaciones->cancelar(
                pedido: $pedido,
                motivo: MotivoCancelacion::from($datos['motivo']),
                canceladoPor: CanceladoPor::Personal,
                nota: $datos['nota'] ?? null,
                productosMerma: $productosMerma,
                usuarioId: $solicitud->user()->id,
                diferirMerma: $diferir,
            );
        } catch (PedidoInvalidoException $excepcion) {
            return back()->withErrors(['general' => $excepcion->getMessage()]);
        }

        $mensaje = $diferir
            ? 'El pedido fue cancelado. Cocina debe registrar la merma.'
            : 'El pedido fue cancelado.';

        return redirect()
            ->route('panel.pedidos.show', $pedido)
            ->with('estado', $mensaje);
    }

    public function registrarMerma(Request $solicitud, Pedido $pedido): RedirectResponse
    {
        if (! $pedido->merma_pendiente) {
            Gate::authorize('consultar', $pedido);

            return redirect()
                ->route('panel.pedidos.index')
                ->withErrors(['general' => 'La merma de ese pedido ya se registró o no estaba pendiente.']);
        }

        Gate::authorize('registrarMerma', $pedido);

        $datos = $solicitud->validate([
            'devolver' => ['nullable', 'array'],
            'devolver.*' => ['integer'],
        ]);

        $pendiente = array_keys($this->inventario->pendienteDeDevolver($pedido));
        $devolver = array_map('intval', $datos['devolver'] ?? []);
        $productosMerma = array_values(array_diff($pendiente, $devolver));

        try {
            $this->cancelaciones->registrarMerma($pedido, $productosMerma, $solicitud->user()->id);
        } catch (PedidoInvalidoException $excepcion) {
            return back()->withErrors(['general' => $excepcion->getMessage()]);
        }

        $pedido->refresh();

        $destino = Gate::forUser($solicitud->user())->allows('ver', $pedido)
            ? route('panel.pedidos.show', $pedido)
            : route('panel.pedidos.index');

        return redirect($destino)
            ->with('estado', 'El inventario del pedido se actualizó: lo marcado regresó y lo desmarcado quedó como merma.');
    }        

    private function valores(array $estados): array
    {
        return array_map(fn (EstadoPedido $estado) => $estado->value, $estados);
    }

    public function consultar(Pedido $pedido): JsonResponse
    {
        Gate::authorize('consultar', $pedido);

        return response()->json([
            'estado' => $pedido->estado->value,
            'etiqueta' => $pedido->estado->etiqueta(),
            'cancelado' => $pedido->estado === EstadoPedido::Cancelado,
            'merma_pendiente' => (bool) $pedido->merma_pendiente,
            'puede_ver_detalle' => Gate::allows('ver', $pedido),
            'url_lista' => route('panel.pedidos.index'),
        ]);
    }

}
