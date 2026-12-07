<header class="portada">
    <img class="portada-imagen" src="{{ asset('img/hero.jpg') }}" alt="Pizza recién salida del horno">
    <div class="container">
        <div class="caja-vidrio">
            <h1>Las mejores pizzas de San Luis Potosí</h1>
            <p>Ingredientes frescos, masa al momento y entrega a domicilio.</p>
            <a class="btn btn-primary" href="{{ route('armador') }}">Pide ahora</a>
            <a class="btn btn-outline-light" href="#menu">Ver menú</a>
        </div>
    </div>
</header>

<section class="franja-datos">
    <div class="container d-flex flex-wrap justify-content-center gap-3 py-3 small fw-semibold">
        <span>🛵 Envío ${{ $costoEnvio }}</span>
        <span>🧾 Pedido mínimo a domicilio ${{ $pedidoMinimo }}</span>
        <span>💳 Efectivo, tarjeta o transferencia</span>
    </div>
</section>