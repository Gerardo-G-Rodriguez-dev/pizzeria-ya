<?php

namespace App\Services;

use App\Enums\CanceladoPor;
use App\Enums\EstadoPedido;
use App\Enums\EstadoQueja;
use App\Enums\MotivoCancelacion;
use App\Enums\TipoMovimiento;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\PedidoDetalle;
use App\Models\Sucursal;
use App\Models\User;
use App\Support\Formato;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ServicioReportes
{
    public const DIAS_MAXIMOS = 366;

    public function __construct(private readonly ServicioQuejas $quejas) {}

    public function rango(?string $desde, ?string $hasta): array
    {
        $fin = $hasta !== null ? Carbon::parse($hasta)->endOfDay() : now()->endOfDay();
        $inicio = $desde !== null ? Carbon::parse($desde)->startOfDay() : $fin->copy()->subDays(29)->startOfDay();

        if ($inicio->greaterThan($fin)) {
            $inicio = $fin->copy()->startOfDay();
        }

        $limite = $fin->copy()->subDays(self::DIAS_MAXIMOS)->startOfDay();

        if ($inicio->lessThan($limite)) {
            $inicio = $limite;
        }

        return [$inicio, $fin];
    }

    public function resumenVentas(Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        $validos = fn () => $this->pedidos($desde, $hasta, $sucursalId)
            ->where('estado', '!=', EstadoPedido::Cancelado->value);

        $ventas = (int) $validos()->sum('total');
        $pedidos = $validos()->count();
        $cancelados = $this->pedidos($desde, $hasta, $sucursalId)
            ->where('estado', EstadoPedido::Cancelado->value)
            ->count();

        $conjunto = $pedidos + $cancelados;

        return [
            'ventas' => $ventas,
            'pedidos' => $pedidos,
            'ticket' => $pedidos > 0 ? (int) round($ventas / $pedidos) : 0,
            'cancelados' => $cancelados,
            'tasa_cancelacion' => $conjunto > 0 ? round($cancelados / $conjunto * 100, 1) : 0.0,
        ];
    }

    public function ventasPorDia(Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        $filas = $this->pedidos($desde, $hasta, $sucursalId)
            ->where('estado', '!=', EstadoPedido::Cancelado->value)
            ->selectRaw('date(created_at) as dia, count(*) as pedidos, sum(total) as ventas')
            ->groupBy('dia')
            ->toBase()
            ->get()
            ->keyBy('dia');

        $dias = [];

        for ($dia = $desde->copy()->startOfDay(); $dia->lessThanOrEqualTo($hasta); $dia->addDay()) {
            $fila = $filas->get($dia->format('Y-m-d'));
            $ventas = (int) ($fila->ventas ?? 0);
            $pedidos = (int) ($fila->pedidos ?? 0);

            $dias[] = [
                'etiqueta' => $dia->translatedFormat('D j M'),
                'valor' => $ventas,
                'texto' => Formato::dinero($ventas).' · '.$pedidos.' ped.',
            ];
        }

        return $dias;
    }

    public function ventasPorSucursal(Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        return Pedido::query()
            ->join('sucursales', 'sucursales.id', '=', 'pedidos.sucursal_id')
            ->where('pedidos.estado', '!=', EstadoPedido::Cancelado->value)
            ->whereBetween('pedidos.created_at', [$desde, $hasta])
            ->when($sucursalId, fn (Builder $consulta, int $id) => $consulta->where('pedidos.sucursal_id', $id))
            ->selectRaw('sucursales.nombre as nombre, count(*) as pedidos, sum(pedidos.total) as ventas')
            ->groupBy('sucursales.id', 'sucursales.nombre')
            ->orderByDesc('ventas')
            ->toBase()
            ->get()
            ->map(fn ($fila) => [
                'etiqueta' => $fila->nombre,
                'valor' => (int) $fila->ventas,
                'texto' => Formato::dinero($fila->ventas).' · '.$fila->pedidos.' ped.',
            ])
            ->all();
    }

    public function ventasPorPizza(Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        return PedidoDetalle::query()
            ->join('pedidos', 'pedidos.id', '=', 'pedido_detalles.pedido_id')
            ->where('pedido_detalles.tipo', PedidoDetalle::TIPO_PIZZA)
            ->where('pedidos.estado', '!=', EstadoPedido::Cancelado->value)
            ->whereBetween('pedidos.created_at', [$desde, $hasta])
            ->when($sucursalId, fn (Builder $consulta, int $id) => $consulta->where('pedidos.sucursal_id', $id))
            ->selectRaw('pedido_detalles.nombre as nombre, sum(pedido_detalles.cantidad) as unidades, sum(pedido_detalles.cantidad * pedido_detalles.precio_unitario) as ventas')
            ->groupBy('pedido_detalles.nombre')
            ->orderByDesc('ventas')
            ->toBase()
            ->get()
            ->map(fn ($fila) => [
                'nombre' => $fila->nombre,
                'unidades' => (int) $fila->unidades,
                'ventas' => (int) $fila->ventas,
                'etiqueta' => $fila->nombre,
                'valor' => (int) $fila->ventas,
                'texto' => Formato::dinero($fila->ventas).' · '.$fila->unidades.' uds.',
            ])
            ->all();
    }

    public function pedidosPorEstado(Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        $conteos = $this->pedidos($desde, $hasta, $sucursalId)
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->toBase()
            ->get()
            ->pluck('total', 'estado');

        return collect(EstadoPedido::cases())
            ->map(fn (EstadoPedido $estado) => [
                'etiqueta' => $estado->etiqueta(),
                'valor' => (int) ($conteos[$estado->value] ?? 0),
                'texto' => (string) (int) ($conteos[$estado->value] ?? 0),
            ])
            ->all();
    }

    public function tiempos(Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        $preparacion = [];
        $entrega = [];
        $total = [];

        $this->pedidos($desde, $hasta, $sucursalId)
            ->where('estado', EstadoPedido::Entregado->value)
            ->with('historial')
            ->lazyById(200)
            ->each(function (Pedido $pedido) use (&$preparacion, &$entrega, &$total) {
                $momentos = [];

                foreach ($pedido->historial->sortBy('id') as $entrada) {
                    $momentos[$entrada->estado->value] ??= $entrada->created_at;
                }

                $entregado = $momentos[EstadoPedido::Entregado->value] ?? null;

                if ($entregado === null) {
                    return;
                }

                $enPreparacion = $momentos[EstadoPedido::EnPreparacion->value] ?? null;
                $enCamino = $momentos[EstadoPedido::EnCamino->value] ?? null;

                $total[] = $this->minutos($pedido->created_at, $entregado);

                if ($enPreparacion !== null) {
                    $preparacion[] = $this->minutos($enPreparacion, $enCamino ?? $entregado);
                }

                if ($enCamino !== null) {
                    $entrega[] = $this->minutos($enCamino, $entregado);
                }
            });

        return [
            'pedidos' => count($total),
            'preparacion' => $this->promedio($preparacion),
            'entrega' => $this->promedio($entrega),
            'total' => $this->promedio($total),
        ];
    }

    public function cancelaciones(Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        $base = fn () => $this->pedidos($desde, $hasta, $sucursalId)
            ->where('estado', EstadoPedido::Cancelado->value);

        $porMotivo = $base()
            ->selectRaw('motivo_cancelacion as clave, count(*) as total')
            ->groupBy('motivo_cancelacion')
            ->toBase()
            ->get()
            ->pluck('total', 'clave');

        $porResponsable = $base()
            ->selectRaw('cancelado_por as clave, count(*) as total')
            ->groupBy('cancelado_por')
            ->toBase()
            ->get()
            ->pluck('total', 'clave');

        return [
            'total' => (int) $porMotivo->sum(),
            'motivos' => collect(MotivoCancelacion::cases())
                ->map(fn (MotivoCancelacion $motivo) => [
                    'etiqueta' => $motivo->etiqueta(),
                    'valor' => (int) ($porMotivo[$motivo->value] ?? 0),
                    'texto' => (string) (int) ($porMotivo[$motivo->value] ?? 0),
                ])
                ->all(),
            'responsables' => collect(CanceladoPor::cases())
                ->map(fn (CanceladoPor $responsable) => [
                    'etiqueta' => ucfirst($responsable->value),
                    'valor' => (int) ($porResponsable[$responsable->value] ?? 0),
                    'texto' => (string) (int) ($porResponsable[$responsable->value] ?? 0),
                ])
                ->all(),
        ];
    }

    public function mermas(Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        return MovimientoInventario::query()
            ->join('productos', 'productos.id', '=', 'movimientos_inventario.producto_id')
            ->where('movimientos_inventario.tipo', TipoMovimiento::Merma->value)
            ->whereBetween('movimientos_inventario.created_at', [$desde, $hasta])
            ->when($sucursalId, fn (Builder $consulta, int $id) => $consulta->where('movimientos_inventario.sucursal_id', $id))
            ->selectRaw('productos.nombre as nombre, productos.unidad as unidad, count(*) as eventos, sum(movimientos_inventario.cantidad) as total')
            ->groupBy('productos.id', 'productos.nombre', 'productos.unidad')
            ->orderByDesc('total')
            ->limit(10)
            ->toBase()
            ->get()
            ->map(fn ($fila) => [
                'etiqueta' => $fila->nombre,
                'valor' => (float) $fila->total,
                'texto' => Formato::cantidad($fila->total).' '.$fila->unidad.' · '.$fila->eventos.' reg.',
            ])
            ->all();
    }

    public function consumo(Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        return MovimientoInventario::query()
            ->join('productos', 'productos.id', '=', 'movimientos_inventario.producto_id')
            ->whereIn('movimientos_inventario.tipo', [TipoMovimiento::Consumo->value, TipoMovimiento::Devolucion->value])
            ->whereBetween('movimientos_inventario.created_at', [$desde, $hasta])
            ->when($sucursalId, fn (Builder $consulta, int $id) => $consulta->where('movimientos_inventario.sucursal_id', $id))
            ->selectRaw(
                'productos.nombre as nombre, productos.unidad as unidad, sum(case when movimientos_inventario.tipo = ? then movimientos_inventario.cantidad when movimientos_inventario.tipo = ? then -movimientos_inventario.cantidad else 0 end) as total',
                [TipoMovimiento::Consumo->value, TipoMovimiento::Devolucion->value]
            )
            ->groupBy('productos.id', 'productos.nombre', 'productos.unidad')
            ->orderByDesc('total')
            ->limit(10)
            ->toBase()
            ->get()
            ->filter(fn ($fila) => (float) $fila->total > 0)
            ->map(fn ($fila) => [
                'etiqueta' => $fila->nombre,
                'valor' => (float) $fila->total,
                'texto' => Formato::cantidad($fila->total).' '.$fila->unidad,
            ])
            ->values()
            ->all();
    }

    public function quejas(User $usuario, Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        $base = fn () => $this->quejas->consultaPara($usuario, $sucursalId)
            ->whereBetween('created_at', [$desde, $hasta]);

        $sucursales = Sucursal::where('activa', true)
            ->when($sucursalId, fn (Builder $consulta, int $id) => $consulta->where('id', $id))
            ->orderBy('id')
            ->get();

        $matriz = $base()
            ->selectRaw('tipo, sucursal_id, count(*) as total')
            ->groupBy('tipo', 'sucursal_id')
            ->toBase()
            ->get();

        $filas = [];

        foreach ($usuario->rol->tiposQuejaVisibles() as $tipo) {
            $porSucursal = [];

            foreach ($sucursales as $sucursal) {
                $porSucursal[$sucursal->id] = (int) $matriz
                    ->where('tipo', $tipo->value)
                    ->where('sucursal_id', $sucursal->id)
                    ->sum('total');
            }

            $filas[] = [
                'etiqueta' => $tipo->etiqueta(),
                'por_sucursal' => $porSucursal,
                'total' => array_sum($porSucursal),
            ];
        }

        $porEstado = $base()
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->toBase()
            ->get()
            ->pluck('total', 'estado');

        $resueltas = $base()->whereNotNull('resuelta_en')->get(['created_at', 'resuelta_en']);

        $horas = $resueltas
            ->map(fn ($queja) => max(0, ($queja->resuelta_en->getTimestamp() - $queja->created_at->getTimestamp()) / 3600))
            ->all();

        return [
            'sucursales' => $sucursales,
            'filas' => $filas,
            'total' => (int) $porEstado->sum(),
            'por_estado' => collect(EstadoQueja::cases())
                ->map(fn (EstadoQueja $estado) => [
                    'etiqueta' => $estado->etiqueta(),
                    'valor' => (int) ($porEstado[$estado->value] ?? 0),
                    'texto' => (string) (int) ($porEstado[$estado->value] ?? 0),
                ])
                ->all(),
            'resueltas' => count($horas),
            'horas_resolucion' => $this->promedio($horas),
        ];
    }

    private function pedidos(Carbon $desde, Carbon $hasta, ?int $sucursalId): Builder
    {
        return Pedido::query()
            ->whereBetween('created_at', [$desde, $hasta])
            ->when($sucursalId, fn (Builder $consulta, int $id) => $consulta->where('sucursal_id', $id));
    }

    private function minutos(Carbon $inicio, Carbon $fin): float
    {
        return max(0, ($fin->getTimestamp() - $inicio->getTimestamp()) / 60);
    }

    private function promedio(array $valores): ?float
    {
        if ($valores === []) {
            return null;
        }

        return round(array_sum($valores) / count($valores), 1);
    }
}
