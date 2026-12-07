<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Enums\RolUsuario;
use App\Exports\ExportacionExcel;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Queja;
use App\Models\User;
use App\Services\ServicioExportaciones;
use App\Support\Ordenamiento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\PreparaCatalogo;
use Tests\TestCase;

class ExportacionesTest extends TestCase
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

    private function exportarExcel(string $ruta, string $archivo, array $parametros = []): ExportacionExcel
    {
        Excel::fake();

        $this->get(route($ruta, $parametros + ['formato' => 'xlsx']));

        $captura = null;

        Excel::assertDownloaded(
            $archivo . '-' . now()->format('Y-m-d') . '.xlsx',
            function (ExportacionExcel $exportacion) use (&$captura) {
                $captura = $exportacion;

                return true;
            }
        );

        return $captura;
    }

    private function filasDeLaHoja(ExportacionExcel $exportacion, int $indice = 0)
    {
        return $exportacion->sheets()[$indice]->collection();
    }

    private function rutasDeExportacion(): array
    {
        return [
            'panel.exportar.pedidos',
            'panel.exportar.inventario',
            'panel.exportar.personal',
            'panel.exportar.quejas',
            'panel.exportar.reportes',
            'panel.exportar.reportes.quejas',
        ];
    }

    #[Test]
    public function elAdministradorDescargaUnPdfValidoDeCadaPantalla(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $this->crearPedido([$this->composicion('Mexicana')]);

        foreach ($this->rutasDeExportacion() as $ruta) {
            $respuesta = $this->get(route($ruta, ['formato' => 'pdf']))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');

            $this->assertStringStartsWith('%PDF', $respuesta->getContent(), $ruta);
            $this->assertStringContainsString('.pdf', (string) $respuesta->headers->get('content-disposition'), $ruta);
        }
    }

    #[Test]
    public function elExcelGeneradoEsUnArchivoXlsxReal(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        Empleado::factory()->create(['sucursal_id' => $this->sucursalId(1)]);

        $respuesta = $this->get(route('panel.exportar.personal', ['formato' => 'xlsx']))->assertOk();

        $ruta = $respuesta->baseResponse->getFile()->getPathname();

        $this->assertFileExists($ruta);
        $this->assertSame('PK', substr(file_get_contents($ruta), 0, 2));
    }

    #[Test]
    public function unInvitadoEsEnviadoAlLoginYUnFormatoInvalidoDa404(): void
    {
        foreach ($this->rutasDeExportacion() as $ruta) {
            $this->get(route($ruta, ['formato' => 'pdf']))->assertRedirect(route('panel.ingresar'));
        }

        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $this->get('/admin/exportar/pedidos/doc')->assertNotFound();
    }

    #[Test]
    public function cadaRolSoloExportaLoQueVe(): void
    {
        $permitidos = [
            [RolUsuario::Caja, 1, ['panel.exportar.pedidos', 'panel.exportar.quejas']],
            [RolUsuario::JefeCocina, 1, ['panel.exportar.pedidos', 'panel.exportar.inventario']],
            [RolUsuario::RecursosHumanos, 1, ['panel.exportar.personal', 'panel.exportar.quejas']],
            [RolUsuario::AtencionCliente, null, ['panel.exportar.pedidos', 'panel.exportar.quejas', 'panel.exportar.reportes.quejas']],
        ];

        foreach ($permitidos as [$rol, $sucursal, $rutasPermitidas]) {
            $this->actingAs($this->usuario($rol, $sucursal));

            foreach ($this->rutasDeExportacion() as $ruta) {
                $respuesta = $this->get(route($ruta, ['formato' => 'pdf']));

                if (in_array($ruta, $rutasPermitidas, true)) {
                    $respuesta->assertOk();
                } else {
                    $respuesta->assertForbidden();
                }
            }
        }
    }

    #[Test]
    public function pedidosRespetaElFiltroDeEstado(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Recibido']);
        $this->avanzarPedido(
            $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Entregado']),
            EstadoPedido::Entregado
        );

        $exportacion = $this->exportarExcel('panel.exportar.pedidos', 'pedidos', ['estado' => 'entregado']);

        $this->assertSame(['Cliente Entregado'], $this->filasDeLaHoja($exportacion)->pluck(1)->all());
    }

    #[Test]
    public function pedidosRespetaElSelectorDeSucursal(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Uno']);
        $this->crearPedidoEnSucursal($this->sucursalId(2), ['nombre_cliente' => 'Cliente Dos']);

        $this->post(route('panel.sucursal'), ['sucursal_id' => $this->sucursalId(2)]);

        $exportacion = $this->exportarExcel('panel.exportar.pedidos', 'pedidos');

        $this->assertSame(['Cliente Dos'], $this->filasDeLaHoja($exportacion)->pluck(1)->all());
    }

    #[Test]
    public function cajaSoloExportaLosPedidosDeSuSucursal(): void
    {
        $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Propio']);
        $this->crearPedidoEnSucursal($this->sucursalId(2), ['nombre_cliente' => 'Cliente Ajeno']);

        $this->actingAs($this->usuario(RolUsuario::Caja, 1));

        $exportacion = $this->exportarExcel('panel.exportar.pedidos', 'pedidos');

        $this->assertSame(['Cliente Propio'], $this->filasDeLaHoja($exportacion)->pluck(1)->all());
    }

    #[Test]
    public function cocinaSoloExportaLosPedidosPorPreparar(): void
    {
        $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Recibido']);
        $this->avanzarPedido(
            $this->crearPedidoEnSucursal($this->sucursalId(1), ['nombre_cliente' => 'Cliente Entregado']),
            EstadoPedido::Entregado
        );

        $this->actingAs($this->usuario(RolUsuario::JefeCocina, 1));

        $exportacion = $this->exportarExcel('panel.exportar.pedidos', 'pedidos');

        $this->assertSame(['Cliente Recibido'], $this->filasDeLaHoja($exportacion)->pluck(1)->all());
    }

    #[Test]
    public function pedidosRespetaElOrdenElegido(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $sucursalId = $this->sucursalId(1);

        Pedido::factory()->create(['sucursal_id' => $sucursalId, 'total' => 900]);
        Pedido::factory()->create(['sucursal_id' => $sucursalId, 'total' => 100]);

        $exportacion = $this->exportarExcel('panel.exportar.pedidos', 'pedidos', ['orden' => 'total', 'dir' => 'asc']);

        $this->assertSame([100, 900], $this->filasDeLaHoja($exportacion)->pluck(9)->all());
    }

    #[Test]
    public function inventarioFiltraPorTipoYEntregaNumerosReales(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $exportacion = $this->exportarExcel('panel.exportar.inventario', 'inventario', ['tipo' => 'limpieza']);
        $filas = $this->filasDeLaHoja($exportacion);

        $this->assertCount(6, $filas);
        $this->assertSame(['Limpieza'], $filas->pluck(0)->unique()->values()->all());
        $this->assertIsFloat($filas->first()[4]);
        $this->assertIsFloat($filas->first()[6]);
    }

    #[Test]
    public function personalIncluyeLosEncabezadosYLosEmpleados(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        Empleado::factory()->create(['nombre' => 'Laura Pérez', 'sucursal_id' => $this->sucursalId(1)]);

        $exportacion = $this->exportarExcel('panel.exportar.personal', 'personal');
        $hoja = $exportacion->sheets()[0];

        $this->assertSame(['Nombre', 'Puesto', 'Turno', 'Teléfono', 'Sucursal', 'Estado'], $hoja->headings());
        $this->assertSame(['Laura Pérez'], $hoja->collection()->pluck(0)->all());
    }

    #[Test]
    public function recursosHumanosSoloExportaQuejasDeConductaDeSuSucursal(): void
    {
        $propio = Pedido::factory()->create(['sucursal_id' => $this->sucursalId(1)]);
        $ajeno = Pedido::factory()->create(['sucursal_id' => $this->sucursalId(2)]);

        Queja::factory()->create(['pedido_id' => $propio->id, 'tipo' => 'conducta_personal']);
        Queja::factory()->create(['pedido_id' => $propio->id, 'tipo' => 'calidad_comida']);
        Queja::factory()->create(['pedido_id' => $ajeno->id, 'tipo' => 'conducta_personal']);

        $this->actingAs($this->usuario(RolUsuario::RecursosHumanos, 1));

        $exportacion = $this->exportarExcel('panel.exportar.quejas', 'quejas');
        $filas = $this->filasDeLaHoja($exportacion);

        $this->assertCount(1, $filas);
        $this->assertSame('Conducta del personal', $filas->first()[2]);
    }

    #[Test]
    public function elReporteGeneralTraeUnaHojaPorSeccionConLasMismasCifras(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $this->crearPedido([$this->composicion('Mexicana')]);

        $exportacion = $this->exportarExcel('panel.exportar.reportes', 'reporte-general');

        $titulos = array_map(fn ($hoja) => $hoja->title(), $exportacion->sheets());

        $this->assertCount(10, $titulos);
        $this->assertContains('Resumen', $titulos);
        $this->assertContains('Mermas', $titulos);

        $resumen = $this->filasDeLaHoja($exportacion, 0);

        $this->assertSame(189, $resumen->firstWhere(0, 'Ventas ($)')[1]);
        $this->assertSame(1, $resumen->firstWhere(0, 'Pedidos')[1]);
    }

    #[Test]
    public function elReporteDeQuejasAgrupaPorTipoYSucursal(): void
    {
        $pedido = Pedido::factory()->create(['sucursal_id' => $this->sucursalId(1)]);

        Queja::factory()->create(['pedido_id' => $pedido->id, 'tipo' => 'calidad_comida']);

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente));

        $exportacion = $this->exportarExcel('panel.exportar.reportes.quejas', 'reporte-quejas');

        $matriz = $this->filasDeLaHoja($exportacion, 1);
        $calidad = $matriz->firstWhere(0, 'Calidad de la comida');

        $this->assertSame(['Calidad de la comida', 1, 0, 0, 1], $calidad);
    }

    #[Test]
    public function losReportesValidanElRangoDeFechas(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $this->get(route('panel.exportar.reportes', [
            'formato' => 'pdf',
            'desde' => '2024-05-10',
            'hasta' => '2024-05-01',
        ]))->assertSessionHasErrors('hasta');
    }

    #[Test]
    public function elLimiteDeFilasDependeDelFormatoYAvisaEnLaNota(): void
    {
        Pedido::factory()->count(501)->create(['sucursal_id' => $this->sucursalId(1)]);

        $servicio = app(ServicioExportaciones::class);
        $administrador = $this->usuario(RolUsuario::Administrador);
        $orden = Ordenamiento::desde(Request::create('/'), ['total' => 'total']);

        $pdf = $servicio->pedidos($administrador, null, null, $orden, 'pdf');
        $excel = $servicio->pedidos($administrador, null, null, $orden, 'xlsx');

        $this->assertCount(500, $pdf['secciones'][0]['filas']);
        $this->assertStringContainsString('primeros 500 de 501', $pdf['secciones'][0]['nota']);
        $this->assertCount(501, $excel['secciones'][0]['filas']);
        $this->assertNull($excel['secciones'][0]['nota']);
    }

    #[Test]
    public function laVistaDelPdfFormateaNumerosVaciosYNotas(): void
    {
        $html = view('exportaciones.pdf', ['datos' => [
            'titulo' => 'Prueba',
            'subtitulo' => 'Subtítulo de prueba',
            'secciones' => [[
                'titulo' => 'Ventas',
                'columnas' => ['Concepto' => 'texto', 'Total ($)' => 'dinero', 'Cantidad' => 'cantidad'],
                'filas' => [['A', 1234, 1.5], ['B', null, 2.250]],
                'nota' => 'Nota de prueba',
            ]],
        ]])->render();

        $this->assertStringContainsString('Pizzería Ya · Prueba', $html);
        $this->assertStringContainsString('Subtítulo de prueba', $html);
        $this->assertStringContainsString('1,234', $html);
        $this->assertStringContainsString('2.25', $html);
        $this->assertStringContainsString('—', $html);
        $this->assertStringContainsString('Nota de prueba', $html);
    }

    #[Test]
    public function lasPantallasMuestranLosBotonesConservandoLosFiltros(): void
    {
        $this->actingAs($this->usuario(RolUsuario::Administrador));

        $this->get(route('panel.pedidos.index', ['estado' => 'entregado']))
            ->assertOk()
            ->assertSee('Exportar PDF')
            ->assertSee('Exportar Excel')
            ->assertSee(e(route('panel.exportar.pedidos', ['formato' => 'pdf', 'estado' => 'entregado'])), false);

        $this->get(route('panel.reportes'))
            ->assertOk()
            ->assertSee(e(route('panel.exportar.reportes', ['formato' => 'xlsx'])), false);

        foreach (['panel.inventario.index', 'panel.personal.index', 'panel.quejas.index'] as $ruta) {
            $this->get(route($ruta))->assertOk()->assertSee('Exportar PDF');
        }

        $this->actingAs($this->usuario(RolUsuario::AtencionCliente))
            ->get(route('panel.reportes.quejas'))
            ->assertOk()
            ->assertSee(e(route('panel.exportar.reportes.quejas', ['formato' => 'pdf'])), false);
    }

    #[Test]
    public function cada_rol_solo_exporta_lo_que_ve(): void
    {
        Excel::fake();

        $permitidos = [
            [RolUsuario::Caja, 1, ['panel.exportar.pedidos', 'panel.exportar.quejas']],
            [RolUsuario::JefeCocina, 1, ['panel.exportar.pedidos', 'panel.exportar.inventario']],
            [RolUsuario::RecursosHumanos, 1, ['panel.exportar.personal', 'panel.exportar.quejas']],
            [RolUsuario::AtencionCliente, null, ['panel.exportar.pedidos', 'panel.exportar.quejas', 'panel.exportar.reportes.quejas']],
        ];

        foreach ($permitidos as [$rol, $sucursal, $rutasPermitidas]) {
            $this->actingAs($this->usuario($rol, $sucursal));

            foreach ($this->rutasDeExportacion() as $ruta) {
                $estado = $this->get(route($ruta, ['formato' => 'xlsx']))->getStatusCode();

                if (in_array($ruta, $rutasPermitidas, true)) {
                    $this->assertNotSame(403, $estado, "{$rol->value} en {$ruta}");
                } else {
                    $this->assertSame(403, $estado, "{$rol->value} en {$ruta}");
                }
            }
        }
    }    
}