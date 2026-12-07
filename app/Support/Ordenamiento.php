<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class Ordenamiento
{
    private function __construct(
        public readonly string $clave,
        public readonly string $direccion,
        public readonly bool $personalizado,
        private readonly array $columnas,
    ) {
    }

    public static function desde(Request $solicitud, array $columnas): self
    {
        $clave = (string) $solicitud->query('orden');
        $direccion = strtolower((string) $solicitud->query('dir'));

        if (! array_key_exists($clave, $columnas)) {
            return new self('', 'asc', false, $columnas);
        }

        return new self($clave, $direccion === 'desc' ? 'desc' : 'asc', true, $columnas);
    }

    public function aplicar(Builder $consulta): Builder
    {
        return $consulta->orderBy($this->columnas[$this->clave], $this->direccion);
    }

    public function parametros(string $clave): array
    {
        $direccion = $this->clave === $clave && $this->direccion === 'asc' ? 'desc' : 'asc';

        return ['orden' => $clave, 'dir' => $direccion];
    }

    public function indicador(string $clave): string
    {
        if ($this->clave !== $clave) {
            return '';
        }

        return $this->direccion === 'asc' ? '▲' : '▼';
    }

    public function ariaSort(string $clave): string
    {
        if ($this->clave !== $clave) {
            return 'none';
        }

        return $this->direccion === 'asc' ? 'ascending' : 'descending';
    }
}