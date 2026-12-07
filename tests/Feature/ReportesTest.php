<?php

namespace Tests\Feature;

use App\Enums\CanceladoPor;
use App\Enums\EstadoPedido;
use App\Enums\EstadoQueja;
use App\Enums\MotivoCancelacion;
use App\Enums\RolUsuario;
use App\Models\User;
use App\Services\ServicioCancelaciones;
use App\Services\ServicioInventario;
use App\Services\ServicioQuejas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class ReportesTest extends TestCase
{
    use PreparaCatalogo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararCatalogo();
    }

    private function usuario(RolUsuario $rol, ?int $posicionSucursal = null): User
    {
        $sucursalId = $posicionSucursal !== null ? $this->sucursalId($posicionSucursal) : null;

        return User::factory()->conRol($rol, $sucursalId)->create();
    }

    private function entrarComoAdministrador(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));
    }

    #[Test]
    public function el_administrador_ve_ambos_reportes(): void
    {
        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertSee('Ventas por día')
            ->assertSee('Tiempos promedio')
            ->assertSee('Mermas');

        $this->get(route('panel.reportes.quejas'))->assertOk()->assertSee('Quejas por tipo y sucursal');
    }

    #[Test]
    public function atencion_solo_ve_el_reporte_de_quejas(): void
    {
        $this->actingAs($this->usuario(RolUsuario::AtencionCliente));

        $this->get(route('panel.reportes'))->assertForbidden();
        $this->get(route('panel.reportes.quejas'))->assertOk();
    }

    #[Test]
    public function los_demas_roles_no_tienen_acceso_a_reportes(): void
    {
        $roles = [
            [RolUsuario::Caja, 1],
            [RolUsuario::JefeCocina, 1],
            [RolUsuario::RecursosHumanos, 1],
        ];

        foreach ($roles as [$rol, $sucursal]) {
            $this->actingAs($this->usuario($rol, $sucursal));

            $this->get(route('panel.reportes'))->assertForbidden();
            $this->get(route('panel.reportes.quejas'))->assertForbidden();
        }
    }

    #[Test]
    public function el_menu_muestra_el_enlace_correcto_segun_el_rol(): void
    {
        $this->entrarComoAdministrador();

        $this->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('href="'.route('panel.reportes').'"', false);

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente));

        $this->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('href="'.route('panel.reportes.quejas').'"', false)
            ->assertDontSee('href="'.route('panel.reportes').'"', false);
    }

    #[Test]
    public function el_resumen_de_ventas_excluye_los_pedidos_cancelados(): void
    {
        $this->crearPedido([$this->composicion('Mexicana')]);
        $segundo = $this->crearPedido([$this->composicion('Mexicana')]);

        app(ServicioCancelaciones::class)->cancelarPorCliente($segundo);

        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertViewHas('resumenVentas', fn (array $resumen) => $resumen['ventas'] === 189
                && $resumen['pedidos'] === 1
                && $resumen['ticket'] === 189
                && $resumen['cancelados'] === 1
                && $resumen['tasa_cancelacion'] === 50.0);
    }

    #[Test]
    public function las_ventas_por_dia_cubren_todo_el_rango_y_incluyen_hoy(): void
    {
        $this->crearPedido([$this->composicion('Mexicana')]);

        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertViewHas('ventasPorDia', fn (array $dias) => count($dias) === 30
                && $dias[29]['valor'] === 189
                && $dias[0]['valor'] === 0);
    }

    #[Test]
    public function un_rango_pasado_no_incluye_los_pedidos_de_hoy(): void
    {
        $this->crearPedido([$this->composicion('Mexicana')]);

        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes', ['desde' => '2020-01-01', 'hasta' => '2020-01-31']))
            ->assertOk()
            ->assertViewHas('resumenVentas', fn (array $resumen) => $resumen['ventas'] === 0 && $resumen['pedidos'] === 0)
            ->assertViewHas('ventasPorDia', fn (array $dias) => count($dias) === 31);
    }

    #[Test]
    public function valida_el_rango_de_fechas(): void
    {
        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes', ['desde' => '2024-05-10', 'hasta' => '2024-05-01']))
            ->assertSessionHasErrors('hasta');

        $this->get(route('panel.reportes', ['hasta' => now()->addDay()->format('Y-m-d')]))
            ->assertSessionHasErrors('hasta');

        $this->get(route('panel.reportes', ['desde' => 'no-es-fecha']))
            ->assertSessionHasErrors('desde');
    }

    #[Test]
    public function un_rango_muy_largo_se_acota_a367_dias(): void
    {
        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes', ['desde' => '2000-01-01']))
            ->assertOk()
            ->assertViewHas('ventasPorDia', fn (array $dias) => count($dias) === 367);
    }

    #[Test]
    public function las_ventas_por_pizza_suman_unidades_y_monto(): void
    {
        $this->crearPedido([$this->composicion('Mexicana', 'Mediana', null, 2)]);

        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertViewHas('pizzas', fn (array $pizzas) => count($pizzas) === 1
                && $pizzas[0]['nombre'] === 'Mexicana'
                && $pizzas[0]['unidades'] === 2
                && $pizzas[0]['ventas'] === 318);
    }

    #[Test]
    public function las_ventas_por_sucursal_y_el_selector_de_sucursal_filtran(): void
    {
        $this->crearPedidoEnSucursal($this->sucursalId(1));
        $this->crearPedidoEnSucursal($this->sucursalId(2));

        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertViewHas('ventasPorSucursal', fn (array $filas) => count($filas) === 2)
            ->assertViewHas('resumenVentas', fn (array $resumen) => $resumen['pedidos'] === 2 && $resumen['ventas'] === 298);

        $this->post(route('panel.sucursal'), ['sucursal_id' => $this->sucursalId(2)]);

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertViewHas('ventasPorSucursal', fn (array $filas) => count($filas) === 1)
            ->assertViewHas('resumenVentas', fn (array $resumen) => $resumen['pedidos'] === 1 && $resumen['ventas'] === 149);
    }

    #[Test]
    public function calcula_los_pedidos_por_estado(): void
    {
        $this->crearPedido([$this->composicion('Mexicana')]);
        $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::Entregado);

        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertViewHas('estados', function (array $estados) {
                $porEtiqueta = collect($estados)->pluck('valor', 'etiqueta');

                return $porEtiqueta['Recibido'] === 1
                    && $porEtiqueta['Entregado'] === 1
                    && $porEtiqueta['Cancelado'] === 0;
            });
    }

    #[Test]
    public function calcula_los_tiempos_promedio_desde_el_historial(): void
    {
        $pedido = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::Entregado);

        $momentos = ['recibido' => 60, 'en_preparacion' => 50, 'en_camino' => 30, 'entregado' => 10];

        foreach ($momentos as $estado => $minutos) {
            DB::table('historial_pedidos')
                ->where('pedido_id', $pedido->id)
                ->where('estado', $estado)
                ->update(['created_at' => now()->subMinutes($minutos)->toDateTimeString()]);
        }

        DB::table('pedidos')
            ->where('id', $pedido->id)
            ->update(['created_at' => now()->subMinutes(60)->toDateTimeString()]);

        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertViewHas('tiempos', fn (array $tiempos) => $tiempos['pedidos'] === 1
                && abs($tiempos['preparacion'] - 20.0) < 0.01
                && abs($tiempos['entrega'] - 20.0) < 0.01
                && abs($tiempos['total'] - 50.0) < 0.01);
    }

    #[Test]
    public function sin_pedidos_entregados_los_tiempos_quedan_vacios(): void
    {
        $this->crearPedido([$this->composicion('Mexicana')]);

        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertSee('Aún no hay pedidos entregados en este periodo')
            ->assertViewHas('tiempos', fn (array $tiempos) => $tiempos['pedidos'] === 0 && $tiempos['preparacion'] === null);
    }

    #[Test]
    public function cuenta_las_cancelaciones_por_motivo_y_responsable(): void
    {
        $servicio = app(ServicioCancelaciones::class);

        $servicio->cancelarPorCliente($this->crearPedido([$this->composicion('Mexicana')]));
        $servicio->cancelar(
            $this->crearPedido([$this->composicion('Mexicana')]),
            MotivoCancelacion::Otro,
            CanceladoPor::Personal,
            'Dirección imposible de ubicar'
        );

        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertViewHas('cancelaciones', function (array $cancelaciones) {
                $motivos = collect($cancelaciones['motivos'])->pluck('valor', 'etiqueta');
                $responsables = collect($cancelaciones['responsables'])->pluck('valor', 'etiqueta');

                return $cancelaciones['total'] === 2
                    && $motivos['Solicitado por el cliente'] === 1
                    && $motivos['Otro'] === 1
                    && $motivos['Contingencia'] === 0
                    && $responsables['Cliente'] === 1
                    && $responsables['Personal'] === 1;
            });
    }

    #[Test]
    public function las_mermas_incluyen_las_cancelaciones_en_preparacion_y_las_manuales(): void
    {
        $pedido = $this->avanzarPedido($this->crearPedido([$this->composicion('Mexicana')]), EstadoPedido::EnPreparacion);

        app(ServicioCancelaciones::class)->cancelar(
            $pedido,
            MotivoCancelacion::SolicitadoPorCliente,
            CanceladoPor::Personal,
            null,
            [$this->producto('Masa tradicional')->id]
        );

        app(ServicioInventario::class)->registrarMerma(
            $this->producto('Pepperoni')->id,
            $this->sucursalId(1),
            2,
            null,
            'Caducó'
        );

        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertViewHas('mermas', function (array $mermas) {
                $porNombre = collect($mermas)->pluck('valor', 'etiqueta');

                return abs($porNombre['Masa tradicional'] - 0.25) < 0.001
                    && abs($porNombre['Pepperoni'] - 2.0) < 0.001;
            });
    }

    #[Test]
    public function el_consumo_descuenta_las_devoluciones_por_cancelacion(): void
    {
        $pedido = $this->crearPedido([$this->composicion('Mexicana')]);

        $this->entrarComoAdministrador();

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertViewHas('consumo', function (array $consumo) {
                $porNombre = collect($consumo)->pluck('valor', 'etiqueta');

                return abs($porNombre['Queso mozzarella'] - 0.15) < 0.001;
            });

        app(ServicioCancelaciones::class)->cancelarPorCliente($pedido);

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertViewHas('consumo', fn (array $consumo) => collect($consumo)->firstWhere('etiqueta', 'Queso mozzarella') === null);
    }

    #[Test]
    public function el_reporte_de_quejas_agrupa_por_tipo_sucursal_y_calcula_el_tiempo_de_resolucion(): void
    {
        $atencion = $this->usuario(RolUsuario::AtencionCliente);
        $servicio = app(ServicioQuejas::class);

        $primera = $servicio->registrar($this->crearPedidoEnSucursal($this->sucursalId(1)), $atencion, [
            'tipo' => 'calidad_comida',
            'descripcion' => 'La pizza llegó fría y con poco queso.',
        ]);

        $servicio->registrar($this->crearPedidoEnSucursal($this->sucursalId(2)), $atencion, [
            'tipo' => 'tiempos_entrega',
            'descripcion' => 'El pedido tardó más de una hora en llegar.',
        ]);

        DB::table('quejas')
            ->where('id', $primera->id)
            ->update(['created_at' => now()->subHours(2)->toDateTimeString()]);

        $servicio->cambiarEstado($primera->fresh(), EstadoQueja::Resuelta, $atencion, 'Se ofreció un cupón.');

        $sucursalUno = $this->sucursalId(1);
        $sucursalDos = $this->sucursalId(2);

        $this->actingAs($atencion)
            ->get(route('panel.reportes.quejas'))
            ->assertOk()
            ->assertViewHas('reporteQuejas', function (array $reporte) use ($sucursalUno, $sucursalDos) {
                $calidad = collect($reporte['filas'])->firstWhere('etiqueta', 'Calidad de la comida');
                $tiempos = collect($reporte['filas'])->firstWhere('etiqueta', 'Tiempos de entrega');

                return $reporte['total'] === 2
                    && $reporte['resueltas'] === 1
                    && abs($reporte['horas_resolucion'] - 2.0) < 0.05
                    && $calidad['por_sucursal'][$sucursalUno] === 1
                    && $calidad['por_sucursal'][$sucursalDos] === 0
                    && $tiempos['por_sucursal'][$sucursalDos] === 1
                    && $tiempos['total'] === 1;
            });
    }
}
