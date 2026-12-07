<?php

namespace App\Http\Requests\Panel;

use App\Enums\MetodoPago;
use App\Enums\TipoPedido;
use App\Http\Requests\Concerns\MensajesEnEspanol;
use App\Support\Formato;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudPedidoPanel extends FormRequest
{
    use MensajesEnEspanol;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $cambios = [];

        if ($this->has('telefono')) {
            $cambios['telefono'] = Formato::telefono($this->input('telefono'));
        }

        if ($this->input('origen') === 'mostrador') {
            $cambios['tipo'] = TipoPedido::Recoger->value;
        }

        $this->merge($cambios);
    }

    public function rules(): array
    {
        return [
            'origen' => ['required', Rule::in(['telefono', 'mostrador'])],
            'nombre_cliente' => ['required', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'regex:/^\d{3} \d{3} \d{4}$/'],
            'tipo' => ['required', Rule::enum(TipoPedido::class)],
            'direccion' => ['required_if:tipo,domicilio', 'nullable', 'string', 'max:255'],
            'sucursal_id' => ['nullable', 'integer', Rule::exists('sucursales', 'id')->where('activa', true)],
            'metodo_pago' => ['required', Rule::enum(MetodoPago::class)],
            'pizzas' => ['nullable', 'array'],
            'pizzas.*.pizza_id' => ['required', 'integer', Rule::exists('pizzas', 'id')->where('disponible', true)],
            'pizzas.*.tamano_id' => ['required', 'integer', Rule::exists('tamanos', 'id')->where('activo', true)],
            'pizzas.*.cantidad' => ['required', 'integer', 'between:1,20'],
            'articulos' => ['nullable', 'array'],
            'articulos.*.articulo_id' => ['required', 'integer', Rule::exists('articulos', 'id')->where('activo', true)],
            'articulos.*.cantidad' => ['required', 'integer', 'between:1,20'],
        ];
    }

    public function attributes(): array
    {
        return [
            'origen' => 'origen',
            'nombre_cliente' => 'nombre',
            'telefono' => 'teléfono',
            'tipo' => 'tipo de pedido',
            'direccion' => 'dirección',
            'sucursal_id' => 'sucursal',
            'metodo_pago' => 'método de pago',
            'pizzas.*.pizza_id' => 'pizza',
            'pizzas.*.tamano_id' => 'tamaño',
            'pizzas.*.cantidad' => 'cantidad de pizzas',
            'articulos.*.articulo_id' => 'artículo',
            'articulos.*.cantidad' => 'cantidad del artículo',
        ];
    }
}
