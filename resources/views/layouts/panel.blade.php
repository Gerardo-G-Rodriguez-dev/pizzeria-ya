@extends('layouts.panel_base')

@section('cuerpo')
    @php
        $enlaces = [
            ['ruta' => 'panel.inicio', 'texto' => 'Dashboard', 'patron' => 'panel.inicio', 'permiso' => 'tablero'],
            ['ruta' => 'panel.pedidos.index', 'texto' => 'Pedidos', 'patron' => 'panel.pedidos.*', 'permiso' => 'pedidos.ver'],
            ['ruta' => 'panel.menu.index', 'texto' => 'Menú', 'patron' => 'panel.menu.*', 'permiso' => 'menu.editar'],
            ['ruta' => 'panel.inventario.index', 'texto' => 'Inventario', 'patron' => 'panel.inventario.*', 'permiso' => 'inventario.usar'],
            ['ruta' => 'panel.personal.index', 'texto' => 'Personal', 'patron' => 'panel.personal.*', 'permiso' => 'personal.usar'],
            ['ruta' => 'panel.configuracion', 'texto' => 'Configuración', 'patron' => 'panel.configuracion*', 'permiso' => 'configuracion.usar'],
            ['ruta' => 'panel.quejas.index', 'texto' => 'Quejas', 'patron' => 'panel.quejas.*', 'permiso' => 'quejas.ver'],
            ['ruta' => 'panel.incidencias', 'texto' => 'Incidencias', 'patron' => 'panel.incidencias', 'permiso' => 'incidencias.ver'],            
            ['ruta' => 'panel.reportes', 'texto' => 'Reportes', 'patron' => 'panel.reportes*', 'permiso' => 'reportes.ver'],
            ['ruta' => 'panel.reportes.quejas', 'texto' => 'Reporte de quejas', 'patron' => 'panel.reportes.quejas', 'permiso' => 'reportes.quejas'],            
        ];
    @endphp

    <div class="panel-contenedor">
        <aside class="panel-barra-lateral">
            <a class="panel-logo" href="{{ route('panel.inicio') }}">
                <span class="panel-logo-circulo"><span class="panel-logo-centro"></span></span>
                Pizzería Ya
            </a>

            <nav class="panel-menu">
                @foreach ($enlaces as $enlace)
                    @can($enlace['permiso'])
                        <a class="panel-enlace {{ request()->routeIs($enlace['patron']) ? 'activo' : '' }}"
                           href="{{ route($enlace['ruta']) }}">{{ $enlace['texto'] }}</a>
                    @endcan
                @endforeach
            </nav>

            <form method="POST" action="{{ route('panel.salir') }}" class="panel-salir">
                @csrf
                <button type="submit" class="panel-enlace panel-enlace-salir">Cerrar sesión</button>
            </form>
        </aside>

        <div class="panel-principal">
            <header class="panel-encabezado">
                <h1 class="panel-titulo">@yield('titulo')</h1>

                <div class="panel-usuario">
                    <span class="panel-iniciales">{{ auth()->user()->iniciales() }}</span>
                    <span>
                        <strong class="small d-block">{{ auth()->user()->nombre }}</strong>
                        <span class="text-muted panel-rol">{{ auth()->user()->rol->etiqueta() }}</span>
                    </span>
                </div>
            </header>

            <main class="panel-contenido">
                <form method="POST" action="{{ route('panel.sucursal') }}" class="barra-sucursal">
                    @csrf
                    <label for="selector-sucursal">Sucursal</label>
                    <select id="selector-sucursal" name="sucursal_id" class="form-select form-select-sm"
                            data-enviar-al-cambiar @disabled($sucursalFija)>
                        <option value="">Todas las sucursales</option>
                        @foreach ($sucursalesPanel as $sucursal)
                            <option value="{{ $sucursal->id }}" @selected($sucursalActivaId === $sucursal->id)>{{ $sucursal->nombre }}</option>
                        @endforeach
                    </select>
                </form>

                @include('panel.parciales.mensajes')

                @yield('contenido')
            </main>
        </div>        
    </div>
@endsection