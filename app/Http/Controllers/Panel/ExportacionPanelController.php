<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoPedido;
use App\Enums\EstadoQueja;
use App\Enums\TipoProducto;
use App\Enums\TipoQueja;
use App\Exports\ExportacionExcel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\SolicitudReporte;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Services\FiltroSucursal;
use App\Services\ServicioExportaciones;
use App\Services\ServicioReportes;
use App\Support\Ordenamiento;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ExportacionPanelController extends Controller
{
    public function __construct(
        private readonly ServicioExportaciones $exportaciones,
        private readonly ServicioReportes $reportes,
        private readonly FiltroSucursal $filtro,
    ) {
    }

    public function pedidos(Request $solicitud, string $formato): Response
    {
        $usuario = $solicitud->user();
        $visibles = $usuario->rol->estadosVisibles();
        $estado = EstadoPedido::tryFrom((string) $solicitud->query('estado'));

        if ($estado !== null && ! in_array($estado, $visibles, true)) {
            $estado = null;
        }

        $orden = Ordenamiento::desde($solicitud, [
            'pedido' => 'id',
            'cliente' => 'nombre_cliente',
            'total' => 'total',
            'hora' => 'created_at',
            'estado' => 'estado',
        ]);

        $sucursalId = $this->filtro->id();
        $datos = $this->exportaciones->pedidos($usuario, $sucursalId, $estado, $orden, $formato);

        $datos['subtitulo'] = $this->subtitulo([
            'Sucursal: ' . $this->nombreSucursal($sucursalId),
            'Estado: ' . ($estado?->etiqueta() ?? 'Todos'),
        ]);

        return $this->responder($datos, $formato, 'pedidos');
    }

    public function inventario(Request $solicitud, string $formato): Response
    {
        $tipo = TipoProducto::tryFrom((string) $solicitud->query('tipo'));
        $busqueda = trim((string) $solicitud->query('q'));

        $categorias = Producto::query()
            ->when($tipo, fn ($consulta, $valor) => $consulta->where('tipo', $valor->value))
            ->distinct()
            ->pluck('categoria');

        $categoria = $solicitud->query('categoria');
        $categoria = is_string($categoria) && $categorias->contains($categoria) ? $categoria : null;

        $orden = Ordenamiento::desde($solicitud, [
            'producto' => 'productos.nombre',
            'sucursal' => 'existencias.sucursal_id',
            'stock' => 'existencias.cantidad',
            'minimo' => 'productos.minimo',
        ]);

        $sucursalId = $this->filtro->id();
        $datos = $this->exportaciones->inventario($sucursalId, $tipo, $categoria, $busqueda, $orden, $formato, $solicitud->boolean('bajos'));

        $datos['subtitulo'] = $this->subtitulo([
            'Sucursal: ' . $this->nombreSucursal($sucursalId),
            'Tipo: ' . ($tipo?->etiqueta() ?? 'Todos'),
            'Categoría: ' . ($categoria ?? 'Todas'),
            $busqueda !== '' ? 'Búsqueda: ' . $busqueda : 'Sin búsqueda',
        ]);

        return $this->responder($datos, $formato, 'inventario');
    }

    public function personal(Request $solicitud, string $formato): Response
    {
        $orden = Ordenamiento::desde($solicitud, [
            'nombre' => 'nombre',
            'puesto' => 'puesto',
            'turno' => 'turno',
            'telefono' => 'telefono',
            'sucursal' => 'sucursal_id',
            'estado' => 'activo',
        ]);

        $sucursalId = $this->filtro->id();
        $datos = $this->exportaciones->personal($sucursalId, $orden, $formato);

        $datos['subtitulo'] = $this->subtitulo(['Sucursal: ' . $this->nombreSucursal($sucursalId)]);

        return $this->responder($datos, $formato, 'personal');
    }

    public function quejas(Request $solicitud, string $formato): Response
    {
        $usuario = $solicitud->user();
        $tiposVisibles = $usuario->rol->tiposQuejaVisibles();

        $estado = EstadoQueja::tryFrom((string) $solicitud->query('estado'));
        $tipo = TipoQueja::tryFrom((string) $solicitud->query('tipo'));

        if ($tipo !== null && ! in_array($tipo, $tiposVisibles, true)) {
            $tipo = null;
        }

        $orden = Ordenamiento::desde($solicitud, [
            'queja' => 'id',
            'pedido' => 'pedido_id',
            'tipo' => 'tipo',
            'registrada' => 'created_at',
            'estado' => 'estado',
        ]);

        $sucursalId = $this->filtro->id();
        $datos = $this->exportaciones->quejas($usuario, $sucursalId, $estado, $tipo, $orden, $formato);

        $datos['subtitulo'] = $this->subtitulo([
            'Sucursal: ' . $this->nombreSucursal($sucursalId),
            'Estado: ' . ($estado?->etiqueta() ?? 'Todos'),
            'Tipo: ' . ($tipo?->etiqueta() ?? 'Todos'),
        ]);

        return $this->responder($datos, $formato, 'quejas');
    }

    public function reportes(SolicitudReporte $solicitud, string $formato): Response
    {
        [$desde, $hasta] = $this->rango($solicitud);
        $sucursalId = $this->filtro->id();

        $datos = $this->exportaciones->reporteGeneral($desde, $hasta, $sucursalId);
        $datos['subtitulo'] = $this->subtituloReporte($desde, $hasta, $sucursalId);

        return $this->responder($datos, $formato, 'reporte-general');
    }

    public function reportesQuejas(SolicitudReporte $solicitud, string $formato): Response
    {
        [$desde, $hasta] = $this->rango($solicitud);
        $sucursalId = $this->filtro->id();

        $datos = $this->exportaciones->reporteQuejas($solicitud->user(), $desde, $hasta, $sucursalId);
        $datos['subtitulo'] = $this->subtituloReporte($desde, $hasta, $sucursalId);

        return $this->responder($datos, $formato, 'reporte-quejas');
    }

    private function rango(SolicitudReporte $solicitud): array
    {
        $datos = $solicitud->validated();

        return $this->reportes->rango($datos['desde'] ?? null, $datos['hasta'] ?? null);
    }

    private function subtituloReporte($desde, $hasta, ?int $sucursalId): string
    {
        return $this->subtitulo([
            'Periodo: ' . $desde->translatedFormat('j M Y') . ' al ' . $hasta->translatedFormat('j M Y'),
            $this->nombreSucursal($sucursalId),
        ]);
    }

    private function subtitulo(array $partes): string
    {
        return implode(' · ', array_merge(
            ['Generado: ' . now()->translatedFormat('j M Y, g:i a')],
            $partes
        ));
    }

    private function nombreSucursal(?int $sucursalId): string
    {
        if ($sucursalId === null) {
            return 'Todas las sucursales';
        }

        return Sucursal::find($sucursalId)?->nombre ?? 'Sucursal';
    }

    private function responder(array $datos, string $formato, string $archivo): Response
    {
        $nombre = $archivo . '-' . now()->format('Y-m-d') . '.' . $formato;

        if ($formato === 'pdf') {
            return Pdf::loadView('exportaciones.pdf', ['datos' => $datos])
                ->setPaper('a4', 'landscape')
                ->download($nombre);
        }

        return Excel::download(new ExportacionExcel($datos), $nombre);
    }
}