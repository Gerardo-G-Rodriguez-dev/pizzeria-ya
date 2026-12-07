<?php

namespace App\Services;

use App\Enums\CanceladoPor;
use App\Enums\EstadoPedido;
use App\Enums\MotivoCancelacion;
use App\Exceptions\PedidoInvalidoException;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;

class ServicioCancelaciones
{
    public function __construct(private readonly ServicioInventario $inventario) {}

    public function cancelar(
        Pedido $pedido,
        MotivoCancelacion $motivo,
        CanceladoPor $canceladoPor,
        ?string $nota = null,
        array $productosMerma = [],
        ?int $usuarioId = null,
        bool $diferirMerma = false
    ): Pedido {
        if ($motivo === MotivoCancelacion::Otro && blank($nota)) {
            throw new PedidoInvalidoException('Debes explicar el motivo de la cancelación.');
        }

        return DB::transaction(function () use ($pedido, $motivo, $canceladoPor, $nota, $productosMerma, $usuarioId, $diferirMerma) {
            $actual = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            $this->validarCancelable($actual, $canceladoPor);

            if ($actual->estado === EstadoPedido::Recibido) {
                $productosMerma = [];
            }

            $mermaPendiente = $diferirMerma && $actual->estado === EstadoPedido::EnPreparacion;

            if (! $mermaPendiente) {
                $this->inventario->devolverPedido($actual, $productosMerma, $usuarioId);
            }

            $actual->update([
                'estado' => EstadoPedido::Cancelado,
                'motivo_cancelacion' => $motivo,
                'nota_cancelacion' => $nota,
                'cancelado_por' => $canceladoPor,
                'merma_pendiente' => $mermaPendiente,
            ]);

            $actual->historial()->create([
                'estado' => EstadoPedido::Cancelado,
                'user_id' => $usuarioId,
                'nota' => $mermaPendiente
                    ? $motivo->etiqueta().'. Merma pendiente de registrar por cocina.'
                    : $motivo->etiqueta(),
            ]);

            return $actual;
        });
    }

    public function registrarMerma(Pedido $pedido, array $productosMerma, ?int $usuarioId = null): Pedido
    {
        return DB::transaction(function () use ($pedido, $productosMerma, $usuarioId) {
            $actual = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if ($actual->estado !== EstadoPedido::Cancelado || ! $actual->merma_pendiente) {
                throw new PedidoInvalidoException('Este pedido no tiene una merma pendiente de registrar.');
            }

            $this->inventario->devolverPedido($actual, $productosMerma, $usuarioId);

            $actual->update(['merma_pendiente' => false]);

            return $actual;
        });
    }

    public function cancelarPorCliente(Pedido $pedido): Pedido
    {
        return $this->cancelar(
            pedido: $pedido,
            motivo: MotivoCancelacion::SolicitadoPorCliente,
            canceladoPor: CanceladoPor::Cliente,
        );
    }

    public function cancelarPendientesPorContingencia(?int $usuarioId = null, ?int $sucursalId = null): int
    {
        $pedidos = Pedido::query()
            ->whereIn('estado', [
                EstadoPedido::Recibido->value,
                EstadoPedido::EnPreparacion->value,
            ])
            ->when($sucursalId, fn ($consulta) => $consulta->where('sucursal_id', $sucursalId))
            ->get();

        foreach ($pedidos as $pedido) {
            $productosMerma = [];

            if ($pedido->estado === EstadoPedido::EnPreparacion) {
                $productosMerma = array_keys($this->inventario->pendienteDeDevolver($pedido));
            }

            $this->cancelar(
                pedido: $pedido,
                motivo: MotivoCancelacion::Contingencia,
                canceladoPor: CanceladoPor::Personal,
                nota: null,
                productosMerma: $productosMerma,
                usuarioId: $usuarioId,
            );
        }

        return $pedidos->count();
    }

    public function puedeCancelarElCliente(Pedido $pedido): bool
    {
        return $pedido->estado === EstadoPedido::Recibido;
    }

    public function puedeCancelarElPersonal(Pedido $pedido): bool
    {
        return in_array($pedido->estado, [EstadoPedido::Recibido, EstadoPedido::EnPreparacion], true);
    }

    private function validarCancelable(Pedido $pedido, CanceladoPor $canceladoPor): void
    {
        if ($pedido->estado === EstadoPedido::Cancelado) {
            throw new PedidoInvalidoException('El pedido ya estaba cancelado.');
        }

        if ($canceladoPor === CanceladoPor::Cliente && ! $this->puedeCancelarElCliente($pedido)) {
            throw new PedidoInvalidoException(
                'Tu pedido ya está en preparación o en camino. Llama a la sucursal para cancelarlo.'
            );
        }

        if (! $this->puedeCancelarElPersonal($pedido)) {
            throw new PedidoInvalidoException('El pedido ya no puede cancelarse.');
        }
    }
}
