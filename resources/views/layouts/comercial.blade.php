<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Pizzería Ya')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg sticky-top barra-vidrio">
        <div class="container">
            <a class="navbar-brand logo" href="{{ route('inicio') }}">
                <span class="logo-circulo"><span class="logo-centro">PIZZA</span></span>
                <span class="logo-texto">Pizzería Ya<small>Las mejores pizzas</small></span>
            </a>

            <div class="d-flex align-items-center gap-2 order-lg-3">
                <a class="btn btn-primary" href="{{ route('armador') }}">Pide ahora</a>
                <a class="btn btn-light position-relative" href="{{ route('carrito') }}" aria-label="Carrito">
                    🛒
                    <span id="contador-carrito" class="badge rounded-pill bg-primary position-absolute top-0 start-100 translate-middle">{{ $cantidadCarrito }}</span>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-navegacion" aria-label="Menú">☰</button>
            </div>

            <div class="collapse navbar-collapse justify-content-center" id="menu-navegacion">
                <ul class="navbar-nav fw-semibold">
                    @foreach (['menu' => 'Menú', 'promociones' => 'Promociones', 'nosotros' => 'Nosotros', 'resenas' => 'Reseñas', 'ubicacion' => 'Ubicación'] as $ancla => $texto)
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('inicio') }}#{{ $ancla }}">{{ $texto }}</a>
                        </li>
                    @endforeach
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('seguimiento.formulario') }}">Mi pedido</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    @include('comercial.parciales.mensajes')

    <main class="flex-grow-1">
        @yield('contenido')
    </main>

    <footer class="py-4 mt-5 bg-dark text-light small">
        <div class="container">© Pizzería Ya · Instagram · Facebook</div>
    </footer>

    <a class="boton-whatsapp" href="https://wa.me/{{ config('pizzeria.whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp">WA</a>
    @include('parciales.interfaz')
</body>
</html>