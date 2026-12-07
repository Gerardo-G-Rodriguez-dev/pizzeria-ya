<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\FiltroSucursal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SucursalPanelController extends Controller
{
    public function __construct(private readonly FiltroSucursal $filtro) {}

    public function cambiar(Request $solicitud): RedirectResponse
    {
        $datos = $solicitud->validate([
            'sucursal_id' => [
                'nullable',
                'integer',
                Rule::exists('sucursales', 'id')->where('activa', true),
            ],
        ]);

        if (! $this->filtro->estaFija()) {
            $sucursalId = isset($datos['sucursal_id']) ? (int) $datos['sucursal_id'] : null;

            $this->filtro->establecer($sucursalId);
        }

        return back();
    }
}
