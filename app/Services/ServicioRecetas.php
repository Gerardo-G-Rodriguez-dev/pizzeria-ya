<?php

namespace App\Services;

use App\Models\Articulo;
use App\Models\Ingrediente;
use App\Models\InsumoBase;
use App\Models\Masa;
use App\Models\Queso;
use App\Models\Tamano;
use App\Support\ComposicionPizza;
use InvalidArgumentException;

class ServicioRecetas
{
    public function consumoPedido(array $composiciones, array $lineasArticulos): array
    {
        $consumo = [];

        foreach ($composiciones as $composicion) {
            $this->acumular($consumo, $this->consumoPizza($composicion));
        }

        foreach ($lineasArticulos as $linea) {
            $articulo = Articulo::findOrFail((int) $linea['articulo_id']);

            $this->acumular($consumo, $this->consumoArticulo($articulo, (int) $linea['cantidad']));
        }

        return $this->redondear($consumo);
    }

    public function consumoPizza(ComposicionPizza $composicion): array
    {
        $tamano = Tamano::findOrFail($composicion->tamanoId);
        $masa = Masa::findOrFail($composicion->masaId);
        $queso = Queso::findOrFail($composicion->quesoId);

        $factor = (float) $tamano->factor_consumo;
        $consumo = [];

        $this->sumar($consumo, $masa->producto_id, (float) $masa->cantidad_consumo * $factor);
        $this->sumar($consumo, $queso->producto_id, (float) $queso->cantidad_consumo * $factor);

        foreach (InsumoBase::all() as $insumo) {
            $cantidad = (float) $insumo->cantidad;

            if ($insumo->escala_por_tamano) {
                $cantidad *= $factor;
            }

            $this->sumar($consumo, $insumo->producto_id, $cantidad);
        }

        $ingredientes = Ingrediente::whereIn('id', array_keys($composicion->niveles))
            ->get()
            ->keyBy('id');

        foreach ($composicion->niveles as $ingredienteId => $nivel) {
            $ingrediente = $ingredientes->get($ingredienteId);

            if ($ingrediente === null) {
                throw new InvalidArgumentException("El ingrediente {$ingredienteId} no existe.");
            }

            $multiplicador = (float) config("pizzeria.niveles.{$nivel}.multiplicador");

            $this->sumar(
                $consumo,
                $ingrediente->producto_id,
                (float) $ingrediente->cantidad_porcion * $multiplicador * $factor
            );
        }

        $this->sumar($consumo, $tamano->caja_producto_id, 1);

        foreach ($consumo as $productoId => $cantidad) {
            $consumo[$productoId] = $cantidad * $composicion->cantidad;
        }

        return $this->redondear($consumo);
    }

    public function consumoArticulo(Articulo $articulo, int $cantidad): array
    {
        $consumo = [];

        $this->sumar($consumo, $articulo->producto_id, (float) $articulo->cantidad_consumo * $cantidad);

        return $this->redondear($consumo);
    }

    private function sumar(array &$consumo, ?int $productoId, float $cantidad): void
    {
        if ($productoId === null || $cantidad <= 0) {
            return;
        }

        $consumo[$productoId] = ($consumo[$productoId] ?? 0) + $cantidad;
    }

    private function acumular(array &$total, array $parcial): void
    {
        foreach ($parcial as $productoId => $cantidad) {
            $total[$productoId] = ($total[$productoId] ?? 0) + $cantidad;
        }
    }

    private function redondear(array $consumo): array
    {
        return array_map(fn (float $cantidad) => round($cantidad, 3), $consumo);
    }
}
