<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\SolicitudMenuPizza;
use App\Models\Ingrediente;
use App\Models\Pizza;
use App\Services\CalculadoraPrecios;
use App\Services\DisponibilidadMenu;
use App\Support\Formato;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MenuPanelController extends Controller
{
    public function __construct(
        private readonly DisponibilidadMenu $disponibilidad,
        private readonly CalculadoraPrecios $calculadora,
    ) {}

    public function index(): View
    {
        $pizzas = Pizza::with('ingredientes')
            ->orderBy('id')
            ->get()
            ->map(fn (Pizza $pizza) => [
                'pizza' => $pizza,
                'precio' => $this->calculadora->precioMenu($pizza),
                'estado' => $this->estadoDisponibilidad($pizza),
            ]);

        return view('panel.menu.index', ['pizzas' => $pizzas]);
    }

    public function create(): View
    {
        return view('panel.menu.formulario', $this->datosFormulario(null));
    }

    public function store(SolicitudMenuPizza $solicitud): RedirectResponse
    {
        $datos = $solicitud->validated();

        $pizza = DB::transaction(function () use ($datos, $solicitud) {
            $pizza = Pizza::create([
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'] ?? null,
                'categoria' => $datos['categoria'],
                'etiquetas' => $datos['etiquetas'] ?? [],
                'imagen' => $this->guardarImagen($solicitud),
                'disponible' => true,
            ]);

            $pizza->ingredientes()->sync($datos['ingredientes'] ?? []);

            return $pizza;
        });

        return $this->volverConAviso($pizza, 'se agregó');
    }

    public function edit(Pizza $pizza): View
    {
        return view('panel.menu.formulario', $this->datosFormulario($pizza));
    }

    public function update(SolicitudMenuPizza $solicitud, Pizza $pizza): RedirectResponse
    {
        $datos = $solicitud->validated();

        DB::transaction(function () use ($datos, $solicitud, $pizza) {
            $pizza->update([
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'] ?? null,
                'categoria' => $datos['categoria'],
                'etiquetas' => $datos['etiquetas'] ?? [],
                'imagen' => $this->guardarImagen($solicitud) ?? $pizza->imagen,
            ]);

            $pizza->ingredientes()->sync($datos['ingredientes'] ?? []);
        });

        return $this->volverConAviso($pizza, 'se actualizó');
    }

    public function destroy(Pizza $pizza): RedirectResponse
    {
        if ($pizza->detalles()->exists()) {
            return back()->withErrors([
                'general' => "La pizza {$pizza->nombre} ya tiene pedidos en el historial. Es mejor deshabilitarla.",
            ]);
        }

        $nombre = $pizza->nombre;

        $pizza->ingredientes()->detach();
        $pizza->delete();

        return redirect()
            ->route('panel.menu.index')
            ->with('estado', "La pizza {$nombre} se eliminó.");
    }

    public function alternarDisponibilidad(Pizza $pizza): RedirectResponse
    {
        $pizza->update(['disponible' => ! $pizza->disponible]);

        $accion = $pizza->disponible ? 'habilitó' : 'deshabilitó';

        return redirect()
            ->route('panel.menu.index')
            ->with('estado', "La pizza {$pizza->nombre} se {$accion}.");
    }

    public function calcularPrecio(Request $solicitud): JsonResponse
    {
        $datos = $solicitud->validate([
            'ingredientes' => ['nullable', 'array'],
            'ingredientes.*' => ['integer', Rule::exists('ingredientes', 'id')],
        ]);

        return response()->json([
            'precio' => $this->calculadora->precioParaIngredientes($datos['ingredientes'] ?? []),
        ]);
    }

    private function datosFormulario(?Pizza $pizza): array
    {
        $seleccionados = [];

        if ($pizza !== null) {
            $seleccionados = $pizza->ingredientes()->pluck('ingredientes.id')->all();
        }

        return [
            'pizza' => $pizza,
            'categorias' => array_combine(Pizza::CATEGORIAS, Pizza::CATEGORIAS),
            'etiquetas' => Pizza::ETIQUETAS,
            'ingredientes' => Ingrediente::where('activo', true)->orderBy('nombre')->get(),
            'seleccionados' => $seleccionados,
        ];
    }

    private function estadoDisponibilidad(Pizza $pizza): string
    {
        if (! $pizza->disponible) {
            return 'deshabilitada';
        }

        if ($this->disponibilidad->pizzaDisponible($pizza)) {
            return 'disponible';
        }

        return 'sin_insumos';
    }

    private function guardarImagen(SolicitudMenuPizza $solicitud): ?string
    {
        $archivo = $solicitud->file('imagen');

        if ($archivo === null) {
            return null;
        }

        $nombre = Str::slug($solicitud->input('nombre')).'-'.Str::random(6).'.'.$archivo->extension();

        $archivo->move(public_path('img/pizzas'), $nombre);

        return 'pizzas/'.$nombre;
    }

    private function volverConAviso(Pizza $pizza, string $accion): RedirectResponse
    {
        $precio = Formato::dinero($this->calculadora->precioMenu($pizza->load('ingredientes')));

        return redirect()
            ->route('panel.menu.index')
            ->with('estado', "La pizza {$pizza->nombre} {$accion} con un precio de {$precio}.");
    }
}
