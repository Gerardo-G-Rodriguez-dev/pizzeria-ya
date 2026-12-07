<?php

namespace App\Services;

use App\Models\Articulo;
use App\Models\Ingrediente;
use App\Models\Masa;
use App\Models\Pizza;
use App\Models\Queso;
use App\Models\Tamano;
use App\Support\ComposicionPizza;

class ServicioCarrito
{
    public const TIPO_PIZZA = 'pizza';

    public const TIPO_ARTICULO = 'articulo';

    private const CLAVE_SESION = 'carrito';

    private const CANTIDAD_MAXIMA_ARTICULO = 20;

    public function __construct(private readonly CalculadoraPrecios $calculadora) {}

    public function lineas(): array
    {
        return session(self::CLAVE_SESION, []);
    }

    public function estaVacio(): bool
    {
        return $this->lineas() === [];
    }

    public function cantidadTotal(): int
    {
        $total = 0;

        foreach ($this->lineas() as $linea) {
            if ($linea['tipo'] === self::TIPO_PIZZA) {
                $total += (int) $linea['composicion']['cantidad'];
            } else {
                $total += (int) $linea['cantidad'];
            }
        }

        return $total;
    }

    public function lineaPizza(int $indice): ?array
    {
        $linea = $this->lineas()[$indice] ?? null;

        if ($linea === null || $linea['tipo'] !== self::TIPO_PIZZA) {
            return null;
        }

        return $linea['composicion'];
    }

    public function composiciones(): array
    {
        $composiciones = [];

        foreach ($this->lineas() as $linea) {
            if ($linea['tipo'] === self::TIPO_PIZZA) {
                $composiciones[] = ComposicionPizza::desdeArreglo($linea['composicion']);
            }
        }

        return $composiciones;
    }

    public function lineasArticulos(): array
    {
        $articulos = [];

        foreach ($this->lineas() as $linea) {
            if ($linea['tipo'] === self::TIPO_ARTICULO) {
                $articulos[] = [
                    'articulo_id' => $linea['articulo_id'],
                    'cantidad' => $linea['cantidad'],
                ];
            }
        }

        return $articulos;
    }

    public function agregarPizza(ComposicionPizza $composicion, ?int $indice = null): void
    {
        $lineas = $this->lineas();

        $linea = [
            'tipo' => self::TIPO_PIZZA,
            'composicion' => $composicion->aArreglo(),
        ];

        $reemplazaExistente = $indice !== null
            && isset($lineas[$indice])
            && $lineas[$indice]['tipo'] === self::TIPO_PIZZA;

        if ($reemplazaExistente) {
            $lineas[$indice] = $linea;
        } else {
            $lineas[] = $linea;
        }

        $this->guardar($lineas);
    }

    public function agregarArticulo(int $articuloId, int $cantidad = 1): void
    {
        $lineas = $this->lineas();

        foreach ($lineas as $posicion => $linea) {
            $esElMismo = $linea['tipo'] === self::TIPO_ARTICULO && $linea['articulo_id'] === $articuloId;

            if ($esElMismo) {
                $nuevaCantidad = $linea['cantidad'] + $cantidad;
                $lineas[$posicion]['cantidad'] = min($nuevaCantidad, self::CANTIDAD_MAXIMA_ARTICULO);

                $this->guardar($lineas);

                return;
            }
        }

        $lineas[] = [
            'tipo' => self::TIPO_ARTICULO,
            'articulo_id' => $articuloId,
            'cantidad' => min($cantidad, self::CANTIDAD_MAXIMA_ARTICULO),
        ];

        $this->guardar($lineas);
    }

    public function eliminar(int $indice): void
    {
        $lineas = $this->lineas();

        unset($lineas[$indice]);

        $this->guardar($lineas);
    }

    public function vaciar(): void
    {
        session()->forget(self::CLAVE_SESION);
    }

    public function depurar(): void
    {
        $vigentes = array_filter(
            $this->lineas(),
            fn (array $linea) => $this->lineaVigente($linea)
        );

        $this->guardar($vigentes);
    }

    public function resumen(): array
    {
        $this->depurar();

        $lineas = [];
        $subtotal = 0;

        foreach ($this->lineas() as $indice => $linea) {
            if ($linea['tipo'] === self::TIPO_PIZZA) {
                $descripcion = $this->describirPizza($indice, $linea);
            } else {
                $descripcion = $this->describirArticulo($indice, $linea);
            }

            $subtotal += $descripcion['precio'];
            $lineas[] = $descripcion;
        }

        return [
            'lineas' => $lineas,
            'subtotal' => $subtotal,
        ];
    }

    private function guardar(array $lineas): void
    {
        session([self::CLAVE_SESION => array_values($lineas)]);
    }

    private function lineaVigente(array $linea): bool
    {
        if ($linea['tipo'] === self::TIPO_ARTICULO) {
            return Articulo::where('id', $linea['articulo_id'])->where('activo', true)->exists();
        }

        $composicion = $linea['composicion'];
        $identificadores = array_column($composicion['ingredientes'], 'ingrediente_id');

        $ingredientesActivos = Ingrediente::whereIn('id', $identificadores)
            ->where('activo', true)
            ->count();

        return Pizza::where('id', $composicion['pizza_id'])->where('disponible', true)->exists()
            && Tamano::where('id', $composicion['tamano_id'])->where('activo', true)->exists()
            && Masa::where('id', $composicion['masa_id'])->where('activo', true)->exists()
            && Queso::where('id', $composicion['queso_id'])->where('activo', true)->exists()
            && $ingredientesActivos === count($identificadores);
    }

    private function describirPizza(int $indice, array $linea): array
    {
        $composicion = ComposicionPizza::desdeArreglo($linea['composicion']);

        $pizza = Pizza::findOrFail($composicion->pizzaId);
        $tamano = Tamano::findOrFail($composicion->tamanoId);
        $masa = Masa::findOrFail($composicion->masaId);
        $queso = Queso::findOrFail($composicion->quesoId);

        $ingredientes = Ingrediente::whereIn('id', array_keys($composicion->niveles))
            ->orderBy('nombre')
            ->get()
            ->map(function (Ingrediente $ingrediente) use ($composicion) {
                $nivel = $composicion->niveles[$ingrediente->id];
                $etiqueta = config("pizzeria.niveles.{$nivel}.etiqueta");

                return "{$ingrediente->nombre} ({$etiqueta})";
            })
            ->join(', ');

        return [
            'indice' => $indice,
            'tipo' => self::TIPO_PIZZA,
            'nombre' => $pizza->nombre,
            'cantidad' => $composicion->cantidad,
            'especificacion' => "{$tamano->nombre} · {$masa->nombre} · {$queso->nombre}",
            'ingredientes' => $ingredientes !== '' ? $ingredientes : 'Sin ingredientes',
            'precio' => $this->calculadora->precioLineaPizza($composicion),
        ];
    }

    private function describirArticulo(int $indice, array $linea): array
    {
        $articulo = Articulo::findOrFail($linea['articulo_id']);

        return [
            'indice' => $indice,
            'tipo' => self::TIPO_ARTICULO,
            'nombre' => $articulo->nombre,
            'cantidad' => $linea['cantidad'],
            'especificacion' => $articulo->descripcion ?? '',
            'ingredientes' => null,
            'precio' => $this->calculadora->precioLineaArticulo($articulo, $linea['cantidad']),
        ];
    }
}
