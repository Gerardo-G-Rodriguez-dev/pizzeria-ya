<?php

namespace App\Http\Controllers\Panel;

use App\Enums\TipoProducto;
use App\Exceptions\StockInsuficienteException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\SolicitudMovimiento;
use App\Http\Requests\Panel\SolicitudProducto;
use App\Models\Existencia;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Services\FiltroSucursal;
use App\Services\ServicioInventario;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\Ordenamiento;

class InventarioPanelController extends Controller
{
    public function __construct(
        private readonly ServicioInventario $inventario,
        private readonly FiltroSucursal $filtro,
    ) {}

    public function index(Request $solicitud): View
    {
        $sucursalId = $this->filtro->id();
        $tipo = TipoProducto::tryFrom((string) $solicitud->query('tipo'));
        $busqueda = trim((string) $solicitud->query('q'));
        $soloBajos = $solicitud->boolean('bajos');

        $categorias = Producto::query()
            ->when($tipo, fn ($consulta, $valor) => $consulta->where('tipo', $valor->value))
            ->distinct()
            ->orderBy('categoria')
            ->pluck('categoria');

        $categoria = $solicitud->query('categoria');
        $categoria = is_string($categoria) && $categorias->contains($categoria) ? $categoria : null;

        $orden = Ordenamiento::desde($solicitud, [
            'producto' => 'productos.nombre',
            'stock' => 'existencias.cantidad',
            'minimo' => 'productos.minimo',
        ]);

        $datos = [
            'registrados' => Producto::where('activo', true)->count(),
            'conStockBajo' => $this->inventario->existenciasBajas($sucursalId)->count(),
            'agotados' => $this->contarAgotados($sucursalId),
            'tipos' => TipoProducto::cases(),
            'tipoFiltro' => $tipo,
            'categorias' => $categorias,
            'categoriaFiltro' => $categoria,
            'busqueda' => $busqueda,
            'soloBajos' => $soloBajos,
            'resumenTipos' => $this->resumenPorTipo($sucursalId),
            'orden' => $orden,
        ];

        if ($sucursalId === null) {
            return view('panel.inventario.index', $datos + $this->datosDeMatriz($tipo, $categoria, $busqueda, $soloBajos));
        }

        $existencias = Existencia::query()
            ->select('existencias.*')
            ->join('productos', 'productos.id', '=', 'existencias.producto_id')
            ->where('existencias.sucursal_id', $sucursalId)
            ->when($tipo, fn ($consulta, $valor) => $consulta->where('productos.tipo', $valor->value))
            ->when($categoria !== null, fn ($consulta) => $consulta->where('productos.categoria', $categoria))
            ->when($busqueda !== '', fn ($consulta) => $consulta->where('productos.nombre', 'like', "%{$busqueda}%"))
            ->when($soloBajos, fn ($consulta) => $consulta->whereColumn('existencias.cantidad', '<', 'productos.minimo'))
            ->with(['producto', 'sucursal'])
            ->orderBy('productos.tipo')
            ->orderBy('productos.categoria')
            ->when($orden->personalizado, fn ($consulta) => $orden->aplicar($consulta))
            ->orderBy('productos.nombre')
            ->orderBy('existencias.sucursal_id')
            ->paginate(30)
            ->withQueryString();

        $grupos = $existencias->getCollection()->groupBy(
            fn (Existencia $existencia) => $existencia->producto->tipo->value . '|' . $existencia->producto->categoria
        );

        return view('panel.inventario.index', $datos + [
            'modoMatriz' => false,
            'existencias' => $existencias,
            'grupos' => $grupos,
        ]);
    }

    private function datosDeMatriz(?TipoProducto $tipo, ?string $categoria, string $busqueda, bool $soloBajos): array
    {
        $productos = Producto::query()
            ->with('existencias')
            ->when($tipo, fn ($consulta, $valor) => $consulta->where('tipo', $valor->value))
            ->when($categoria !== null, fn ($consulta) => $consulta->where('categoria', $categoria))
            ->when($busqueda !== '', fn ($consulta) => $consulta->where('nombre', 'like', "%{$busqueda}%"))
            ->when($soloBajos, fn ($consulta) => $consulta->whereHas(
                'existencias',
                fn ($interna) => $interna->whereColumn('existencias.cantidad', '<', 'productos.minimo')
            ))
            ->orderBy('tipo')
            ->orderBy('categoria')
            ->orderBy('nombre')
            ->get();

        $sucursales = Sucursal::where('activa', true)->orderBy('id')->get();

        $celdas = [];

        foreach ($sucursales as $sucursal) {
            $fila = [];

            foreach ($productos as $producto) {
                $existencia = $producto->existencias->firstWhere('sucursal_id', $sucursal->id);
                $cantidad = $existencia === null ? null : (float) $existencia->cantidad;

                $fila[] = [
                    'cantidad' => $cantidad,
                    'baja' => $cantidad !== null && $cantidad < (float) $producto->minimo,
                ];
            }

            $celdas[$sucursal->id] = $fila;
        }

        return [
            'modoMatriz' => true,
            'productos' => $productos,
            'grupos' => $productos->groupBy(fn (Producto $producto) => $producto->tipo->value . '|' . $producto->categoria),
            'sucursalesMatriz' => $sucursales,
            'celdas' => $celdas,
        ];
    }        

