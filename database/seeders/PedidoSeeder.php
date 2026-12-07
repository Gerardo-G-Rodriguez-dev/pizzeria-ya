<?php

namespace Database\Seeders;

use App\Enums\CanceladoPor;
use App\Enums\EstadoPedido;
use App\Enums\MetodoPago;
use App\Enums\MotivoCancelacion;
use App\Enums\TipoPedido;
use App\Models\Articulo;
use App\Models\Ingrediente;
use App\Models\Pedido;
use App\Models\Pizza;
use App\Models\Sucursal;
use App\Models\Tamano;
use App\Services\CalculadoraPrecios;
use App\Services\ServicioCancelaciones;
use App\Services\ServicioPedidos;
use App\Support\ComposicionPizza;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PedidoSeeder extends Seeder
{
    private const TOTAL = 30;

    private const NOMBRES = [
        'Luis Hernández',
        'Marcela Ibarra',
        'Jorge Salinas',
        'Paola Cruz',
        'Diego Ponce',
        'Ana Torres',
        'Ricardo Mena',
        'Valeria Soto',
        'Héctor Ramos',
        'Lucía Fuentes',
    ];

    private const METODOS_PAGO = [
        MetodoPago::Efectivo,
        MetodoPago::Tarjeta,
        MetodoPago::Transferencia,
    ];

    private Collection $sucursales;

    private Collection $pizzas;

    private Collection $tamanos;

    private Articulo $refresco;

    private Articulo $brownie;

    private Ingrediente $tocino;

    public function __construct(
        private readonly ServicioPedidos $servicioPedidos,
        private readonly ServicioCancelaciones $servicioCancelaciones,
        private readonly CalculadoraPrecios $calculadora,
    ) {}

    public function run(): void
    {
        $this->cargarCatalogo();

        $pedidos = [];

        for ($indice = 0; $indice < self::TOTAL; $indice++) {
            $pedidos[$indice] = $this->crearPedido($indice);
        }

        foreach ($pedidos as $indice => $pedido) {
            $this->llevarAEstadoFinal($pedido, $indice);
            $this->fijarFechas($pedido, $this->fechaDelPedido($indice));
        }
    }

    private function cargarCatalogo(): void
    {
        $this->sucursales = Sucursal::orderBy('id')->get();
        $this->pizzas = Pizza::with('ingredientes')->orderBy('id')->get();
        $this->tamanos = Tamano::orderBy('id')->get();
        $this->refresco = Articulo::where('nombre', 'Refresco 2 L')->firstOrFail();
        $this->brownie = Articulo::where('nombre', 'Brownie')->firstOrFail();
        $this->tocino = Ingrediente::where('nombre', 'Tocino')->firstOrFail();
    }

    private function crearPedido(int $indice): Pedido
    {
        $tipo = $indice % 3 === 2 ? TipoPedido::Recoger : TipoPedido::Domicilio;

        $cliente = [
            'nombre_cliente' => self::NOMBRES[$indice % count(self::NOMBRES)],
            'telefono' => '444 555 01'.str_pad((string) $indice, 2, '0', STR_PAD_LEFT),
            'tipo' => $tipo->value,
            'direccion' => 'Calle Ejemplo '.(100 + $indice).', Centro Histórico',
            'metodo_pago' => self::METODOS_PAGO[$indice % count(self::METODOS_PAGO)]->value,
        ];

        $sucursalId = null;

        if ($tipo === TipoPedido::Recoger) {
            $sucursalId = $this->sucursales[$indice % $this->sucursales->count()]->id;
        }

        return $this->servicioPedidos->crear(
            cliente: $cliente,
            composiciones: $this->composiciones($indice),
            lineasArticulos: $this->lineasArticulos($indice),
            sucursalId: $sucursalId,
        );
    }

    private function composiciones(int $indice): array
    {
        $cantidadPizzas = $this->pizzas->count();

        $composiciones = [
            $this->componerPizza($this->pizzas[$indice % $cantidadPizzas], $indice),
        ];

        if ($indice % 4 === 0) {
            $composiciones[] = $this->componerPizza($this->pizzas[($indice + 2) % $cantidadPizzas], $indice + 1);
        }

        return $composiciones;
    }

    private function componerPizza(Pizza $pizza, int $semilla): ComposicionPizza
    {
        $base = $this->calculadora->composicionBase($pizza);
        $tamano = $this->tamanos[$semilla % $this->tamanos->count()];

        $niveles = $base->niveles;

        if ($semilla % 5 === 0) {
            $niveles[$this->tocino->id] = ComposicionPizza::NIVEL_NORMAL;
        }

        return new ComposicionPizza(
            pizzaId: $pizza->id,
            tamanoId: $tamano->id,
            masaId: $base->masaId,
            quesoId: $base->quesoId,
            niveles: $niveles,
        );
    }

    private function lineasArticulos(int $indice): array
    {
        $lineas = [
            ['articulo_id' => $this->refresco->id, 'cantidad' => 1],
        ];

        if ($indice % 3 === 0) {
            $lineas[] = ['articulo_id' => $this->brownie->id, 'cantidad' => 2];
        }

        return $lineas;
    }

    private function estadoFinal(int $indice): string
    {
        return match (true) {
            in_array($indice, [3, 9, 21], true) => 'cancelado_cliente',
            $indice === 14 => 'cancelado_otro',
            in_array($indice, [22, 24], true) => EstadoPedido::EnCamino->value,
            in_array($indice, [25, 26], true) => EstadoPedido::EnPreparacion->value,
            $indice >= 27 => EstadoPedido::Recibido->value,
            default => EstadoPedido::Entregado->value,
        };
    }

    private function llevarAEstadoFinal(Pedido $pedido, int $indice): void
    {
        $final = $this->estadoFinal($indice);

        if ($final === 'cancelado_cliente') {
            $this->servicioCancelaciones->cancelarPorCliente($pedido);

            return;
        }

        if ($final === 'cancelado_otro') {
            $this->servicioCancelaciones->cancelar(
                pedido: $pedido,
                motivo: MotivoCancelacion::Otro,
                canceladoPor: CanceladoPor::Personal,
                nota: 'Se detectó un error en el pedido al confirmarlo por teléfono.',
            );

            return;
        }

        $this->avanzarHasta($pedido, EstadoPedido::from($final));
    }

    private function avanzarHasta(Pedido $pedido, EstadoPedido $objetivo): void
    {
        while ($pedido->estado !== $objetivo) {
            $siguiente = $this->servicioPedidos->estadosSiguientes($pedido)[0];

            $pedido = $this->servicioPedidos->cambiarEstado($pedido, $siguiente);
        }
    }

    private function fechaDelPedido(int $indice): Carbon
    {
        return now()->subMinutes((self::TOTAL - 1 - $indice) * 100);
    }

    private function fijarFechas(Pedido $pedido, Carbon $fecha): void
    {
        DB::table('pedidos')
            ->where('id', $pedido->id)
            ->update([
                'created_at' => $fecha->toDateTimeString(),
                'updated_at' => $fecha->copy()->addMinutes(30)->toDateTimeString(),
            ]);

        $identificadores = DB::table('historial_pedidos')
            ->where('pedido_id', $pedido->id)
            ->orderBy('id')
            ->pluck('id');

        foreach ($identificadores as $posicion => $identificador) {
            $momento = $fecha->copy()->addMinutes($posicion * 12)->toDateTimeString();

            DB::table('historial_pedidos')
                ->where('id', $identificador)
                ->update([
                    'created_at' => $momento,
                    'updated_at' => $momento,
                ]);
        }

        DB::table('movimientos_inventario')
            ->where('pedido_id', $pedido->id)
            ->update([
                'created_at' => $fecha->toDateTimeString(),
                'updated_at' => $fecha->toDateTimeString(),
            ]);
    }
}
