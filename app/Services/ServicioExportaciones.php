<?php

namespace App\Services;

use App\Enums\EstadoPedido;
use App\Enums\EstadoQueja;
use App\Enums\TipoProducto;
use App\Enums\TipoQueja;
use App\Models\Empleado;
use App\Models\Existencia;
use App\Models\Pedido;
use App\Models\User;
use App\Support\Ordenamiento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ServicioExportaciones
{
    public const LIMITE_PDF = 500;

    public const LIMITE_EXCEL = 5000;

    public function __construct(
        private readonly ServicioQuejas $quejas,
        private readonly ServicioReportes $reportes,
    ) {
    }

    public function limite(string $formato): int
    {
        return $formato === 'pdf' ? self::LIMITE_PDF : self::LIMITE_EXCEL;
    }

    public function pedidos(User $usuario, ?int $sucursalId, ?EstadoPedido $estado, Ordenamiento $orden, string $formato): array
    {
        $visibles = array_map(
            fn (EstadoPedido $caso) => $caso->value,
            $usuario->rol->estadosVisibles()
        );

        $consulta = Pedido::query()
            ->with(['detalles', 'sucursal'])
            ->where(function (Builder $interna) use ($visibles, $usuario) {
                $interna->whereIn('estado', $visibles);

                if ($usuario->rol->puede('pedidos.registrar_merma')) {
                    $interna->orWhere('merma_pendiente', true);
                }
            })
            ->when($sucursalId, fn (Builder $interna, int $id) => $interna->where('sucursal_id', $id))
            ->when($estado, fn (Builder $interna, EstadoPedido $valor) => $interna->where('estado', $valor->value))
            ->when(
                $orden->personalizado,
                fn (Builder $interna) => $orden->aplicar($interna),
                fn (Builder $interna) => $interna->orderByDesc('created_at')
            )
            ->orderByDesc('id');

        $limite = $this->limite($formato);
        [$registros, $total] = $this->limitar($consulta, $limite);

        $filas = $registros->map(fn (Pedido $pedido) => [
            $pedido->id,
            $pedido->nombre_cliente,
            $pedido->telefono,
            $pedido->tipo->etiqueta(),
            $pedido->origen->etiqueta(),
            $pedido->sucursal->nombre,
            $pedido->detalles->map(fn ($detalle) => $detalle->nombre . ' x' . $detalle->cantidad)->join(', '),
            $pedido->subtotal,
            $pedido->costo_envio,
            $pedido->total,
            $pedido->metodo_pago->etiqueta(),
            $pedido->created_at->format('Y-m-d H:i'),
            $pedido->estado->etiqueta(),
        ])->all();

        $columnas = [
            'Pedido' => 'texto',
            'Cliente' => 'texto',
            'Teléfono' => 'texto',
            'Tipo' => 'texto',
            'Origen' => 'texto',
            'Sucursal' => 'texto',
            'Productos' => 'texto',
            'Subtotal ($)' => 'dinero',
            'Envío ($)' => 'dinero',
            'Total ($)' => 'dinero',
            'Pago' => 'texto',
            'Fecha' => 'texto',
            'Estado' => 'texto',
        ];

        return $this->lista('Pedidos', $columnas, $filas, $total, $limite);
    }

    public function inventario(
        ?int $sucursalId,
        ?TipoProducto $tipo,
        ?string $categoria,
        string $busqueda,
        Ordenamiento $orden,
        string $formato,
        bool $soloBajos = false
    ): array {
        $consulta = Existencia::query()
            ->select('existencias.*')
            ->join('productos', 'productos.id', '=', 'existencias.producto_id')
            ->when($sucursalId, fn (Builder $interna, int $id) => $interna->where('existencias.sucursal_id', $id))
            ->when($tipo, fn (Builder $interna, TipoProducto $valor) => $interna->where('productos.tipo', $valor->value))
            ->when($categoria !== null, fn (Builder $interna) => $interna->where('productos.categoria', $categoria))
            ->when($busqueda !== '', fn (Builder $interna) => $interna->where('productos.nombre', 'like', "%{$busqueda}%"))
            ->when($soloBajos, fn (Builder $interna) => $interna->whereColumn('existencias.cantidad', '<', 'productos.minimo'))            
            ->with(['producto', 'sucursal'])
            ->orderBy('productos.tipo')
            ->orderBy('productos.categoria')
            ->when($orden->personalizado, fn (Builder $interna) => $orden->aplicar($interna))
            ->orderBy('productos.nombre')
            ->orderBy('existencias.sucursal_id');

        $limite = $this->limite($formato);
        [$registros, $total] = $this->limitar($consulta, $limite);

        $filas = $registros->map(fn (Existencia $existencia) => [
            $existencia->producto->tipo->etiqueta(),
            $existencia->producto->categoria,
            $existencia->producto->nombre,
            $existencia->sucursal->nombre,
            (float) $existencia->cantidad,
            $existencia->producto->unidad,
            (float) $existencia->producto->minimo,
            $existencia->etiquetaEstado(),
        ])->all();

        $columnas = [
            'Tipo' => 'texto',
            'Categoría' => 'texto',
            'Producto' => 'texto',
            'Sucursal' => 'texto',
            'Stock' => 'cantidad',
            'Unidad' => 'texto',
            'Mínimo' => 'cantidad',
            'Estado' => 'texto',
        ];

        return $this->lista('Inventario', $columnas, $filas, $total, $limite);
    }

    public function personal(?int $sucursalId, Ordenamiento $orden, string $formato): array
    {
        $consulta = Empleado::query()
            ->with('sucursal')
            ->when($sucursalId, fn (Builder $interna, int $id) => $interna->where('sucursal_id', $id))
            ->when($orden->personalizado, fn (Builder $interna) => $orden->aplicar($interna))
            ->orderBy('id');

        $limite = $this->limite($formato);
        [$registros, $total] = $this->limitar($consulta, $limite);

        $filas = $registros->map(fn (Empleado $empleado) => [
            $empleado->nombre,
            $empleado->puesto,
            $empleado->turno,
            $empleado->telefono,
            $empleado->sucursal->nombre,
            $empleado->activo ? 'Activo' : 'Inactivo',
        ])->all();

        $columnas = [
            'Nombre' => 'texto',
            'Puesto' => 'texto',
            'Turno' => 'texto',
            'Teléfono' => 'texto',
            'Sucursal' => 'texto',
            'Estado' => 'texto',
        ];

        return $this->lista('Personal', $columnas, $filas, $total, $limite);
    }

    public function quejas(
        User $usuario,
        ?int $sucursalId,
        ?EstadoQueja $estado,
        ?TipoQueja $tipo,
        Ordenamiento $orden,
        string $formato
    ): array {
        $consulta = $this->quejas->consultaPara($usuario, $sucursalId)
            ->with('sucursal')
            ->when($estado, fn (Builder $interna, EstadoQueja $valor) => $interna->where('estado', $valor->value))
            ->when($tipo, fn (Builder $interna, TipoQueja $valor) => $interna->where('tipo', $valor->value))
            ->when(
                $orden->personalizado,
                fn (Builder $interna) => $orden->aplicar($interna),
                fn (Builder $interna) => $interna
                    ->orderByRaw("case estado when 'abierta' then 0 when 'en_seguimiento' then 1 else 2 end")
                    ->orderByDesc('created_at')
            )
            ->orderByDesc('id');

        $limite = $this->limite($formato);
        [$registros, $total] = $this->limitar($consulta, $limite);

        $filas = $registros->map(fn ($queja) => [
            $queja->id,
            $queja->pedido_id,
            $queja->tipo->etiqueta(),
            $queja->sucursal->nombre,
            $queja->created_at->format('Y-m-d H:i'),
            $queja->estado->etiqueta(),
            $queja->descripcion,
            $queja->comentario_repartidor,
            $queja->solucion,
        ])->all();

        $columnas = [
            'Queja' => 'texto',
            'Pedido' => 'texto',
            'Tipo' => 'texto',
            'Sucursal' => 'texto',
            'Registrada' => 'texto',
            'Estado' => 'texto',
            'Descripción' => 'texto',
            'Comentario del repartidor' => 'texto',
            'Solución' => 'texto',
        ];

        return $this->lista('Quejas', $columnas, $filas, $total, $limite);
    }

    public function reporteGeneral(Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        $ventas = $this->reportes->resumenVentas($desde, $hasta, $sucursalId);
        $tiempos = $this->reportes->tiempos($desde, $hasta, $sucursalId);
        $cancelaciones = $this->reportes->cancelaciones($desde, $hasta, $sucursalId);

        $pizzas = collect($this->reportes->ventasPorPizza($desde, $hasta, $sucursalId))
            ->map(fn (array $pizza) => [$pizza['nombre'], $pizza['unidades'], $pizza['ventas']])
            ->all();

        return [
            'titulo' => 'Reporte general',
            'secciones' => [
                $this->seccion('Resumen', ['Indicador' => 'texto', 'Valor' => 'texto'], [
                    ['Ventas ($)', $ventas['ventas']],
                    ['Pedidos', $ventas['pedidos']],
                    ['Ticket promedio ($)', $ventas['ticket']],
                    ['Pedidos cancelados', $ventas['cancelados']],
                    ['Tasa de cancelación (%)', $ventas['tasa_cancelacion']],
                ]),
                $this->barras('Ventas por día', 'Día', 'Ventas ($)', 'dinero', $this->reportes->ventasPorDia($desde, $hasta, $sucursalId), true),
                $this->barras('Ventas por sucursal', 'Sucursal', 'Ventas ($)', 'dinero', $this->reportes->ventasPorSucursal($desde, $hasta, $sucursalId), true),
                $this->seccion(
                    'Ventas por pizza',
                    ['Pizza' => 'texto', 'Unidades' => 'entero', 'Ventas ($)' => 'dinero'],
                    $pizzas,
                    'Solo pizzas: no incluye bebidas, postres, extras ni envío.'
                ),
                $this->barras('Pedidos por estado', 'Estado', 'Pedidos', 'entero', $this->reportes->pedidosPorEstado($desde, $hasta, $sucursalId), false),
                $this->seccion('Tiempos promedio', ['Métrica' => 'texto', 'Minutos' => 'decimal'], [
                    ['Pedidos entregados considerados', $tiempos['pedidos']],
                    ['Preparación', $tiempos['preparacion']],
                    ['Entrega', $tiempos['entrega']],
                    ['Total', $tiempos['total']],
                ]),
                $this->barras('Cancelaciones por motivo', 'Motivo', 'Pedidos', 'entero', $cancelaciones['motivos'], false),
                $this->barras('Cancelaciones por responsable', 'Responsable', 'Pedidos', 'entero', $cancelaciones['responsables'], false),
                $this->barras('Consumo de inventario', 'Producto', 'Cantidad', 'cantidad', $this->reportes->consumo($desde, $hasta, $sucursalId), true),
                $this->barras('Mermas', 'Producto', 'Cantidad', 'cantidad', $this->reportes->mermas($desde, $hasta, $sucursalId), true),
            ],
        ];
    }

    public function reporteQuejas(User $usuario, Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        $reporte = $this->reportes->quejas($usuario, $desde, $hasta, $sucursalId);

        $columnas = ['Tipo' => 'texto'];

        foreach ($reporte['sucursales'] as $sucursal) {
            $columnas[$sucursal->nombre] = 'entero';
        }

        $columnas['Total'] = 'entero';

        $filas = collect($reporte['filas'])
            ->map(fn (array $fila) => array_merge(
                [$fila['etiqueta']],
                array_values($fila['por_sucursal']),
                [$fila['total']]
            ))
            ->all();

        return [
            'titulo' => 'Reporte de quejas',
            'secciones' => [
                $this->seccion('Resumen', ['Indicador' => 'texto', 'Valor' => 'texto'], [
                    ['Quejas registradas', $reporte['total']],
                    ['Quejas resueltas', $reporte['resueltas']],
                    ['Tiempo promedio de resolución (h)', $reporte['horas_resolucion']],
                ]),
                $this->seccion('Quejas por tipo y sucursal', $columnas, $filas),
                $this->barras('Quejas por estado', 'Estado', 'Quejas', 'entero', $reporte['por_estado'], false),
            ],
        ];
    }

    private function limitar(Builder $consulta, int $limite): array
    {
        $total = (clone $consulta)->reorder()->count();

        return [$consulta->limit($limite)->get(), $total];
    }

    private function lista(string $titulo, array $columnas, array $filas, int $total, int $limite): array
    {
        $nota = $total > $limite
            ? "Se muestran los primeros {$limite} de {$total} registros. Aplica filtros para acotar la lista."
            : null;

        return [
            'titulo' => $titulo,
            'secciones' => [$this->seccion($titulo, $columnas, $filas, $nota)],
        ];
    }

    private function seccion(string $titulo, array $columnas, array $filas, ?string $nota = null): array
    {
        return [
            'titulo' => $titulo,
            'columnas' => $columnas,
            'filas' => $filas,
            'nota' => $nota,
        ];
    }

    private function barras(string $titulo, string $concepto, string $valor, string $tipoValor, array $datos, bool $conDetalle): array
    {
        $columnas = [$concepto => 'texto', $valor => $tipoValor];

        if ($conDetalle) {
            $columnas['Detalle'] = 'texto';
        }

        $filas = collect($datos)
            ->map(function (array $fila) use ($conDetalle) {
                $resultado = [$fila['etiqueta'], $fila['valor']];

                if ($conDetalle) {
                    $resultado[] = $fila['texto'];
                }

                return $resultado;
            })
            ->all();

        return $this->seccion($titulo, $columnas, $filas);
    }
}