    private function resumenPorTipo(?int $sucursalId): array
    {
        $productos = Producto::where('activo', true)
            ->selectRaw('tipo, count(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        $bajos = $this->inventario->existenciasBajas($sucursalId)
            ->groupBy(fn (Existencia $existencia) => $existencia->producto->tipo->value)
            ->map(fn ($grupo) => $grupo->count());

        $resumen = [
            'todos' => [
                'productos' => (int) $productos->sum(),
                'bajos' => (int) $bajos->sum(),
            ],
        ];

        foreach (TipoProducto::cases() as $caso) {
            $resumen[$caso->value] = [
                'productos' => (int) ($productos[$caso->value] ?? 0),
                'bajos' => (int) ($bajos[$caso->value] ?? 0),
            ];
        }

        return $resumen;
    }

    public function create(): View
    {
        return view('panel.inventario.formulario', $this->datosFormulario(null));
    }

    public function store(SolicitudProducto $solicitud): RedirectResponse
    {
        $datos = $solicitud->validated();
        $usuarioId = $solicitud->user()->id;

        DB::transaction(function () use ($datos, $usuarioId) {
            $producto = Producto::create([
                'nombre' => $datos['nombre'],
                'tipo' => $datos['tipo'],
                'categoria' => $datos['categoria'],
                'unidad' => $datos['unidad'],
                'minimo' => $datos['minimo'],
                'activo' => true,
            ]);

            foreach (Sucursal::orderBy('id')->get() as $sucursal) {
                $cantidad = (float) ($datos['stock_inicial'][$sucursal->id] ?? 0);
                if ($this->filtro->estaFija() && $sucursal->id !== $this->filtro->id()) {
                    $cantidad = 0.0;
                }

                if ($cantidad > 0) {
                    $this->inventario->registrarEntrada(
                        $producto->id,
                        $sucursal->id,
                        $cantidad,
                        $usuarioId,
                        'Inventario inicial'
                    );

                    continue;
                }

                Existencia::create([
                    'producto_id' => $producto->id,
                    'sucursal_id' => $sucursal->id,
                    'cantidad' => 0,
                ]);
            }
        });

        return redirect()
            ->route('panel.inventario.index')
            ->with('estado', "El producto {$datos['nombre']} se agregó al inventario.");
    }

    public function show(Producto $producto): View
    {
        $producto->load([
            'existencias' => fn ($consulta) => $consulta
                ->when($this->filtro->id(), fn ($interna, $id) => $interna->where('sucursal_id', $id))
                ->with('sucursal'),
        ]);

        $movimientos = MovimientoInventario::with(['sucursal', 'usuario', 'pedido'])
            ->where('producto_id', $producto->id)
            ->when($this->filtro->id(), fn ($consulta, $id) => $consulta->where('sucursal_id', $id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('panel.inventario.show', [
            'producto' => $producto,
            'movimientos' => $movimientos,
        ]);
    }

    public function edit(Producto $producto): View
    {
        return view('panel.inventario.formulario', $this->datosFormulario($producto));
    }

    public function update(SolicitudProducto $solicitud, Producto $producto): RedirectResponse
    {
        $datos = $solicitud->validated();

        $producto->update([
            'nombre' => $datos['nombre'],
            'tipo' => $datos['tipo'],
            'categoria' => $datos['categoria'],
            'unidad' => $datos['unidad'],
            'minimo' => $datos['minimo'],
            'activo' => $solicitud->boolean('activo'),
        ]);

        return redirect()
            ->route('panel.inventario.index')
            ->with('estado', "El producto {$producto->nombre} se actualizó.");
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        if ($producto->estaEnUso()) {
            return back()->withErrors([
                'general' => "El producto {$producto->nombre} se usa en recetas, artículos o pedidos. Es mejor marcarlo como inactivo.",
            ]);
        }

        $nombre = $producto->nombre;

        DB::transaction(function () use ($producto) {
            MovimientoInventario::where('producto_id', $producto->id)->delete();
            $producto->delete();
        });

        return redirect()
            ->route('panel.inventario.index')
            ->with('estado', "El producto {$nombre} se eliminó.");
    }

    public function registrarMovimiento(SolicitudMovimiento $solicitud, Producto $producto): RedirectResponse
    {
        $datos = $solicitud->validated();
        $sucursalId = (int) $datos['sucursal_id'];
        if ($this->filtro->estaFija() && $sucursalId !== $this->filtro->id()) {
            abort(403, 'Solo puedes registrar movimientos en tu sucursal.');
        }
        $cantidad = (float) $datos['cantidad'];
        $nota = $datos['nota'] ?? null;
        $usuarioId = $solicitud->user()->id;

        try {
            match ($datos['tipo']) {
                'entrada' => $this->inventario->registrarEntrada($producto->id, $sucursalId, $cantidad, $usuarioId, $nota),
                'merma' => $this->inventario->registrarMerma($producto->id, $sucursalId, $cantidad, $usuarioId, $nota),
                'ajuste' => $this->inventario->ajustarExistencia($producto->id, $sucursalId, $cantidad, $usuarioId, $nota),
            };
        } catch (StockInsuficienteException) {
            return back()->withErrors(['general' => 'No hay existencia suficiente para registrar esa merma.']);
        }

        return redirect()
            ->route('panel.inventario.show', $producto)
            ->with('estado', 'El movimiento se registró.');
    }

    private function datosFormulario(?Producto $producto): array
    {
        return [
            'producto' => $producto,
            'tipos' => TipoProducto::cases(),
            'unidades' => array_combine(Producto::UNIDADES, Producto::UNIDADES),
            'categorias' => Producto::query()->distinct()->orderBy('categoria')->pluck('categoria'),
            'sucursales' => Sucursal::where('activa', true)->orderBy('id')->get(),
        ];
    }

    private function contarAgotados(?int $sucursalId): int
    {
        return Existencia::query()
            ->join('productos', 'productos.id', '=', 'existencias.producto_id')
            ->where('productos.activo', true)
            ->where('existencias.cantidad', '<=', 0)
            ->when($sucursalId, fn ($consulta, $id) => $consulta->where('existencias.sucursal_id', $id))
            ->count();
    }
}
