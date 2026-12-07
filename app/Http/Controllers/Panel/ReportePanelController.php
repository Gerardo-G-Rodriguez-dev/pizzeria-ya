<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\SolicitudReporte;
use App\Models\Sucursal;
use App\Services\FiltroSucursal;
use App\Services\ServicioReportes;
use Illuminate\Contracts\View\View;

class ReportePanelController extends Controller
{
    public function __construct(
        private readonly ServicioReportes $reportes,
        private readonly FiltroSucursal $filtro,
    ) {}

    public function index(SolicitudReporte $solicitud): View
    {
        [$desde, $hasta] = $this->rango($solicitud);
        $sucursalId = $this->filtro->id();

        return view('panel.reportes.index', $this->datosComunes($desde, $hasta, $sucursalId, 'panel.reportes') + [
            'resumenVentas' => $this->reportes->resumenVentas($desde, $hasta, $sucursalId),
            'ventasPorDia' => $this->reportes->ventasPorDia($desde, $hasta, $sucursalId),
            'ventasPorSucursal' => $this->reportes->ventasPorSucursal($desde, $hasta, $sucursalId),
            'pizzas' => $this->reportes->ventasPorPizza($desde, $hasta, $sucursalId),
            'estados' => $this->reportes->pedidosPorEstado($desde, $hasta, $sucursalId),
            'tiempos' => $this->reportes->tiempos($desde, $hasta, $sucursalId),
            'cancelaciones' => $this->reportes->cancelaciones($desde, $hasta, $sucursalId),
            'mermas' => $this->reportes->mermas($desde, $hasta, $sucursalId),
            'consumo' => $this->reportes->consumo($desde, $hasta, $sucursalId),
        ]);
    }

    public function quejas(SolicitudReporte $solicitud): View
    {
        [$desde, $hasta] = $this->rango($solicitud);
        $sucursalId = $this->filtro->id();

        return view('panel.reportes.quejas', $this->datosComunes($desde, $hasta, $sucursalId, 'panel.reportes.quejas') + [
            'reporteQuejas' => $this->reportes->quejas($solicitud->user(), $desde, $hasta, $sucursalId),
        ]);
    }

    private function rango(SolicitudReporte $solicitud): array
    {
        $datos = $solicitud->validated();

        return $this->reportes->rango($datos['desde'] ?? null, $datos['hasta'] ?? null);
    }

    private function datosComunes($desde, $hasta, ?int $sucursalId, string $ruta): array
    {
        return [
            'desde' => $desde,
            'hasta' => $hasta,
            'accion' => route($ruta),
            'atajos' => $this->atajos($ruta),
            'textoSucursal' => $sucursalId !== null
                ? (Sucursal::find($sucursalId)?->nombre ?? 'Sucursal')
                : 'Todas las sucursales',
        ];
    }

    private function atajos(string $ruta): array
    {
        $hoy = now();

        $rangos = [
            'Últimos 7 días' => $hoy->copy()->subDays(6),
            'Últimos 30 días' => $hoy->copy()->subDays(29),
            'Últimos 90 días' => $hoy->copy()->subDays(89),
            'Este mes' => $hoy->copy()->startOfMonth(),
        ];

        $atajos = [];

        foreach ($rangos as $etiqueta => $inicio) {
            $atajos[$etiqueta] = route($ruta, [
                'desde' => $inicio->format('Y-m-d'),
                'hasta' => $hoy->format('Y-m-d'),
            ]);
        }

        return $atajos;
    }
}
