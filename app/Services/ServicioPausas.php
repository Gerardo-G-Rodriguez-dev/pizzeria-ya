<?php

namespace App\Services;

use App\Models\PausaContingencia;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ServicioPausas
{
    public function __construct(
        private readonly ServicioConfiguracion $configuracion,
        private readonly ServicioCancelaciones $cancelaciones,
    ) {}

    public function iniciar(User $usuario, ?string $mensaje = null): PausaContingencia
    {
        $mensajeLimpio = filled($mensaje) ? trim($mensaje) : null;

        $pausa = DB::transaction(function () use ($usuario, $mensajeLimpio) {
            $this->configuracion->pausar($mensajeLimpio);

            return PausaContingencia::create([
                'user_id' => $usuario->id,
                'mensaje' => $mensajeLimpio,
                'pedidos_cancelados' => 0,
            ]);
        });

        $cancelados = $this->cancelaciones->cancelarPendientesPorContingencia($usuario->id);

        $pausa->update(['pedidos_cancelados' => $cancelados]);

        return $pausa;
    }

    public function reanudar(User $usuario): void
    {
        DB::transaction(function () use ($usuario) {
            $this->configuracion->reanudar();

            PausaContingencia::whereNull('reanudada_en')->update([
                'reanudada_en' => now(),
                'reanudada_por' => $usuario->id,
                'updated_at' => now(),
            ]);
        });
    }
}
