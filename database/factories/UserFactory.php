<?php

namespace Database\Factories;

use App\Enums\RolUsuario;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'rol' => RolUsuario::Administrador,
            'sucursal_id' => null,
        ];
    }

    public function conRol(RolUsuario $rol, ?int $sucursalId = null): static
    {
        return $this->state(fn (array $atributos) => [
            'rol' => $rol,
            'sucursal_id' => $sucursalId,
        ]);
    }
}
