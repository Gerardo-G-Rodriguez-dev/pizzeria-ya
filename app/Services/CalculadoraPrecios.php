<?php

namespace App\Services;

use App\Enums\TipoPedido;
use App\Models\Articulo;
use App\Models\Ingrediente;
use App\Models\Masa;
use App\Models\Pizza;
use App\Models\Queso;
use App\Models\Tamano;
use App\Support\ComposicionPizza;
use InvalidArgumentException;

class CalculadoraPrecios
{
    public function __construct(private readonly ServicioConfiguracion $configuracion) {}

    public function precioUnitarioPizza(ComposicionPizza $composicion): int
    {
        $tamano = Tamano::findOrFail($composicion->tamanoId);
        $masa = Masa::findOrFail($composicion->masaId);
        $queso = Queso::findOrFail($composicion->quesoId);

        return (int) config('pizzeria.precio_base')
            + $tamano->ajuste_precio
            + $masa->ajuste_precio
            + $queso->ajuste_precio
            + $this->precioIngredientes($composicion->niveles);
    }

    public function precioLineaPizza(ComposicionPizza $composicion): int
    {
        return $this->precioUnitarioPizza($composicion) * $composicion->cantidad;
    }

    public function precioIngredientes(array $niveles): int
    {
        if ($niveles === []) {
            return 0;
        }

        $ingredientes = Ingrediente::whereIn('id', array_keys($niveles))
            ->get()
            ->keyBy('id');

        $total = 0;

        foreach ($niveles as $ingredienteId => $nivel) {
            $ingrediente = $ingredientes->get($ingredienteId);

            if ($ingrediente === null) {
                throw new InvalidArgumentException("El ingrediente {$ingredienteId} no existe.");
            }

            $total += $ingrediente->precio * $this->multiplicadorDePrecio($nivel);
        }

        return $total;
    }

    public function composicionBase(Pizza $pizza): ComposicionPizza
    {
        $opciones = config('pizzeria.opciones_base');

        $tamano = Tamano::where('nombre', $opciones['tamano'])->firstOrFail();
        $masa = Masa::where('nombre', $opciones['masa'])->firstOrFail();
        $queso = Queso::where('nombre', $opciones['queso'])->firstOrFail();

        $niveles = [];

        foreach ($pizza->ingredientes as $ingrediente) {
            $niveles[$ingrediente->id] = ComposicionPizza::NIVEL_NORMAL;
        }

        return new ComposicionPizza(
            pizzaId: $pizza->id,
            tamanoId: $tamano->id,
            masaId: $masa->id,
            quesoId: $queso->id,
            niveles: $niveles,
        );
    }

    public function precioMenu(Pizza $pizza): int
    {
        return $this->precioUnitarioPizza($this->composicionBase($pizza));
    }

    public function precioLineaArticulo(Articulo $articulo, int $cantidad): int
    {
        return $articulo->precio * $cantidad;
    }

    public function costoEnvio(TipoPedido $tipo): int
    {
        if ($tipo === TipoPedido::Domicilio) {
            return $this->configuracion->costoEnvio();
        }

        return 0;
    }

    public function cumplePedidoMinimo(TipoPedido $tipo, int $subtotal): bool
    {
        if ($tipo === TipoPedido::Recoger) {
            return true;
        }

        return $subtotal >= $this->configuracion->pedidoMinimo();
    }

    public function totales(TipoPedido $tipo, int $subtotal): array
    {
        $costoEnvio = $this->costoEnvio($tipo);

        return [
            'subtotal' => $subtotal,
            'costo_envio' => $costoEnvio,
            'total' => $subtotal + $costoEnvio,
        ];
    }

    private function multiplicadorDePrecio(int $nivel): int
    {
        if ($nivel === ComposicionPizza::NIVEL_EXTRA) {
            return 2;
        }

        return 1;
    }

    public function precioParaIngredientes(array $ingredienteIds): int
    {
        $opciones = config('pizzeria.opciones_base');

        $tamano = Tamano::where('nombre', $opciones['tamano'])->firstOrFail();
        $masa = Masa::where('nombre', $opciones['masa'])->firstOrFail();
        $queso = Queso::where('nombre', $opciones['queso'])->firstOrFail();

        $niveles = [];

        foreach ($ingredienteIds as $ingredienteId) {
            $niveles[(int) $ingredienteId] = ComposicionPizza::NIVEL_NORMAL;
        }

        return (int) config('pizzeria.precio_base')
            + $tamano->ajuste_precio
            + $masa->ajuste_precio
            + $queso->ajuste_precio
            + $this->precioIngredientes($niveles);
    }
}
