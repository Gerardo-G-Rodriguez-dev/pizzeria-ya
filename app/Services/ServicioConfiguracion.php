<?php

namespace App\Services;

use App\Models\Ajuste;

class ServicioConfiguracion
{
    public const PEDIDOS_PAUSADOS = 'pedidos_pausados';

    public const MENSAJE_PAUSA = 'mensaje_pausa';

    public const COSTO_ENVIO = 'costo_envio';

    public const PEDIDO_MINIMO = 'pedido_minimo';

    private const MENSAJE_PAUSA_PREDETERMINADO = 'Por ahora no estamos recibiendo pedidos. Vuelve pronto.';

    public function obtener(string $clave, ?string $predeterminado = null): ?string
    {
        $valor = Ajuste::where('clave', $clave)->value('valor');

        return $valor ?? $predeterminado;
    }

    public function establecer(string $clave, ?string $valor): void
    {
        Ajuste::updateOrCreate(
            ['clave' => $clave],
            ['valor' => $valor]
        );
    }

    public function pedidosPausados(): bool
    {
        return $this->obtener(self::PEDIDOS_PAUSADOS, '0') === '1';
    }

    public function mensajePausa(): string
    {
        $mensaje = $this->obtener(self::MENSAJE_PAUSA);

        if (blank($mensaje)) {
            return self::MENSAJE_PAUSA_PREDETERMINADO;
        }

        return $mensaje;
    }

    public function mensajePausaPersonalizado(): ?string
    {
        return $this->obtener(self::MENSAJE_PAUSA);
    }

    public function pausar(?string $mensaje = null): void
    {
        $this->establecer(self::MENSAJE_PAUSA, filled($mensaje) ? trim($mensaje) : null);
        $this->establecer(self::PEDIDOS_PAUSADOS, '1');
    }

    public function reanudar(): void
    {
        $this->establecer(self::PEDIDOS_PAUSADOS, '0');
        $this->establecer(self::MENSAJE_PAUSA, null);
    }

    public function costoEnvio(): int
    {
        return (int) $this->obtener(self::COSTO_ENVIO, (string) config('pizzeria.costo_envio'));
    }

    public function pedidoMinimo(): int
    {
        return (int) $this->obtener(self::PEDIDO_MINIMO, (string) config('pizzeria.pedido_minimo'));
    }

    public function guardarEnvio(int $costoEnvio, int $pedidoMinimo): void
    {
        $this->establecer(self::COSTO_ENVIO, (string) $costoEnvio);
        $this->establecer(self::PEDIDO_MINIMO, (string) $pedidoMinimo);
    }
}
