<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoPedido;
use App\Enums\RolUsuario;
use App\Enums\TipoQueja;
use App\Http\Controllers\Controller;
use App\Services\FiltroSucursal;
use App\Services\ServicioQuejas;
use App\Services\ServicioTablero;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use App\Models\Pedido;

class TableroPanelController extends Controller
{
    public function __construct(
        private readonly ServicioTablero $tablero,
        private readonly ServicioQuejas $quejas,
        private readonly FiltroSucursal $filtro,
    ) {}

    public function mostrar(Request $solicitud): View
    {
        $sucursalId = $this->filtro->id();

        return match ($solicitud->user()->rol) {
            RolUsuario::Administrador => view('panel.tableros.administrador', [
                'resumen' => $this->tablero->resumen($sucursalId),
                'quejasSinResolver' => $this->quejas->contarSinResolver($sucursalId),
                'mermasPendientes' => Pedido::where('merma_pendiente', true)
                    ->when($sucursalId, fn ($consulta, $id) => $consulta->where('sucursal_id', $id))
                    ->count(),
            ]),
            RolUsuario::Caja => view('panel.tableros.caja', [
                'resumen' => $this->tablero->resumenOperativo(
                    $sucursalId,
                    [EstadoPedido::Recibido, EstadoPedido::EnPreparacion, EstadoPedido::EnCamino]
                ),
            ]),
            RolUsuario::JefeCocina => view('panel.tableros.cocina', [
                'resumen' => $this->tablero->resumenOperativo(
                    $sucursalId,
                    [EstadoPedido::Recibido, EstadoPedido::EnPreparacion]
                ),
            ]),
            RolUsuario::AtencionCliente => view('panel.tableros.atencion', [
                'resumen' => $this->tablero->resumenOperativo($sucursalId, EstadoPedido::cases(), 'desc'),
                'quejasSinResolver' => $this->quejas->contarSinResolver($sucursalId),
            ]),
            RolUsuario::RecursosHumanos => view('panel.tableros.personal', [
                'resumen' => $this->tablero->resumenPersonal($sucursalId),
                'quejasConducta' => $this->quejas->contarSinResolver($sucursalId, TipoQueja::ConductaPersonal),
            ]),
        };
    }
}
