<?php

namespace Database\Seeders;

use App\Enums\EstadoQueja;
use App\Enums\RolUsuario;
use App\Models\Pedido;
use App\Models\Queja;
use App\Models\User;
use App\Services\ServicioQuejas;
use Illuminate\Database\Seeder;

class QuejaSeeder extends Seeder
{
    public function run(): void
    {
        if (Queja::exists()) {
            return;
        }

        $usuario = User::where('rol', RolUsuario::AtencionCliente->value)->first() ?? User::first();
        $pedidos = Pedido::orderBy('id')->take(4)->get();

        if ($usuario === null || $pedidos->count() < 4) {
            return;
        }

        $servicio = app(ServicioQuejas::class);

        $servicio->registrar($pedidos[0], $usuario, [
            'tipo' => 'tiempos_entrega',
            'descripcion' => 'El pedido tardó más de una hora en llegar a la dirección.',
        ]);

        $enSeguimiento = $servicio->registrar($pedidos[1], $usuario, [
            'tipo' => 'conducta_personal',
            'descripcion' => 'El repartidor fue grosero al entregar el pedido.',
            'comentario_repartidor' => 'El cliente no estaba en la dirección indicada.',
        ]);

        $servicio->cambiarEstado($enSeguimiento, EstadoQueja::EnSeguimiento, $usuario);
        $servicio->agregarNota($enSeguimiento, $usuario, 'Se habló con el repartidor y se avisó a Recursos Humanos.');

        $resuelta = $servicio->registrar($pedidos[2], $usuario, [
            'tipo' => 'calidad_comida',
            'descripcion' => 'La pizza llegó fría y con poco queso.',
        ]);

        $servicio->cambiarEstado($resuelta, EstadoQueja::Resuelta, $usuario, 'Se ofreció un cupón de descuento para el siguiente pedido.');

        $servicio->registrar($pedidos[3], $usuario, [
            'tipo' => 'otro',
            'descripcion' => 'Pidieron una bebida distinta a la que llegó en el pedido.',
        ]);
        
        $extras = Pedido::orderBy('id')->skip(4)->take(3)->get();

        if ($extras->count() === 3) {
            Queja::factory()->create(['pedido_id' => $extras[0]->id, 'user_id' => $usuario->id]);
            Queja::factory()->enSeguimiento()->create(['pedido_id' => $extras[1]->id, 'user_id' => $usuario->id]);
            Queja::factory()->resuelta()->create(['pedido_id' => $extras[2]->id, 'user_id' => $usuario->id]);
        }        
    }
}
