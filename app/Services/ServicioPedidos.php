<?php

namespace App\Services;

use App\Enums\EstadoPedido;
use App\Enums\MetodoPago;
use App\Enums\OrigenPedido;
use App\Enums\TipoPedido;
use App\Exceptions\PedidoInvalidoException;
use App\Exceptions\StockInsuficienteException;
use App\Models\Articulo;
use App\Models\Ingrediente;
use App\Models\Masa;
use App\Models\Pedido;
use App\Models\PedidoDetalle;
use App\Models\Pizza;
use App\Models\Queso;
use App\Models\Sucursal;
use App\Models\Tamano;
use App\Support\ComposicionPizza;
use Illuminate\Support\Facades\DB;

class ServicioPedidos
{
    private const ALFABETO_CODIGO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(
        private readonly CalculadoraPrecios $calculadora,
        private readonly ServicioRecetas $recetas,
        private readonly ServicioInventario $inventario,
        private readonly AsignadorSucursal $asignador,
        private readonly ServicioConfiguracion $configuracion,
    ) {}

    public function crear(
        array $cliente,
        array $composiciones,
        array $lineasArticulos,
        ?int $sucursalId = null,
        OrigenPedido $origen = OrigenPedido::Pagina,
        ?int $usuarioId = null,
        bool $forzarSucursal = false
    ): Pedido {
        if ($this->configuracion->pedidosPausados()) {
            throw new PedidoInvalidoException($this->configuracion->mensajePausa());
        }
        $tipo = TipoPedido::from($cliente['tipo']);
        $metodoPago = MetodoPago::from($cliente['metodo_pago']);

        if ($composiciones === [] && $lineasArticulos === []) {
            throw new PedidoInvalidoException('El pedido no tiene productos.');
        }

        if ($tipo === TipoPedido::Domicilio && blank($cliente['direccion'] ?? null)) {
            throw new PedidoInvalidoException('La dirección es obligatoria para pedidos a domicilio.');
        }

        $this->validarCatalogo($composiciones, $lineasArticulos);

        $subtotal = $this->calcularSubtotal($composiciones, $lineasArticulos);

        if (! $this->calculadora->cumplePedidoMinimo($tipo, $subtotal)) {
            $minimo = $this->configuracion->pedidoMinimo();

            throw new PedidoInvalidoException("Los pedidos a domicilio deben ser de al menos \${$minimo}.");
        }

        $totales = $this->calculadora->totales($tipo, $subtotal);
        $consumo = $this->recetas->consumoPedido($composiciones, $lineasArticulos);

        return DB::transaction(function () use (
            $cliente,
            $composiciones,
            $lineasArticulos,
            $sucursalId,
            $origen,
            $usuarioId,
            $tipo,
            $metodoPago,
            $totales,
            $consumo,
            $forzarSucursal
        ) {
            $sucursal = $this->elegirSucursal($tipo, $sucursalId, $consumo, $forzarSucursal);

            $pedido = Pedido::create([
                'codigo_seguimiento' => $this->generarCodigoSeguimiento(),
                'sucursal_id' => $sucursal->id,
                'nombre_cliente' => $cliente['nombre_cliente'],
                'telefono' => $cliente['telefono'] ?? '',
                'tipo' => $tipo,
                'origen' => $origen,
                'direccion' => $tipo === TipoPedido::Domicilio ? $cliente['direccion'] : null,
                'estado' => EstadoPedido::Recibido,
                'metodo_pago' => $metodoPago,
                'subtotal' => $totales['subtotal'],
                'costo_envio' => $totales['costo_envio'],
                'total' => $totales['total'],
            ]);

            foreach ($composiciones as $composicion) {
                $this->guardarDetallePizza($pedido, $composicion);
            }

            foreach ($lineasArticulos as $linea) {
                $this->guardarDetalleArticulo($pedido, (int) $linea['articulo_id'], (int) $linea['cantidad']);
            }

            $pedido->historial()->create([
                'estado' => EstadoPedido::Recibido,
                'user_id' => $usuarioId,
                'nota' => 'Pedido creado',
            ]);

            $this->inventario->descontar($pedido, $consumo, $usuarioId);

            return $pedido->load(['detalles.ingredientes', 'sucursal']);
        });
    }

    public function estadosSiguientes(Pedido $pedido): array
    {
        return match ($pedido->estado) {
            EstadoPedido::Recibido => [EstadoPedido::EnPreparacion],
            EstadoPedido::EnPreparacion => $pedido->tipo === TipoPedido::Domicilio
                ? [EstadoPedido::EnCamino]
                : [EstadoPedido::Entregado],
            EstadoPedido::EnCamino => [EstadoPedido::Entregado],
            default => [],
        };
    }

    public function cambiarEstado(Pedido $pedido, EstadoPedido $nuevoEstado,
        ?int $usuarioId = null,
        bool $forzarSucursal = false): Pedido
    {
        return DB::transaction(function () use ($pedido, $nuevoEstado, $usuarioId) {
            $actual = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if (! in_array($nuevoEstado, $this->estadosSiguientes($actual), true)) {
                throw new PedidoInvalidoException('El pedido no puede pasar a ese estado.');
            }

            $actual->update(['estado' => $nuevoEstado]);

            $actual->historial()->create([
                'estado' => $nuevoEstado,
                'user_id' => $usuarioId,
                'nota' => null,
            ]);

            return $actual;
        });
    }

