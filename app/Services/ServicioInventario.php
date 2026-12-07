<?php

namespace App\Services;

use App\Enums\TipoMovimiento;
use App\Exceptions\StockInsuficienteException;
use App\Models\Existencia;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ServicioInventario
{
    public function alcanza(int $sucursalId, array $consumo): bool
    {
        return $this->faltantes($sucursalId, $consumo) === [];
    }

    public function faltantes(int $sucursalId, array $consumo): array
    {
        if ($consumo === []) {
            return [];
        }

        $productoIds = array_keys($consumo);

        $existencias = Existencia::where('sucursal_id', $sucursalId)
            ->whereIn('producto_id', $productoIds)
            ->pluck('cantidad', 'producto_id');

        $nombres = Producto::whereIn('id', $productoIds)->pluck('nombre', 'id');

        $faltantes = [];

        foreach ($consumo as $productoId => $requerido) {
            $disponible = (float) ($existencias[$productoId] ?? 0);

            if (round($disponible, 3) < round($requerido, 3)) {
                $faltantes[] = [
                    'producto_id' => $productoId,
                    'producto' => $nombres[$productoId] ?? 'Producto',
                    'requerido' => round($requerido, 3),
                    'disponible' => round($disponible, 3),
                ];
            }
        }

        return $faltantes;
    }

    public function descontar(Pedido $pedido, array $consumo, ?int $usuarioId = null): void
    {
        DB::transaction(function () use ($pedido, $consumo, $usuarioId) {
            foreach ($consumo as $productoId => $cantidad) {
                $this->mover(
                    productoId: $productoId,
                    sucursalId: $pedido->sucursal_id,
                    tipo: TipoMovimiento::Consumo,
                    cantidad: $cantidad,
                    cambio: -$cantidad,
                    pedidoId: $pedido->id,
                    usuarioId: $usuarioId,
                    nota: null,
                );
            }
        });
    }

    public function pendienteDeDevolver(Pedido $pedido): array
    {
        $movimientos = MovimientoInventario::with('producto')
            ->where('pedido_id', $pedido->id)
            ->get()
            ->groupBy('producto_id');

        $pendiente = [];

        foreach ($movimientos as $productoId => $lista) {
            $consumido = $this->sumarTipos($lista, [TipoMovimiento::Consumo]);
            $regresado = $this->sumarTipos($lista, [TipoMovimiento::Devolucion, TipoMovimiento::Merma]);
            $cantidad = round($consumido - $regresado, 3);

            if ($cantidad > 0) {
                $pendiente[$productoId] = [
                    'producto' => $lista->first()->producto->nombre,
                    'cantidad' => $cantidad,
                ];
            }
        }

        return $pendiente;
    }

    public function devolverPedido(Pedido $pedido, array $productosMerma = [], ?int $usuarioId = null): void
    {
        $productosMerma = array_map('intval', $productosMerma);

        DB::transaction(function () use ($pedido, $productosMerma, $usuarioId) {
            $pendiente = $this->pendienteDeDevolver($pedido);

            foreach ($pendiente as $productoId => $datos) {
                $cantidad = $datos['cantidad'];
                $esMerma = in_array($productoId, $productosMerma, true);

                $this->mover(
                    productoId: $productoId,
                    sucursalId: $pedido->sucursal_id,
                    tipo: $esMerma ? TipoMovimiento::Merma : TipoMovimiento::Devolucion,
                    cantidad: $cantidad,
                    cambio: $esMerma ? 0.0 : $cantidad,
                    pedidoId: $pedido->id,
                    usuarioId: $usuarioId,
                    nota: $esMerma ? 'Merma por cancelación' : 'Devolución por cancelación',
                );
            }
        });
    }

    public function registrarEntrada(
        int $productoId,
        int $sucursalId,
        float $cantidad,
        ?int $usuarioId = null,
        ?string $nota = null
    ): MovimientoInventario {
        return $this->mover(
            productoId: $productoId,
            sucursalId: $sucursalId,
            tipo: TipoMovimiento::Entrada,
            cantidad: $cantidad,
            cambio: $cantidad,
            pedidoId: null,
            usuarioId: $usuarioId,
            nota: $nota,
        );
    }

    public function registrarMerma(
        int $productoId,
        int $sucursalId,
        float $cantidad,
        ?int $usuarioId = null,
        ?string $nota = null
    ): MovimientoInventario {
        return $this->mover(
            productoId: $productoId,
            sucursalId: $sucursalId,
            tipo: TipoMovimiento::Merma,
            cantidad: $cantidad,
            cambio: -$cantidad,
            pedidoId: null,
            usuarioId: $usuarioId,
            nota: $nota,
        );
    }

    public function ajustarExistencia(
        int $productoId,
        int $sucursalId,
        float $cantidadNueva,
        ?int $usuarioId = null,
        ?string $nota = null
    ): MovimientoInventario {
        return DB::transaction(function () use ($productoId, $sucursalId, $cantidadNueva, $usuarioId, $nota) {
            $actual = (float) (Existencia::where('producto_id', $productoId)
                ->where('sucursal_id', $sucursalId)
                ->value('cantidad') ?? 0);

            $cambio = round($cantidadNueva - $actual, 3);

            return $this->mover(
                productoId: $productoId,
                sucursalId: $sucursalId,
                tipo: TipoMovimiento::Ajuste,
                cantidad: $cambio,
                cambio: $cambio,
                pedidoId: null,
                usuarioId: $usuarioId,
                nota: $nota,
            );
        });
    }

    public function existenciasBajas(?int $sucursalId = null): Collection
    {
        return Existencia::query()
            ->select('existencias.*')
            ->join('productos', 'productos.id', '=', 'existencias.producto_id')
            ->where('productos.activo', true)
            ->whereColumn('existencias.cantidad', '<', 'productos.minimo')
            ->when($sucursalId, fn ($consulta) => $consulta->where('existencias.sucursal_id', $sucursalId))
            ->with(['producto', 'sucursal'])
            ->get();
    }

    private function mover(
        int $productoId,
        int $sucursalId,
        TipoMovimiento $tipo,
        float $cantidad,
        float $cambio,
        ?int $pedidoId,
        ?int $usuarioId,
        ?string $nota
    ): MovimientoInventario {
        return DB::transaction(function () use (
            $productoId,
            $sucursalId,
            $tipo,
            $cantidad,
            $cambio,
            $pedidoId,
            $usuarioId,
            $nota
        ) {
            $existencia = Existencia::where('producto_id', $productoId)
                ->where('sucursal_id', $sucursalId)
                ->lockForUpdate()
                ->first();

            if ($existencia === null) {
                $existencia = new Existencia([
                    'producto_id' => $productoId,
                    'sucursal_id' => $sucursalId,
                    'cantidad' => 0,
                ]);
            }

            $cantidadActual = (float) $existencia->cantidad;
            $cantidadNueva = round($cantidadActual + $cambio, 3);

            if ($cantidadNueva < 0) {
                throw new StockInsuficienteException([
                    [
                        'producto_id' => $productoId,
                        'producto' => Producto::find($productoId)?->nombre ?? 'Producto',
                        'requerido' => round(abs($cambio), 3),
                        'disponible' => round($cantidadActual, 3),
                    ],
                ]);
            }

            $existencia->cantidad = $cantidadNueva;
            $existencia->save();

            return MovimientoInventario::create([
                'producto_id' => $productoId,
                'sucursal_id' => $sucursalId,
                'pedido_id' => $pedidoId,
                'user_id' => $usuarioId,
                'tipo' => $tipo,
                'cantidad' => $cantidad,
                'nota' => $nota,
            ]);
        });
    }

    private function sumarTipos(Collection $movimientos, array $tipos): float
    {
        return (float) $movimientos
            ->filter(fn (MovimientoInventario $movimiento) => in_array($movimiento->tipo, $tipos, true))
            ->sum(fn (MovimientoInventario $movimiento) => (float) $movimiento->cantidad);
    }
}
