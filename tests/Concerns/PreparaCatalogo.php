<?php

namespace Tests\Concerns;

use App\Enums\EstadoPedido;
use App\Models\Articulo;
use App\Models\Existencia;
use App\Models\Ingrediente;
use App\Models\Pedido;
use App\Models\Pizza;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Tamano;
use App\Services\CalculadoraPrecios;
use App\Services\ServicioPedidos;
use App\Support\ComposicionPizza;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\InventarioSeeder;
use Database\Seeders\SucursalSeeder;
use Illuminate\Support\Str;

trait PreparaCatalogo
{
    protected function prepararCatalogo(): void
    {
        $this->seed(SucursalSeeder::class);
        $this->seed(InventarioSeeder::class);
        $this->seed(CatalogoSeeder::class);
    }

    protected function pizza(string $nombre): Pizza
    {
        return Pizza::with('ingredientes')->where('nombre', $nombre)->firstOrFail();
    }

    protected function articulo(string $nombre): Articulo
    {
        return Articulo::where('nombre', $nombre)->firstOrFail();
    }

    protected function producto(string $nombre): Producto
    {
        return Producto::where('nombre', $nombre)->firstOrFail();
    }

    protected function ingrediente(string $nombre): Ingrediente
    {
        return Ingrediente::where('nombre', $nombre)->firstOrFail();
    }

    protected function sucursalId(int $posicion): int
    {
        return (int) Sucursal::orderBy('id')->pluck('id')->get($posicion - 1);
    }

    protected function existencia(string $nombreProducto, int $sucursalId): float
    {
        $cantidad = Existencia::where('producto_id', $this->producto($nombreProducto)->id)
            ->where('sucursal_id', $sucursalId)
            ->value('cantidad');

        return (float) $cantidad;
    }

    protected function fijarExistencia(string $nombreProducto, int $sucursalId, float $cantidad): void
    {
        Existencia::where('producto_id', $this->producto($nombreProducto)->id)
            ->where('sucursal_id', $sucursalId)
            ->update(['cantidad' => $cantidad]);
    }

    protected function agotarProducto(string $nombreProducto, ?int $sucursalId = null): void
    {
        $consulta = Existencia::where('producto_id', $this->producto($nombreProducto)->id);

        if ($sucursalId !== null) {
            $consulta->where('sucursal_id', $sucursalId);
        }

        $consulta->update(['cantidad' => 0]);
    }

    protected function totalExistencias(): float
    {
        return (float) Existencia::sum('cantidad');
    }

    protected function cantidadConsumida(array $consumo, string $nombreProducto): float
    {
        return (float) ($consumo[$this->producto($nombreProducto)->id] ?? 0);
    }

    protected function nivelesPorNombre(array $niveles): array
    {
        $resultado = [];

        foreach ($niveles as $nombre => $nivel) {
            $resultado[$this->ingrediente($nombre)->id] = $nivel;
        }

        return $resultado;
    }

    protected function composicion(
        string $nombrePizza,
        string $nombreTamano = 'Mediana',
        ?array $niveles = null,
        int $cantidad = 1
    ): ComposicionPizza {
        $pizza = $this->pizza($nombrePizza);
        $base = app(CalculadoraPrecios::class)->composicionBase($pizza);
        $tamano = Tamano::where('nombre', $nombreTamano)->firstOrFail();

        return new ComposicionPizza(
            pizzaId: $pizza->id,
            tamanoId: $tamano->id,
            masaId: $base->masaId,
            quesoId: $base->quesoId,
            niveles: $niveles ?? $base->niveles,
            cantidad: $cantidad,
        );
    }

    protected function datosCliente(array $reemplazos = []): array
    {
        return array_merge([
            'nombre_cliente' => 'Cliente de prueba',
            'telefono' => '444 123 4567',
            'tipo' => 'domicilio',
            'direccion' => 'Calle Ejemplo 1, Centro Histórico',
            'metodo_pago' => 'efectivo',
        ], $reemplazos);
    }

    protected function crearPedido(
        array $composiciones,
        array $lineasArticulos = [],
        array $cliente = [],
        ?int $sucursalId = null
    ): Pedido {
        return app(ServicioPedidos::class)->crear(
            cliente: $this->datosCliente($cliente),
            composiciones: $composiciones,
            lineasArticulos: $lineasArticulos,
            sucursalId: $sucursalId,
        );
    }

    protected function crearPedidoEnSucursal(int $sucursalId, array $cliente = []): Pedido
    {
        return $this->crearPedido(
            [$this->composicion('Hawaiana')],
            [],
            array_merge(['tipo' => 'recoger'], $cliente),
            $sucursalId
        );
    }

    protected function avanzarPedido(Pedido $pedido, EstadoPedido $objetivo): Pedido
    {
        $servicio = app(ServicioPedidos::class);

        while ($pedido->estado !== $objetivo) {
            $siguiente = $servicio->estadosSiguientes($pedido)[0];

            $pedido = $servicio->cambiarEstado($pedido, $siguiente);
        }

        return $pedido;
    }

    protected function pedidoVacio(int $sucursalId): Pedido
    {
        return Pedido::create([
            'codigo_seguimiento' => 'PY-'.Str::upper(Str::random(8)),
            'sucursal_id' => $sucursalId,
            'nombre_cliente' => 'Pedido de prueba',
            'telefono' => '444 000 0000',
            'tipo' => 'recoger',
            'origen' => 'pagina',
            'estado' => 'recibido',
            'metodo_pago' => 'efectivo',
            'subtotal' => 0,
            'costo_envio' => 0,
            'total' => 0,
        ]);
    }
}
