<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\SolicitudEmpleado;
use App\Models\Empleado;
use App\Models\Sucursal;
use App\Services\FiltroSucursal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use App\Support\Ordenamiento;

class PersonalPanelController extends Controller
{
    public function __construct(private readonly FiltroSucursal $filtro) {}

    public function index(Request $solicitud): View
    {
        $orden = Ordenamiento::desde($solicitud, [
            'nombre' => 'nombre',
            'puesto' => 'puesto',
            'turno' => 'turno',
            'telefono' => 'telefono',
            'sucursal' => 'sucursal_id',
            'estado' => 'activo',
        ]);

        $empleados = Empleado::with('sucursal')
            ->when($this->filtro->id(), fn ($consulta, $id) => $consulta->where('sucursal_id', $id))
            ->when($orden->personalizado, fn ($consulta) => $orden->aplicar($consulta))
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('panel.personal.index', [
            'empleados' => $empleados,
            'orden' => $orden,
            'todasLasSucursales' => $this->filtro->id() === null,
        ]);
    }     

    public function create(): View
    {
        return view('panel.personal.formulario', $this->datosFormulario(null));
    }

    public function store(SolicitudEmpleado $solicitud): RedirectResponse
    {
        $datos = $this->conSucursalPermitida($solicitud->validated());

        $empleado = Empleado::create([
            'nombre' => $datos['nombre'],
            'puesto' => $datos['puesto'],
            'turno' => $datos['turno'],
            'telefono' => $datos['telefono'],
            'sucursal_id' => $datos['sucursal_id'],
            'activo' => $solicitud->boolean('activo'),
        ]);

        return redirect()
            ->route('panel.personal.index')
            ->with('estado', "{$empleado->nombre} se agregó al personal.");
    }

    public function edit(Empleado $empleado): View
    {
        Gate::authorize('gestionar', $empleado);

        return view('panel.personal.formulario', $this->datosFormulario($empleado));
    }

    public function update(SolicitudEmpleado $solicitud, Empleado $empleado): RedirectResponse
    {
        Gate::authorize('gestionar', $empleado);

        $datos = $this->conSucursalPermitida($solicitud->validated());

        $empleado->update([
            'nombre' => $datos['nombre'],
            'puesto' => $datos['puesto'],
            'turno' => $datos['turno'],
            'telefono' => $datos['telefono'],
            'sucursal_id' => $datos['sucursal_id'],
            'activo' => $solicitud->boolean('activo'),
        ]);

        return redirect()
            ->route('panel.personal.index')
            ->with('estado', "Los datos de {$empleado->nombre} se actualizaron.");
    }

    public function destroy(Empleado $empleado): RedirectResponse
    {
        Gate::authorize('gestionar', $empleado);

        $nombre = $empleado->nombre;

        $empleado->delete();

        return redirect()
            ->route('panel.personal.index')
            ->with('estado', "{$nombre} se eliminó del personal.");
    }

    private function conSucursalPermitida(array $datos): array
    {
        if ($this->filtro->estaFija()) {
            $datos['sucursal_id'] = $this->filtro->id();
        }

        return $datos;
    }

    private function datosFormulario(?Empleado $empleado): array
    {
        return [
            'empleado' => $empleado,
            'puestos' => array_combine(Empleado::PUESTOS, Empleado::PUESTOS),
            'turnos' => array_combine(Empleado::TURNOS, Empleado::TURNOS),
            'sucursales' => Sucursal::where('activa', true)
                ->when($this->filtro->estaFija(), fn ($consulta) => $consulta->where('id', $this->filtro->id()))
                ->orderBy('id')
                ->get(),
            'sucursalPredeterminada' => $this->filtro->id(),
        ];
    }
}
