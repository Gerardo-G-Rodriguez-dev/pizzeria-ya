<?php

namespace App\Services;

use App\Enums\EstadoQueja;
use App\Enums\TipoQueja;
use App\Exceptions\QuejaInvalidaException;
use App\Models\NotaQueja;
use App\Models\Pedido;
use App\Models\Queja;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServicioQuejas
{
    public function consultaPara(User $usuario, ?int $sucursalId): Builder
    {
        $tipos = array_map(
            fn (TipoQueja $tipo) => $tipo->value,
            $usuario->rol->tiposQuejaVisibles()
        );

        return Queja::query()
            ->whereIn('tipo', $tipos)
            ->when($sucursalId, fn (Builder $consulta, int $id) => $consulta->where('sucursal_id', $id));
    }

    public function buscarPedido(string $referencia): ?Pedido
    {
        $referencia = ltrim(Str::upper(trim($referencia)), '#');

        if (ctype_digit($referencia)) {
            return Pedido::find((int) $referencia);
        }

        return Pedido::where('codigo_seguimiento', $referencia)->first();
    }

    public function registrar(Pedido $pedido, User $usuario, array $datos): Queja
    {
        return DB::transaction(function () use ($pedido, $usuario, $datos) {
            $queja = Queja::create([
                'pedido_id' => $pedido->id,
                'sucursal_id' => $pedido->sucursal_id,
                'user_id' => $usuario->id,
                'tipo' => TipoQueja::from($datos['tipo']),
                'descripcion' => trim($datos['descripcion']),
                'comentario_repartidor' => filled($datos['comentario_repartidor'] ?? null)
                    ? trim($datos['comentario_repartidor'])
                    : null,
                'estado' => EstadoQueja::Abierta,
            ]);

            $this->anotar($queja, $usuario->id, 'Queja registrada.', true);

            return $queja;
        });
    }

    public function agregarNota(Queja $queja, User $usuario, string $texto): NotaQueja
    {
        return $this->anotar($queja, $usuario->id, trim($texto), false);
    }

    public function cambiarEstado(Queja $queja, EstadoQueja $nuevoEstado, User $usuario, ?string $solucion = null): Queja
    {
        return DB::transaction(function () use ($queja, $nuevoEstado, $usuario, $solucion) {
            $actual = Queja::whereKey($queja->id)->lockForUpdate()->firstOrFail();

            if (! in_array($nuevoEstado, $actual->estado->siguientes(), true)) {
                throw new QuejaInvalidaException('La queja no puede pasar a ese estado.');
            }

            if ($nuevoEstado === EstadoQueja::Resuelta && blank($solucion)) {
                throw new QuejaInvalidaException('Escribe la solución para marcar la queja como resuelta.');
            }

            if ($nuevoEstado === EstadoQueja::Resuelta) {
                $actual->update([
                    'estado' => $nuevoEstado,
                    'solucion' => trim($solucion),
                    'resuelta_en' => now(),
                ]);

                $this->anotar($actual, $usuario->id, 'Resuelta: '.trim($solucion), true);

                return $actual;
            }

            $actual->update([
                'estado' => $nuevoEstado,
                'resuelta_en' => null,
            ]);

            $this->anotar($actual, $usuario->id, 'Estado: '.$nuevoEstado->etiqueta().'.', true);

            return $actual;
        });
    }

    public function resumen(User $usuario, ?int $sucursalId): array
    {
        $base = fn () => $this->consultaPara($usuario, $sucursalId);

        $porEstado = $base()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');
        $porTipo = $base()->selectRaw('tipo, count(*) as total')->groupBy('tipo')->pluck('total', 'tipo');

        $estados = [];

        foreach (EstadoQueja::cases() as $estado) {
            $estados[$estado->value] = (int) ($porEstado[$estado->value] ?? 0);
        }

        $tipos = [];

        foreach ($usuario->rol->tiposQuejaVisibles() as $tipo) {
            $tipos[$tipo->value] = (int) ($porTipo[$tipo->value] ?? 0);
        }

        return [
            'por_estado' => $estados,
            'por_tipo' => $tipos,
            'sin_resolver' => $estados[EstadoQueja::Abierta->value] + $estados[EstadoQueja::EnSeguimiento->value],
        ];
    }

    public function contarSinResolver(?int $sucursalId, ?TipoQueja $tipo = null): int
    {
        return Queja::query()
            ->where('estado', '!=', EstadoQueja::Resuelta->value)
            ->when($tipo, fn (Builder $consulta, TipoQueja $valor) => $consulta->where('tipo', $valor->value))
            ->when($sucursalId, fn (Builder $consulta, int $id) => $consulta->where('sucursal_id', $id))
            ->count();
    }

    private function anotar(Queja $queja, ?int $usuarioId, string $texto, bool $esSistema): NotaQueja
    {
        return $queja->notas()->create([
            'user_id' => $usuarioId,
            'texto' => $texto,
            'es_sistema' => $esSistema,
        ]);
    }
}
