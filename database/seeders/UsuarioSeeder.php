<?php

namespace Database\Seeders;

use App\Enums\RolUsuario;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $contrasena = env('ADMIN_PASSWORD', 'CambiaEstaContrasena123');

        $this->crearUsuario('Admin', 'admin@correo.com', RolUsuario::Administrador, null, $contrasena);

        foreach (Sucursal::orderBy('id')->get() as $indice => $sucursal) {
            $numero = $indice + 1;

            $this->crearUsuario("Recursos Humanos {$numero}", "rh{$numero}@correo.com", RolUsuario::RecursosHumanos, $sucursal->id, $contrasena);
            $this->crearUsuario("Cocina {$numero}", "cocina{$numero}@correo.com", RolUsuario::JefeCocina, $sucursal->id, $contrasena);
            $this->crearUsuario("Caja {$numero}", "caja{$numero}@correo.com", RolUsuario::Caja, $sucursal->id, $contrasena);
        }

        $this->crearUsuario('Atención al cliente', 'atencion@correo.com', RolUsuario::AtencionCliente, null, $contrasena);
    }

    private function crearUsuario(string $nombre, string $email, RolUsuario $rol, ?int $sucursalId, string $contrasena): void
    {
        User::updateOrCreate(
            ['email' => $email],
            [
                'nombre' => $nombre,
                'password' => $contrasena,
                'rol' => $rol,
                'sucursal_id' => $sucursalId,
            ]
        );
    }
}
