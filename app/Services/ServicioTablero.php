<?php

namespace App\Services;

use App\Enums\EstadoPedido;
use App\Models\Empleado;
use App\Models\Pedido;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ServicioTablero
{
    public function __construct(private readonly ServicioInventario $inventario) {}

    public function resumen(?int $sucursalId): array
    {
        $ahora = now();
        $inicioHoy = $ahora->copy()->startOfDay();
        $inicioAyer = $inicioHoy->copy()->subDay();
        $ahoraAyer = $ahora->copy()->subDay();

        $ventasHoy = $this->ventas($sucursalId, $inicioHoy, $ahora);
        $ventasAyer = $this->ventas($sucursalId, $inicioAyer, $ahoraAyer);

        $variacion = null;

        if ($ventasAyer > 0) {
            $variacion = (int) round((($ventasHoy - $ventasAyer) / $ventasAyer) * 100);
        }

        $existenciasBajas = $this->inventario->existenciasBajas($sucursalId);

        return [
            'ventas_hoy' => $ventasHoy,
            'variacion' => $variacion,
            'pedidos_hoy' => $this->pedidos($sucursalId)->where('created_at', '>=', $inicioHoy)->count(),
            'pedidos_activos_hoy' => $this->pedidos($sucursalId)
                ->where('created_at', '>=', $inicioHoy)
                ->whereIn('estado', $this->estadosActivos())
                ->count(),
            'pendientes' => $this->pendientes($sucursalId),
            'stock_bajo' => $existenciasBajas->count(),
            'existencias_bajas' => $existenciasBajas->take(5),
            'pedidos_recientes' => $this->pedidos($sucursalId)
                ->with('sucursal')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ];
    }

    private function pedidos(?int $sucursalId): Builder
    {
        return Pedido::query()->when(
            $sucursalId,
            fn (Builder $consulta, int $id) => $consulta->where('sucursal_id', $id)
        );
    }

    private function ventas(?int $sucursalId, Carbon $desde, Carbon $hasta): int
    {
        return (int) $this->pedidos($sucursalId)
            ->where('estado', '!=', EstadoPedido::Cancelado->value)
            ->where('created_at', '>=', $desde)
            ->where('created_at', '<=', $hasta)
            ->sum('total');
    }

    private function estadosActivos(): array
    {
        return [
            EstadoPedido::Recibido->value,
            EstadoPedido::EnPreparacion->value,
            EstadoPedido::EnCamino->value,
        ];
    }

    private function pendientes(?int $sucursalId): array
    {
        $porEstado = $this->pedidos($sucursalId)
            ->whereIn('estado', $this->estadosActivos())
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $recibido = (int) ($porEstado[EstadoPedido::Recibido->value] ?? 0);
        $enPreparacion = (int) ($porEstado[EstadoPedido::EnPreparacion->value] ?? 0);
        $enCamino = (int) ($porEstado[EstadoPedido::EnCamino->value] ?? 0);

        return [
            'total' => $recibido + $enPreparacion + $enCamino,
            'recibido' => $recibido,
            'en_preparacion' => $enPreparacion,
            'en_camino' => $enCamino,
        ];
    }

    public function resumenOperativo(?int $sucursalId, array $estadosListados, string $orden = 'asc'): array
    {
        $inicioHoy = now()->startOfDay();

        $conteos = $this->pedidos($sucursalId)
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $existenciasBajas = $this->inventario->existenciasBajas($sucursalId);

        return [
            'recibidos' => (int) ($conteos[EstadoPedido::Recibido->value] ?? 0),
            'en_preparacion' => (int) ($conteos[EstadoPedido::EnPreparacion->value] ?? 0),
            'en_camino' => (int) ($conteos[EstadoPedido::EnCamino->value] ?? 0),
            'pedidos_hoy' => $this->pedidos($sucursalId)->where('created_at', '>=', $inicioHoy)->count(),
            'entregados_hoy' => $this->contarHoy($sucursalId, EstadoPedido::Entregado, $inicioHoy),
            'cancelados_hoy' => $this->contarHoy($sucursalId, EstadoPedido::Cancelado, $inicioHoy),
            'stock_bajo' => $existenciasBajas->count(),
            'mermas_pendientes' => $this->pedidos($sucursalId)->where('merma_pendiente', true)->count(),            
            'existencias_bajas' => $existenciasBajas->take(5),
            'pedidos' => $this->pedidos($sucursalId)
                ->with('sucursal')
                ->whereIn('estado', array_map(fn (EstadoPedido $estado) => $estado->value, $estadosListados))
                ->orderBy('created_at', $orden)
                ->orderBy('id', $orden)
                ->limit(8)
                ->get(),
        ];
    }

    public function resumenPersonal(?int $sucursalId): array
    {
        $base = fn () => Empleado::query()->when(
            $sucursalId,
            fn (Builder $consulta, int $id) => $consulta->where('sucursal_id', $id)
        );

        $porTurno = $base()->where('activo', true)->selectRaw('turno, count(*) as total')->groupBy('turno')->pluck('total', 'turno');
        $porPuesto = $base()->where('activo', true)->selectRaw('puesto, count(*) as total')->groupBy('puesto')->pluck('total', 'puesto');

        return [
            'activos' => $base()->where('activo', true)->count(),
            'inactivos' => $base()->where('activo', false)->count(),
            'por_turno' => collect(Empleado::TURNOS)->mapWithKeys(fn (string $turno) => [$turno => (int) ($porTurno[$turno] ?? 0)])->all(),
            'por_puesto' => collect(Empleado::PUESTOS)->mapWithKeys(fn (string $puesto) => [$puesto => (int) ($porPuesto[$puesto] ?? 0)])->all(),
        ];
    }

    private function contarHoy(?int $sucursalId, EstadoPedido $estado, Carbon $desde): int
    {
        return $this->pedidos($sucursalId)
            ->where('estado', $estado->value)
            ->where('created_at', '>=', $desde)
            ->count();
    }
}