    private function elegirSucursal(TipoPedido $tipo, ?int $sucursalId, array $consumo, bool $forzarSucursal): Sucursal
    {
        if ($tipo === TipoPedido::Recoger || $forzarSucursal) {
            return $this->sucursalParaRecoger($sucursalId, $consumo);
        }

        $sucursal = $this->asignador->elegirParaDomicilio($consumo);

        if ($sucursal === null) {
            $this->fallarPorFaltantes($this->asignador->faltantesMinimos($consumo));
        }

        return $sucursal;
    }

    private function sucursalParaRecoger(?int $sucursalId, array $consumo): Sucursal
    {
        if ($sucursalId === null) {
            throw new PedidoInvalidoException('Elige la sucursal donde recogerás tu pedido.');
        }

        $sucursal = Sucursal::where('activa', true)->find($sucursalId);

        if ($sucursal === null) {
            throw new PedidoInvalidoException('La sucursal elegida no está disponible.');
        }

        $faltantes = $this->inventario->faltantes($sucursal->id, $consumo);

        if ($faltantes !== []) {
            throw new StockInsuficienteException($faltantes);
        }

        return $sucursal;
    }

    private function fallarPorFaltantes(array $faltantes): never
    {
        if ($faltantes === []) {
            throw new PedidoInvalidoException('No hay sucursales disponibles en este momento.');
        }

        throw new StockInsuficienteException($faltantes);
    }

    private function validarCatalogo(array $composiciones, array $lineasArticulos): void
    {
        foreach ($composiciones as $composicion) {
            $pizza = Pizza::find($composicion->pizzaId);

            if ($pizza === null || ! $pizza->disponible) {
                throw new PedidoInvalidoException('Una de las pizzas ya no está disponible.');
            }

            $tamano = Tamano::find($composicion->tamanoId);
            $masa = Masa::find($composicion->masaId);
            $queso = Queso::find($composicion->quesoId);

            if ($tamano === null || ! $tamano->activo) {
                throw new PedidoInvalidoException('El tamaño elegido no está disponible.');
            }

            if ($masa === null || ! $masa->activo) {
                throw new PedidoInvalidoException('La masa elegida no está disponible.');
            }

            if ($queso === null || ! $queso->activo) {
                throw new PedidoInvalidoException('El queso elegido no está disponible.');
            }

            $identificadores = array_keys($composicion->niveles);

            $activos = Ingrediente::whereIn('id', $identificadores)
                ->where('activo', true)
                ->count();

            if ($activos !== count($identificadores)) {
                throw new PedidoInvalidoException('Uno de los ingredientes ya no está disponible.');
            }
        }

        foreach ($lineasArticulos as $linea) {
            $articulo = Articulo::find((int) $linea['articulo_id']);

            if ($articulo === null || ! $articulo->activo) {
                throw new PedidoInvalidoException('Uno de los artículos ya no está disponible.');
            }

            if ((int) $linea['cantidad'] < 1) {
                throw new PedidoInvalidoException('La cantidad de un artículo no es válida.');
            }
        }
    }

    private function calcularSubtotal(array $composiciones, array $lineasArticulos): int
    {
        $subtotal = 0;

        foreach ($composiciones as $composicion) {
            $subtotal += $this->calculadora->precioLineaPizza($composicion);
        }

        foreach ($lineasArticulos as $linea) {
            $articulo = Articulo::findOrFail((int) $linea['articulo_id']);

            $subtotal += $this->calculadora->precioLineaArticulo($articulo, (int) $linea['cantidad']);
        }

        return $subtotal;
    }

    private function guardarDetallePizza(Pedido $pedido, ComposicionPizza $composicion): void
    {
        $pizza = Pizza::findOrFail($composicion->pizzaId);
        $tamano = Tamano::findOrFail($composicion->tamanoId);
        $masa = Masa::findOrFail($composicion->masaId);
        $queso = Queso::findOrFail($composicion->quesoId);

        $detalle = $pedido->detalles()->create([
            'tipo' => PedidoDetalle::TIPO_PIZZA,
            'pizza_id' => $pizza->id,
            'nombre' => $pizza->nombre,
            'tamano' => $tamano->nombre,
            'masa' => $masa->nombre,
            'queso' => $queso->nombre,
            'cantidad' => $composicion->cantidad,
            'precio_unitario' => $this->calculadora->precioUnitarioPizza($composicion),
        ]);

        $ingredientes = Ingrediente::whereIn('id', array_keys($composicion->niveles))
            ->get()
            ->keyBy('id');

        foreach ($composicion->niveles as $ingredienteId => $nivel) {
            $detalle->ingredientes()->create([
                'ingrediente_id' => $ingredienteId,
                'nombre' => $ingredientes[$ingredienteId]->nombre,
                'nivel' => $nivel,
            ]);
        }
    }

    private function guardarDetalleArticulo(Pedido $pedido, int $articuloId, int $cantidad): void
    {
        $articulo = Articulo::findOrFail($articuloId);

        $pedido->detalles()->create([
            'tipo' => PedidoDetalle::TIPO_ARTICULO,
            'articulo_id' => $articulo->id,
            'nombre' => $articulo->nombre,
            'cantidad' => $cantidad,
            'precio_unitario' => $articulo->precio,
        ]);
    }

    private function generarCodigoSeguimiento(): string
    {
        do {
            $codigo = 'PY-';

            for ($posicion = 0; $posicion < 8; $posicion++) {
                $codigo .= self::ALFABETO_CODIGO[random_int(0, strlen(self::ALFABETO_CODIGO) - 1)];
            }
        } while (Pedido::where('codigo_seguimiento', $codigo)->exists());

        return $codigo;
    }
}
