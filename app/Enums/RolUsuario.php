<?php

namespace App\Enums;

enum RolUsuario: string
{
    case Administrador = 'administrador';
    case RecursosHumanos = 'recursos_humanos';
    case JefeCocina = 'jefe_cocina';
    case Caja = 'caja';
    case AtencionCliente = 'atencion_cliente';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Administrador => 'Administrador',
            self::RecursosHumanos => 'Recursos Humanos',
            self::JefeCocina => 'Jefe de cocina',
            self::Caja => 'Caja',
            self::AtencionCliente => 'Atención al cliente',
        };
    }

    public function permisos(): array
    {
        return match ($this) {
            self::Administrador => [
                'tablero',
                'pedidos.ver',
                'pedidos.crear',
                'pedidos.cancelar',
                'pedidos.elegir_merma',
                'pedidos.registrar_merma',
                'menu.editar',
                'menu.administrar',
                'inventario.usar',
                'inventario.eliminar',
                'personal.usar',
                'configuracion.usar',
                'quejas.ver',
                'quejas.crear',
                'quejas.gestionar',
                'incidencias.ver',
                'reportes.ver',
            ],
            self::RecursosHumanos => ['tablero', 'personal.usar', 'quejas.ver'],
            self::JefeCocina => ['tablero', 'pedidos.ver', 'pedidos.registrar_merma', 'pedidos.alarma', 'menu.editar', 'inventario.usar'],
            self::Caja => ['tablero', 'pedidos.ver', 'pedidos.crear', 'pedidos.cancelar', 'quejas.ver', 'quejas.crear'],
            self::AtencionCliente => ['tablero', 'pedidos.ver', 'pedidos.cancelar', 'quejas.ver', 'quejas.crear', 'quejas.gestionar', 'incidencias.ver', 'reportes.quejas'],
        };
    }

    public function tiposQuejaVisibles(): array
    {
        if ($this === self::RecursosHumanos) {
            return [TipoQueja::ConductaPersonal];
        }

        return TipoQueja::cases();
    }

    public function puede(string $permiso): bool
    {
        return in_array($permiso, $this->permisos(), true);
    }

    public function requiereSucursal(): bool
    {
        return in_array($this, [self::RecursosHumanos, self::JefeCocina, self::Caja], true);
    }

    public function estadosVisibles(): array
    {
        if ($this === self::JefeCocina) {
            return [EstadoPedido::Recibido, EstadoPedido::EnPreparacion];
        }

        return EstadoPedido::cases();
    }

    public function estadosQuePuedeMarcar(): array
    {
        return match ($this) {
            self::Administrador => [EstadoPedido::EnPreparacion, EstadoPedido::EnCamino, EstadoPedido::Entregado],
            self::Caja => [EstadoPedido::EnCamino, EstadoPedido::Entregado],
            self::JefeCocina => [EstadoPedido::EnPreparacion],
            default => [],
        };
    }
}
