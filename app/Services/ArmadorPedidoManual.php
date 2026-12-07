<?php

namespace App\Services;

use App\Enums\TipoPedido;
use App\Models\Articulo;
use App\Models\Pizza;
use App\Models\Tamano;
use App\Support\ComposicionPizza;

class ArmadorPedidoManual
{
    public function __construct(
        private readonly CalculadoraPrecios $calculadora,
        private readonly DisponibilidadMenu $disponibilidad,
        private readonly ServicioConfiguracion $configuracion,
    ) {}

    public function catalogo(): array
    {
        $pizzas = $this->disponibilidad->pizzasDisponibles()
            ->map(fn (Pizza $pizza) => [
                'id' => $pizza->id,
                'nombre' => $pizza->nombre,
                'precio' => $this->calculadora->precioMenu($pizza),
            ])
            ->values()
            ->all();

        $articulos = Articulo::where('activo', true)
            ->orderBy('categoria_menu_id')
            ->orderBy('id')
            ->get()
            ->filter(fn (Articulo $articulo) => $this->disponibilidad->articuloDisponible($articulo))
            ->map(fn (Articulo $articulo) => [
                'id' => $articulo->id,
                'nombre' => $articulo->nombre,
                'precio' => $articulo->precio,
            ])
            ->values()
            ->all();

        return [
            'pizzas' => $pizzas,
            'articulos' => $articulos,
            'tamanos' => Tamano::where('activo', true)->orderBy('id')->get(['id', 'nombre'])->toArray(),
            'tamanoBaseId' => Tamano::where('nombre', config('pizzeria.opciones_base.tamano'))->value('id'),
            'pedidoMinimo' => $this->configuracion->pedidoMinimo(),
        ];
    }

    public function composiciones(array $lineasPizza): array
    {
        $composiciones = [];

        foreach ($lineasPizza as $linea) {
            $pizza = Pizza::with('ingredientes')->findOrFail((int) $linea['pizza_id']);
            $base = $this->calculadora->composicionBase($pizza);

            $composiciones[] = new ComposicionPizza(
                pizzaId: $base->pizzaId,
                tamanoId: (int) $linea['tamano_id'],
                masaId: $base->masaId,
                quesoId: $base->quesoId,
                niveles: $base->niveles,
                cantidad: (int) $linea['cantidad'],
            );
        }

        return $composiciones;
    }

    public function lineasArticulos(array $lineas): array
    {
        return array_map(
            fn (array $linea) => [
                'articulo_id' => (int) $linea['articulo_id'],
                'cantidad' => (int) $linea['cantidad'],
            ],
            array_values($lineas)
        );
    }

    public function cotizar(TipoPedido $tipo, array $lineasPizza, array $lineasArticulos): array
    {
        $subtotal = 0;

        foreach ($this->composiciones($lineasPizza) as $composicion) {
            $subtotal += $this->calculadora->precioLineaPizza($composicion);
        }

        foreach ($this->lineasArticulos($lineasArticulos) as $linea) {
            $articulo = Articulo::findOrFail($linea['articulo_id']);

            $subtotal += $this->calculadora->precioLineaArticulo($articulo, $linea['cantidad']);
        }

        return $this->calculadora->totales($tipo, $subtotal) + [
            'cumple_minimo' => $this->calculadora->cumplePedidoMinimo($tipo, $subtotal),
            'pedido_minimo' => $this->configuracion->pedidoMinimo(),
        ];
    }
}
