<?php

namespace App\Services;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\Sucursal;
use Illuminate\Support\Collection;

class AsignadorSucursal
{
    public function __construct(private readonly ServicioInventario $inventario) {}

    public function sucursalesConStock(array $consumo): Collection
    {
        return Sucursal::where('activa', true)
            ->orderBy('id')
            ->get()
            ->filter(fn (Sucursal $sucursal) => $this->inventario->alcanza($sucursal->id, $consumo))
            ->values();
    }

    public function pedidosPendientes(int $sucursalId): int
    {
        return Pedido::where('sucursal_id', $sucursalId)
            ->whereIn('estado', [
                EstadoPedido::Recibido->value,
                EstadoPedido::EnPreparacion->value,
            ])
            ->count();
    }

    public function elegirParaDomicilio(array $consumo): ?Sucursal
    {
        $candidatas = $this->sucursalesConStock($consumo);

        if ($candidatas->isEmpty()) {
            return null;
        }

        $conCarga = $candidatas->map(fn (Sucursal $sucursal) => [
            'sucursal' => $sucursal,
            'pendientes' => $this->pedidosPendientes($sucursal->id),
        ]);

        $ordenadas = $conCarga->sort(function (array $primera, array $segunda) {
            return [$primera['pendientes'], $primera['sucursal']->id]
                <=> [$segunda['pendientes'], $segunda['sucursal']->id];
        });

        return $ordenadas->first()['sucursal'];
    }

    public function faltantesMinimos(array $consumo): array
    {
        $mejor = null;

        $sucursales = Sucursal::where('activa', true)->orderBy('id')->get();

        foreach ($sucursales as $sucursal) {
            $faltantes = $this->inventario->faltantes($sucursal->id, $consumo);

            if ($mejor === null || count($faltantes) < count($mejor)) {
                $mejor = $faltantes;
            }
        }

        return $mejor ?? [];
    }
}
