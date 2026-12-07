<?php

namespace App\Support;

final class Formato
{
    public static function cantidad(float|string|null $valor): string
    {
        $numero = number_format((float) $valor, 3, '.', '');

        return rtrim(rtrim($numero, '0'), '.');
    }

    public static function dinero(int|float|string|null $valor): string
    {
        return '$'.number_format((float) $valor);
    }

    public static function digitosTelefono(?string $valor): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $valor);

        if (strlen($digitos) === 12 && str_starts_with($digitos, '52')) {
            $digitos = substr($digitos, 2);
        }

        if (strlen($digitos) !== 10) {
            return null;
        }

        return $digitos;
    }

    public static function telefono(?string $valor): string
    {
        $digitos = preg_replace('/\D/', '', (string) $valor);

        if (strlen($digitos) === 12 && str_starts_with($digitos, '52')) {
            $digitos = substr($digitos, 2);
        }

        if (strlen($digitos) !== 10) {
            return trim((string) $valor);
        }

        return substr($digitos, 0, 3).' '.substr($digitos, 3, 3).' '.substr($digitos, 6);
    }

}
